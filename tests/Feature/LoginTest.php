<?php

use App\Models\Spammer;
use App\Models\User;
use Illuminate\Support\Facades\Password;

function loginPayload(array $overrides = []): array
{
    return array_merge([
        'email' => 'budi@example.com',
        'password' => 'password123',
    ], $overrides);
}

test('guest dapat melihat halaman login', function () {
    $this->get('/login')->assertOk();
});

test('user dapat login dengan kredensial valid', function () {
    $user = User::factory()->create([
        'email' => 'budi@example.com',
        'password' => 'password123',
        'last_login' => null,
    ]);

    $this->post('/login', loginPayload())
        ->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->last_login)->not->toBeNull();
});

test('login customer non-2FA meregenerasi session id', function () {
    $user = User::factory()->create([
        'email' => 'budi@example.com',
        'password' => 'password123',
    ]);

    $this->withSession(['probe' => 'x']);
    $before = session()->getId();

    $this->post('/login', loginPayload())
        ->assertRedirect('/dashboard');

    // Cegah session fixation: ID sesi pra-login tidak boleh dipakai lanjut.
    expect(session()->getId())->not->toBe($before);
    $this->assertAuthenticatedAs($user);
});

test('password salah tidak bisa login', function () {
    User::factory()->create([
        'email' => 'budi@example.com',
        'password' => 'password123',
    ]);

    $this->post('/login', loginPayload(['password' => 'salah']))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('email tidak terdaftar tidak bisa login', function () {
    $this->post('/login', loginPayload(['email' => 'tidakada@example.com']))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('checkbox ingat saya menyimpan remember token', function () {
    $user = User::factory()->create([
        'email' => 'budi@example.com',
        'password' => 'password123',
        'remember_token' => null,
    ]);

    $this->post('/login', loginPayload(['remember' => '1']))
        ->assertRedirect('/dashboard');

    expect($user->fresh()->remember_token)->not->toBeNull();
});

test('5 gagal dari IP berbeda tidak mengunci akun untuk pemiliknya', function () {
    $user = User::factory()->create([
        'email' => 'budi@example.com',
        'password' => 'password123',
    ]);

    foreach (range(1, 5) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => "203.0.113.{$i}"])
            ->post('/login', loginPayload([
                'email' => 'budi@example.com',
                'password' => "salah-{$i}",
            ]))->assertSessionHasErrors('email');
    }

    // Korban dari IP lain harus tetap bisa login (anti lockout DoS).
    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])
        ->post('/login', loginPayload([
            'email' => 'budi@example.com',
            'password' => 'password123',
        ]))->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
});

test('5 gagal dari satu IP mengunci pasangan IP itu saja', function () {
    User::factory()->create([
        'email' => 'budi@example.com',
        'password' => 'password123',
    ]);

    foreach (range(1, 5) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.20'])
            ->post('/login', loginPayload(['password' => "salah-{$i}"]))
            ->assertSessionHasErrors('email');
    }

    // Lewati throttle 5/menit agar yang diuji lockout, bukan 429.
    $this->travel(61)->seconds();

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.20'])
        ->post('/login', loginPayload())
        ->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toContain('terkunci');
    $this->assertGuest();

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.21'])
        ->post('/login', loginPayload())
        ->assertRedirect('/dashboard');
});

test('20 gagal dari 20 IP berbeda mengunci akun secara global', function () {
    User::factory()->create([
        'email' => 'budi@example.com',
        'password' => 'password123',
    ]);

    foreach (range(1, 20) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => "198.51.100.{$i}"])
            ->post('/login', loginPayload(['password' => "salah-{$i}"]))
            ->assertSessionHasErrors('email');
    }

    $this->travel(61)->seconds();

    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.55'])
        ->post('/login', loginPayload())
        ->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toContain('terkunci');
    $this->assertGuest();
});

test('login sukses menghapus hitungan gagal kedua key', function () {
    User::factory()->create([
        'email' => 'budi@example.com',
        'password' => 'password123',
    ]);

    foreach (range(1, 4) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.30'])
            ->post('/login', loginPayload(['password' => "salah-{$i}"]))
            ->assertSessionHasErrors('email');
    }

    $this->travel(61)->seconds();

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.30'])
        ->post('/login', loginPayload())
        ->assertRedirect('/dashboard');

    $this->post('/logout');

    foreach (range(1, 4) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.30'])
            ->post('/login', loginPayload(['password' => "salah-lagi-{$i}"]))
            ->assertSessionHasErrors('email');
    }

    expect(session('errors')->first('email'))->not->toContain('terkunci');

    // Kalau counter tidak dibersihkan, 4 + 4 = 8 sudah melewati batas per-IP.
    $this->travel(61)->seconds();

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.30'])
        ->post('/login', loginPayload())
        ->assertRedirect('/dashboard');
});

