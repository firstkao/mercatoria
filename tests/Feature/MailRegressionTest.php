<?php

use App\Models\EmailLog;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\OrderStatusChangedNotification;
use App\Notifications\PaymentRejectedNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

test('status lain tidak mengirim email order_status_changed', function () {
    Notification::fake();

    $user = User::factory()->create();
    [$user, $order] = placeTestOrder($user);

    // Bukti diunggah -> status berpindah ke ditahan, bukan lewat tenggat.
    $this->actingAs($user)->post("/profile/orders/{$order->no_order}/payments", [
        'proof' => UploadedFile::fake()->image('bukti.jpg'),
    ]);

    $this->artisan('orders:expire-unpaid')->assertSuccessful();

    expect($order->fresh()->status)->toBe('ditahan');

    Notification::assertNotSentTo($user, OrderStatusChangedNotification::class);
    Notification::assertNotSentTo($user, PaymentRejectedNotification::class);
});

test('reject bukti pada order yang sudah pembayaran_gagal tidak mengirim email', function () {
    Notification::fake();

    $user = User::factory()->create();
    [$user, $order] = placeTestOrder($user);

    // Order sudah gagal lewat jalur expire: email order_status_changed sudah terkirim
    // di sana. Menolak bukti lama tidak boleh menambah email kedua.
    $order->update(['status' => 'pembayaran_gagal']);

    $payment = Payment::factory()->create([
        'order_id' => $order->id,
        'status' => Payment::STATUS_PENDING,
    ]);

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('office.payments.reject', [$order->no_order, $payment->id]), [
        'reason' => 'Bukti kedaluwarsa',
    ]);

    expect($payment->fresh()->status)->toBe(Payment::STATUS_REJECTED);

    // Order-created saat placeTestOrder sah terkirim; yang tidak boleh adalah email reject.
    Notification::assertNotSentTo($user, PaymentRejectedNotification::class);
});

test('kill-switch pause_customer_emails menghentikan email expire', function () {
    Setting::updateOrCreate(
        ['key' => 'pause_customer_emails'],
        ['value' => '1', 'type' => 'bool', 'group' => 'email', 'description' => 'test']
    );

    Cache::forget('app_settings_all');

    [$user, $order] = placeTestOrder();
    $order->update(['payment_deadline_at' => now()->subHour()]);

    $this->artisan('orders:expire-unpaid')->assertSuccessful();

    $suppressed = EmailLog::where('status', 'suppressed_maintenance')->get();

    // 2 = email order_created (checkout) + email order_status_changed (expire) —
    // keduanya kini lewat listener kill-switch, bukan gate manual.
    expect($suppressed)->toHaveCount(2)
        ->and($suppressed->first()->recipient_email)->toBe($user->email)
        ->and(EmailLog::where('status', 'sent')->exists())->toBeFalse();
});
