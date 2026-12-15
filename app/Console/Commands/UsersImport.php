<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\IndonesiaRegion;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

use function Laravel\Prompts\info;

class UsersImport extends Command
{
    /**
     * Import arsip CUSTOMER dari export WooCommerce (doc/customers.csv) —
     * pasangan dari merch:import (produk) dan wc-orders:import (pesanan, RnD).
     *
     * Aturan (mengikuti PRD 48.3/48.4 "inject user lama" dari form admin):
     *  - Idempoten: updateOrCreate by email — jalankan berulang tanpa dobel.
     *  - email_verified_at = tgl "Mendaftar" di WC — mereka customer terverifikasi
     *    di toko lama, TIDAK diminta verifikasi ulang. Kolom "Mendaftar" yang
     *    kosong/tak terbaca membuat akun itu BELUM terverifikasi: dashboard &
     *    halaman checkout menampilkan "kirim ulang link verifikasi" (jalur
     *    mandiri), dan baris yang punya email tidak pernah dibuat terverifikasi
     *    diam-diam — verifikasi tetap hak pemilik email.
     *  - Password TIDAK diambil dari WC (hash-nya tidak kompatibel): saat create
     *    diisi hash acak tak terpakai → user set password sendiri via "Lupa
     *    Password". User yang SUDAH ada (pernah daftar di staging) password-nya
     *    tidak disentuh.
     *  - is_migrated = true → jalur khusus user arsip.
     *  - Customer: current_state 'customer' (semua punya riwayat order), total_belanja
     *    = snapshot "Total Pengeluaran" WC. Tier TIDAK dipaksa — dihitung sistem
     *    dari order nyata (window 12 bulan); order arsip yang diimport nanti
     *    menyumbang via tier_counted_at.
     *  - Telepon: kolom "Nomor Telepon Pengiriman" (export terbaru 14 Des;
     *    "Penagihan" dihapus user) — 113/156 baris tak punya → no_hp null
     *    (kolom kini nullable).
     *  - Kota/Provinsi: export tak punya kolom provinsi → di-RESOLVE dari
     *    indonesia_regions (Kemendagri) pakai nama kota: nomor ID asli ikut
     *    terisi (kota_id/provinsi_id), dropdown alamat tetap konsisten.
     *    Format kota di CSV campur-aduk ("Kab. Bekasi", "Sewon, Bantul",
     *    kecamatan keceburu) — lihat resolveRegion().
     *
     * @var string
     */
    protected $signature = 'users:import
        {file? : Path CSV (default doc/customers.csv, export WooCommerce Customers)}
        {--dry-run : Statistik saja, tidak menulis}';

    protected $description = 'Import arsip customer dari CSV WooCommerce — idempoten, tanpa verifikasi ulang, password via Lupa Password';

    public function handle(): int
    {
        $path = (string) ($this->argument('file') ?: 'doc/customers.csv');
        if (! is_file($path)) {
            $this->error("File tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        $rows = $this->readCsv($path);
        if ($rows === []) {
            $this->error("CSV kosong / header tidak dikenal: {$path}");

            return self::FAILURE;
        }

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

            if ($this->option('dry-run')) {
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

        $dry = $this->option('dry-run') ? ' (DRY-RUN — tidak ada yang ditulis)' : '';
        info("Selesai{$dry} — dibuat: {$stats['dibuat']}, diupdate: {$stats['diupdate']}, dilewati: {$stats['dilewati']}, dengan telepon: {$stats['dengan_telepon']}.");

        if (! $this->option('dry-run')) {
            $this->comment('User arsip login pertama: pakai "Lupa Password" dengan email terdaftar (PRD 48.4).');
        }

        return self::SUCCESS;
    }

    /**
     * Telepon dari kolom billing, fallback shipping. Normalisasi ke format app
     * (62…); baris junk ("-", "0", kosong) dianggap tak ada.
     */
    /**
     * Resolve kota CSV → baris region Kemendagri (type=kota) + provinsi induknya.
     *
     * Kota di CSV ditulis macam-macam; dataset memakai nama resmi berprefix
     * ("Kabupaten Wonogiri", "Kota Jakarta Utara"). Strategi:
     *  1) samakan tanpa tanda baca: "Bandarlampung" = "Kota Bandar Lampung",
     *     "Jakarta utara" = "Kota Jakarta Utara", "Kab. Bekasi" =
     *     "Kabupaten Bekasi" (prefix Kota/Kabupaten dicoba eksplisit);
     *  2) koma "Sewon, Bantul" → pakai segmen terakhir (Bantul);
     *  3) kalau ternyata KECAMATAN ("Bogor Timur", "Sungailiat") → naik ke
     *     kota induknya lewat parent_id.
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

    /** @var array<int, string>|null daftar nama kota/kabupaten (sekali per run) */
    private ?array $kotaCache = null;

    /** @var array<int, string>|null daftar nama kecamatan (sekali per run) */
    private ?array $kecamatanCache = null;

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

    /**
     * Baca CSV export WooCommerce (header berbahasa Indonesia) → kunci kanonik.
     *
     * @return array<int, array<string, string>>
     */
    private function readCsv(string $path): array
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
            'kota' => 'kota',
            'wilayah' => 'wilayah',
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
}
