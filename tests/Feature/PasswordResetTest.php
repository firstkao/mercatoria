<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

test('guest dapat melihat form lupa password', function () {
    $this->get('/forgot-password')->assertOk();
});

test('email terdaftar menerima link reset password', function () {
    Notification::fake();

    $user = User::factory()->create(['email' => 'budi@example.com']);

    $this->from('/forgot-password')
        ->post('/forgot-password', ['email' => 'budi@example.com'])
        ->assertRedirect('/forgot-password')
        ->assertSessionHas('status');

    Notification::assertSentTo($user, ResetPassword::class);
});

test('email tidak terdaftar tetap mendapat respons sukses', function () {
    Notification::fake();

    $this->from('/forgot-password')
        ->post('/forgot-password', ['email' => 'tidakada@example.com'])
        ->assertRedirect('/forgot-password')
        ->assertSessionHas('status');

    Notification::assertNothingSent();
});

test('user dapat mengatur ulang password dengan token valid', function () {
    $user = User::factory()->create(['email' => 'budi@example.com']);
    $token = Password::broker()->createToken($user);

    $this->post('/reset-password', [
        'token' => $token,
        'email' => 'budi@example.com',
        'password' => 'passwordbaru1',
        'password_confirmation' => 'passwordbaru1',
    ])->assertRedirect('/login');

    $this->assertGuest();

    $this->post('/login', [
        'email' => 'budi@example.com',
        'password' => 'passwordbaru1',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
});

test('token reset password tidak valid ditolak', function () {
    $user = User::factory()->create(['email' => 'budi@example.com']);

    $this->post('/reset-password', [
        'token' => 'token-salah',
        'email' => 'budi@example.com',
        'password' => 'passwordbaru1',
        'password_confirmation' => 'passwordbaru1',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('reset password menolak password yang sama dengan password lama', function () {
    $user = User::factory()->create(['email' => 'budi@example.com', 'password' => 'password123']);
    $token = Password::broker()->createToken($user);

    $this->post('/reset-password', [
        'token' => $token,
        'email' => 'budi@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertSessionHasErrors('password');

    expect(Hash::check('password123', $user->fresh()->password))->toBeTrue();
});

test('reset password memutus session di device lain', function () {
    $user = User::factory()->create(['email' => 'budi@example.com', 'password' => 'password123']);

    // Device lain sudah login: AuthenticateSession menyimpan hash password lama di session-nya.
    $this->actingAs($user)->get('/dashboard')->assertOk();
    $staleHash = session('password_hash_web');
    expect($staleHash)->not->toBeNull();

    // Device ini melakukan reset password.
    $this->post('/logout');
    $token = Password::broker()->createToken($user);

    $this->post('/reset-password', [
        'token' => $token,
        'email' => 'budi@example.com',
        'password' => 'PasswordBaru123',
        'password_confirmation' => 'PasswordBaru123',
    ])->assertRedirect('/login');

    // Session lama membawa hash password lama → harus ditendang.
    $this->flushSession();
    $this->withSession(['password_hash_web' => $staleHash]);
    $this->actingAs($user->fresh())->get('/dashboard')->assertRedirect('/login');

    // Login dengan password baru tetap berjalan.
    $this->post('/login', ['email' => 'budi@example.com', 'password' => 'PasswordBaru123'])
        ->assertRedirect('/dashboard');
});

test('honeypot reset password ditolak diam-diam', function () {
    $user = User::factory()->create(['email' => 'budi@example.com', 'password' => 'password123']);
    $token = Password::broker()->createToken($user);

    // Field honeypot terisi = bot. Middleware mengembalikan back() tanpa pesan error.
    $this->from('/reset-password/'.$token)
        ->post('/reset-password', [
            'token' => $token,
            'email' => 'budi@example.com',
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
            'website' => 'http://bot.example',
        ])->assertRedirect('/reset-password/'.$token);

    // Password lama tidak berubah dan token tidak dipakai.
    expect(Hash::check('password123', $user->fresh()->password))->toBeTrue();
});
