<?php

use App\Models\Spammer;
use App\Models\User;
use App\Models\Customer;
use Illuminate\Support\Facades\Notification;

/*
 * Keputusan pemilik 8 Des 2026 (anti-manfaat-web): setiap purge Sócio dihitung
 * per identitas (email ATAU no HP); 3x purge = spammer permanen. Hitungan di
 * kolom `purge_strikes` TERPISAH dari `unblock_count` (angka buka-blokir admin,
 * PRD 10.4) — unblock admin tidak menaikkan hitungan purge, dan membebaskan
 * identitas me-reset hitungan purge ke nol.
 */

function purgeStrikeUser(string $email, string $noHp): array
{
    $user = User::factory()->create(['email' => $email, 'no_hp' => $noHp]);
    Customer::factory()->create([
        'user_id' => $user->id,
        'reseller_status' => 'aktif',
        'reseller_acc_at' => now()->subDays(30),
    ]);

    return [$user, $user->email, $user->no_hp];
}

test('purge ke-1 & ke-2: watchlist (tidak memblokir), purge ke-3: spammer permanen', function () {
    Notification::fake();
    setSettings(['reseller_purge_days' => '14']);

    // Purge #1 — identitas baru: baris watchlist, hitungan 1.
    [$user1, $email, $noHp] = purgeStrikeUser('strikes@example.com', '628123450001');
    $this->artisan('reseller:purge-inactive')->assertSuccessful();
    expect(User::find($user1->id))->toBeNull();

    $spammer = Spammer::where('email', $email)->firstOrFail();
    expect($spammer->status)->toBe(Spammer::STATUS_WATCHLIST)
        ->and($spammer->purge_strikes)->toBe(1)
        ->and($spammer->unblock_count)->toBe(0) // TIDAK menumpuk angka unblock admin.
        // Watchlist tidak memblokir — identitas masih boleh dipakai daftar lagi.
        ->and(Spammer::blocksIdentity($email, $noHp))->toBeFalse();

    // Purge #2 — daftar ulang (email sama): hitungan 2, masih watchlist.
    [$user2] = purgeStrikeUser($email, $noHp);
    $this->artisan('reseller:purge-inactive')->assertSuccessful();
    expect(User::find($user2->id))->toBeNull();

    $spammer->refresh();
    expect($spammer->purge_strikes)->toBe(2)
        ->and($spammer->status)->toBe(Spammer::STATUS_WATCHLIST)
        ->and(Spammer::blocksIdentity($email, $noHp))->toBeFalse();

    // Purge #3 — daftar ulang lagi: blocked permanen + bell admin.
    [$user3] = purgeStrikeUser($email, $noHp);
    $this->artisan('reseller:purge-inactive')->assertSuccessful();
    expect(User::find($user3->id))->toBeNull();

    $spammer->refresh();
    expect($spammer->purge_strikes)->toBe(3)
        ->and($spammer->status)->toBe(Spammer::STATUS_BLOCKED)
        ->and($spammer->banned_at)->not->toBeNull()
        ->and(Spammer::blocksIdentity($email, $noHp))->toBeTrue();
});

test('identitas yang ganti email tapi pakai no HP sama tetap ketebak strike-nya', function () {
    Notification::fake();
    setSettings(['reseller_purge_days' => '14']);

    [$user1, $email1] = purgeStrikeUser('rotasi-a@example.com', '628123450002');
    $this->artisan('reseller:purge-inactive')->assertSuccessful();
    expect(User::find($user1->id))->toBeNull();

    // Daftar ulang dengan EMAIL BEDA, no HP sama.
    [$user2, $email2] = purgeStrikeUser('rotasi-b@example.com', '628123450002');
    $this->artisan('reseller:purge-inactive')->assertSuccessful();
    expect(User::find($user2->id))->toBeNull();

    // Ganti email lagi → strike #3 dari sisi no HP.
    [$user3] = purgeStrikeUser('rotasi-c@example.com', '628123450002');
    $this->artisan('reseller:purge-inactive')->assertSuccessful();
    expect(User::find($user3->id))->toBeNull();

    $spammer = Spammer::where('no_hp', '628123450002')->firstOrFail();
    expect($spammer->status)->toBe(Spammer::STATUS_BLOCKED)
        ->and(Spammer::blocksIdentity('rotasi-c@example.com', '628123450002'))->toBeTrue();
});

test('unblock admin me-reset hitungan purge — strike berikutnya mulai dari 1 lagi', function () {
    Notification::fake();
    setSettings(['reseller_purge_days' => '14']);
    $admin = User::factory()->admin()->create();

    [$user1, $email, $noHp] = purgeStrikeUser('reset-strikes@example.com', '628123450003');
    $this->artisan('reseller:purge-inactive')->assertSuccessful();
    $spammer = Spammer::where('email', $email)->firstOrFail();
    expect($spammer->purge_strikes)->toBe(1);

    $this->actingAs($admin)->post(route('office.spammers.unblock', $spammer))
        ->assertRedirect();

    $spammer->refresh();
    expect($spammer->status)->toBe(Spammer::STATUS_WATCHLIST)
        ->and($spammer->unblock_count)->toBe(1)
        ->and($spammer->purge_strikes)->toBe(0); // Reset oleh keputusan admin.

    // Purge berikutnya = strike #1 dari nol — masih watchlist, belum blocked.
    [$user2] = purgeStrikeUser($email, $noHp);
    $this->artisan('reseller:purge-inactive')->assertSuccessful();
    expect(User::find($user2->id))->toBeNull();

    $spammer->refresh();
    expect($spammer->purge_strikes)->toBe(1)
        ->and($spammer->status)->toBe(Spammer::STATUS_WATCHLIST)
        ->and(Spammer::blocksIdentity($email, $noHp))->toBeFalse();
});

test('identitas yang sudah blocked tidak ditulis ulang oleh purge berikutnya', function () {
    Notification::fake();
    setSettings(['reseller_purge_days' => '14']);

    // Baris blocked yang sudah ada (mis. manual admin / pipe daftar-lolo).
    Spammer::create([
        'email' => 'sudah-blok@example.com',
        'no_hp' => '628123450004',
        'reason' => Spammer::REASON_MANUAL,
        'status' => Spammer::STATUS_BLOCKED,
        'unblock_count' => 0,
        'banned_at' => now()->subWeek(),
    ]);

    [$user] = purgeStrikeUser('sudah-blok@example.com', '628123450004');
    $this->artisan('reseller:purge-inactive')->assertSuccessful();
    expect(User::find($user->id))->toBeNull();

    $spammer = Spammer::where('email', 'sudah-blok@example.com')->firstOrFail();
    expect($spammer->reason)->toBe(Spammer::REASON_MANUAL) // TIDAK ditimpa.
        ->and($spammer->purge_strikes)->toBe(0) // Strike tidak menumpuk.
        ->and($spammer->banned_at->isSameWeek(now()->subWeek()))->toBeTrue();
});
