<?php

use App\Models\EmailTemplate;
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

test('seeder menyertakan {{link}} pada template status & penolakan, bukan template lain', function () {
    // Squash migrasi: migrasi data 2026_11_21_171500 (penyisipan {{link}}) digabung ke EmailTemplateSeeder,
    // jadi perilakunya diverifikasi langsung dari data seeder — tanpa require file migrasi yang sudah dihapus.
    EmailTemplate::whereIn('code', ['order_status_changed', 'payment_rejected', 'order_completed'])->delete();
    $this->seed(EmailTemplateSeeder::class);

    expect(EmailTemplate::where('code', 'order_status_changed')->value('body'))->toContain('Lihat: {{link}}')
        ->and(EmailTemplate::where('code', 'payment_rejected')->value('body'))->toContain('Lihat: {{link}}')
        // Template lain tidak boleh ikut tersentuh.
        ->and(EmailTemplate::where('code', 'order_completed')->value('body'))->not->toContain('{{link}}');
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

    $this->actingAs($user)->post("/profile/orders/{$order->no_order}/payments", [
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
