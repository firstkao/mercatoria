<?php

namespace App\Services\Seo;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Measurement Protocol GA4 (server-side) — jalur event yang tidak punya
 * browser penerima: semuanya yang dipicu dari console/cron.
 *
 * Queue session flash (<x-ga4>) tetap satu-satunya jalur web; jalur ini
 * hanya aktif bila `ga4_measurement_id` DAN `ga4_api_secret` terisi.
 * Kirim fire-and-forget: gagal jaringan dicatat ke log, tidak pernah
 * membiarkan command cron gagal.
 */
class Ga4MeasurementProtocolService
{
    /** Endpoint MP v2. */
    private const ENDPOINT = 'https://www.google-analytics.com/mp/collect';

    /**
     * Event yang sah dikirim server-side (berasal dari cron/console).
     * Disetahukan supaya konteks web tidak dobel-kirim (web memakai gtag).
     */
    public const CRON_EVENTS = [
        'user_notification_received', 'role_upgraded_to_customer',
        'coin_expired', 'voucher_expired', 'cart_reminder_sent', 'order_hangus',
        'birthday_reward_received', 'crush_auto_deleted', 'state_warning_h7_sent',
    ];

    public function send(User $user, string $event, array $params = []): bool
    {
        $measurementId = (string) setting('ga4_measurement_id', '');
        $apiSecret = (string) setting('ga4_api_secret', '');

        if ($measurementId === '' || $apiSecret === '') {
            return false;
        }

        if (! in_array($event, self::CRON_EVENTS, true)) {
            return false;
        }

        $payload = [
            'client_id' => 'cron.'.md5('cron|'.$user->id),
            'events' => [[
                'name' => $event,
                'params' => array_map('strval', $params),
            ]],
        ];

        try {
            $response = Http::timeout(3)
                ->post(self::ENDPOINT."?measurement_id={$measurementId}&api_secret={$apiSecret}", $payload);

            if (! $response->successful()) {
                Log::warning('GA4 MP gagal', ['status' => $response->status(), 'event' => $event]);

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning('GA4 MP exception', ['event' => $event, 'error' => $e->getMessage()]);

            return false;
        }
    }
}
