<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Image\ImageOptimizerService;
use App\Services\Mail\EmailTemplateService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderStatusChangedNotification extends Notification
{
    /** Kode template email (konsistensi email_logs.template_code). */
    public string $emailTemplateCode = 'order_status_changed';

    use Queueable;

    /**
     * @param  array<int, OrderItem>  $items  Konteks per-barang (keputusan desain 12
     *                                        Des): bila yang bergerak statusnya
     *                                        ITEM (bukan pesanan utuh), pembeli
     *                                        menerima tabel barang — foto, nama,
     *                                        harga — bukan sekadar angka pesanan.
     */
    public function __construct(
        public Order $order,
        public string $status,
        public array $items = [],
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        // Template DB memakai {{status}} apa adanya, jadi nilai mentah seperti
        // "pembayaran_gagal" harus dihumanisasi sebelum masuk ke override().
        $statusLabel = ucwords(str_replace('_', ' ', $this->status));
        $link = route('orders.show', $this->order->no_order);

        $default = (new MailMessage)
            ->from((string) setting('email_notification', 'info@mercatoria.id'), 'Mercatoria')
            ->subject('Status Pesanan '.$this->order->no_order.' Berubah')
            ->line('Status pesanan '.$this->order->no_order.' kini '.$statusLabel.'.')
            ->action('Lihat Pesanan', $link);

        $items = collect($this->items)
            ->filter(fn ($item) => $item instanceof OrderItem)
            ->map(fn (OrderItem $item) => [
                'name' => (string) ($item->snapshot->product_name ?? 'Item pesanan'),
                'variant' => (string) ($item->snapshot->variant_name ?? ''),
                'qty' => (int) $item->qty,
                'price' => format_rp((int) ($item->snapshot->final_price ?? $item->snapshot->base_price ?? 0)),
                'image' => ImageOptimizerService::fullUrl($item->snapshot->variant_image_path ?: ($item->snapshot->product_image_path ?? null)),
            ])
            ->all();

        $message = app(EmailTemplateService::class)->override('order_status_changed', [
            'nama_user' => (string) ($notifiable->name ?? ''),
            'email' => (string) ($notifiable->email ?? ''),
            'no_hp' => (string) ($notifiable->no_hp ?? ''),
            'no_order' => (string) $this->order->no_order,
            'total' => format_rp($this->order->total),
            'status' => $statusLabel,
            'link' => $link,
            'items' => $items,
        ], $default);

        // Subjek konteks-item: gerakan barang bukan perubahan status pesanan —
        // subjek template ("Status Pesanan Berubah") hanya pas untuk level pesanan.
        if ($items !== []) {
            $message->subject('Item Pesanan '.$this->order->no_order.' Berubah');
        }

        return $message;
    }
}
