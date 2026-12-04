<?php

use App\Models\Product;
use App\Models\Setting;
use App\Models\Store;
use App\Services\Order\ShippingCalculatorService;

function itemShipping(Product $product): array
{
    return app(ShippingCalculatorService::class)->calculateItemShipping($product);
}

test('contoh 58 rmb 500g menjadi rp 240.000 (faktor btm-jkt 0,5)', function () {
    // modal 213.680 (174.000 + 12.180 + 12.500 + 15.000) → +11% = 237.184,80 → CEILING → 240.000
    // (produkFinal255 di Pest.php pakai 62 RMB agar tetap 255.000)
    $store = Store::factory()->create(['min_belanja_rmb' => 100, 'ongkir_rmb' => 7]);
    $product = Product::factory()->create([
        'price_rmb' => 58,
        'weight_gram' => 500,
        'store_id' => $store->id,
    ]);

    $result = itemShipping($product);

    expect($result['base_price_bersih'])->toEqual(240000.0)
        ->and($result['final_price_bersih'])->toEqual(240000.0);
});

test('batas pembulatan — tepat kelipatan 5000 tidak dinaikkan', function () {
    Setting::create(['key' => 'profit_percent', 'value' => '0', 'type' => 'int', 'group' => 'pricing', 'description' => 'test']);

    // 55 × 3.000 = 165.000 + 1.000g (25.000 + 30.000) = modal 220.000 → tetap 220.000
    $product = Product::factory()->create([
        'price_rmb' => 55,
        'weight_gram' => 1000,
        'store_id' => null,
    ]);

    expect(itemShipping($product)['base_price_bersih'])->toEqual(220000.0);
});

test('batas pembulatan — 1 rupiah di atas kelipatan dinaikkan', function () {
    Setting::create(['key' => 'profit_percent', 'value' => '0', 'type' => 'int', 'group' => 'pricing', 'description' => 'test']);

    // 55 × 3.000 = 165.000 + 1.001g (25.025 + 30.030) = modal 220.055 → CEILING → 225.000
    $product = Product::factory()->create([
        'price_rmb' => 55,
        'weight_gram' => 1001,
        'store_id' => null,
    ]);

    expect(itemShipping($product)['base_price_bersih'])->toEqual(225000.0);
});

test('ceiling hanya sekali — jumlah checkout tidak dibulatkan ulang', function () {
    // 2 item sudah bulat: 255.000 + 85.000 = 340.000; koin 17.000 → 323.000
    $result = app(ShippingCalculatorService::class)->calculateCheckoutTotal(
        [['final_price_bersih' => 255000, 'qty' => 1], ['final_price_bersih' => 85000, 'qty' => 1]],
        17000,
        'fp',
        'toco',
        'bca'
    );

    expect($result['total_barang'])->toEqual(323000.0)
        ->and($result['total_barang'] % 5000)->not->toBe(0.0);
});

test('diskon produk (RMB) dipotong setelah ceiling dalam rupiah', function () {
    Setting::create(['key' => 'profit_percent', 'value' => '0', 'type' => 'int', 'group' => 'pricing', 'description' => 'test']);

    $product = Product::factory()->create([
        'price_rmb' => 55,
        'weight_gram' => 1000,
        'store_id' => null,
        'discount_amount' => 10, // 10 RMB x rate 3.000 = Rp 30.000
        'discount_start' => now()->subDay(),
        'discount_end' => now()->addDay(),
    ]);

    // base 220.000 - diskon 30.000 = 190.000 (tanpa pembulatan ulang)
    $result = itemShipping($product);

    expect($result['base_price_bersih'])->toEqual(220000.0)
        ->and($result['final_price_bersih'])->toEqual(190000.0);
});
