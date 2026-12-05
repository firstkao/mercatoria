<?php

use App\Http\Controllers\TwoFactorController;
use App\Models\AuthLog;
use App\Models\User;
use App\Notifications\AdminOtpNotification;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

test('admin harus verifikasi otp setelah password benar', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create(['email' => 'admin@mercatoria.id', 'password' => 'password123']);

    $this->post('/login', ['email' => 'admin@mercatoria.id', 'password' => 'password123'])
        ->assertRedirect('/2fa/verify');

    $this->assertGuest();
    Notification::assertSentTo($admin, AdminOtpNotification::class);
});

test('login admin meregenerasi session sebelum menyimpan admin_2fa_id', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create(['email' => 'admin@mercatoria.id', 'password' => 'password123']);

    $this->withSession(['probe' => 'x']);
    $before = session()->getId();

    $this->post('/login', ['email' => 'admin@mercatoria.id', 'password' => 'password123'])
        ->assertRedirect('/2fa/verify');

    expect(session()->getId())->not->toBe($before)
        ->and(session('admin_2fa_id'))->toBe($admin->id);
});

test('otp benar membuka akses office', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create(['email' => 'admin@mercatoria.id', 'password' => 'password123']);

    $this->post('/login', ['email' => 'admin@mercatoria.id', 'password' => 'password123']);

    $code = cache()->get('admin_otp:'.$admin->id);

    $this->post('/2fa/verify', ['code' => $code])
        ->assertRedirect('/office');

    $this->assertAuthenticatedAs($admin);
});

test('otp salah ditolak', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create(['email' => 'admin@mercatoria.id', 'password' => 'password123']);

    $this->post('/login', ['email' => 'admin@mercatoria.id', 'password' => 'password123']);

    $this->post('/2fa/verify', ['code' => '000000'])
        ->assertSessionHasErrors('code');

    $this->assertGuest();
});

test('tebakan otp salah tercatat di auth log', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create(['email' => 'admin@mercatoria.id', 'password' => 'password123']);

    $this->post('/login', ['email' => 'admin@mercatoria.id', 'password' => 'password123']);

    $this->post('/2fa/verify', ['code' => '000000'])->assertSessionHasErrors('code');

    $log = AuthLog::where('action', 'login_failed')->where('user_id', $admin->id)->first();

    expect($log)->not->toBeNull()
        ->and($log->email_attempt)->toBe('admin@mercatoria.id')
        ->and($log->reason)->toBe('kode OTP salah')
        ->and($log->ip_address)->not->toBeNull();
});

test('otp salah 5x dihanguskan dan tercatat di auth log', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create(['email' => 'admin@mercatoria.id', 'password' => 'password123']);

    $this->post('/login', ['email' => 'admin@mercatoria.id', 'password' => 'password123']);

    for ($i = 0; $i < 5; $i++) {
        $this->post('/2fa/verify', ['code' => '000000']);
    }

    // OTP dihanguskan: kode benar pun tidak lagi berlaku.
    $code = cache()->get('admin_otp:'.$admin->id);

    expect($code)->toBeNull()
        ->and(AuthLog::where('action', 'login_failed')->where('user_id', $admin->id)->count())->toBe(5)
        ->and(AuthLog::where('action', 'login_failed')->where('user_id', $admin->id)->latest('id')->first()->reason)
        ->toBe('kode OTP dihanguskan');
});

test('otp expired setelah 5 menit tidak berlaku', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create(['email' => 'admin@mercatoria.id', 'password' => 'password123']);

    $this->post('/login', ['email' => 'admin@mercatoria.id', 'password' => 'password123']);

    $code = cache()->get('admin_otp:'.$admin->id);
    cache()->forget('admin_otp:'.$admin->id);

    $this->post('/2fa/verify', ['code' => $code])
        ->assertSessionHasErrors('code');
});

test('customer tidak memerlukan otp', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'budi@example.com', 'password' => 'password123']);

    $this->post('/login', ['email' => 'budi@example.com', 'password' => 'password123'])
        ->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
    Notification::assertNotSentTo($user, AdminOtpNotification::class);
});

test('halaman 2fa mengirim otpExpiresAt', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create(['email' => 'admin@mercatoria.id', 'password' => 'password123']);

    $this->post('/login', ['email' => 'admin@mercatoria.id', 'password' => 'password123']);

    $response = $this->get('/2fa/verify')->assertOk();

    $expiresAt = Carbon::parse($response->viewData('otpExpiresAt'));
    $sisaDetik = now()->diffInSeconds($expiresAt, false);

    expect($sisaDetik)->toBeGreaterThan(290)->toBeLessThanOrEqual(300);
});

test('countdown otp memakai otpExpiresAt di halaman', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create(['email' => 'admin@mercatoria.id', 'password' => 'password123']);

    $this->post('/login', ['email' => 'admin@mercatoria.id', 'password' => 'password123']);

    $expiresAt = cache()->get('admin_otp_expires_at:'.$admin->id);
    $html = $this->get('/2fa/verify')->assertOk()->getContent();

    expect($html)->toContain((string) Carbon::parse($expiresAt)->getTimestampMs());
});

test('admin bisa minta kirim ulang OTP', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();

    $this->withSession(['admin_2fa_id' => $admin->id])
        ->post('/2fa/resend')
        ->assertRedirect('/2fa/verify')
        ->assertSessionHas('status');

    Notification::assertSentTo($admin, AdminOtpNotification::class);

    expect(cache()->get('admin_otp:'.$admin->id))->not->toBeNull();

    $this->get('/2fa/verify')
        ->assertOk()
        ->assertSee('Kirim Ulang OTP')
        ->assertSee(route('2fa.resend'), false);
});

