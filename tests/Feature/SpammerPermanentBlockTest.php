<?php

use App\Models\Customer;
use App\Models\Spammer;
use App\Models\SpammerIp;
use App\Models\User;

function spammerRow(array $overrides = []): Spammer
{
    return Spammer::create(array_merge([
        'email' => 'spam@example.com',
        'no_hp' => '628111111111',
        'reason' => Spammer::REASON_AUTO_BAN,
        'status' => Spammer::STATUS_BLOCKED,
        'unblock_count' => 0,
        'banned_at' => now(),
    ], $overrides));
}

test('unblock pertama menaikkan hitungan dan membuka identitas', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $spammer = spammerRow();

    $this->actingAs($admin)
        ->post(route('office.spammers.unblock', $spammer))
        ->assertSessionHas('status');

    expect($spammer->fresh()->status)->toBe(Spammer::STATUS_WATCHLIST)
        ->and($spammer->fresh()->unblock_count)->toBe(1);
});

test('unblock ditolak setelah batas 2x', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $spammer = spammerRow(['unblock_count' => Spammer::MAX_UNBLOCK]);

    $this->actingAs($admin)
        ->post(route('office.spammers.unblock', $spammer))
        ->assertSessionHas('error');

    expect($spammer->fresh()->status)->toBe(Spammer::STATUS_BLOCKED)
        ->and($spammer->fresh()->unblock_count)->toBe(Spammer::MAX_UNBLOCK);
});

test('identitas terkunci lagi saat grace habis tanpa order', function () {
    $user = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'email' => 'spam@example.com']);

    $customer = Customer::factory()->create([
        'user_id' => $user->id,
        'current_state' => 'Grace',
        'unblock_count' => 1,
        'unblock_grace_until' => now()->subDay(),
    ]);
    $customer->forceFill(['email' => 'spam@example.com', 'no_hp' => '628111111111'])->save();

    $spammer = spammerRow(['status' => Spammer::STATUS_WATCHLIST, 'unblock_count' => 1]);

    $this->artisan('spammer:recheck-grace')->assertSuccessful();

    expect($customer->fresh()->current_state)->toBe('Blocked')
        ->and($customer->fresh()->unblock_count)->toBe(2)
        ->and($spammer->fresh()->status)->toBe(Spammer::STATUS_BLOCKED);
});

test('admin bisa membebaskan satu IP terban', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $ban = SpammerIp::create(['ip_address' => '203.0.113.55', 'attempt_count' => 2, 'expires_at' => now()->addDay()]);

    $this->actingAs($admin)
        ->delete(route('office.spammers.ips.destroy', $ban))
        ->assertSessionHas('status');

    expect(SpammerIp::whereKey($ban->id)->exists())->toBeFalse();
});

test('halaman spammers menampilkan IP terban dan penanda permanen', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    spammerRow(['unblock_count' => Spammer::MAX_UNBLOCK]);
    SpammerIp::create(['ip_address' => '203.0.113.77', 'attempt_count' => 4, 'expires_at' => now()->addDay()]);

    $this->actingAs($admin)
        ->get(route('office.spammers.index'))
        ->assertOk()
        ->assertSee('IP Terban')
        ->assertSee('203.0.113.77')
        ->assertSee('Permanen');
});
