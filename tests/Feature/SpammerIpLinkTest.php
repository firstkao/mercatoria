<?php

use App\Models\Spammer;
use App\Models\SpammerIp;
use App\Models\User;

/**
 * P1 #17: percobaan dari identitas ter-block ditautkan ke baris spammers-nya,
 * dan halaman admin menampilkan IP terkait yang masih ter-ban di baris identitas.
 */
function blockedSpammer(array $overrides = []): Spammer
{
    return Spammer::create(array_merge([
        'email' => 'linked@example.com',
        'no_hp' => '628111222333',
        'reason' => Spammer::REASON_AUTO_BAN,
        'status' => Spammer::STATUS_BLOCKED,
        'unblock_count' => 0,
        'banned_at' => now(),
    ], $overrides));
}

test('login dengan identitas ter-block menautkan IP ke spammer-nya', function () {
    $spammer = blockedSpammer();

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.50'])
        ->post('/login', ['email' => $spammer->email, 'password' => 'password'])
        ->assertSessionHasErrors();

    $row = SpammerIp::query()->where('spammer_id', $spammer->id)->first();

    expect($row)->not->toBeNull()
        ->and($row->ip_address)->toBe('203.0.113.50')
        ->and($row->attempt_count)->toBe(1);
});

test('register dengan no HP ter-block ikut menautkan IP ke spammer-nya', function () {
    $spammer = blockedSpammer(['email' => 'lain@example.com']);

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.51'])
        ->post('/register', [
            'name' => 'Coba',
            'tgl_lahir' => '1998-01-01',
            'no_hp' => '08111222333',
            'email' => 'baru@example.com',
            'provinsi' => 'DKI Jakarta',
            'kota' => 'Jakarta Selatan',
            'kecamatan' => 'Kebayoran Baru',
            'alamat' => 'Jalan Coba No. 1',
            'kode_pos' => '12120',
            'password' => 'password-rahasia-1',
            'password_confirmation' => 'password-rahasia-1',
            'agree_tnc' => '1',
            'agree_privacy' => '1',
        ])->assertSessionHasErrors('no_hp');

    expect(SpammerIp::query()->where('spammer_id', $spammer->id)->exists())->toBeTrue();
});

test('halaman spammers menampilkan IP terkait yang masih ter-ban', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $spammer = blockedSpammer();

    SpammerIp::create([
        'ip_address' => '203.0.113.77',
        'attempt_count' => 3,
        'last_attempt_at' => now()->subHour(),
        'expires_at' => now()->addDays(30),
        'spammer_id' => $spammer->id,
    ]);

    $html = $this->actingAs($admin)
        ->get(route('office.spammers.index'))
        ->assertOk()
        ->getContent();

    expect(str_contains($html, '203.0.113.77'))->toBeTrue()
        ->and(str_contains($html, 'Bebaskan'))->toBeTrue();
});

test('halaman spammers tidak menampilkan IP terkait yang kedaluwarsa', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $spammer = blockedSpammer();

    SpammerIp::create([
        'ip_address' => '203.0.113.88',
        'attempt_count' => 1,
        'last_attempt_at' => now()->subDays(31),
        'expires_at' => now()->subDay(),
        'spammer_id' => $spammer->id,
    ]);

    // IP kedaluwarsa tetap muncul di tabel global bawah (memakai limit 50 tanpa
    // filter), tapi bagian "IP terkait" di baris identitas tidak boleh memuatnya.
    $html = $this->actingAs($admin)
        ->get(route('office.spammers.index'))
        ->assertOk()
        ->getContent();

    expect(str_contains($html, 'IP terkait'))->toBeFalse()
        ->and(str_contains($html, '203.0.113.88'))->toBeTrue();
});

test('recordAttempt tanpa spammerId tetap berfungsi (kompatibel lama)', function () {
    SpammerIp::recordAttempt('203.0.113.99', 'ua-test');

    expect(SpammerIp::query()->where('ip_address', '203.0.113.99')->first()->spammer_id)->toBeNull();
});
