<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
 * PRD 48.5: gerbang profil akun arsip — akun hasil inject (is_migrated) wajib
 * memperbarui datanya di halaman profil sebelum bisa muter-muter di web.
 */

function injectedUser(array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'is_migrated' => true,
        'no_hp' => null,
        'alamat' => null,
        'kecamatan' => null,
        'email_verified_at' => now(),
    ], $overrides));
}

test('akun inject dengan profil belum lengkap ditahan di halaman profil saat jelajah katalog', function () {
    $user = injectedUser();

    $response = $this->actingAs($user)->get('/semua-produk');

    $response->assertRedirect(route('profile.edit'));

    $this->followingRedirects()->actingAs($user)->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('diimpor dari sistem lama', false);
});

test('akun inject tetap bisa membuka & mengirim form profil sendiri (jalur keluar gerbang)', function () {
    $user = injectedUser();

    $this->actingAs($user)->get(route('profile.edit'))->assertOk();

    // POST profil lengkap dengan rantai region valid (dibikin di DB test) —
    // setelah sukses, gerbang harus melepas (bukan menahan di profile.edit lagi).
    $provId = DB::table('indonesia_regions')->insertGetId(['type' => 'provinsi', 'name' => 'Aceh (NAD)']);
    $kotaId = DB::table('indonesia_regions')->insertGetId(['type' => 'kota', 'parent_id' => $provId, 'name' => 'Kabupaten Aceh Selatan']);
    $kecId = DB::table('indonesia_regions')->insertGetId(['type' => 'kecamatan', 'parent_id' => $kotaId, 'name' => 'Bakongan']);

    $response = $this->actingAs($user)->put(route('profile.update'), [
        'name' => $user->name,
        'email' => $user->email,
        'no_hp' => '081234567890',
        'provinsi' => 'Aceh (NAD)',
        'provinsi_id' => $provId,
        'kota' => 'Kabupaten Aceh Selatan',
        'kota_id' => $kotaId,
        'kecamatan' => 'Bakongan',
        'kecamatan_id' => $kecId,
        'alamat' => 'Jl. Gerbang Profil No. 10',
        'kode_pos' => '12110',
    ]);

    $response->assertSessionDoesntHaveErrors();
    // Pesan sukses controller — BUKAN pesan gerbang ('diimpor dari sistem lama').
    $response->assertSessionHas('status', 'Profil diperbarui.');
});

test('setelah data profil terisi, akun inject bebas menjelajah', function () {
    $user = injectedUser();

    $user->update([
        'no_hp' => '081234567890',
        'provinsi' => 'DKI Jakarta',
        'kota' => 'Jakarta Selatan',
        'kecamatan' => 'Kebayoran Baru',
        'alamat' => 'Jl. Bebas Jelajah No. 5',
        'kode_pos' => '12110',
    ]);

    $this->actingAs($user->fresh())->get('/semua-produk')->assertOk();
});

test('akun biasa (bukan inject) tidak diganggu gerbang walau profilnya polos', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);

    expect($user->isMigrated())->toBeFalse();

    $this->actingAs($user)->get('/semua-produk')->assertOk();
});

test('admin akun inject tidak tertahan gerbang (panel office tetap normal)', function () {
    $admin = injectedUser(['role' => User::ROLE_ADMIN]);

    expect($admin->isMigrated())->toBeTrue()
        ->and($admin->needsProfileUpdate())->toBeTrue();

    $this->actingAs($admin)->get('/semua-produk')->assertOk();
});

test('daftar rute yang dibolehkan gerbang benar-benar terdaftar di aplikasi', function () {
    foreach (['profile.edit', 'profile.update', 'profile.password', 'logout'] as $name) {
        expect(Route::has($name))->toBeTrue();
    }
});
