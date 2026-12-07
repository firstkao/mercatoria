<?php

use App\Models\Order;
use App\Models\UserNotification;
use Illuminate\Console\Scheduling\Schedule;

test('customer:update-tier mengevaluasi tier dari window bergulir', function () {
    [$user, $customer] = tierUser();
    tierCountedOrder($user, 3000000); // > threshold gold 2jt, tier masih silver (belum dievaluasi)

    $this->artisan('customer:update-tier')->assertSuccessful();

    expect($customer->fresh()->tier)->toBe('gold');
});

test('customer:update-tier menurunkan tier yang keluar window (AMANDEMEN v4.19)', function () {
    [$user, $customer] = tierUser(['role' => 'customer']);
    $customer->update(['tier' => 'platinum']);
    tierCountedOrder($user, 100000);

    $this->artisan('customer:update-tier')->assertSuccessful();

    expect($customer->fresh()->tier)->toBe('classic');
});

test('nudge 30 hari juga untuk silver yang akan turun ke classic', function () {
    $this->travelTo(now());

    // Silver: satu order 1,5 jt dihitung 11,5 bulan lalu → keluar window ~15 hari
    [$user, $customer] = tierUser();
    tierCountedOrder($user, 1500000, now()->subMonths(11)->subDays(15)->toDateString());
    $customer->update(['tier' => 'silver']);

    $this->artisan('customer:update-tier')->assertSuccessful();

    expect(\App\Models\UserNotification::where('user_id', $user->id)->where('type', 'tier_nudge')->count())->toBe(1)
        // evaluasi tetap: window masih 1,5 jt → tetap silver
        ->and($customer->fresh()->tier)->toBe('silver');
});

test('nudge 30 hari terkirim untuk tier yang akan turun dan tidak dobel', function () {
    $this->travelTo(now()); // kunci waktu agar proyeksi stabil lintas detik

    // Gold: satu order 2,5 jt dihitung 11,5 bulan lalu → keluar window dalam ~15 hari
    [$user, $customer] = tierUser();
    tierCountedOrder($user, 2500000, now()->subMonths(11)->subDays(15)->toDateString());
    $customer->update(['tier' => 'gold']);

    $this->artisan('customer:update-tier')->assertSuccessful();

    $notif = UserNotification::where('user_id', $user->id)->where('type', 'tier_nudge')->first();
    expect($notif)->not->toBeNull()
        ->and($notif->message)->toContain('berakhir');

    // Jalankan lagi — tidak dobel (dedup per tanggal proyeksi)
    $this->artisan('customer:update-tier')->assertSuccessful();
    expect(UserNotification::where('user_id', $user->id)->where('type', 'tier_nudge')->count())->toBe(1);
});

test('nudge tidak dikirim untuk ONS/Blocked dan tier aman dari penurunan', function () {
    // Tier aman: order baru saja dihitung → proyeksi turun > 30 hari → tanpa nudge
    [$userA] = tierUser();
    tierCountedOrder($userA, 2500000);

    // ONS: proyeksi turun dekat tapi state tidak layak nudge
    [$userB, $customerB] = tierUser();
    tierCountedOrder($userB, 2500000, now()->subMonths(11)->subDays(15)->toDateString());
    $customerB->update(['tier' => 'gold', 'current_state' => 'ONS']);

    $this->artisan('customer:update-tier')->assertSuccessful();

    expect(UserNotification::where('type', 'tier_nudge')->count())->toBe(0)
        // evaluasi tetap jalan: tier ONS ikut dihitung dari window
        ->and(Order::where('user_id', $userB->id)->whereNotNull('tier_counted_at')->count())->toBe(1);
});

test('jadwal customer:update-tier terdaftar 02:30 asia jakarta', function () {
    $events = collect(app(Schedule::class)->events());
    $event = $events->first(fn ($e) => str_contains((string) $e->command, 'customer:update-tier'));

    expect($event->expression)->toBe('30 2 * * *')
        ->and($event->timezone)->toBe('Asia/Jakarta');
});
