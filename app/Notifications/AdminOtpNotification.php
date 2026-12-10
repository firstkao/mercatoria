<?php

namespace App\Notifications;

use App\Services\Mail\EmailTemplateService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdminOtpNotification extends Notification
{
    /** Kode template email (konsistensi email_logs.template_code). */
    public string $emailTemplateCode = 'admin_otp';

    use Queueable;

    public function __construct(public string $code) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $default = (new MailMessage)
            ->from((string) setting('email_security', 'security@mercatoria.id'), 'Mercatoria Security')
            ->subject('Kode OTP Admin Mercatoria')
            ->line('Kode OTP kamu:<br><span style="display:inline-block;margin:10px 0;padding:10px 22px;font-size:30px;font-weight:700;letter-spacing:8px;color:#635EE2;background:#F4F5F7;border-radius:10px;">'.$this->code.'</span>')
            ->line('<strong>Berlaku 5 menit</strong> — jangan bagikan kode ini ke siapa pun.');

        // PRD 24: template aktif meng-override default.
        return app(EmailTemplateService::class)->override('admin_otp', [
            'nama_user' => (string) ($notifiable->name ?? ''),
            'email' => (string) ($notifiable->email ?? ''),
            'no_hp' => (string) ($notifiable->no_hp ?? ''),
            'link' => $this->code,
        ], $default);
    }
}
