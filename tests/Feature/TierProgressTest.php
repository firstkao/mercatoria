<?php

use App\Models\Customer;
use App\Models\User;
use App\Services\User\UserTierService;

test('progress tier berbasis window bergulir: current next persen dan sisa belanja', function () {
    $service = app(UserTierService::class);
    [$user, $customer] = tierUser();

    // Belum ada tier (window 0)
    $p = $service->progress($customer);
    expect($p['current_tier'])->toBeNull()
        ->and($p['next_tier'])->toBe('classic')
        ->and($p['progress_pct'])->toBe(0.0)
        ->and($p['belanja'])->toBe(0.0);

    // Classic menuju Silver (threshold 1jt) — 750 rb dalam window
    tierCountedOrder($user, 750000);
    $p = $service->progress($customer->fresh());
    expect($p['current_tier'])->toBe('classic')
        ->and($p['next_tier'])->toBe('silver')
        ->and($p['progress_pct'])->toBe(75.0)
        ->and($p['belanja_sisa'])->toBe(250001.0)
        ->and($p['belanja'])->toBe(750000.0);

    // Silver menuju Gold (1,5 jt dalam window): floor = ambang silver 1 jt
    tierCountedOrder($user, 750000);
    $p = $service->progress($customer->fresh());
    expect($p['current_tier'])->toBe('silver')
        ->and($p['next_tier'])->toBe('gold')
        ->and($p['progress_pct'])->toBe(50.0)
        ->and($p['belanja_sisa'])->toBe(500001.0);

    // Order yang sama setelah keluar window 12 bulan → kembali window 0
    \App\Models\Order::where('user_id', $user->id)->update(['tier_counted_at' => now()->subMonths(13)]);
    $p = $service->progress($customer->fresh());
    expect($p['current_tier'])->toBeNull()
        ->and($p['belanja'])->toBe(0.0);

    // Gold menuju Platinum (3 jt dalam window)
    \App\Models\Order::where('user_id', $user->id)->update(['tier_counted_at' => now()]);
    $customer->update(['tier' => 'gold']);
    tierCountedOrder($user, 1500000);
    $p = $service->progress($customer->fresh());
    expect($p['current_tier'])->toBe('gold')
        ->and($p['next_tier'])->toBe('platinum')
        ->and($p['belanja_sisa'])->toBe(2000001.0);

    // Platinum: bar penuh (1,5 + 1,5 + 2,5 = 5,5 jt > 5 jt)
    tierCountedOrder($user, 2500000);
    $customer->update(['tier' => 'platinum']);
    $p = $service->progress($customer->fresh());
    expect($p['current_tier'])->toBe('platinum')
        ->and($p['next_tier'])->toBeNull()
        ->and($p['progress_pct'])->toBe(100.0);
});

test('data progress dikirim ke dashboard user (basis window)', function () {
    [$user, $customer] = tierUser();
    tierCountedOrder($user, 1500000);

    $progress = $this->actingAs($user)->get('/dashboard')->assertOk()->viewData('tierProgress');

    expect($progress['current_tier'])->toBe('silver')
        ->and($progress['next_tier'])->toBe('gold')
        ->and($progress['progress_pct'])->toBe(50.0)
        ->and($progress['belanja_sisa'])->toBe(500001.0)
        // kunci lama tetap ada (kompatibel UI)
        ->and($progress['gold'])->toBe(2000000.0)
        // kunci baru AMANDEMEN v4.19
        ->and($progress['belanja'])->toBe(1500000.0)
        ->and($progress['window_months'])->toBe(12)
        ->and($progress['silver'])->toBe(1000000.0);
});
