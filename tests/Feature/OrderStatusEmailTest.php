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

test('email status & penolakan membawa tautan pesanan lewat tombol CTA, bukan URL telanjang di body', function () {
    // Desain baru (umpan pemilik 11 Des): tautan dikirim tombol CTA bermerk dari
    // layout branded — body tidak lagi menempel "Lihat: {{link}}" yang lalu
    // di-stripped brandedData. Intent yang dijaga: penerima TETAP sampai ke
    // halaman pesanan. Verifikasi lewat pratinjau (jalur render yang sama).
    EmailTemplate::whereIn('code', ['order_status_changed', 'payment_rejected', 'order_completed'])->delete();
    $this->seed(EmailTemplateSeeder::class);

    $svc = app(App\Services\Mail\EmailTemplateService::class);
    $orderUrl = route('orders.show', 'MER-XXXX-0001');

    $expectedCta = [
        'order_status_changed' => 'Lihat Detail Pesanan',
        'payment_rejected' => 'Unggah Ulang Bukti Bayar',
        'order_completed' => 'Lihat Detail Pesanan',
    ];

    foreach ($expectedCta as $code => $cta) {
        $template = EmailTemplate::where('code', $code)->firstOrFail();
        $html = $svc->previewHtml($template);

        // Body tidak lagi memuat URL mentah sebagai teks...
        expect($svc->renderSample($template)['body'])
            ->not->toContain($orderUrl)
            // ...tetapi tautan tetap terjangkau lewat tombol CTA bermerk.
            ->and($html)->toContain($orderUrl)
            ->and($html)->toContain($cta);
    }
});

test('order expired mengirim email order_status_changed ke customer', function () {
    Notification::fake();

    [$user, $order] = placeTestOrder();
    $order->update(['payment_deadline_at' => now()->subHour()]);

    $this->artisan('orders:expire-unpaid')->assertSuccessful();

    Notification::assertSentTo($user, OrderStatusChangedNotification::class, function ($notification, $channels) use ($user, $order) {
        $mail = $notification->toMail($user);
        $body = mailBody($mail);

        // Tautan pesanan dikirim tombol CTA layout branded (bukan URL telanjang di
        // body) — jangkauannya diverifikasi test 'email status & penolakan...'.
        return in_array('mail', $channels, true)
            && $mail->subject === 'Status Pesanan '.$order->no_order.' Berubah'
            && str_contains($body, $order->no_order)
            && str_contains($body, 'Pembayaran Gagal')
            && ! str_contains($body, 'pembayaran_gagal');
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

    Notification::assertSentTo($user, PaymentRejectedNotification::class, function ($notification, $channels) use ($user, $order) {
        $mail = $notification->toMail($user);
        $body = mailBody($mail);

        // Tautan pesanan dikirim tombol CTA layout branded (bukan URL telanjang di
        // body) — jangkauannya diverifikasi test 'email status & penolakan...'.
        return in_array('mail', $channels, true)
            && $mail->subject === 'Pembayaran '.$order->no_order.' Ditolak'
            && str_contains($body, $order->no_order);
    });
});
