<?php

use App\Models\User;
use Database\Seeders\AdminSeeder;

/**
 * Temuan audit run-1 admin-seeder-default-password-production: jangan pernah
 * menciptakan super admin dengan password 'password' di produksi.
 */
test('AdminSeeder: akun baru di lingkungan non-produksi pakai password default, jadi super_admin, dan idempotent', function () {
    $this->seed(AdminSeeder::class);

    $user = User::where('email', 'admin@mercatoria.id')->firstOrFail();
    expect(Hash::check('password', $user->password))->toBeTrue()
        ->and($user->role)->toBe(User::ROLE_SUPER_ADMIN);

    // Re-seed tidak mereset password yang sudah diganti, juga tidak menurunkan role.
    $user->update(['password' => 'sudah-diubah-123']);
    $user->forceFill(['role' => User::ROLE_ADMIN])->save();
    $this->seed(AdminSeeder::class);

    expect(Hash::check('sudah-diubah-123', $user->fresh()->password))->toBeTrue()
        ->and($user->fresh()->role)->toBe(User::ROLE_ADMIN);
});

test('AdminSeeder: di produksi tanpa ADMIN_SEED_PASSWORD gagal keras, dengan env berhasil', function () {
    $this->app->instance('env', 'production');
    $_ENV['ADMIN_SEED_EMAIL'] = 'info@mercatoria.id';
    putenv('ADMIN_SEED_EMAIL=info@mercatoria.id');

    expect(fn () => (new AdminSeeder)->run())
        ->toThrow(RuntimeException::class, 'ADMIN_SEED_PASSWORD');

    expect(User::where('email', 'info@mercatoria.id')->exists())->toBeFalse();

    // Dengan env terisi → berhasil dan password = nilai env (bukan 'password'),
    // langsung super_admin (kunci master lahir dari deploy).
    $_ENV['ADMIN_SEED_PASSWORD'] = 'rahasia-kuat-2026';
    putenv('ADMIN_SEED_PASSWORD=rahasia-kuat-2026');

    (new AdminSeeder)->run();

    $user = User::where('email', 'info@mercatoria.id')->firstOrFail();
    expect(Hash::check('rahasia-kuat-2026', $user->password))->toBeTrue()
        ->and(Hash::check('password', $user->password))->toBeFalse()
        ->and($user->role)->toBe(User::ROLE_SUPER_ADMIN);

    putenv('ADMIN_SEED_PASSWORD');
    unset($_ENV['ADMIN_SEED_PASSWORD']);
    putenv('ADMIN_SEED_EMAIL');
    unset($_ENV['ADMIN_SEED_EMAIL']);
});

test('AdminSeeder: di produksi ADMIN_SEED_PASSWORD di bawah 12 karakter ditolak', function () {
    $this->app->instance('env', 'production');
    $_ENV['ADMIN_SEED_EMAIL'] = 'info@mercatoria.id';
    putenv('ADMIN_SEED_EMAIL=info@mercatoria.id');

    $_ENV['ADMIN_SEED_PASSWORD'] = 'pendek';
    putenv('ADMIN_SEED_PASSWORD=pendek');

    expect(fn () => (new AdminSeeder)->run())
        ->toThrow(RuntimeException::class, 'terlalu pendek');

    expect(User::where('email', 'admin@mercatoria.id')->exists())->toBeFalse();

    putenv('ADMIN_SEED_PASSWORD');
    unset($_ENV['ADMIN_SEED_PASSWORD']);
    putenv('ADMIN_SEED_EMAIL');
    unset($_ENV['ADMIN_SEED_EMAIL']);
});

test('AdminSeeder: di produksi tanpa ADMIN_SEED_EMAIL gagal keras — default admin@ dilarang lahir (bonus: OTP gak jadi guratan)', function () {
    // Umpan pemilik 10 Des: tutorial selalu .env dulu baru seed; tapi bila env
    // ini lupa diisi, default admin@ akan lahir tanpa alias penerimanya →
    // OTP 2FA tak pernah tiba. Produksi wajib eksplisit.
    $this->app->instance('env', 'production');
    $_ENV['ADMIN_SEED_PASSWORD'] = 'rahasia-kuat-2026';
    putenv('ADMIN_SEED_PASSWORD=rahasia-kuat-2026');

    expect(fn () => (new AdminSeeder)->run())
        ->toThrow(RuntimeException::class, 'ADMIN_SEED_EMAIL');

    expect(User::where('email', 'admin@mercatoria.id')->exists())->toBeFalse();

    putenv('ADMIN_SEED_PASSWORD');
    unset($_ENV['ADMIN_SEED_PASSWORD']);
});

