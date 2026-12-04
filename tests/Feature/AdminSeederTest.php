<?php

use App\Models\User;
use Database\Seeders\AdminSeeder;

/**
 * Temuan audit run-1 admin-seeder-default-password-production: jangan pernah
 * menciptakan super admin dengan password 'password' di produksi.
 */
test('AdminSeeder: akun baru di lingkungan non-produksi pakai password default dan idempotent', function () {
    $this->seed(AdminSeeder::class);

    $user = User::where('email', 'admin@mercatoria.id')->firstOrFail();
    expect(Hash::check('password', $user->password))->toBeTrue();

    // Re-seed tidak mereset password yang sudah diganti.
    $user->update(['password' => 'sudah-diubah-123']);
    $this->seed(AdminSeeder::class);

    expect(Hash::check('sudah-diubah-123', $user->fresh()->password))->toBeTrue();
});

test('AdminSeeder: di produksi tanpa ADMIN_SEED_PASSWORD gagal keras, dengan env berhasil', function () {
    $this->app->instance('env', 'production');

    expect(fn () => (new AdminSeeder)->run())
        ->toThrow(RuntimeException::class, 'ADMIN_SEED_PASSWORD');

    expect(User::where('email', 'admin@mercatoria.id')->exists())->toBeFalse();

    // Dengan env terisi → berhasil dan password = nilai env (bukan 'password').
    $_ENV['ADMIN_SEED_PASSWORD'] = 'rahasia-kuat-2026';
    putenv('ADMIN_SEED_PASSWORD=rahasia-kuat-2026');

    (new AdminSeeder)->run();

    $user = User::where('email', 'admin@mercatoria.id')->firstOrFail();
    expect(Hash::check('rahasia-kuat-2026', $user->password))->toBeTrue()
        ->and(Hash::check('password', $user->password))->toBeFalse();

    putenv('ADMIN_SEED_PASSWORD');
    unset($_ENV['ADMIN_SEED_PASSWORD']);
});
