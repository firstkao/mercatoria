<?php

use App\Models\EmailTemplate;
use App\Models\User;
use App\Notifications\OrderCreatedNotification;
use App\Services\Mail\EmailTemplateService;
use Database\Seeders\EmailTemplateSeeder;

/**
 * Paritas pratinjau vs kirim (keputusan desain): apa yang dilihat admin di
 * pratinjau /office/email-templates harus sama dengan yang diterima pelanggan.
 * Notifikasi dikirim lewat jalur NYATA (transport array Symfony), lalu penanda
 * desain branded dibandingkan antara email terkirim dan previewHtml().
 */
beforeEach(function () {
    $this->seed(EmailTemplateSeeder::class);
    config(['mail.default' => 'array']);
});

/** Ambil email TERAKHIR (Symfony Message) dari transport array — placeTestOrder sendiri mengirim email order_created saat checkout, jadi email notifikasi kita selalu paling akhir. */
function sentSymfonyEmail(): object
{
    $messages = app('mailer')->getSymfonyTransport()->messages();

    expect(count($messages))->toBeGreaterThan(0);

    return collect($messages)->last()->getOriginalMessage();
}

test('email order_created terkirim memuat desain yang sama dengan pratinjau admin', function () {
    $user = User::factory()->create();
    [$user, $order] = placeTestOrder($user);

    // Snapshot item diberi gambar (seperti produk asli yang di-freeze) —
    // email terkirim wajib membawa gambar item 40x40 ber-GAMBAR. Kirim dengan
    // order->fresh() supaya relasi item/snapshot dimuat ulang dari DB — sama
    // seperti produksi, di mana snapshot sudah final sebelum notifikasi jalan.
    $order->items()->first()->snapshot()->update(['variant_image_path' => 'order-snapshots/contoh.jpg']);

    $user->notify(new OrderCreatedNotification($order->fresh()));

    $email = sentSymfonyEmail();
    $html = $email->getHtmlBody();
    $preview = app(EmailTemplateService::class)
        ->previewHtml(EmailTemplate::where('code', 'order_created')->firstOrFail());

    // Penanda desain branded yang HARUS ada di keduanya: judul order, tabel
    // produk (Produk/Qty/Harga), rincian (Subtotal/Total), CTA, dan kontak CS.
    foreach (['Produk', 'Qty', 'Harga', 'Subtotal', 'Total', 'Lihat Detail Pesanan', 'cs@mercatoria.id'] as $marker) {
        expect($html)->toContain($marker)
            ->and($preview)->toContain($marker);
    }

    // Email terkirim memakai data nyata pelanggan + gambar item 40x40, bukan sampel.
    expect($html)->toContain($order->no_order)
        ->and($html)->toContain('object-fit:cover')
        ->and($html)->not->toContain('Nama Produk Contoh');
});

test('versi plain-text email membawa tautan tujuan yang sama dengan CTA html', function () {
    $user = User::factory()->create();
    [$user, $order] = placeTestOrder($user);

    $user->notify(new OrderCreatedNotification($order));

    $plain = sentSymfonyEmail()->getTextBody();
    $link = route('orders.show', $order->no_order);

    expect($plain)->toContain('Buka: '.$link);
});
