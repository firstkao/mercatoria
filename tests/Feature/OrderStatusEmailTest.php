<?php

use App\Models\User;
use App\Notifications\OrderStatusChangedNotification;
use App\Notifications\PaymentRejectedNotification;
use Database\Seeders\EmailTemplateSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;

/**
 * Isi body MailMessage yang sudah dirender (introLines dari ->line()).
 */
function mailBody(object $mail): string
{
    return implode(' ', array_map(fn ($line) => (string) $line, $mail->introLines));
}

beforeEach(function () {
    // Notifikasi memakai template DB, jadi template harus benar-benar ter-seed.
    $this->seed(EmailTemplateSeeder::class);
});

test('order expired mengirim email order_status_changed ke customer', function () {
    Notification::fake();

    [$user, $order] = placeTestOrder();
    $order->update(['payment_deadline_at' => now()->subHour()]);

    $this->artisan('orders:expire-unpaid')->assertSuccessful();

    $link = route('orders.show', $order->no_order);

    Notification::assertSentTo($user, OrderStatusChangedNotification::class, function ($notification, $channels) use ($user, $order, $link) {
        $mail = $notification->toMail($user);
        $body = mailBody($mail);

        return in_array('mail', $channels, true)
            && $mail->subject === 'Status Pesanan '.$order->no_order.' Berubah'
            && str_contains($body, $order->no_order)
            && str_contains($body, 'Pembayaran Gagal')
            && ! str_contains($body, 'pembayaran_gagal')
            && str_contains($body, $link);
    });
});

test('tolak bukti bayar mengirim email payment_rejected ke customer', function () {
    Notification::fake();

    $user = User::factory()->create();
    [$user, $order] = placeTestOrder($user);

    $this->actingAs($user)->post("/orders/{$order->no_order}/payments", [
        'proof' => UploadedFile::fake()->image('bukti.jpg'),
    ]);

    $payment = $order->payments()->firstOrFail();
    $admin = User::factory()->admin()->create();

    $this->flushSession();
    $this->actingAs($admin)->post(route('office.payments.reject', [$order->no_order, $payment->id]), [
        'reason' => 'Nominal tidak sesuai',
    ]);

    $link = route('orders.show', $order->no_order);

    Notification::assertSentTo($user, PaymentRejectedNotification::class, function ($notification, $channels) use ($user, $order, $link) {
        $mail = $notification->toMail($user);
        $body = mailBody($mail);

        return in_array('mail', $channels, true)
            && $mail->subject === 'Pembayaran '.$order->no_order.' Ditolak'
            && str_contains($body, $order->no_order)
            && str_contains($body, $link);
    });
});
