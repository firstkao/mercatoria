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
            ->line('<p style="margin:0 0 20px;font-size:15px;line-height:1.6;text-align:center;">Halo '.e($notifiable->name ?? 'Admin').',<br>mohon verifikasi identitasmu terlebih dahulu.</p>')
            ->line('<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="border:1px solid #E1E4E8;border-radius:8px;padding:28px 24px;background:#FFFFFF;text-align:center;">'
                .'<p style="margin:0 0 14px;font-family:\'IBM Plex Mono\',Consolas,\'Courier New\',monospace;font-size:11px;font-weight:600;letter-spacing:3px;color:#757575;text-transform:uppercase;">Kode Verifikasi</p>'
                .'<p style="margin:0 0 18px;"><span style="display:inline-block;padding:14px 20px;border:1px solid #E1E4E8;border-radius:8px;background:#F7F7F7;font-family:\'IBM Plex Mono\',Consolas,\'Courier New\',monospace;font-size:36px;font-weight:700;line-height:1;letter-spacing:12px;text-indent:12px;color:#26222F;">'.e($this->code).'</span></p>'
                .'<p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Kode ini berlaku selama <strong>5 menit</strong> dan hanya dapat digunakan sekali.</p>'
                .'<p style="margin:0;font-size:14px;line-height:1.6;color:#9E2B25;"><strong>Mohon jangan bagikan kode ini kepada siapa pun</strong> — kami tidak akan pernah memintanya melalui telepon atau email.</p>'
                .'</td></tr></table><p style="margin:18px 0 0;font-size:13px;line-height:1.6;color:#757575;">Kamu menerima email ini karena kode OTP diminta untuk akun admin Mercatoria. Jika bukan kamu yang meminta, abaikan email ini.</p>');

        // PRD 24: template aktif meng-override default.
        return app(EmailTemplateService::class)->override('admin_otp', [
            'nama_user' => (string) ($notifiable->name ?? ''),
            'email' => (string) ($notifiable->email ?? ''),
            'no_hp' => (string) ($notifiable->no_hp ?? ''),
            'link' => $this->code,
        ], $default);
    }
}
