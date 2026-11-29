<?php

use App\Models\Coin;
use App\Models\ShareClick;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Stevebauman\Location\Facades\Location;
use Stevebauman\Location\Position;

function fakePosition(string $ip, string $countryCode): Position
{
    $position = new Position;
    $position->countryCode = $countryCode;

    return $position;
}

/**
 * PRD 9.5 + P1 #14: koin share 5 per IP unik per link, ke PEMILIK kode ref,
 * hanya IP Indonesia. Klik IP luar negeri tetap tercatat untuk analitik.
 */
test('geo ip indonesia memberi koin share ke pemilik kode ref', function () {
    Http::fake();

    $owner = User::factory()->create();
    $visitor = User::factory()->create();
    Coin::factory()->create(['user_id' => $owner->id, 'balance' => 0]);
    $product = productFinal255();

    Location::fake(['103.28.12.1' => fakePosition('103.28.12.1', 'ID')]);

    $this->withServerVariables(['REMOTE_ADDR' => '103.28.12.1'])
        ->actingAs($visitor)
        ->get("/{$product->game->slug}/{$product->slug}?ref={$owner->referral_code}")
        ->assertOk();

    expect(Coin::where('user_id', $owner->id)->value('balance'))->toBe(5)
        ->and(ShareClick::first()->user_id)->toBe($owner->id);
});

test('geo ip luar negeri tidak memberi koin tapi klik tercatat', function () {
    Http::fake();

    $owner = User::factory()->create();
    $visitor = User::factory()->create();
    Coin::factory()->create(['user_id' => $owner->id, 'balance' => 0]);
    $product = productFinal255();

    Location::fake(['8.8.8.8' => fakePosition('8.8.8.8', 'US')]);

    $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])
        ->actingAs($visitor)
        ->get("/{$product->game->slug}/{$product->slug}?ref={$owner->referral_code}")
        ->assertOk();

    expect(Coin::where('user_id', $owner->id)->value('balance'))->toBe(0)
        ->and(ShareClick::count())->toBe(1);
});

test('klik ip sama tidak menggandakan koin', function () {
    Http::fake();

    $owner = User::factory()->create();
    $visitor = User::factory()->create();
    Coin::factory()->create(['user_id' => $owner->id, 'balance' => 0]);
    $product = productFinal255();

    Location::fake(['103.28.12.1' => fakePosition('103.28.12.1', 'ID')]);

    foreach ([1, 2] as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => '103.28.12.1'])
            ->actingAs($visitor)
            ->get("/{$product->game->slug}/{$product->slug}?ref={$owner->referral_code}")
            ->assertOk();
    }

    expect(Coin::where('user_id', $owner->id)->value('balance'))->toBe(5)
        ->and(ShareClick::count())->toBe(1);
});
