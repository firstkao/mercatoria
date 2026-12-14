<?php

use App\Models\EmailTemplate;
use App\Models\OrderItemSnapshot;
use App\Models\OrderStatus;
use App\Models\User;
use App\Notifications\OrderStatusChangedNotification;
use App\Notifications\PaymentRejectedNotification;
use App\Services\Mail\EmailTemplateService;
use App\Services\Order\OrderStatusService;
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
    // Desain baru (keputusan desain): tautan dikirim tombol CTA bermerk dari
    // layout branded — body tidak lagi menempel "Lihat: {{link}}" yang lalu
    // di-stripped brandedData. Intent yang dijaga: penerima TETAP sampai ke
    // halaman pesanan. Verifikasi lewat pratinjau (jalur render yang sama).
    EmailTemplate::whereIn('code', ['order_status_changed', 'payment_rejected', 'order_completed'])->delete();
    $this->seed(EmailTemplateSeeder::class);

    $svc = app(EmailTemplateService::class);
    $orderUrl = route('orders.show', 'MER-1234');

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
        // body); status terbaca dari properti notifikasi (body netral — status
        // tampil di ringkasan branded, bukan di kalimat).
        return in_array('mail', $channels, true)
            && $notification->status === OrderStatus::PembayaranGagal->value
            && $mail->subject === 'Status Pesanan '.$order->no_order.' Berubah'
            && str_contains($body, $order->no_order)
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

test('geser status item mengirim email konteks-item: subjek item, foto, nama barang, dan status item', function () {
    config(['mail.default' => 'array']);

    // Duplikasi helper progressItemOrder (file-local di ProgressItemTest.php):
    // order 1 item, status pembayaran_diterima, snapshot ber-gambar.
    $user = User::factory()->create(['name' => 'Budi Pembeli']);
    [$user, $order] = placeTestOrder($user);
    $order->forceFill(['status' => 'pembayaran_diterima'])->save();
    $order->items()->update(['status' => null]);
    OrderItemSnapshot::where('order_item_id', $order->items->first()->id)
        ->update(['product_image_path' => 'products/fixture.jpg']);
    $order = $order->fresh();
    $admin = User::factory()->admin()->create();
    $item = $order->items->first();
    $itemName = $item->snapshot->product_name;

    $this->actingAs($admin)
        ->post('/office/progress-item/items/'.$item->id, ['status' => 'sampai_wh_china'])
        ->assertRedirect();

    // placeTestOrder mengirim email order_created saat checkout — email notifikasi
    // item kita adalah yang TERAKHIR di transport array.
    $messages = app('mailer')->getSymfonyTransport()->messages();
    $email = collect($messages)->last()->getOriginalMessage();

    $html = $email->getHtmlBody();

    expect($email->getSubject())->toBe('Item Pesanan '.$order->no_order.' Berubah')
        // Foto barang (dari snapshot) + nama barang + status item tampil di email.
        ->and($html)->toContain('object-fit:cover')
        ->and($html)->toContain($itemName)
        ->and($html)->toContain('Sampai Wh China');
});

test('perubahan status global mengirim email level pesanan tanpa tabel item', function () {
    config(['mail.default' => 'array']);

    [$user, $order] = placeTestOrder();
    $order->forceFill(['status' => 'pembayaran_diterima'])->save();

    app(OrderStatusService::class)->changeStatus($order, 'sedang_diproses', 'system');

    $messages = app('mailer')->getSymfonyTransport()->messages();
    $email = collect($messages)->last()->getOriginalMessage();
    $html = $email->getHtmlBody();

    expect($email->getSubject())->toBe('Status Pesanan '.$order->no_order.' Berubah')
        ->and($html)->toContain($order->no_order)
        ->and($html)->toContain('Sedang Diproses')
        // Level pesanan = tanpa konteks item: tabel Produk tidak boleh muncul.
        ->and($html)->not->toContain('>Produk<');
});
