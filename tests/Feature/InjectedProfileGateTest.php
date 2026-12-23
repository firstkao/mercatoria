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
        'tgl_lahir' => null,
        'email_verified_at' => now(),
    ], $overrides));
}

test('akun inject dengan profil belum lengkap ditahan di halaman profil saat jelajah katalog', function () {
    $user = injectedUser();

    $response = $this->actingAs($user)->get('/semua-produk');

    $response->assertRedirect(route('profile.edit'));

    // Halaman profil menyebut alasan + daftar kekurangannya (bukan redirect bisu).
    $this->followingRedirects()->actingAs($user)->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('diimpor dari sistem lama', false)
        ->assertSee('Tanggal lahir belum diisi', false)
        ->assertSee('Nomor HP belum diisi', false);
});

test('gerbang menjaga area jualan; dashboard & notifikasi tetap terbuka', function () {
    $user = injectedUser();

    $this->actingAs($user)->get('/semua-produk')->assertRedirect(route('profile.edit'));
    $this->actingAs($user)->get(route('cart.index'))->assertRedirect(route('profile.edit'));

    // Keputusan pemilik 24 Des 2026: gerbang dibatasi ke area katalog & produk.
    $this->actingAs($user)->get(route('dashboard'))->assertOk();
    $this->actingAs($user)->get(route('profile.notifications'))->assertOk();
});

test('tanggal lahir termasuk syarat gerbang (dulu hanya gerbang checkout)', function () {
    $user = injectedUser([
        'no_hp' => '081234567890',
        'provinsi' => 'DKI Jakarta',
        'kota' => 'Jakarta Selatan',
        'kecamatan' => 'Kebayoran Baru',
        'alamat' => 'Jl. Tanpa Ultah No. 77',
        'kode_pos' => '12110',
    ]);

    expect($user->needsProfileUpdate())->toBeTrue()
        ->and($user->profileGaps())->toHaveKey('tgl_lahir');

    $this->actingAs($user)->get('/semua-produk')->assertRedirect(route('profile.edit'));

    // Begitu tanggal lahir diisi (jalur /profile/complete), gerbang melepas.
    $user->update(['tgl_lahir' => '1998-05-04']);

    expect($user->fresh()->needsProfileUpdate())->toBeFalse();
    $this->actingAs($user->fresh())->get('/semua-produk')->assertOk();
});

test('AJAX yang ditahan gerbang dapat 409 JSON berisi daftar kekurangan, bukan HTML', function () {
    $user = injectedUser();

    $this->actingAs($user)
        ->getJson('/semua-produk')
        ->assertStatus(409)
        ->assertJsonPath('profile_required', true)
        ->assertJsonStructure(['gaps', 'profile_url']);
});

test('akun inject tetap bisa membuka & mengirim form profil sendiri (jalur keluar gerbang)', function () {
    $user = injectedUser();

    $this->actingAs($user)->get(route('profile.edit'))->assertOk();

    // POST profil lengkap dengan rantai region valid (dibikin di DB test) —
    // setelah sukses, gerbang harus melepas (bukan menahan di profile.edit lagi).
    $provId = DB::table('indonesia_regions')->insertGetId(['type' => 'provinsi', 'name' => 'Aceh (NAD)']);
    $kotaId = DB::table('indonesia_regions')->insertGetId(['type' => 'kota', 'parent_id' => $provId, 'name' => 'Kabupaten Aceh Selatan']);
    $kecId = DB::table('indonesia_regions')->insertGetId(['type' => 'kecamatan', 'parent_id' => $kotaId, 'name' => 'Bakongan']);

    $payload = [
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
    ];

    // Tanpa tanggal lahir: profil belum lengkap → ditolak dengan pesan (tgl_lahir
    // wajib untuk melengkapi profil dan terkunci permanen setelah disimpan).
    $response = $this->actingAs($user)->put(route('profile.update'), $payload);
    $response->assertSessionHasErrors(['tgl_lahir']);

    // Sekali lagi + tanggal lahir → lengkap, langsung dilepas ke dashboard.
    $response = $this->actingAs($user)->put(route('profile.update'), $payload + ['tgl_lahir' => '1998-05-04']);
    $response->assertSessionDoesntHaveErrors();
    $response->assertSessionHas('status', 'Profil diperbarui. Selamat berbelanja!');

    expect($user->fresh()->needsProfileUpdate())->toBeFalse()
        ->and($user->fresh()->tgl_lahir->toDateString())->toBe('1998-05-04');
});

test('tanggal lahir yang sudah tersimpan tidak bisa ditimpa lewat form profil', function () {
    $user = injectedUser(['tgl_lahir' => '1990-01-01']);

    $provId = DB::table('indonesia_regions')->insertGetId(['type' => 'provinsi', 'name' => 'Bali']);
    $kotaId = DB::table('indonesia_regions')->insertGetId(['type' => 'kota', 'parent_id' => $provId, 'name' => 'Kota Denpasar']);
    $kecId = DB::table('indonesia_regions')->insertGetId(['type' => 'kecamatan', 'parent_id' => $kotaId, 'name' => 'Denpasar Barat']);

    $this->actingAs($user)->put(route('profile.update'), [
        'name' => $user->name,
        'email' => $user->email,
        'no_hp' => '081234567890',
        'provinsi' => 'Bali', 'provinsi_id' => $provId,
        'kota' => 'Kota Denpasar', 'kota_id' => $kotaId,
        'kecamatan' => 'Denpasar Barat', 'kecamatan_id' => $kecId,
        'alamat' => 'Jl. Sekali Set No. 21',
        'kode_pos' => '80111',
        'tgl_lahir' => '2001-12-12',
    ])->assertSessionHasErrors('tgl_lahir');

    expect($user->fresh()->tgl_lahir->toDateString())->toBe('1990-01-01');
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
        'tgl_lahir' => '1995-03-09',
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

    // Admin gak ikut gerbang: kelengkapan profil bukan urusannya.
    expect($admin->isMigrated())->toBeTrue()
        ->and($admin->profileGaps())->toBe([])
        ->and($admin->needsProfileUpdate())->toBeFalse();

    $this->actingAs($admin)->get('/semua-produk')->assertOk();
});

test('daftar rute yang dibolehkan gerbang benar-benar terdaftar di aplikasi', function () {
    foreach ([
        'profile.edit', 'profile.update', 'profile.password', 'profile.complete',
        'profile.complete.store', 'verification.notice', 'verification.resend', 'logout',
    ] as $name) {
        expect(Route::has($name))->toBeTrue();
    }
});
