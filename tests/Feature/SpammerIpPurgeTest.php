<?php

use App\Models\SpammerIp;

test('spammer:purge-ips menghapus baris kedaluwarsa dan menyisakan yang aktif', function () {
    $expired = SpammerIp::query()->create([
        'ip_address' => '203.0.113.10',
        'device_fingerprint' => 'abc',
        'attempt_count' => 3,
        'last_attempt_at' => now()->subDays(40),
        'expires_at' => now()->subDay(),
    ]);

    $active = SpammerIp::query()->create([
        'ip_address' => '203.0.113.11',
        'device_fingerprint' => 'def',
        'attempt_count' => 1,
        'last_attempt_at' => now()->subHour(),
        'expires_at' => now()->addDays(30),
    ]);

    $this->artisan('spammer:purge-ips')->assertSuccessful();

    expect(SpammerIp::find($expired->id))->toBeNull()
        ->and(SpammerIp::find($active->id))->not->toBeNull();
});

test('spammer:purge-ips menyisakan baris tanpa expires_at (ban permanen)', function () {
    $permanent = SpammerIp::query()->create([
        'ip_address' => '203.0.113.12',
        'attempt_count' => 1,
        'last_attempt_at' => now()->subHour(),
        'expires_at' => null,
    ]);

    $this->artisan('spammer:purge-ips')->assertSuccessful();

    expect(SpammerIp::find($permanent->id))->not->toBeNull();
});
