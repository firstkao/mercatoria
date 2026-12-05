<?php

use App\Models\AuthLog;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;

test('registrasi akun tercatat di auth log', function () {
    Notification::fake();

    $this->post('/register', registerPayload(['email' => 'authlog-reg@example.com', 'no_hp' => '081234567091']))
        ->assertRedirect();

    $user = User::where('email', 'authlog-reg@example.com')->first();

    $log = AuthLog::where('action', 'register')->where('user_id', $user->id)->first();

    expect($log)->not->toBeNull()
        ->and($log->email_attempt)->toBe('authlog-reg@example.com');
});

test('permintaan reset password tercatat di auth log', function () {
    Notification::fake();

    $user = User::factory()->create(['email' => 'reset-log@example.com']);

    $this->post('/forgot-password', ['email' => 'reset-log@example.com'])->assertRedirect();

    $log = AuthLog::where('action', 'password_reset_requested')->where('email_attempt', 'reset-log@example.com')->first();

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBeNull();
});

test('email tak terdaftar yang meminta reset juga tercatat', function () {
    Notification::fake();

    $this->post('/forgot-password', ['email' => 'takada@example.com'])->assertRedirect();

    expect(AuthLog::where('action', 'password_reset_requested')->where('email_attempt', 'takada@example.com')->exists())
        ->toBeTrue();
    Notification::assertNothingSent();
});

test('reset password sukses tercatat di auth log', function () {
    $user = User::factory()->create(['email' => 'reset-sukses@example.com']);
    $token = Password::broker()->createToken($user);

    $this->post('/reset-password', [
        'token' => $token,
        'email' => 'reset-sukses@example.com',
        'password' => 'passwordbaru1',
        'password_confirmation' => 'passwordbaru1',
    ])->assertRedirect('/login');

    $log = AuthLog::where('action', 'password_reset')->where('user_id', $user->id)->first();

    expect($log)->not->toBeNull()
        ->and($log->reason)->toBeNull();
});

test('reset password dengan token invalid tercatat sebagai gagal', function () {
    $user = User::factory()->create(['email' => 'reset-gagal@example.com']);

    $this->post('/reset-password', [
        'token' => 'token-salah',
        'email' => 'reset-gagal@example.com',
        'password' => 'passwordbaru1',
        'password_confirmation' => 'passwordbaru1',
    ])->assertSessionHasErrors('email');

    $log = AuthLog::where('action', 'password_reset')->where('email_attempt', 'reset-gagal@example.com')->first();

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBeNull()
        ->and($log->reason)->toBe('token invalid');
});

test('verifikasi email tercatat di auth log', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create();

    $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
        'id' => $user->id,
        'hash' => sha1($user->getEmailForVerification()),
    ]);

    $this->get($url)->assertRedirect();

    $log = AuthLog::where('action', 'email_verified')->where('user_id', $user->id)->first();

    expect($log)->not->toBeNull()
        ->and($log->email_attempt)->toBe($user->email)
        ->and($user->fresh()->hasVerifiedEmail())->toBeTrue();
});
