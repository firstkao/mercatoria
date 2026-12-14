<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\OrderStatus;
use App\Services\Image\ImageOptimizerService;
use App\Services\Mail\EmailTemplateService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderCreatedNotification extends Notification
{
    /** Kode template email (konsistensi email_logs.template_code). */
    public string $emailTemplateCode = 'order_created';

    use Queueable;

    public function __construct(public Order $order) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $link = route('orders.show', $this->order->no_order);

        $default = (new MailMessage)
            ->from((string) setting('email_notification', 'info@mercatoria.id'), 'Mercatoria')
            ->subject('Pesanan '.$this->order->no_order.' berhasil dibuat')
            ->view('emails.order-created', ['order' => $this->order, 'link' => $link]);

        return app(EmailTemplateService::class)->override('order_created', [
            'nama_user' => (string) ($notifiable->name ?? ''),
            'email' => (string) ($notifiable->email ?? ''),
            'no_hp' => (string) ($notifiable->no_hp ?? ''),
            'no_order' => (string) $this->order->no_order,
            'total' => format_rp($this->order->total),
            'link' => $link,

            // Data terstruktur — email baru tampil kayak ringkasan order profesional:
            // tabel produk + total (keputusan desain, acuan email order ecommerce).
            'items' => $this->order->items->map(fn ($item) => [
                'name' => (string) ($item->snapshot->product_name ?? 'Item pesanan'),
                'variant' => (string) ($item->snapshot->variant_name ?? ''),
                'qty' => (int) $item->qty,
                'price' => format_rp((int) ($item->snapshot->final_price ?? $item->snapshot->base_price ?? 0)),
                'image' => ImageOptimizerService::fullUrl($item->snapshot->variant_image_path ?: ($item->snapshot->product_image_path ?? null)),
            ])->all(),
            'totals' => array_values(array_filter([
                ['label' => 'Tanggal Pesanan', 'value' => $this->order->created_at->translatedFormat('d M Y, H:i').' WIB'],
                ['label' => 'Pembayaran', 'value' => $this->paymentLabel()],
                ['label' => 'Subtotal', 'value' => format_rp((int) $this->order->subtotal)],
                (int) $this->order->discount_amount > 0
                    ? ['label' => 'Diskon', 'value' => '- '.format_rp((int) $this->order->discount_amount)]
                    : null,
                ['label' => 'Tagihan di Web', 'value' => format_rp((int) $this->order->tagihan_web)],
                ['label' => 'Total', 'value' => format_rp((int) $this->order->total)],
                ['label' => 'Status', 'value' => OrderStatus::tryFrom($this->order->status)?->label() ?? 'Menunggu Pembayaran'],
            ])),
        ], $default);
    }

    /**
     * Umpan 11 Des: label pembayaran manusiawi — skema (FP/DP) + metode
     * (bca/qris/shopeepay), ala baris metode pembayaran di email WooCommerce.
     */
    private function paymentLabel(): string
    {
        $methods = [
            'bca' => 'Transfer BCA',
            'qris' => 'QRIS',
            'shopeepay' => 'ShopeePay',
        ];

        $method = $methods[$this->order->payment_method] ?? strtoupper((string) $this->order->payment_method);

        return match ($this->order->scheme) {
            Order::SCHEME_DP => 'Down Payment 50% — '.$method,
            default => 'Full Payment — '.$method,
        };
    }
}
