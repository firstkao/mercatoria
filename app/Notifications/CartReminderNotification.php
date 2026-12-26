<?php

namespace App\Notifications;

use App\Models\Product;
use App\Services\Image\ImageOptimizerService;
use App\Services\Mail\EmailTemplateService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CartReminderNotification extends Notification
{
    /** Kode template email (konsistensi email_logs.template_code). */
    public string $emailTemplateCode = 'cart_reminder';

    use Queueable;

    public function __construct(
        public int $itemCount,
        public ?Product $product = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $product = $this->product;
        $default = (new MailMessage)
            ->from((string) setting('email_notification', 'info@mercatoria.id'), 'Mercatoria')
            ->subject('Pengingat Keranjang Belanja Mercatoria')
            ->line('Ada '.$this->itemCount.' item yang masih menunggu di keranjangmu.')
            ->line('Selesaikan belanjamu sebelum kehabisan!')
            ->action('Lihat Keranjang', route('cart.index'));

        // PRD 24: template aktif meng-override default.
        $variables = [
            'nama_user' => (string) ($notifiable->name ?? ''),
            'email' => (string) ($notifiable->email ?? ''),
            'no_hp' => (string) ($notifiable->no_hp ?? ''),
            'link' => route('cart.index'),
        ];

        if ($product) {
            $image = ImageOptimizerService::fullUrl($product->image_path) ?? asset('logo.png');
            $variables['items'] = [[
                'name' => $product->name ?? 'Produk',
                'variant' => '',
                'qty' => 1,
                'image' => $image,
            ]];
        }

        return app(EmailTemplateService::class)->override('cart_reminder', $variables, $default);
    }
}