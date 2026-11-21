<?php

use App\Models\Cart;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Fallback JS dan PHP harus sama. Kalau berbeda, halaman checkout menagih angka
 * lain daripada yang dihitung server ketika baris setting belum ada.
 */
test('checkout memakai fee shopee 2000 saat setting belum ada di DB', function () {
    expect(Setting::where('key', 'fee_shopee_fp')->exists())->toBeFalse();

    Cache::forget('app_settings_all');

    $user = User::factory()->create();
    $cart = Cart::factory()->create([
        'user_id' => $user->id,
        'product_id' => productFinal255()->id,
        'qty' => 1,
    ]);

    $html = $this->actingAs($user)
        ->get('/checkout?items[]='.$cart->id)
        ->assertOk()
        ->getContent();

    expect($html)->toContain('feeShopeeFp: 2000');
});

test('checkout memakai nilai setting saat baris tersedia', function () {
    Setting::query()->updateOrCreate(
        ['key' => 'fee_shopee_fp'],
        ['value' => '250', 'type' => 'int', 'group' => 'pricing']
    );

    Cache::forget('app_settings_all');

    $user = User::factory()->create();
    $cart = Cart::factory()->create([
        'user_id' => $user->id,
        'product_id' => productFinal255()->id,
        'qty' => 1,
    ]);

    $html = $this->actingAs($user)
        ->get('/checkout?items[]='.$cart->id)
        ->assertOk()
        ->getContent();

    expect($html)->toContain('feeShopeeFp: 250');
});
