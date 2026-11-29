<?php

use App\Models\Coin;
use App\Models\CoinTransaction;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\User\CoinWalletService;

test('koin expired 1 tahun dihapus dari saldo', function () {
    $user = User::factory()->create();
    Coin::factory()->create(['user_id' => $user->id, 'balance' => 3000]);

    CoinTransaction::create([
        'user_id' => $user->id,
        'type' => 'earned_order',
        'amount' => 3000,
        'balance_after' => 3000,
        'expired_at' => now()->subDay(),
    ]);

    $this->artisan('coin:expire')->assertSuccessful();

    expect(Coin::where('user_id', $user->id)->value('balance'))->toBe(0)
        ->and(CoinTransaction::where('user_id', $user->id)->where('type', 'expired')->exists())->toBeTrue();
});

test('koin belum expired tetap aktif', function () {
    $user = User::factory()->create();
    Coin::factory()->create(['user_id' => $user->id, 'balance' => 3000]);

    CoinTransaction::create([
        'user_id' => $user->id,
        'type' => 'earned_order',
        'amount' => 3000,
        'balance_after' => 3000,
        'expired_at' => now()->addMonth(),
    ]);

    $this->artisan('coin:expire')->assertSuccessful();

    expect(Coin::where('user_id', $user->id)->value('balance'))->toBe(3000);
});

test('cron expiry notify memberi peringatan di hari h-30', function () {
    $user = User::factory()->create();

    CoinTransaction::create([
        'user_id' => $user->id,
        'type' => 'earned_order',
        'amount' => 1000,
        'balance_after' => 1000,
        'expired_at' => today()->addDays(30),
    ]);

    $this->artisan('coin:expiry-notify')->assertSuccessful();

    expect(UserNotification::where('user_id', $user->id)->where('type', 'coin_expiring')->exists())->toBeTrue();
});

test('pengingat koin hanya di h-30, h-7, dan h-1 — bukan tiap hari', function () {
    $user = User::factory()->create();

    CoinTransaction::create([
        'user_id' => $user->id,
        'type' => 'earned_order',
        'amount' => 1000,
        'balance_after' => 1000,
        'expired_at' => today()->addDays(31),
    ]);

    // Hari ini (H-32): belum masuk jendela apa pun — tidak ada notifikasi.
    $this->artisan('coin:expiry-notify')->assertSuccessful();
    expect(UserNotification::where('user_id', $user->id)->count())->toBe(0);

    // Pindahkan lot ke H-7: notifikasi muncul, dan hanya satu per jendela.
    CoinTransaction::query()->update(['expired_at' => today()->addDays(7)]);
    $this->artisan('coin:expiry-notify')->assertSuccessful();
    $this->artisan('coin:expiry-notify')->assertSuccessful(); // dedup di hari yang sama
    expect(UserNotification::where('user_id', $user->id)->where('title', 'like', '%7 hari%')->count())->toBe(1);

    // Lot di hari yang bukan jendela (H-5) tidak dinotifikasi.
    UserNotification::query()->delete();
    CoinTransaction::query()->update(['expired_at' => today()->addDays(5)]);
    $this->artisan('coin:expiry-notify')->assertSuccessful();
    expect(UserNotification::where('user_id', $user->id)->count())->toBe(0);
});

test('koin refund dan hadiah admin ikut diingatkan & ikut kedaluwarsa', function () {
    $user = User::factory()->create();
    Coin::factory()->create(['user_id' => $user->id, 'balance' => 750]);

    CoinTransaction::create([
        'user_id' => $user->id,
        'type' => 'refund_returned',
        'amount' => 500,
        'balance_after' => 500,
        'expired_at' => today()->addDays(30),
    ]);
    CoinTransaction::create([
        'user_id' => $user->id,
        'type' => 'admin_gift',
        'amount' => 250,
        'balance_after' => 750,
        'expired_at' => today()->addDays(1),
    ]);

    $this->artisan('coin:expiry-notify')->assertSuccessful();

    expect(UserNotification::where('user_id', $user->id)->where('type', 'coin_expiring')->count())->toBe(2);

    // coin:expire memproses kedua tipe (dulu dikecualikan) — majukan expired_at.
    CoinTransaction::whereIn('type', ['refund_returned', 'admin_gift'])
        ->update(['expired_at' => now()->subDay()]);
    $this->artisan('coin:expire')->assertSuccessful();

    // Saldo user tinggal 0 — kedua lot sudah dipotong.
    expect((int) Coin::where('user_id', $user->id)->value('balance'))->toBe(0)
        ->and(CoinTransaction::where('type', 'expired')->count())->toBe(2);
});

test('koin refund mempertahankan masa berlaku asli lot paling cepat kedaluwarsa', function () {
    $user = User::factory()->create();

    // Lot aktif paling cepat kedaluwarsa: 100 hari lagi.
    CoinTransaction::create([
        'user_id' => $user->id,
        'type' => 'earned_order',
        'amount' => 3000,
        'balance_after' => 3000,
        'expired_at' => today()->addDays(100),
    ]);

    // Kredit refund memakai masa berlaku lot itu, bukan +365 hari.
    $tx = app(CoinWalletService::class)->credit(
        $user,
        500,
        null,
        CoinTransaction::TYPE_REFUND_RETURNED,
        'Pengembalian koin dari refund order MER-0001',
        today()->addDays(100)
    );

    expect($tx->expired_at->toDateString())->toBe(today()->addDays(100)->toDateString());

    // Tanpa lot aktif = fallback 365 hari.
    CoinTransaction::query()->update(['expired_at' => now()->subDay()]);
    $tx2 = app(CoinWalletService::class)->credit(
        $user,
        100,
        null,
        CoinTransaction::TYPE_REFUND_RETURNED,
        'Pengembalian koin dari refund order MER-0002',
        null
    );

    expect($tx2->expired_at->greaterThan(today()->addDays(300)))->toBeTrue();
});
