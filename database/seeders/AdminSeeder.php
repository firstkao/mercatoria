<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrNew(['email' => 'admin@mercatoria.id']);

        $user->fill([
            'name' => 'Admin Mercatoria',
            'tgl_lahir' => '1990-01-01',
            'no_hp' => '6281234567890',
            'provinsi' => 'DKI Jakarta',
            'kota' => 'Jakarta Selatan',
            'kecamatan' => 'Kebayoran Baru',
            'alamat' => 'Kantor Mercatoria Jl Harapan Baru Raya No 14',
            'kode_pos' => '12120',
        ]);

        // email_verified_at di luar $fillable — set langsung, bukan lewat fill().
        $user->email_verified_at = now();

        // Password default hanya untuk akun baru; kredensial yang sudah ada tidak di-reset.
        if (! $user->exists) {
            // Guard produksi (temuan audit run-1 admin-seeder-default-password-production):
            // jangan pernah menciptakan super admin dengan password 'password' di VPS.
            // Runbook menjalankan `db:seed --force` di produksi — akun baru di produksi
            // wajib lewat env ADMIN_SEED_PASSWORD, atau seeding gagal keras.
            if (app()->environment('production')) {
                // getenv, bukan env(): env() dinilai larastan berisiko null saat
                // config di-cache — seeder memang dibaca langsung dari variabel
                // lingkungan runtime deploy.
                $password = getenv('ADMIN_SEED_PASSWORD');

                if ($password === false || $password === '') {
                    throw new \RuntimeException(
                        'AdminSeeder: set env ADMIN_SEED_PASSWORD sebelum db:seed di produksi '
                        .'(akun admin@mercatoria.id belum ada dan password default dilarang).'
                    );
                }

                $user->password = $password;
            } else {
                $user->password = 'password';
            }
        }

        $user->save();

        // role di luar $fillable — set eksplisit lewat forceFill. Jangan turunkan
        // role super_admin yang sudah ada (hasil promote manual di DB produksi).
        if (! $user->isAdmin()) {
            $user->forceFill(['role' => User::ROLE_ADMIN])->save();
        }
    }
}