/**
 * Umpan pemilik 6 Des (lubang eskalasi): pen-squat email admin tidak boleh
 * dipromote seeder — password milik pendaftar, email ikut terverifikasi.
 */
test('AdminSeeder: pen-squat email admin (customer) tidak dipromote, gagal keras, profil tak tersentuh', function () {
    $squat = User::create([
        'name' => 'Pen Squat',
        'email' => 'admin@mercatoria.id',
        'password' => 'password-pen-squat',
        'no_hp' => '081200000009',
        'alamat' => 'Jl. Squat',
        'provinsi' => 'A', 'kota' => 'B', 'kecamatan' => 'C', 'kode_pos' => '123',
    ]);
    $squat->forceFill(['role' => User::ROLE_CUSTOMER])->save();

    expect(fn () => (new AdminSeeder)->run())
        ->toThrow(RuntimeException::class, 'eskalasi hak akses');

    $squat = $squat->fresh();
    expect($squat->role)->toBe('customer')
        ->and($squat->name)->toBe('Pen Squat')
        ->and($squat->alamat)->toBe('Jl. Squat')
        ->and($squat->email_verified_at)->toBeNull()
        ->and(Hash::check('password-pen-squat', $squat->password))->toBeTrue();
});

test('AdminSeeder: admin yang sudah ada tidak disentuh sama sekali (profil & role)', function () {
    $this->seed(AdminSeeder::class);

    $admin = User::where('email', 'admin@mercatoria.id')->firstOrFail();
    $admin->forceFill(['role' => User::ROLE_SUPER_ADMIN])->save();
    $admin->update(['name' => 'Nama Pemilik', 'alamat' => 'Alamat Pemilik']);

    (new AdminSeeder)->run();

    $admin = $admin->fresh();
    expect($admin->role)->toBe(User::ROLE_SUPER_ADMIN)
        ->and($admin->name)->toBe('Nama Pemilik')
        ->and($admin->alamat)->toBe('Alamat Pemilik');
});

test('AdminSeeder: ADMIN_SEED_EMAIL mengoverride alamat admin — OTP nanti turun ke mailbox itu', function () {
    // Umpan pemilik 10 Des: admin login pakai info@ supaya OTP 2FA turun ke
    // mailbox nyata yang dipantau, tanpa perlu alias admin@.
    $this->app->instance('env', 'production');
    $_ENV['ADMIN_SEED_EMAIL'] = 'Info@Mercatoria.id';
    putenv('ADMIN_SEED_EMAIL=Info@Mercatoria.id');
    $_ENV['ADMIN_SEED_PASSWORD'] = 'rahasia-kuat-2026';
    putenv('ADMIN_SEED_PASSWORD=rahasia-kuat-2026');

    (new AdminSeeder)->run();

    expect(User::where('email', 'admin@mercatoria.id')->exists())->toBeFalse()
        ->and(User::where('email', 'info@mercatoria.id')->exists())->toBeTrue();

    $user = User::where('email', 'info@mercatoria.id')->firstOrFail();
    expect($user->role)->toBe(User::ROLE_SUPER_ADMIN)
        ->and(Hash::check('rahasia-kuat-2026', $user->password))->toBeTrue();

    putenv('ADMIN_SEED_EMAIL');
    unset($_ENV['ADMIN_SEED_EMAIL']);
    putenv('ADMIN_SEED_PASSWORD');
    unset($_ENV['ADMIN_SEED_PASSWORD']);
});

test('AdminSeeder: pesan squat menyebut email yang dikonfigurasi, bukan admin@ bawaan', function () {
    $this->app->instance('env', 'production');
    $_ENV['ADMIN_SEED_EMAIL'] = 'info@mercatoria.id';
    putenv('ADMIN_SEED_EMAIL=info@mercatoria.id');

    // Akun pen-squat: customer biasa memakai email yang akan dipakai seeder.
    User::factory()->create([
        'email' => 'info@mercatoria.id',
        'role' => User::ROLE_CUSTOMER,
    ]);

    expect(fn () => (new AdminSeeder)->run())
        ->toThrow(RuntimeException::class, 'info@mercatoria.id sudah terdaftar sebagai customer');

    putenv('ADMIN_SEED_EMAIL');
    unset($_ENV['ADMIN_SEED_EMAIL']);
});
