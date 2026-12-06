<?php

namespace App\Notifications;

use App\Models\Order;
use App\Services\Mail\EmailTemplateService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderStatusChangedNotification extends Notification
{
    /** Kode template email (konsistensi email_logs.template_code). */
    public string $emailTemplateCode = 'order_status_changed';

    use Queueable;

    public function __construct(
        public Order $order,
        public string $status,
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

        return app(EmailTemplateService::class)->override('order_status_changed', [
            'nama_user' => (string) ($notifiable->name ?? ''),
            'email' => (string) ($notifiable->email ?? ''),
            'no_hp' => (string) ($notifiable->no_hp ?? ''),
            'no_order' => (string) $this->order->no_order,
            'total' => format_rp($this->order->total),
            'status' => $statusLabel,
            'link' => $link,
        ], $default);
    }
}
