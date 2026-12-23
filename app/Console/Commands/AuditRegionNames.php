<?php

namespace App\Console\Commands;

use App\Models\IndonesiaRegion;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Audit kesehatan alamat: cocokkan provinsi/kota/kecamatan/kode pos yang
 * tersimpan di tabel users dengan isi tabel indonesia_regions saat ini.
 * Keputusan desain: tabel wilayah pernah di-import ulang (id di UAT
 * loncat ke 91xxx) sehingga nama lama bisa tidak cocok daftar baru — form
 * edit profil yang mencocokkan by-name jadi gagal. Command ini READ-ONLY:
 * cuma melaporkan, tidak mengubah data.
 */
class AuditRegionNames extends Command
{
    protected $signature = 'regions:audit {--user= : Audit satu user (id atau email)}';

    protected $description = 'Laporkan alamat user yang tidak cocok dengan daftar wilayah saat ini (read-only)';

    public function handle(): int
    {
        $issues = $this->audit();

        if ($issues === []) {
            $this->info('Semua alamat user cocok dengan daftar wilayah saat ini. ✔');

            return self::SUCCESS;
        }

        $this->warn(count($issues).' masalah ditemukan:');

        foreach ($issues as $issue) {
            $this->line(sprintf(
                '  [user #%d] %s — %s: "%s"',
                $issue['user_id'],
                $issue['user'],
                $issue['field'],
                $issue['value']
            ));

            if ($issue['hint'] !== '') {
                $this->line('      → kandidat: '.$issue['hint']);
            }
        }

        $this->newLine();
        $this->line('Perbaikan manual: user terkait memilih ulang alamat di Edit Profil (setelah fix dd2dcf8 nilai lama tetap terlihat sebagai opsi warisan).');

        return self::SUCCESS;
    }

    /**
     * @return array<int, array{user_id: int, user: string, field: string, value: string, hint: string}>
     */
    private function audit(): array
    {
        $byType = [];
        foreach (IndonesiaRegion::query()->get(['id', 'parent_id', 'type', 'name', 'postal_code']) as $region) {
            $byType[$region->type][$region->id] = $region;
        }

        $provincesByName = [];
        foreach ($byType[IndonesiaRegion::TYPE_PROVINSI] ?? [] as $row) {
            $provincesByName[Str::lower(trim($row->name))] = $row;
        }

        $regenciesByParent = [];
        foreach ($byType[IndonesiaRegion::TYPE_KOTA] ?? [] as $row) {
            $regenciesByParent[$row->parent_id][Str::lower(trim($row->name))] = $row;
        }

        $districtsByParent = [];
        foreach ($byType[IndonesiaRegion::TYPE_KECAMATAN] ?? [] as $row) {
            $districtsByParent[$row->parent_id][Str::lower(trim($row->name))] = $row;
        }

        // Level terbawah kini berisi desa/kelurahan; kode posnya ada di kolom
        // `postal_code`, dan satu kecamatan bisa punya banyak desa per kode pos.
        $codesByParent = [];
        foreach ($byType[IndonesiaRegion::TYPE_DESA] ?? [] as $row) {
            $codesByParent[$row->parent_id][] = Str::lower(trim((string) $row->postal_code));
        }

        $users = User::query()
            ->where('provinsi', '!=', '')
            ->when($this->option('user'), function ($query, $needle) {
                $query->where(function ($q) use ($needle) {
                    $q->where('id', is_numeric($needle) ? (int) $needle : 0)
                        ->orWhere('email', $needle);
                });
            })
            ->get(['id', 'name', 'provinsi', 'provinsi_id', 'kota', 'kota_id', 'kecamatan', 'kecamatan_id', 'kode_pos']);

        $issues = [];

        foreach ($users as $user) {
            $province = $provincesByName[Str::lower(trim($user->provinsi))] ?? null;

            if (! $province) {
                $issues[] = $this->issue($user, 'provinsi', $user->provinsi, $this->candidates(IndonesiaRegion::TYPE_PROVINSI, $user->provinsi));

                continue;
            }

            if ($user->provinsi_id && (int) $user->provinsi_id !== (int) $province->id) {
                $issues[] = $this->issue($user, 'provinsi_id', (string) $user->provinsi_id, 'id daftar sekarang: '.$province->id);
            }

            $regency = $regenciesByParent[$province->id][Str::lower(trim($user->kota))] ?? null;

            if (! $regency) {
                $issues[] = $this->issue($user, 'kota', $user->kota, $this->candidates(IndonesiaRegion::TYPE_KOTA, $user->kota, $province->id));

                continue;
            }

            if ($user->kota_id && (int) $user->kota_id !== (int) $regency->id) {
                $issues[] = $this->issue($user, 'kota_id', (string) $user->kota_id, 'id daftar sekarang: '.$regency->id);
            }

            $district = $districtsByParent[$regency->id][Str::lower(trim($user->kecamatan))] ?? null;

            if (! $district) {
                $issues[] = $this->issue($user, 'kecamatan', $user->kecamatan, $this->candidates(IndonesiaRegion::TYPE_KECAMATAN, $user->kecamatan, $regency->id));

                continue;
            }

            if ($user->kecamatan_id && (int) $user->kecamatan_id !== (int) $district->id) {
                $issues[] = $this->issue($user, 'kecamatan_id', (string) $user->kecamatan_id, 'id daftar sekarang: '.$district->id);
            }

            $codes = array_values(array_unique(array_filter($codesByParent[$district->id] ?? [])));

            if ($codes !== [] && ! in_array(Str::lower(trim((string) $user->kode_pos)), $codes, true)) {
                $issues[] = $this->issue($user, 'kode_pos', (string) $user->kode_pos, 'kode di daftar: '.implode(', ', array_slice($codes, 0, 5)));
            }
        }

        return $issues;
    }

    /**
     * @return array{user_id: int, user: string, field: string, value: string, hint: string}
     */
    private function issue(User $user, string $field, string $value, string $hint = ''): array
    {
        return [
            'user_id' => $user->id,
            'user' => (string) $user->name,
            'field' => $field,
            'value' => $value,
            'hint' => $hint,
        ];
    }

    /**
     * Kandidat terdekat (LIKE) supaya perbaikan manual gak menebak-nebak.
     */
    private function candidates(string $type, string $value, ?int $parentId = null): string
    {
        $needle = trim($value);

        if ($needle === '') {
            return '';
        }

        $query = IndonesiaRegion::query()
            ->type($type)
            ->where('name', 'like', "%{$needle}%")
            ->limit(3);

        if ($parentId) {
            $query->where('parent_id', $parentId);
        }

        $found = $query->pluck('name')->all();

        return $found === [] ? '' : implode(', ', $found);
    }
}
