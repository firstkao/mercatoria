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
            ->line('<p style="margin:0 0 18px;font-size:15px;line-height:1.6;text-align:center;">Halo '.e($notifiable->name ?? 'Admin').',<br>mohon verifikasi identitasmu terlebih dahulu.</p>')
            ->line('<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="border:1px solid #E1E4E8;border-radius:6px;padding:24px;background:#FFFFFF;"><p style="margin:0 0 16px;font-size:14px;line-height:1.6;">Berikut kode OTP admin Mercatoria kamu:</p><p style="margin:0 0 18px;text-align:center;"><span style="font-size:32px;font-weight:700;letter-spacing:10px;color:#26222F;">'.e($this->code).'</span></p><p style="margin:0 0 8px;font-size:14px;line-height:1.6;">Kode ini berlaku selama <strong>5 menit</strong> dan hanya dapat digunakan sekali.</p><p style="margin:0 0 16px;font-size:14px;line-height:1.6;"><strong>Mohon jangan bagikan kode ini kepada siapa pun</strong> — kami tidak akan pernah memintanya melalui telepon atau email.</p><p style="margin:0;font-size:14px;line-height:1.6;">Terima kasih,<br>Tim Mercatoria</p></td></tr></table><p style="margin:18px 0 0;font-size:13px;line-height:1.6;color:#757575;">Kamu menerima email ini karena kode OTP diminta untuk akun admin Mercatoria. Jika bukan kamu yang meminta, abaikan email ini.</p>');

        // PRD 24: template aktif meng-override default.
        return app(EmailTemplateService::class)->override('admin_otp', [
            'nama_user' => (string) ($notifiable->name ?? ''),
            'email' => (string) ($notifiable->email ?? ''),
            'no_hp' => (string) ($notifiable->no_hp ?? ''),
            'link' => $this->code,
        ], $default);
    }
}
