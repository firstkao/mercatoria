<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // Umpan pemilik 10 Des: email admin bisa dioverride via env supaya OTP dua
        // langkah turun ke mailbox yang memang dipantau (mis. info@) tanpa perlu
        // alias admin@if. Default tetap admin@mercatoria.id.
        $email = strtolower(trim((string) getenv('ADMIN_SEED_EMAIL')));
        if ($email === '') {
            $email = 'admin@mercatoria.id';
        }

        $user = User::firstOrNew(['email' => $email]);

        // Umpan pemilik 6 Des (lubang eskalasi): email ini bisa didaftar orang
        // lain dulu (squatting) — registrasi terbuka, jadi customer/crush
        // bernama admin@mercatoria.id sah-sah saja ada. Kalau seeder mempromote
        // akun itu, dia otomatis: terverifikasi (email_verified_at = now()),
        // passwordnya TIDAK direset (masih milik pen-squat), dan jadi admin.
        // Karena itu akun yang sudah ada JANGAN disentuh sekeripun:
        if ($user->exists) {
            // Sudah admin/super_admin → seeder tidak melakukan apa pun.
            // Profil dan password adalah milik pemilik akun, bukan milik seeder.
            if ($user->isAdmin()) {
                return;
            }

            // Ada pen-squat (customer/crush) → gagal keras, jangan promote.
            // Penyelesaian manual: ganti email/hapus akun tsb lewat /office/users,
            // lalu seed ulang — bukan keputusan otomatis seeder.
            throw new \RuntimeException(
                'AdminSeeder: email '.$email.' sudah terdaftar sebagai '
                .$user->role.' oleh orang lain. Promote otomatis = eskalasi hak akses '
                .'(password milik pendaftar, email ikut terverifikasi). Bereskan manual '
                .'lewat /office/users (ganti email/hapus akun) lalu seed ulang.'
            );
        }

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
                // Umpan pemilik 10 Des: urutan tutorial selalu .env dulu baru seed —
                // kalau ADMIN_SEED_EMAIL terlewat, default admin@ akan lahir tanpa
                // alias/mailbox penerimanya → OTP 2FA goda goda di nirwana. Produksi
                // wajib eksplisit, tanpa fallback senap.
                if ($email === 'admin@mercatoria.id') {
                    throw new \RuntimeException(
                        'AdminSeeder: set ADMIN_SEED_EMAIL di .env produksi (alamat penerima OTP admin) '
                        .'— default admin@ dilarang lahir di produksi.'
                    );
                }

                // getenv, bukan env(): env() dinilai larastan berisiko null saat
                // config di-cache — seeder memang dibaca langsung dari variabel
                // lingkungan runtime deploy.
                $password = getenv('ADMIN_SEED_PASSWORD');

                if ($password === false || $password === '') {
                    throw new \RuntimeException(
                        'AdminSeeder: set env ADMIN_SEED_PASSWORD sebelum db:seed di produksi '
                        .'(akun baru di produksi wajib password dari env, default dilarang).'
                    );
                }

                // Umpan pemilik 6 Des: kunci master tak boleh lahir dari password
                // yang bisa ditebak — env di produksi wajib minimal 12 karakter.
                if (strlen($password) < 12) {
                    throw new \RuntimeException(
                        'AdminSeeder: ADMIN_SEED_PASSWORD terlalu pendek (minimal 12 karakter) '
                        .'— ini password super_admin.'
                    );
                }

                $user->password = $password;
            } else {
                $user->password = 'password';
            }
        }

        $user->save();

        // Umpan pemilik 6 Des: akun bootstrap langsung jadi super_admin — kunci
        // master lahir dari deploy (password = ADMIN_SEED_PASSWORD milik pemilik),
        // tanpa step tinker manual lagi. Path akun lama tetap dijaga di atas:
        // existing admin/super_admin dilewati, pen-squat gagal keras.
        $user->forceFill(['role' => User::ROLE_SUPER_ADMIN])->save();
    }
}
