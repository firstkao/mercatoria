<?php

use App\Models\Setting;
use App\Models\User;
use App\Services\Seo\Ga4EventService;
use App\Services\Seo\Ga4MeasurementProtocolService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

// Backlog AUDIT #23: event dari cron/console tidak punya browser penerima —
// dikirim server-side lewat Measurement Protocol (jalur web tetap queue <x-ga4>).

function enableGa4Mp(): void
{
    Setting::updateOrCreate(['key' => 'ga4_measurement_id'], ['value' => 'G-TEST123', 'type' => 'string', 'group' => 'seo']);
    Setting::updateOrCreate(['key' => 'ga4_api_secret'], ['value' => 'secret123', 'type' => 'string', 'group' => 'seo']);
    Cache::forget('app_settings_all');
}

test('event cron yang diizinkan dikirim ke Measurement Protocol', function () {
    enableGa4Mp();
    Http::fake(['*google-analytics.com*' => Http::response('', 204)]);
    $user = User::factory()->create(['no_hp' => '628000000003']);

    app(Ga4EventService::class)->track('user_notification_received', ['type' => 'coin_expired'], $user);

    Http::assertSent(function ($request) use ($user) {
        return str_contains($request->url(), 'mp/collect')
            && str_contains($request->url(), 'measurement_id=G-TEST123')
            && str_contains($request->url(), 'api_secret=secret123')
            && $request['client_id'] === 'cron.'.md5('cron|'.$user->id)
            && $request['events'][0]['name'] === 'user_notification_received'
            && $request['events'][0]['params']['type'] === 'coin_expired';
    });
});

test('event di luar daftar cron tidak dikirim server-side', function () {
    enableGa4Mp();
    Http::fake(['*google-analytics.com*' => Http::response('', 204)]);
    $user = User::factory()->create();

    app(Ga4EventService::class)->track('view_home', [], $user);

    Http::assertNothingSent();
});

test('tanpa measurement id / api secret tidak ada request keluar', function () {
    Http::fake(['*google-analytics.com*' => Http::response('', 204)]);
    $user = User::factory()->create();

    app(Ga4EventService::class)->track('coin_expired', [], $user);

    Http::assertNothingSent();
});

test('gagal jaringan tidak melempar exception (fire-and-forget)', function () {
    enableGa4Mp();
    Http::fake(['*google-analytics.com*' => Http::response('', 500)]);
    $user = User::factory()->create();

    $sent = app(Ga4MeasurementProtocolService::class)->send($user, 'coin_expired', []);

    expect($sent)->toBeFalse();
});