test('reset password membuka lockout akun', function () {
    $user = User::factory()->create([
        'email' => 'budi@example.com',
        'password' => 'password123',
    ]);

    foreach (range(1, 20) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => "198.51.100.{$i}"])
            ->post('/login', loginPayload(['password' => "salah-{$i}"]))
            ->assertSessionHasErrors('email');
    }

    $this->travel(61)->seconds();

    $token = Password::broker()->createToken($user);

    $this->post('/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'PasswordBaru123',
        'password_confirmation' => 'PasswordBaru123',
    ])->assertRedirect('/login');

    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.77'])
        ->post('/login', loginPayload(['password' => 'PasswordBaru123']))
        ->assertRedirect('/dashboard');
});

test('lockout satu email tidak memengaruhi email lain dari IP yang sama', function () {
    User::factory()->create([
        'email' => 'budi@example.com',
        'password' => 'password123',
    ]);
    User::factory()->create([
        'email' => 'siti@example.com',
        'password' => 'password123',
    ]);

    foreach (range(1, 5) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.40'])
            ->post('/login', loginPayload(['password' => "salah-{$i}"]))
            ->assertSessionHasErrors('email');
    }

    $this->travel(61)->seconds();

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.40'])
        ->post('/login', loginPayload(['email' => 'siti@example.com']))
        ->assertRedirect('/dashboard');
});

test('login dibatasi 5 kali per menit', function () {
    $user = User::factory()->create([
        'email' => 'budi@example.com',
        'password' => 'password123',
    ]);

    foreach (range(1, 5) as $i) {
        $this->post('/login', loginPayload([
            'email' => "lain{$i}@example.com",
            'password' => 'password123',
        ]))->assertSessionHasErrors('email');
    }

    $this->post('/login', loginPayload([
        'email' => 'budi@example.com',
        'password' => 'password123',
    ]))->assertStatus(429);
});

test('email di daftar spammer tidak bisa login', function () {
    Spammer::factory()->create([
        'email' => 'spammer@example.com',
        'status' => 'blocked',
    ]);

    $user = User::factory()->create([
        'email' => 'spammer@example.com',
        'password' => 'password123',
    ]);

    $this->post('/login', loginPayload([
        'email' => 'spammer@example.com',
        'password' => 'password123',
    ]))->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('honeypot terisi ditolak secara diam-diam', function () {
    User::factory()->create([
        'email' => 'budi@example.com',
        'password' => 'password123',
    ]);

    $this->from('/login')->post('/login', loginPayload([
        'phone2' => '081234567890',
    ]))->assertRedirect('/login');

    $this->assertGuest();
});

test('?redirect= mengembalikan tamu ke halaman asal setelah login', function () {
    $user = User::factory()->create([
        'email' => 'budi@example.com',
        'password' => 'password123',
    ]);

    // Tab bar mobile mengirim tamu ke /login?redirect=<path> (lihat _mobile-bottom-nav).
    $this->get('/login?redirect=%2Fcara-belanja')->assertOk();

    $this->post('/login', loginPayload())->assertRedirect('/cara-belanja');

    $this->assertAuthenticatedAs($user);
});

test('?redirect= menolak URL eksternal (open redirect)', function () {
    User::factory()->create([
        'email' => 'budi@example.com',
        'password' => 'password123',
    ]);

    $this->get('/login?redirect=https%3A%2F%2Fevil.example.com')->assertOk();
    $this->get('/login?redirect=%2F%2Fevil.example.com')->assertOk();

    // Tanpa target valid, intended() jatuh ke dashboard seperti sebelumnya.
    $this->post('/login', loginPayload())->assertRedirect('/dashboard');
});

test('?redirect= abai terhadap fragment', function () {
    User::factory()->create([
        'email' => 'budi@example.com',
        'password' => 'password123',
    ]);

    $this->get('/login?redirect=%2Fkeranjang%23ringkasan')->assertOk();

    $this->post('/login', loginPayload())->assertRedirect('/keranjang');
});
