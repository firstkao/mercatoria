<?php

use App\Http\Middleware\VerifyTurnstile;
use App\Models\User;
use Illuminate\Support\Carbon;

test('cookie remember-me berlaku 30 hari, bukan 5 tahun default laravel', function () {
    $user = User::factory()->create([
        'email' => 'remember@test.id',
        'password' => bcrypt('rahasia-123'),
        'role' => 'customer',
    ]);

    $this->withoutMiddleware([VerifyTurnstile::class]);

    $response = $this->post('/login', [
        'email' => 'remember@test.id',
        'password' => 'rahasia-123',
        'remember' => '1',
    ]);

    $setCookie = collect($response->headers->all('set-cookie'))
        ->first(fn ($h) => str_contains($h, 'remember_web'));

    expect($setCookie)->not->toBeNull();

    preg_match('/expires=([^;]+)/', $setCookie, $m);
    $expires = Carbon::parse($m[1]);

    // 29–31 hari (margin jam server/jam cookie).
    $days = now()->diffInDays($expires);
    expect($days)->toBeGreaterThanOrEqual(28.0)
        ->and($days)->toBeLessThanOrEqual(31.0);
});
