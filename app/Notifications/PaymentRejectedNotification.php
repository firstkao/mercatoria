<?php

namespace App\Notifications;

use App\Models\Order;
use App\Services\Mail\EmailTemplateService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentRejectedNotification extends Notification
{
    /** Kode template email (konsistensi email_logs.template_code). */
    public string $emailTemplateCode = 'payment_rejected';

    use Queueable;

    public function __construct(
        public Order $order,
        public string $reason,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $link = route('orders.show', $this->order->no_order);

        $default = (new MailMessage)
            ->from((string) setting('email_notification', 'info@mercatoria.id'), 'Mercatoria')
            ->subject('Pembayaran '.$this->order->no_order.' Ditolak')
            ->line('Bukti pembayaran '.$this->order->no_order.' ditolak. Alasan: '.$this->reason)
            ->action('Unggah Ulang Bukti', $link);

        return app(EmailTemplateService::class)->override('payment_rejected', [
            'nama_user' => (string) ($notifiable->name ?? ''),
            'email' => (string) ($notifiable->email ?? ''),
            'no_hp' => (string) ($notifiable->no_hp ?? ''),
            'no_order' => (string) $this->order->no_order,
            'total' => format_rp($this->order->total),
            'status' => 'Ditolak',
            'alasan' => (string) $this->reason,
            'link' => $link,
        ], $default);
    }
}
