<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\IndonesiaRegion;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Import arsip CUSTOMER dari export WooCommerce — dipakai dua jalur sekaligus:
 * perintah CLI `users:import` dan tombol "Impor CSV" di halaman Pelanggan.
 *
 * Aturan (PRD 48.3/48.4 "inject user lama"):
 *  - Idempoten: updateOrCreate by email — jalankan berulang tanpa dobel.
 *  - email_verified_at = tgl "Mendaftar" di WC — mereka customer terverifikasi
 *    di toko lama, TIDAK diminta verifikasi ulang. Kolom "Mendaftar" yang
 *    kosong/tak terbaca membuat akun itu BELUM terverifikasi (jalur mandiri
 *    "Kirim Ulang Link Verifikasi"); verifikasi tetap hak pemilik email.
 *  - Password TIDAK diambil dari WC (hash-nya tidak kompatibel): saat create
 *    diisi hash acak tak terpakai → user set password sendiri via "Lupa
 *    Password". User yang SUDAH ada password-nya tidak disentuh.
 *  - is_migrated = true → jalur khusus user arsip.
 *  - Kota/Provinsi di-resolve dari indonesia_regions (Kemendagri) pakai nama
 *    kota: nomor ID asli ikut terisi (kota_id/provinsi_id), dropdown alamat
 *    tetap konsisten. Format kota di CSV campur-aduk ("Kab. Bekasi",
 *    "Sewon, Bantul", kecamatan keceburu) — lihat resolveRegion().
 */
class UsersImportService
{
    /** @var array<int, string>|null daftar nama kota/kabupaten (sekali per run) */
    private ?array $kotaCache = null;

    /** @var array<int, string>|null daftar nama kecamatan (sekali per run) */
    private ?array $kecamatanCache = null;

    /**
     * Baca CSV export WooCommerce (header berbahasa Indonesia) → kunci kanonik.
     *
     * @return array<int, array<string, string>>
     */
    public function readCsv(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return [];
        }

        // BOM UTF-8 dari export Excel/WC dibuang.
        $first = fread($handle, 3);
        if ($first !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);

