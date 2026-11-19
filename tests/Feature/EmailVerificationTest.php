<?php

use App\Models\Crush;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

test('user terverifikasi mendapat row crush', function () {
    $user = User::factory()->unverified()->create(['role' => User::ROLE_CRUSH]);

    $url = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(30),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $this->actingAs($user)->get($url)->assertRedirect('/dashboard');

    expect($user->fresh()->email_verified_at)->not->toBeNull()
        ->and(Crush::where('user_id', $user->id)->exists())->toBeTrue();
});

test('link verifikasi dengan hash salah ditolak', function () {
    $user = User::factory()->unverified()->create();

    $url = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(30),
        ['id' => $user->id, 'hash' => 'hash-salah']
    );

    $this->get($url)->assertForbidden();

    expect($user->fresh()->email_verified_at)->toBeNull();
});

test('link verifikasi kedaluwarsa 24 jam sejak dikirim, link baru tetap berlaku untuk akun lama', function () {
    $user = User::factory()->unverified()->create(['created_at' => now()->subDays(5)]);
    $hash = sha1($user->email);

    $expired = URL::temporarySignedRoute('verification.verify', now()->subMinute(), ['id' => $user->id, 'hash' => $hash]);
    // Guest: diarahkan login dengan pesan jelas, bukan 403 generik.
    $this->get($expired)->assertRedirect('/login')->assertSessionHasErrors('email');
    // User login: diarahkan ke halaman notice verifikasi untuk minta link baru.
    $this->actingAs($user)->get($expired)->assertRedirect(route('verification.notice'))->assertSessionHasErrors('email');
    $this->post('/logout');

    $fresh = URL::temporarySignedRoute('verification.verify', now()->addHours(24), ['id' => $user->id, 'hash' => $hash]);
    $this->get($fresh)->assertRedirect();

    expect($user->fresh()->email_verified_at)->not->toBeNull();
});

test('user yang belum verifikasi dapat meminta ulang email verifikasi', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->post('/email/resend')
        ->assertRedirect('/email/verify');

    Notification::assertSentTo($user, VerifyEmailNotification::class);
});

test('halaman notice verifikasi tampil untuk user belum verifikasi', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get('/email/verify')
        ->assertOk();
});

test('halaman notice verifikasi menampilkan tombol kirim ulang', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get('/email/verify')
        ->assertOk()
        ->assertSee('Kirim Ulang Link Verifikasi')
        ->assertSee(route('verification.resend'), false)
        ->assertSee($user->email);
});

test('halaman notice menampilkan pesan error saat link verifikasi kedaluwarsa', function () {
    $user = User::factory()->unverified()->create();
    $expired = URL::temporarySignedRoute('verification.verify', now()->subMinute(), ['id' => $user->id, 'hash' => sha1($user->email)]);

    $this->actingAs($user)->get($expired)->assertRedirect(route('verification.notice'));

    $this->actingAs($user)
        ->get(route('verification.notice'))
        ->assertOk()
        ->assertSee('Link verifikasi sudah kedaluwarsa');
});

test('customer yang verifikasi ulang setelah ganti email tidak diturunkan ke crush', function () {
    $user = User::factory()->unverified()->create(['role' => User::ROLE_CUSTOMER]);

    $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), ['id' => $user->id, 'hash' => sha1($user->email)]);
    $this->actingAs($user)->get($url);

    expect($user->fresh()->role)->toBe(User::ROLE_CUSTOMER);
});
