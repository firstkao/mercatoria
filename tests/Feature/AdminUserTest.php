<?php

use App\Models\AdminLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('admin membuat user baru', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/office/users', [
        'name' => 'User Inject',
        'email' => 'inject@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'customer',
        'tgl_lahir' => '1995-05-05',
        'no_hp' => '089999999999',
        'provinsi' => 'Bali',
        'kota' => 'Denpasar',
        'kecamatan' => 'Denpasar Barat',
        'alamat' => 'Jalan Inject 1',
        'kode_pos' => '80111',
    ])->assertRedirect();

    $user = User::where('email', 'inject@example.com')->firstOrFail();
    expect($user->role)->toBe('customer')
        ->and($user->is_migrated)->toBeTrue();
});

test('admin mengubah data user', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create(['role' => 'customer']);

    $this->actingAs($admin)->put("/office/users/{$user->id}", [
        'name' => 'Nama Diubah Admin',
        'email' => $user->email,
        'role' => 'customer',
    ])->assertRedirect();

    expect($user->fresh()->name)->toBe('Nama Diubah Admin');
});

test('perubahan user oleh admin tercatat', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $this->actingAs($admin)->put("/office/users/{$user->id}", [
        'name' => 'Tercatat',
        'email' => $user->email,
        'role' => 'customer',
    ]);

    expect(AdminLog::where('model', 'User')->where('model_id', $user->id)->exists())->toBeTrue();
});

test('admin bisa konfigurasi alamat & reset password saat sunting user (keputusan desain)', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create([
        'role' => 'customer',
        'tgl_lahir' => '1995-05-10',
        'no_hp' => '6281234567890',
        'provinsi' => 'Jawa Barat',
        'kota' => 'Bandung',
        'kecamatan' => 'Coblong',
        'alamat' => 'Jl. Lama No. 1',
        'kode_pos' => '40131',
    ]);

    $this->actingAs($admin)->put("/office/users/{$user->id}", [
        'name' => $user->name,
        'email' => $user->email,
        'role' => 'customer',
        'tgl_lahir' => '1996-02-20',
        'no_hp' => '081299999999',
        'provinsi' => 'DKI Jakarta',
        'kota' => 'Jakarta Selatan',
        'kecamatan' => 'Kebayoran Baru',
        'alamat' => 'Jl. Baru No. 2',
        'kode_pos' => '12110',
        'password' => 'passwordBaru123',
    ])->assertRedirect();

    $fresh = $user->fresh();

    expect($fresh->provinsi)->toBe('DKI Jakarta')
        ->and($fresh->alamat)->toBe('Jl. Baru No. 2')
        ->and($fresh->kode_pos)->toBe('12110')
        ->and($fresh->no_hp)->toBe('6281299999999')
        ->and($fresh->tgl_lahir->format('Y-m-d'))->toBe('1996-02-20')
        ->and(Hash::check('passwordBaru123', $fresh->password))->toBeTrue()
        ->and(AdminLog::where('model', 'User')->where('model_id', $user->id)->where('action', 'update')->exists())->toBeTrue();
});

test('form edit user menampilkan tombol kirim link reset, bukan kolom password', function () {
    // Keputusan desain (ala WooCommerce): reset password = tombol kirim email,
    // bukan kolom isian — admin tidak menetapkan password user.
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $html = $this->actingAs($admin)->get("/office/users/{$user->id}/edit")->assertOk()->getContent();

    expect(str_contains($html, 'user-reset-password-form'))->toBeTrue()
        ->and(str_contains($html, 'Kirim Link Reset ke Email'))->toBeTrue()
        ->and(str_contains($html, '/force-reset-password'))->toBeTrue()
        ->and(str_contains($html, '<input type="password" name="password"'))->toBeFalse();
});

test('form tambah user tetap memakai kolom password (akun baru belum punya email aktif)', function () {
    $admin = User::factory()->admin()->create();

    $html = $this->actingAs($admin)->get('/office/users/create')->assertOk()->getContent();

    expect(str_contains($html, '<input type="password" name="password"'))->toBeTrue()
        ->and(str_contains($html, 'user-reset-password-form'))->toBeFalse();
});
