<?php

use App\Models\Customer;
use App\Models\User;

/**
 * PRD 48.5 — gerbang profil akun arsip (is_migrated).
 *
 * Temuan audit yang ditutup di sini:
 *  1. needsProfileUpdate() mengabaikan tgl_lahir → akun inject bisa menjelajah
 *     tanpa tanggal lahir dan gerbangnya terasa mati.
 *  2. Gerbang hanya menempel di grup keranjang/katalog; dashboard & halaman
 *     profil lain bebas diakses.
 *  3. Redirect gerbang tanpa alasan, dan /profile/edit tidak menyebut apa yang
 *     kurang + tidak menyediakan input tanggal lahir.
 */

function gateUser(array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'is_migrated' => true,
        'email_verified_at' => now(),
        'no_hp' => null,
        'provinsi' => null,
        'kota' => null,
        'kecamatan' => null,
        'alamat' => null,
        'kode_pos' => null,
        'tgl_lahir' => null,
    ], $overrides));
}

function gateComplete(User $user, array $overrides = []): User
{
    $user->update(array_merge([
        'no_hp' => '081234567890',
        'provinsi' => 'DKI Jakarta',
        'kota' => 'Jakarta Selatan',
        'kecamatan' => 'Kebayoran Baru',
        'alamat' => 'Jl. Lengkap Semua No. 21',
        'kode_pos' => '12110',
        'tgl_lahir' => '1996-02-14',
    ], $overrides));

    return $user->fresh();
}

test('profileGaps memeriksa SEMUA syarat termasuk tanggal lahir', function () {
    $gaps = gateUser()->profileGaps();

    expect(array_keys($gaps))->toEqual(['no_hp', 'provinsi', 'alamat', 'kode_pos', 'tgl_lahir'])
        ->and(gateComplete(gateUser())->profileGaps())->toBe([]);
});

test('alamat warisan arsip yang bukan alamat sungguhan tetap dianggap kurang', function () {
    // Import membiarkan alamat kosong / "n/a" / sekadar nama kota.
    foreach ([null, 'n/a', 'Bekasi', '   '] as $alamat) {
        $user = gateComplete(gateUser(), ['alamat' => $alamat]);

        expect($user->profileGaps())->toHaveKey('alamat');
    }
});

test('needsProfileUpdate hanya berlaku untuk akun arsip (is_migrated)', function () {
    // Data bolong tapi bukan akun arsip → bukan urusan gerbang ini.
    $biasa = User::factory()->create([
        'email_verified_at' => now(),
        'no_hp' => null,
        'alamat' => null,
        'tgl_lahir' => null,
    ]);

    expect($biasa->profileGaps())->not->toBe([])
        ->and($biasa->needsProfileUpdate())->toBeFalse();
});

test('gerbang menahan di SEMUA area login, bukan cuma katalog', function () {
    $user = gateUser();

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('profile.edit'));
    $this->actingAs($user)->get(route('cart.index'))->assertRedirect(route('profile.edit'));
    $this->actingAs($user)->get(route('orders.index'))->assertRedirect(route('profile.edit'));
    $this->actingAs($user)->get(route('profile.notifications'))->assertRedirect(route('profile.edit'));

    // Jalur keluar gerbang tetap terbuka.
    $this->actingAs($user)->get(route('profile.edit'))->assertOk();
    $this->actingAs($user)->get(route('profile.complete'))->assertOk();
});

test('profile lengkap melepas gerbang di semua halaman', function () {
    $user = gateComplete(gateUser());

    $this->actingAs($user)->get(route('dashboard'))->assertOk();
    $this->actingAs($user)->get(route('profile.notifications'))->assertOk();
    $this->actingAs($user)->get('/semua-produk')->assertOk();
});

test('request JSON yang ditahan gerbang dibalas 409 + daftar kekurangan', function () {
    $user = gateUser();

    $this->actingAs($user)
        ->getJson(route('profile.notifications.unread-count'))
        ->assertStatus(409)
        ->assertJsonPath('profile_required', true)
        ->assertJsonPath('profile_url', route('profile.edit'))
        ->assertJsonStructure(['gaps' => ['no_hp', 'alamat', 'tgl_lahir']]);
});

test('halaman profil menyebut alasan + field yang kurang ditandai', function () {
    $user = gateUser();

    $this->actingAs($user)->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('diimpor dari sistem lama', false)
        ->assertSee('Nomor HP belum diisi', false)
        ->assertSee('Tanggal lahir belum diisi', false)
        ->assertSee('is-gap', false);
});

test('login akun arsip yang profilnya belum lengkap langsung ke halaman profil', function () {
    $user = gateUser(['password' => 'password123']);

    $this->post('/login', ['email' => $user->email, 'password' => 'password123'])
        ->assertRedirect(route('profile.edit'));

    $this->assertAuthenticatedAs($user);
});

test('login user biasa tetap ke dashboard', function () {
    $user = User::factory()->create(['password' => 'password123', 'email_verified_at' => now()]);

    $this->post('/login', ['email' => $user->email, 'password' => 'password123'])
        ->assertRedirect('/dashboard');
});

test('akun Sócio juga ditahan gerbang walau tanggal lahir tidak diisi saat daftar', function () {
    $user = gateUser();
    Customer::create(['user_id' => $user->id, 'current_state' => 'customer', 'reseller_status' => 'aktif']);

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('profile.edit'));
});
