<?php

namespace App\Services\User;

use App\Models\User;
use App\Models\UserNotification;

class UserNotificationService
{
    /**
     * Buat notifikasi bell user (PRD 43).
     */
    public function notify(User $user, string $type, string $title, ?string $targetUrl = null, ?string $message = null): UserNotification
    {
        $notification = UserNotification::create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'target_url' => $targetUrl,
            'is_read' => false,
        ]);

        // PRD 38: bell user menerima notifikasi (dari konteks web; cron dibuang).
        app(\App\Services\Seo\Ga4EventService::class)->track('user_notification_received', [
            'type' => $type,
        ]);

        return $notification;
    }
}
