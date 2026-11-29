<?php

use App\Models\Coin;
use App\Models\ShareClick;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Stevebauman\Location\Facades\Location;
use Stevebauman\Location\Position;

/**
 * PRD 9.5 + P1 #14: 5 koin per IP unik per link ke pemilik kode ref.
 */
test('share produk memberi 5 koin per ip unik', function () {
    Http::fake();
    $owner = User::factory()->create();
    $visitor = User::factory()->create();
    Coin::factory()->create(['user_id' => $owner->id, 'balance' => 0]);
    $product = productFinal255();

    $position = new Position;
    $position->countryCode = 'ID';
    Location::fake(['103.28.12.1' => $position]);

    foreach ([1, 2] as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => '103.28.12.1'])
            ->actingAs($visitor)
            ->get("/{$product->game->slug}/{$product->slug}?ref={$owner->referral_code}")
            ->assertOk();
    }

    // IP sama → koin hanya sekali
    expect(Coin::where('user_id', $owner->id)->value('balance'))->toBe(5)
        ->and(ShareClick::count())->toBe(1);
});

test('share dari ip berbeda menambah koin lagi', function () {
    Http::fake();
    $owner = User::factory()->create();
    $visitor = User::factory()->create();
    Coin::factory()->create(['user_id' => $owner->id, 'balance' => 0]);
    $product = productFinal255();

    $id = new Position;
    $id->countryCode = 'ID';

    Location::fake(['103.28.12.1' => $id, '103.28.12.2' => $id]);

    $this->withServerVariables(['REMOTE_ADDR' => '103.28.12.1'])
        ->actingAs($visitor)
        ->get("/{$product->game->slug}/{$product->slug}?ref={$owner->referral_code}");
    $this->withServerVariables(['REMOTE_ADDR' => '103.28.12.2'])
        ->actingAs($visitor)
        ->get("/{$product->game->slug}/{$product->slug}?ref={$owner->referral_code}");

    expect(Coin::where('user_id', $owner->id)->value('balance'))->toBe(10)
        ->and(ShareClick::count())->toBe(2);
});

test('ip luar indonesia tidak dapat koin', function () {
    Http::fake();
    $owner = User::factory()->create();
    $visitor = User::factory()->create();
    Coin::factory()->create(['user_id' => $owner->id, 'balance' => 0]);
    $product = productFinal255();

    $us = new Position;
    $us->countryCode = 'US';
    Location::fake(['8.8.8.8' => $us]);

    $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])
        ->actingAs($visitor)
        ->get("/{$product->game->slug}/{$product->slug}?ref={$owner->referral_code}")
        ->assertOk();

    expect(Coin::where('user_id', $owner->id)->value('balance'))->toBe(0)
        ->and(ShareClick::count())->toBe(1); // klik tetap tercatat untuk analitik
});
