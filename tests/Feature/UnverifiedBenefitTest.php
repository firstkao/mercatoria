<?php

use App\Models\Coin;
use App\Models\ShareClick;
use App\Models\User;
use App\Models\UserCheckin;
use Illuminate\Support\Facades\Http;
use Stevebauman\Location\Facades\Location;
use Stevebauman\Location\Position;

/*
 * Keputusan pemilik 8 Des 2026: akun yang BELUM verifikasi email “tidak bisa
 * ngapa-ngapain” — tidak menerima benefit apa pun (koin absen, koin share).
 * Checkout sudah digate `EnsureCheckoutReady`; keranjang socio pending digate
 * di CartController. Klik share tetap tercatat untuk analitik.
 */

test('akun belum verif tidak bisa absen — tidak ada koin harian', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->post(route('checkin.store'))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('error');

    expect(Coin::where('user_id', $user->id)->value('balance'))->toBeNull()
        ->and(UserCheckin::where('user_id', $user->id)->count())->toBe(0);
});

test('owner share yang belum verif tidak menerima koin — klik tetap tercatat', function () {
    Http::fake();
    $owner = User::factory()->unverified()->create();
    $visitor = User::factory()->create();
    Coin::factory()->create(['user_id' => $owner->id, 'balance' => 0]);
    $product = productFinal255();

    $position = new Position;
    $position->countryCode = 'ID';
    Location::fake(['103.28.12.1' => $position, '103.28.12.9' => $position]);

    $this->withServerVariables(['REMOTE_ADDR' => '103.28.12.1'])
        ->actingAs($visitor)
        ->get("/{$product->game->slug}/{$product->slug}?ref={$owner->referral_code}")
        ->assertOk();

    expect(Coin::where('user_id', $owner->id)->value('balance'))->toBe(0)
        ->and(ShareClick::where('user_id', $owner->id)->count())->toBe(1);

    // Setelah verifikasi, klik IP berikutnya mengalirkan koin seperti biasa.
    $owner->forceFill(['email_verified_at' => now()])->save();

    $this->withServerVariables(['REMOTE_ADDR' => '103.28.12.9'])
        ->actingAs($visitor)
        ->get("/{$product->game->slug}/{$product->slug}?ref={$owner->referral_code}")
        ->assertOk();

    expect(Coin::where('user_id', $owner->id)->value('balance'))->toBe(5);
});
