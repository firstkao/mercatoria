<?php

use App\Models\EmailLog;
use App\Models\Setting;
use App\Notifications\OrderStatusChangedNotification;
use App\Notifications\PaymentRejectedNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

test('status lain tidak mengirim email order_status_changed', function () {
    Notification::fake();

    $user = \App\Models\User::factory()->create();
    [$user, $order] = placeTestOrder($user);

    // Bukti diunggah -> status berpindah ke ditahan, bukan lewat tenggat.
    $this->actingAs($user)->post("/orders/{$order->no_order}/payments", [
        'proof' => UploadedFile::fake()->image('bukti.jpg'),
    ]);

    $this->artisan('orders:expire-unpaid')->assertSuccessful();

    expect($order->fresh()->status)->toBe('ditahan');

    Notification::assertNotSentTo($user, OrderStatusChangedNotification::class);
    Notification::assertNotSentTo($user, PaymentRejectedNotification::class);
});

test('kill-switch pause_customer_emails menghentikan email expire', function () {
    [$user, $order] = placeTestOrder();
    $order->update(['payment_deadline_at' => now()->subHour()]);

    Setting::updateOrCreate(
        ['key' => 'pause_customer_emails'],
        ['value' => '1', 'type' => 'bool', 'group' => 'email', 'description' => 'test']
    );

    Cache::forget('app_settings_all');

    $this->artisan('orders:expire-unpaid')->assertSuccessful();

    $suppressed = EmailLog::where('status', 'suppressed_maintenance')->get();

    expect($suppressed)->toHaveCount(1)
        ->and($suppressed->first()->recipient_email)->toBe($user->email)
        ->and(EmailLog::where('status', 'sent')->exists())->toBeFalse();
});
