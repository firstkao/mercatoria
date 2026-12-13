<?php

namespace App\Notifications;

use App\Services\Mail\EmailTemplateService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WinbackNotification extends Notification
{
    /** Kode template email (konsistensi email_logs.template_code). */
    public string $emailTemplateCode = 'winback';

    use Queueable;

    public function __construct() {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $default = (new MailMessage)
            ->from((string) setting('email_notification', 'info@mercatoria.id'), 'Mercatoria')
            ->subject('Masih Ada yang Menunggumu di Mercatoria')
            ->line('Sudah lama sejak pesanan terakhirmu. Koleksi baru terus datang tiap kloter.')
            ->line('Mampir lagi — mungkin ada yang cocok.')
            ->action('Lihat Koleksi', route('login'));

        // Template aktif meng-override default (pola PRD 24).
        return app(EmailTemplateService::class)->override('winback', [
            'nama_user' => (string) ($notifiable->name ?? ''),
            'email' => (string) ($notifiable->email ?? ''),
            'no_hp' => (string) ($notifiable->no_hp ?? ''),
            'link' => route('login'),
        ], $default);
    }
}
