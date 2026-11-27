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
            'alamat' => 'Kantor Mercatoria',
            'kode_pos' => '12120',
        ]);

        // email_verified_at di luar $fillable — set langsung, bukan lewat fill().
        $user->email_verified_at = now();

        // Password default hanya untuk akun baru; kredensial yang sudah ada tidak di-reset.
        if (! $user->exists) {
            $user->password = 'password';
        }

        $user->save();

        // role di luar $fillable — set eksplisit lewat forceFill. Jangan turunkan
        // role super_admin yang sudah ada (hasil promote manual di DB produksi).
        if (! $user->isAdmin()) {
            $user->forceFill(['role' => User::ROLE_ADMIN])->save();
        }
    }
}