            return [];
        }

        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $header);
        $aliases = [
            'nama' => 'name',
            'mendaftar' => 'registered',
            'total pengeluaran' => 'total_spend',
            'kode pos' => 'kode_pos',
            'nomor telepon penagihan' => 'phone_billing',
            'nomor telepon pengiriman' => 'phone_shipping',
        ];
        $header = array_map(fn ($h) => $aliases[$h] ?? $h, $header);

        $rows = [];
        while (($values = fgetcsv($handle)) !== false) {
            if (count(array_filter($values, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $rows[] = array_combine($header, array_pad(array_slice($values, 0, count($header)), count($header), ''));
        }
        fclose($handle);

        return $rows;
    }

    /**
     * Jalankan impor atas baris CSV yang sudah diparse readCsv().
     *
     * @param  array<int, array<string, string>>  $rows
     * @return array{stats: array{dibuat: int, diupdate: int, dilewati: int, dengan_telepon: int}, pesan: string}
     */
    public function importRows(array $rows, bool $dryRun = false): array
    {
        $stats = ['dibuat' => 0, 'diupdate' => 0, 'dilewati' => 0, 'dengan_telepon' => 0];

        foreach ($rows as $row) {
            $email = strtolower(trim((string) ($row['email'] ?? '')));
            $name = trim((string) ($row['name'] ?? ''));

            // Baris tanpa email tak bisa jadi akun (login = email).
            if ($email === '' || $name === '') {
                $stats['dilewati']++;

                continue;
            }

            $phone = $this->phone($row);
            if ($phone !== null) {
                $stats['dengan_telepon']++;
            }

            $region = $this->resolveRegion(trim((string) ($row['kota'] ?? '')));

            $attributes = [
                'name' => $name,
                'no_hp' => $phone,
                // Region Kemendagri — id asli untuk dropdown alamat berantai.
                'provinsi' => $region['provinsi_name'] ?? 'n/a',
                'kota' => $region['kota_name'] ?? ((trim((string) ($row['kota'] ?? '')) ?: 'n/a')),
                'kode_pos' => preg_replace('/\D/', '', (string) ($row['kode_pos'] ?? '')) ?: '00000',
                'email_verified_at' => $this->registeredAt($row['registered'] ?? null),
                'is_migrated' => true,
            ];
            if ($region !== null) {
                $attributes['provinsi_id'] = $region['provinsi_id'];
                $attributes['kota_id'] = $region['kota_id'];
            }

            if ($dryRun) {
                $exists = User::query()->where('email', $email)->exists();
                $stats[$exists ? 'diupdate' : 'dibuat']++;

                continue;
            }

            $user = User::query()->firstOrNew(['email' => $email]);

            if ($user->exists) {
                // User lama (pernah daftar di staging): profil ikut arsip, tapi
                // email_verified_at tidak disentuh kalau sudah terverifikasi.
                $user->forceFill(collect($attributes)->except('email_verified_at')->all());
                if ($user->email_verified_at === null) {
                    $user->forceFill(['email_verified_at' => $attributes['email_verified_at']]);
                }
                $user->save();
                $stats['diupdate']++;
            } else {
                // Hash acak tak terpakai (PRD 48.4) + role di luar fillable.
                $user->forceFill($attributes)->forceFill([
                    'password' => Hash::make(Str::random(40)),
                    'role' => User::ROLE_CUSTOMER,
                ])->save();
                $stats['dibuat']++;
            }

            // Customer: profil belanja — tier biarkan sistem yang menghitung.
            Customer::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'email' => $email,
                    'no_hp' => $phone ?? '',
                    'current_state' => 'customer',
                    'total_belanja' => (float) str_replace([',', '.'], '', (string) ($row['total_spend'] ?? 0)),
                ]
            );
        }

        $dry = $dryRun ? ' (DRY-RUN — tidak ada yang ditulis)' : '';
        $pesan = "Import selesai{$dry} — dibuat: {$stats['dibuat']}, diupdate: {$stats['diupdate']}, dilewati: {$stats['dilewati']}.";

        return ['stats' => $stats, 'pesan' => $pesan];
    }

    /**
     * Resolve kota CSV → baris region Kemendagri (type=kota) + provinsi induknya.
     *
     * Strategi:
     *  1) samakan tanpa tanda baca: "Bandarlampung" = "Kota Bandar Lampung",
     *     "Kab. Bekasi" = "Kabupaten Bekasi" (prefix Kota/Kabupaten dicoba
     *     eksplisit);
     *  2) koma "Sewon, Bantul" → pakai segmen terakhir (Bantul);
     *  3) kalau ternyata KECAMATAN ("Bogor Timur") → naik ke kota induknya.
     *
     * @return array{kota_id: int, kota_name: string, provinsi_id: ?int, provinsi_name: ?string}|null
     */
    private function resolveRegion(string $raw): ?array
    {
        if ($raw === '') {
            return null;
        }

        // "Sewon, Bantul" → Bantul.
        $parts = explode(',', $raw);
        $name = trim(end($parts));

        $norm = fn (string $s): string => mb_strtolower((string) preg_replace('/[^\p{L}\p{N}]+/u', '', $s));

        // "Kab. Bekasi" → "kabupatenbekasi".
        $base = $norm($name);
        // "Kab. Bekasi" → "kabbekasi" → "kabupatenbekasi"; "kabupaten..."
        // yang sudah utuh tidak disentuh (negative lookahead).
        $base = (string) preg_replace('/^kab(?=[a-z])(?!upaten)/u', 'kabupaten', $base);

        $candidates = [$base, 'kota'.$base, 'kabupaten'.$base];

        $kota = IndonesiaRegion::query()->where('type', 'kota')
            ->whereIn('name', collect($this->kotaNames())->filter(
                fn ($n) => in_array($norm($n), $candidates, true)
            )->values())->first();

        // Kecamatan keceburu ke kolom kota → naik ke kota induk.
        if (! $kota) {
            $kecamatanId = IndonesiaRegion::query()->where('type', 'kecamatan')
                ->whereIn('name', collect($this->kecamatanNames())->filter(
                    fn ($n) => $norm($n) === $base
                )->values())->value('id');
            if ($kecamatanId) {
                $kota = IndonesiaRegion::find(IndonesiaRegion::find($kecamatanId)?->parent_id);
            }
        }

        if (! $kota) {
            return null;
        }

        $provinsi = $kota->parent_id ? IndonesiaRegion::find($kota->parent_id) : null;

        return [
            'kota_id' => $kota->id,
            'kota_name' => $kota->name,
            'provinsi_id' => $provinsi?->id,
            'provinsi_name' => $provinsi?->name,
        ];
    }

    /** @return array<int, string> */
    private function kotaNames(): array
    {
        return $this->kotaCache ??= IndonesiaRegion::query()->where('type', 'kota')->pluck('name')->all();
    }

    /** @return array<int, string> */
    private function kecamatanNames(): array
    {
        return $this->kecamatanCache ??= IndonesiaRegion::query()->where('type', 'kecamatan')->pluck('name')->all();
    }

    /**
     * Telepon dari kolom billing, fallback shipping. Normalisasi ke format app
     * (62…); baris junk ("-", "0", kosong) dianggap tak ada.
     */
    private function phone(array $row): ?string
    {
        foreach (['phone_billing', 'phone_shipping'] as $key) {
            $raw = trim((string) ($row[$key] ?? ''));
            if ($raw === '' || preg_match('/^[\d\-+() .]{7,}$/', $raw) !== 1 || preg_match('/\d/', $raw) !== 1) {
                continue;
            }

            return normalize_phone($raw);
        }

        return null;
    }

    private function registeredAt(mixed $raw): ?string
    {
        $raw = trim((string) $raw);

        // Kosong = belum terverifikasi (jalur mandiri lewat "Kirim Ulang Link
        // Verifikasi"). Dulu diisi now() sehingga akun tanpa tanggal daftar
        // diam-diam dianggap terverifikasi — padahal tidak ada bukti apa pun.
        return $raw === '' ? null : $raw;
    }
}
