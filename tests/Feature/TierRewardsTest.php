<?php

use App\Models\Setting;
use App\Models\UserVoucher;
use App\Services\User\UserTierService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Cache;

test('window bergulir: order lama 13 bulan tidak dihitung ke tier', function () {
    [$user, $customer] = tierUser();

    tierCountedOrder($user, 2500000, now()->subMonths(13)->toDateString());
    app(UserTierService::class)->applyTier($user);

    expect($customer->fresh()->tier)->toBe('classic')
        // lifetime tetap tercatat untuk Rank Pelanggan
        ->and((float) $customer->fresh()->total_belanja)->toBe(2500000.0);
});

test('projectedDrop menghitung tanggal turun tier dan defisitnya', function () {
    $service = app(UserTierService::class);

    // Gold: 2,5 jt dihitung 11,5 bulan lalu → keluar window ~15 hari lagi
    [$user, $customer] = tierUser();
    tierCountedOrder($user, 2500000, now()->subMonths(11)->subDays(15)->toDateString());
    $customer->update(['tier' => 'gold']);

    $drop = $service->projectedDrop($customer);

    expect($drop)->not->toBeNull()
        ->and($drop['date']->isAfter(now()->addDays(13)))->toBeTrue()
        ->and($drop['date']->isBefore(now()->addDays(17)))->toBeTrue()
        // setelah keluar, sum 0 → butuh 2.000.001 untuk kembali gold
        ->and($drop['deficit'])->toBe(2000001.0);

    // Silver tidak punya proyeksi turun
    [$user2, $customer2] = tierUser();
    expect($service->projectedDrop($customer2))->toBeNull();
});

test('voucher ulang tahun Mercatoria 14 Oktober hanya untuk Gold/Platinum MVP', function () {
    $this->travelTo('2026-10-14'); // tanggal pasti program (PRD 50.1)

    [$gold, $goldCustomer] = tierUser();
    $goldCustomer->update(['tier' => 'gold']);

    [$silver] = tierUser();

    // Platinum state Ex → gate: tidak dapat
    [$ex, $exCustomer] = tierUser();
    $exCustomer->update(['tier' => 'platinum', 'current_state' => 'Ex']);

    $this->artisan('reward:anniversary')->assertSuccessful();

    $goldCodes = UserVoucher::where('user_id', $gold->id)->get()->map(fn ($uv) => $uv->voucher->code)->all();

    expect($goldCodes)->toBe(['ANIV-G-2026-'.$gold->id])
        ->and(UserVoucher::where('user_id', $silver->id)->count())->toBe(0)
        ->and(UserVoucher::where('user_id', $ex->id)->count())->toBe(0);
});

test('voucher ulang tahun Mercatoria tidak dobel di tahun yang sama', function () {
    $this->travelTo('2026-10-14');

    [$gold, $goldCustomer] = tierUser();
    $goldCustomer->update(['tier' => 'gold']);

    $this->artisan('reward:anniversary');
    $this->artisan('reward:anniversary');

    expect(UserVoucher::where('user_id', $gold->id)->count())->toBe(1);
});

test('jadwal reward:anniversary terdaftar 14 Oktober 07:10', function () {
    $events = collect(app(Schedule::class)->events());
    $event = $events->first(fn ($e) => str_contains((string) $e->command, 'reward:anniversary'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('10 7 14 10 *')
        ->and($event->timezone)->toBe('Asia/Jakarta');
});

test('setting nominal 0 mematikan reward (via settings, tanpa kode)', function () {
    $this->travelTo('2026-10-14');

    [$gold, $goldCustomer] = tierUser();
    $goldCustomer->update(['tier' => 'gold']);

    Setting::updateOrCreate(
        ['key' => 'reward_anniversary_gold'],
        ['value' => '0', 'group' => 'tier', 'type' => 'int']
    );
    Cache::forget('app_settings_all');

    $this->artisan('reward:anniversary')->assertSuccessful();

    expect(UserVoucher::where('user_id', $gold->id)->count())->toBe(0);
});
