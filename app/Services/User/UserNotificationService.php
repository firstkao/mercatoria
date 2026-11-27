<?php

namespace App\Services\User;

use App\Models\User;
use App\Models\UserNotification;
use App\Services\Seo\Ga4EventService;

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

        // PRD 38: bell user menerima notifikasi. Dari web masuk queue <x-ga4>;
        // dari cron diteruskan ke Measurement Protocol (backlog #23).
        app(Ga4EventService::class)->track('user_notification_received', [
            'type' => $type,
        ], $user);

        return $notification;
    }
}
