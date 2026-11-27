<?php

namespace App\Listeners;

use App\Models\EmailLog;
use Illuminate\Notifications\Events\NotificationSent;

class LogSentNotification
{
    /**
     * ER 35: catat setiap email terkirim (to, template, status) di email_logs.
     */
    public function handle(NotificationSent $event): void
    {
        if ($event->channel !== 'mail') {
            return;
        }

        // Pesan yang di-suppress kill-switch sudah dicatat sebagai
        // 'suppressed_maintenance' — jangan dicatat ganda sebagai 'sent'.
        $to = (string) $event->notifiable->routeNotificationFor('mail');
        $mail = method_exists($event->notification, 'toMail')
            ? $event->notification->toMail($event->notifiable)
            : null;
        $subject = (string) optional($mail)->subject;

        if (isset(SuppressCustomerEmailWhenPaused::$suppressed[SuppressCustomerEmailWhenPaused::signature($to, $subject)])) {
            return;
        }

        // Konsisten dengan jalur suppressed: template_code = kode template.
        // Kelas Notification yang memakai EmailTemplateService::override()
        // mendeklarasikan properti $emailTemplateCode; lainnya nama kelas.
        $templateCode = $event->notification->emailTemplateCode ?? class_basename($event->notification);

        EmailLog::create([
            'recipient_email' => substr((string) $event->notifiable->routeNotificationFor('mail'), 0, 255),
            'subject' => substr((string) optional($mail)->subject, 0, 255),
            'template_code' => substr((string) $templateCode, 0, 255),
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }
}
