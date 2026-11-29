<?php

use App\Models\EmailLog;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\OrderCreatedNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Support\Facades\Notification;

test('order baru mengirim email konfirmasi lewat template & tercatat email_logs', function () {
    Mail::fake();
    $user = User::factory()->create();
    [$user, $order] = placeTestOrder($user);

    $log = EmailLog::sole();

    expect($log->recipient_email)->toBe($user->email)
        ->and($log->template_code)->toBe('order_created')
        ->and($log->status)->toBe('sent');
});

test('pause customer emails menahan email order (suppressed_maintenance)', function () {
    // Kill-switch kini menahan di listener MessageSending (PRD 24.5) —
    // bukan gate manual di send-site, supaya email tetap tercatat di email_logs.
    // Tanpa Mail::fake(): fake menelan event MessageSending (lihat EmailKillSwitchTest).
    Setting::updateOrCreate(
        ['key' => 'pause_customer_emails'],
        ['value' => '1', 'type' => 'bool', 'group' => 'email', 'description' => 'test']
    );

    $user = User::factory()->create();
    [$user, $order] = placeTestOrder($user);

    $log = EmailLog::sole();

    expect($log->recipient_email)->toBe($user->email)
        ->and($log->status)->toBe('suppressed_maintenance')
        ->and($log->template_code)->toBe('order_created')
        ->and(EmailLog::where('status', 'sent')->exists())->toBeFalse();
});

test('email verifikasi tetap terkirim walau pause aktif', function () {
    Notification::fake();
    Setting::create(['key' => 'pause_customer_emails', 'value' => '1', 'type' => 'bool', 'group' => 'email', 'description' => 'test']);

    $this->post('/register', registerPayload(['email' => 'tetap@example.com']))
        ->assertRedirect('/email/verify');

    $user = User::where('email', 'tetap@example.com')->firstOrFail();
    Notification::assertSentTo($user, VerifyEmailNotification::class);
});