test('resend OTP tanpa sesi 2FA diarahkan login ulang', function () {
    Notification::fake();

    $this->post('/2fa/resend')
        ->assertRedirect('/login')
        ->assertSessionHasErrors('email');

    Notification::assertNothingSent();
});

test('OTP dihanguskan setelah 5 tebakan salah', function () {
    $admin = User::factory()->admin()->create();
    Notification::fake();
    $code = TwoFactorController::issue($admin);
    $this->withoutMiddleware(ThrottleRequests::class);
    $this->withSession(['admin_2fa_id' => $admin->id]);

    foreach (range(1, 5) as $i) {
        $wrong = $code === '000000' ? '111111' : '000000';
        $this->post('/2fa/verify', ['code' => $wrong])->assertSessionHasErrors('code');
    }

    $this->post('/2fa/verify', ['code' => $code])->assertSessionHasErrors('code');
    $this->assertGuest();
});

test('double submit login hanya mengirim satu email otp — kode pertama tetap valid', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create(['email' => 'admin@mercatoria.id', 'password' => 'password123']);

    $this->post('/login', ['email' => 'admin@mercatoria.id', 'password' => 'password123']);
    $first = cache()->get('admin_otp:'.$admin->id);

    // Double-click / retry: POST kedua dalam 10 detik TIDAK mengirim email baru.
    $this->post('/login', ['email' => 'admin@mercatoria.id', 'password' => 'password123']);

    Notification::assertSentToTimes($admin, AdminOtpNotification::class, 1);
    expect(cache()->get('admin_otp:'.$admin->id))->toBe($first);
});

test('resend otp tetap mengirim kode baru walau masih dalam cooldown', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create(['email' => 'admin@mercatoria.id', 'password' => 'password123']);

    $this->post('/login', ['email' => 'admin@mercatoria.id', 'password' => 'password123']);
    $first = cache()->get('admin_otp:'.$admin->id);

    $this->post('/2fa/resend');

    Notification::assertSentToTimes($admin, AdminOtpNotification::class, 2);
    expect(cache()->get('admin_otp:'.$admin->id))->not->toBe($first);
});

test('login ulang setelah cooldown lewat mengirim kode baru', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create(['email' => 'admin@mercatoria.id', 'password' => 'password123']);

    $this->post('/login', ['email' => 'admin@mercatoria.id', 'password' => 'password123']);
    $first = cache()->get('admin_otp:'.$admin->id);

    // Simulasi cooldown lewat.
    cache()->forget('admin_otp_cooldown:'.$admin->id);

    $this->post('/login', ['email' => 'admin@mercatoria.id', 'password' => 'password123']);

    Notification::assertSentToTimes($admin, AdminOtpNotification::class, 2);
    expect(cache()->get('admin_otp:'.$admin->id))->not->toBe($first);
});

test('resend otp tidak mereset penghitung tebakan salah (guard needs_validation audit)', function () {
    // Throttle route 2FA berbagi key per-IP (domain|ip) — di luar scope test ini.
    $this->withoutMiddleware(Illuminate\Routing\Middleware\ThrottleRequests::class);
    Notification::fake();
    $admin = User::factory()->admin()->create(['email' => 'admin@mercatoria.id', 'password' => 'password123']);

    $this->post('/login', ['email' => 'admin@mercatoria.id', 'password' => 'password123']);
    $code = cache()->get('admin_otp:'.$admin->id);

    // 3 tebakan salah (dari 5).
    foreach (['000001', '000002', '000003'] as $salah) {
        $this->post('/2fa/verify', ['code' => $salah]);
    }

    expect((int) cache()->get('admin_otp_attempts:'.$admin->id))->toBe(3);

    // Resend → kode baru, TAPI budget tebakan menempel: 2 salah lagi = 5 → OTP hangus.
    $this->post('/2fa/resend');
    $newCode = cache()->get('admin_otp:'.$admin->id);
    expect($newCode)->not->toBe($code);

    foreach (['000004', '000005'] as $salah) {
        $this->post('/2fa/verify', ['code' => $salah]);
    }

    expect(cache()->get('admin_otp:'.$admin->id))->toBeNull()
        ->and(cache()->get('admin_otp_attempts:'.$admin->id))->toBeNull();
});

test('login ulang setelah OTP hangus memberi budget tebakan segar', function () {
    $this->withoutMiddleware(Illuminate\Routing\Middleware\ThrottleRequests::class);
    Notification::fake();
    $admin = User::factory()->admin()->create(['email' => 'admin@mercatoria.id', 'password' => 'password123']);

    // 5 tebakan salah → OTP dihanguskan.
    $this->post('/login', ['email' => 'admin@mercatoria.id', 'password' => 'password123']);
    foreach (['000001', '000002', '000003', '000004', '000005'] as $salah) {
        $this->post('/2fa/verify', ['code' => $salah]);
    }
    expect(cache()->get('admin_otp:'.$admin->id))->toBeNull();

    // Login ulang (verifikasi password penuh) → OTP baru + counter segar.
    $this->post('/login', ['email' => 'admin@mercatoria.id', 'password' => 'password123']);
    expect(cache()->get('admin_otp:'.$admin->id))->not->toBeNull()
        ->and(cache()->get('admin_otp_attempts:'.$admin->id))->toBeNull();
});
