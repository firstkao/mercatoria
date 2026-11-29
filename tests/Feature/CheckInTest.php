<?php

use App\Models\Coin;
use App\Models\CoinTransaction;
use App\Models\User;
use App\Models\UserCheckin;
use App\Services\User\CheckInService;
use Illuminate\Support\Carbon;

// Tanggal tetap biar logika tanggal-WIB tidak goyah lintas tengah malam.
beforeEach(function () {
    $this->travelTo(Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta'));
});

function seedCheckin(User $user, string ...$dates): void
{
    foreach ($dates as $date) {
        UserCheckin::create(['user_id' => $user->id, 'checkin_date' => $date]);
    }
}

test('absen pertama memberi +1 koin dan streak 1', function () {
    $user = User::factory()->create();

    $result = app(CheckInService::class)->checkIn($user);

    expect($result['already'])->toBeFalse()
        ->and($result['streak'])->toBe(1)
        ->and($result['day_in_cycle'])->toBe(1)
        ->and($result['gained'])->toBe(1)
        ->and(Coin::where('user_id', $user->id)->value('balance'))->toBe(1)
        ->and(CoinTransaction::where('user_id', $user->id)->where('type', 'earned_checkin')->count())->toBe(1)
        ->and(UserCheckin::where('user_id', $user->id)->count())->toBe(1);
});

test('absen kedua di hari yang sama tidak menambah koin (idempotent)', function () {
    $user = User::factory()->create();
    $service = app(CheckInService::class);

    $service->checkIn($user);
    $second = $service->checkIn($user);

    expect($second['already'])->toBeTrue()
        ->and(Coin::where('user_id', $user->id)->value('balance'))->toBe(1)
        ->and(CoinTransaction::where('user_id', $user->id)->where('type', 'earned_checkin')->count())->toBe(1)
        ->and(UserCheckin::where('user_id', $user->id)->count())->toBe(1);
});

test('hari ke-7 beruntun dapat +1 base dan +3 bonus (total hari itu 4)', function () {
    $user = User::factory()->create();
    // 6 hari beruntun sebelum hari ini (25–30 Nov), absen hari ini jadi hari ke-7.
    seedCheckin(
        $user,
        '2026-11-25', '2026-11-26', '2026-11-27',
        '2026-11-28', '2026-11-29', '2026-11-30',
    );

    $result = app(CheckInService::class)->checkIn($user);

    expect($result['streak'])->toBe(7)
        ->and($result['day_in_cycle'])->toBe(7)
        ->and($result['gained'])->toBe(4)
        ->and(Coin::where('user_id', $user->id)->value('balance'))->toBe(4)
        ->and(CoinTransaction::where('user_id', $user->id)->where('type', 'earned_checkin')->count())->toBe(1)
        ->and(CoinTransaction::where('user_id', $user->id)->where('type', 'earned_checkin_bonus')->where('amount', 3)->count())->toBe(1);
});

test('hari ke-8 cycle balik ke hari 1 tanpa bonus', function () {
    $user = User::factory()->create();
    seedCheckin(
        $user,
        '2026-11-24', '2026-11-25', '2026-11-26', '2026-11-27',
        '2026-11-28', '2026-11-29', '2026-11-30',
    );

    $result = app(CheckInService::class)->checkIn($user);

    expect($result['streak'])->toBe(8)
        ->and($result['day_in_cycle'])->toBe(1)
        ->and($result['gained'])->toBe(1)
        ->and(CoinTransaction::where('user_id', $user->id)->where('type', 'earned_checkin_bonus')->exists())->toBeFalse();
});

test('bolong satu hari mereset streak ke 1', function () {
    $user = User::factory()->create();
    // 26 & 27 Nov terisi, 28–30 Nov bolong → hari ini streak mulai dari 1 lagi.
    seedCheckin($user, '2026-11-25', '2026-11-26', '2026-11-27');

    $result = app(CheckInService::class)->checkIn($user);

    expect($result['streak'])->toBe(1)
        ->and($result['day_in_cycle'])->toBe(1)
        ->and($result['gained'])->toBe(1);
});

test('status menampilkan streak sampai kemarin saat belum absen hari ini', function () {
    $user = User::factory()->create();
    seedCheckin($user, '2026-11-28', '2026-11-29', '2026-11-30');

    $status = app(CheckInService::class)->status($user);

    expect($status['checked_in_today'])->toBeFalse()
        ->and($status['streak'])->toBe(3)
        ->and($status['day_in_cycle'])->toBe(3);
});

test('HTTP POST absen memberi koin dan idempotent untuk dobel klik', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('checkin.store'), [], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('gained', 1);

    // Dobel klik / refresh paksa: tetap satu koin.
    $this->actingAs($user)->post(route('checkin.store'), [], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('already', true);

    expect(Coin::where('user_id', $user->id)->value('balance'))->toBe(1)
        ->and(UserCheckin::where('user_id', $user->id)->count())->toBe(1);
});

test('tamu tidak bisa absen (wajib login)', function () {
    $this->post(route('checkin.store'))->assertRedirect(route('login'));
});

test('koin absen ikut daftar kedaluwarsa & pengingat (tipe earned)', function () {
    $user = User::factory()->create();
    seedCheckin(
        $user,
        '2026-11-25', '2026-11-26', '2026-11-27',
        '2026-11-28', '2026-11-29', '2026-11-30',
    );
    app(CheckInService::class)->checkIn($user); // hari ke-7: base + bonus

    $base = CoinTransaction::where('user_id', $user->id)->where('type', 'earned_checkin')->first();
    $bonus = CoinTransaction::where('user_id', $user->id)->where('type', 'earned_checkin_bonus')->first();

    expect($base->expired_at)->not->toBeNull()
        ->and($base->typeLabel())->toBe('Koin Absen Harian')
        ->and($bonus->expired_at)->not->toBeNull()
        ->and($bonus->typeLabel())->toBe('Bonus Absen 7 Hari');
});
