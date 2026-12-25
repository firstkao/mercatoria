<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // PRD 8.1 — Cloudflare Turnstile (custom VerifyTurnstile + TurnstileService, AMANDEMEN).
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret' => env('TURNSTILE_SECRET_KEY', env('TURNSTILE_SECRET')),
        // Recovery path: TURNSTILE_REQUIRED=false di .env mematikan kewajiban
        // walau secret belum diisi (config cache tetap membaca nilai ini).
        'required' => env('TURNSTILE_REQUIRED'),
    ],

    // Ongkir otomatis (RajaOngkir v1 / Komerce). Kredensial di .env supaya
    // tidak pernah ikut terekspos lewat halaman Settings atau log admin.
    // Host lama (api.rajaongkir.com/starter) sudah mati — jangan dihidupkan
    // lagi; semua endpoint kini di rajaongkir.komerce.id/api/v1.
    'rajaongkir' => [
        'key' => env('RAJAONGKIR_API_KEY'),
        'base_url' => env('RAJAONGKIR_BASE_URL', 'https://rajaongkir.komerce.id/api/v1'),
        'timeout' => (int) env('RAJAONGKIR_TIMEOUT', 8),
        // Tarif disimpan 10 menit: harga kurir tidak berubah tiap detik, dan
        // checkout memanggil summary berulang tiap pembeli ganti metode bayar.
        'cache_minutes' => (int) env('RAJAONGKIR_CACHE_MINUTES', 10),
    ],

    // PRD 9.5 — geo-IP lookup untuk share (stevebauman/location).
    'location' => [
        'driver' => env('LOCATION_DRIVER', 'ipinfo'),
        'token' => env('LOCATION_TOKEN'),
    ],

];
