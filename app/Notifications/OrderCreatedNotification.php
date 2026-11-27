<?php

namespace App\Notifications;

use App\Models\Order;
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
            ->from('info@mercatoria.id', 'Mercatoria')
            ->subject('Pesanan '.$this->order->no_order.' berhasil dibuat')
            ->view('emails.order-created', ['order' => $this->order, 'link' => $link]);

        return app(EmailTemplateService::class)->override('order_created', [
            'nama_user' => (string) ($notifiable->name ?? ''),
            'email' => (string) ($notifiable->email ?? ''),
            'no_hp' => (string) ($notifiable->no_hp ?? ''),
            'no_order' => (string) $this->order->no_order,
            'total' => format_rp($this->order->total),
            'link' => $link,
        ], $default);
    }
}
