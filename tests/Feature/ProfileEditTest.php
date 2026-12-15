<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('user dapat melihat dan mengubah profil', function () {
    $user = User::factory()->create(['name' => 'Nama Lama', 'kota' => 'Bandung']);

    $this->actingAs($user)->get('/profile/edit')
        ->assertOk()
        ->assertSee('Nama Lama');

    $this->actingAs($user)->put('/profile/edit', [
        'name' => 'Nama Baru',
        'email' => $user->email,
        'no_hp' => '081234567890',
        'provinsi' => 'DKI Jakarta',
        'kota' => 'Jakarta Selatan',
        'kecamatan' => 'Kebayoran Baru',
        'alamat' => 'Jalan Baru No. 1, RT 02/RW 05',
        'kode_pos' => '12120',
    ])->assertRedirect('/profile/edit');

    $user->refresh();
    expect($user->name)->toBe('Nama Baru')
        ->and($user->kota)->toBe('Jakarta Selatan')
        ->and($user->no_hp)->toBe('6281234567890');
});

test('tanggal lahir dan kode undangan terkunci', function () {
    $user = User::factory()->create(['tgl_lahir' => '1998-08-15']);

    // tgl_lahir terkunci permanen: mengirimnya lagi ditolak validasi (bukan
    // diam-diam diabaikan), dan nilainya tidak berubah.
    $this->actingAs($user)->put('/profile/edit', [
        'name' => 'Tetap',
        'email' => $user->email,
        'tgl_lahir' => '2000-01-01',
        'no_hp' => $user->no_hp,
        'provinsi' => 'Bali',
        'kota' => 'Denpasar',
        'kecamatan' => 'Denpasar',
        'alamat' => 'Jalan Melati No. 5, Denpasar',
        'kode_pos' => '80000',
    ])->assertSessionHasErrors('tgl_lahir');

    expect($user->fresh()->tgl_lahir->toDateString())->toBe('1998-08-15');
});

test('user dapat mengganti password', function () {
    $user = User::factory()->create(['password' => 'password123']);

    $this->actingAs($user)->post('/profile/password', [
        'current_password' => 'password123',
        'password' => 'password-baru-1',
        'password_confirmation' => 'password-baru-1',
    ])->assertRedirect('/profile/edit');

    $this->post('/logout');

    $this->post('/login', ['email' => $user->email, 'password' => 'password-baru-1'])
        ->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
});

test('ganti password menolak password baru yang sama dengan lama', function () {
    $user = User::factory()->create(['password' => 'password123']);

    $this->actingAs($user)->post('/profile/password', [
        'current_password' => 'password123',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertSessionHasErrors('password');

    // Password tetap yang lama.
    expect(Hash::check('password123', $user->fresh()->password))->toBeTrue();
});

test('ganti password menolak password lama salah', function () {
    $user = User::factory()->create(['password' => 'password123']);

    $this->actingAs($user)->post('/profile/password', [
        'current_password' => 'salah',
        'password' => 'password-baru-1',
        'password_confirmation' => 'password-baru-1',
    ])->assertSessionHasErrors('current_password');
});

test('ganti password memutakhirkan hash sesi perangkat ini (perangkat lain mati via auth.session)', function () {
    $user = User::factory()->create(['password' => 'password123']);

    $this->actingAs($user)->post('/profile/password', [
        'current_password' => 'password123',
        'password' => 'password-baru-1',
        'password_confirmation' => 'password-baru-1',
    ])->assertRedirect('/profile/edit');

    // logoutOtherDevices meng-rehash password user; middleware auth.session membandingkan
    // hash di sesi dengan password terkini. Sesi lain yang masih menyimpan hash lama
    // dibuang. Nilai sesi yang diharapkan adalah format HMAC milik guard.
    $hash = session('password_hash_web');

    expect($hash)->not->toBeNull()
        ->and($hash)->toBe(auth()->guard('web')->hashPasswordForCookie($user->fresh()->getAuthPassword()));
});

test('form lengkapi profil untuk tgl lahir kosong', function () {
    $user = User::factory()->create(['tgl_lahir' => '2000-01-01']);
    $user->forceFill(['tgl_lahir' => null])->save();

    $this->actingAs($user)->get('/profile/complete')->assertOk();

    $this->actingAs($user)->post('/profile/complete', [
        'tgl_lahir' => '1995-05-05',
    ])->assertRedirect('/dashboard');

    expect($user->fresh()->tgl_lahir->toDateString())->toBe('1995-05-05');
});

test('tanggal lahir bisa dilengkapi langsung dari /profile/edit (tanpa pindah halaman)', function () {
    $user = User::factory()->create(['tgl_lahir' => null]);

    // Halaman edit menandai field yang kurang + menyediakan input tanggal lahir.
    $this->actingAs($user)->get('/profile/edit')
        ->assertOk()
        ->assertSee('Tanggal lahir belum diisi', false)
        ->assertSee('name="tgl_lahir"', false);

    $this->actingAs($user)->put('/profile/edit', [
        'name' => $user->name,
        'email' => $user->email,
        'no_hp' => $user->no_hp ?: '081234567890',
        'provinsi' => 'DKI Jakarta',
        'kota' => 'Jakarta Selatan',
        'kecamatan' => 'Kebayoran Baru',
        'alamat' => 'Jl. Lengkapi Sekaligus No. 9',
        'kode_pos' => '12120',
        'tgl_lahir' => '1997-07-07',
    ])->assertSessionHasNoErrors();

    expect($user->fresh()->tgl_lahir->toDateString())->toBe('1997-07-07');
});

test('alamat profil minimal 15 karakter', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put('/profile/edit', [
        'name' => $user->name,
        'email' => $user->email,
        'no_hp' => $user->no_hp,
        'provinsi' => 'DKI Jakarta',
        'kota' => 'Jakarta Selatan',
        'kecamatan' => 'Kebayoran Baru',
        'alamat' => 'Kantor A',
        'kode_pos' => '12120',
    ])->assertSessionHasErrors('alamat');

    $this->actingAs($user)->put('/profile/edit', [
        'name' => $user->name,
        'email' => $user->email,
        'no_hp' => $user->no_hp,
        'provinsi' => 'DKI Jakarta',
        'kota' => 'Jakarta Selatan',
        'kecamatan' => 'Kebayoran Baru',
        'alamat' => 'Jl. Kebayoran Baru No. 12, RT 03/RW 04',
        'kode_pos' => '12120',
    ])->assertSessionHasNoErrors();
});
