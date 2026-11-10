<?php

use App\Models\Game;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Order\ShippingCalculatorService;

function setSettingValue(string $key, string $value): void
{
    Setting::updateOrCreate(['key' => $key], ['value' => $value]);
}

test('price_rounding mengubah harga final item', function () {
    $product = productFinal255();
    $shipping = app(ShippingCalculatorService::class);

    setSettingValue('price_rounding', '5000');
    $p5000 = (float) $shipping->calculateItemShipping($product)['final_price_bersih'];

    setSettingValue('price_rounding', '1000');
    $p1000 = (float) $shipping->calculateItemShipping($product)['final_price_bersih'];

    expect(fmod($p5000, 5000))->toBe(0.0)
        ->and(fmod($p1000, 1000))->toBe(0.0)
        ->and($p1000)->not->toBe($p5000);
});

test('fee_qris_percent dan qris_threshold mengubah fee QRIS', function () {
    $shipping = app(ShippingCalculatorService::class);
    $items = [['final_price_bersih' => 600000, 'qty' => 1]];

    setSettingValue('qris_threshold', '500000');
    setSettingValue('fee_qris_percent', '0.03');
    $withFee = $shipping->calculateCheckoutTotal($items, 0, 'fp', 'toco', 'qris');
    expect($withFee['fee_qris'])->toBeGreaterThan(0.0);

    setSettingValue('qris_threshold', '1000000');
    $noFee = $shipping->calculateCheckoutTotal($items, 0, 'fp', 'toco', 'qris');
    expect($noFee['fee_qris'])->toBe(0.0);
});

test('fee_shopee_fp dan fee_toco_fp masuk ke fee marketplace', function () {
    $shipping = app(ShippingCalculatorService::class);
    $items = [['final_price_bersih' => 100000, 'qty' => 1]];

    setSettingValue('fee_shopee_fp', '109');
    setSettingValue('fee_toco_fp', '1');

    $shopee = $shipping->calculateCheckoutTotal($items, 0, 'fp', 'shopee', 'bca');
    $toco = $shipping->calculateCheckoutTotal($items, 0, 'fp', 'toco', 'bca');

    expect($shopee['fee_co_marketplace'])->toBe(109.0)
        ->and($toco['fee_co_marketplace'])->toBe(1.0);
});

test('dp_minimum_percent mengubah nominal tagihan DP', function () {
    $shipping = app(ShippingCalculatorService::class);
    $items = [['final_price_bersih' => 100000, 'qty' => 1]];

    setSettingValue('dp_minimum_percent', '50');
    $dp50 = $shipping->calculateCheckoutTotal($items, 0, 'dp', 'toco', 'bca');
    expect($dp50['tagihan_web'])->toBe(50000.0);

    setSettingValue('dp_minimum_percent', '30');
    $dp30 = $shipping->calculateCheckoutTotal($items, 0, 'dp', 'toco', 'bca');
    expect($dp30['tagihan_web'])->toBe(30000.0);
});

test('catalog_per_page mengubah jumlah produk per halaman', function () {
    $user = User::factory()->create();
    $game = Game::factory()->create();
    Product::factory()->count(5)->create(['game_id' => $game->id, 'is_active' => true]);

    setSettingValue('catalog_per_page', '2');
    $response = $this->actingAs($user)->get("/{$game->slug}");
    $response->assertOk();
    expect($response->viewData('products')->perPage())->toBe(2);
});

test('cart_abandoned_hours mengubah ambang cart ditinggalkan', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $cart = app(CartService::class)->add($user, productFinal255(), null, 1);
    $cart->forceFill(['updated_at' => now()->subHours(2)])->save();

    setSettingValue('cart_abandoned_hours', '1');
    $this->actingAs($admin)->get('/office/cart-abandonments')->assertSee($user->email);

    setSettingValue('cart_abandoned_hours', '24');
    $this->actingAs($admin)->get('/office/cart-abandonments')->assertDontSee($user->email);
});
