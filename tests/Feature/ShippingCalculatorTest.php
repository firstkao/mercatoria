<?php

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\Store;
use App\Services\Order\ShippingCalculatorService;
use Illuminate\Support\Facades\Cache;

function shippingService(): ShippingCalculatorService
{
    return app(ShippingCalculatorService::class);
}

function productWithStore(float $priceRmb, float $min, float $ongkir, int $weightGram = 0): Product
{
    $store = Store::factory()->create([
        'min_belanja_rmb' => $min,
        'ongkir_rmb' => $ongkir,
    ]);

    return Product::factory()->create([
        'price_rmb' => $priceRmb,
        'store_id' => $store->id,
        'weight_gram' => $weightGram,
    ]);
}

test('ongkir lokal cn proporsional sesuai contoh prd 47.5', function () {
    // rate 3.000 · min 100 · ongkir 7
    $p58 = productWithStore(58, 100, 7);
    $p80 = productWithStore(80, 100, 7);

    expect(shippingService()->calculateLocalCn($p58))->toEqual(12180.0)
        ->and(shippingService()->calculateLocalCn($p80))->toEqual(16800.0);
});

test('ongkir lokal cn gratis saat harga capai minimum', function () {
    $p100 = productWithStore(100, 100, 7);
    $p150 = productWithStore(150, 100, 7);

    expect(shippingService()->calculateLocalCn($p100))->toEqual(0.0)
        ->and(shippingService()->calculateLocalCn($p150))->toEqual(0.0);
});

test('ongkir lokal cn KENA PENUH saat min belanja nol (keputusan 11 Des: tanpa syarat gratis-ongkir)', function () {
    $product = productWithStore(58, 0, 7);

    // min = 0 → toko tak memberi syarat gratis-ongkir → ongkir penuh per item: 7 RMB × 3.000.
    expect(shippingService()->calculateLocalCn($product))->toEqual(21000.0);
});

test('ongkir lokal cn gratis saat ongkir store nol', function () {
    $product = productWithStore(58, 100, 0);

    expect(shippingService()->calculateLocalCn($product))->toEqual(0.0);
});

test('ongkir lokal cn gratis tanpa store', function () {
    $product = Product::factory()->create(['price_rmb' => 58, 'store_id' => null]);

    expect(shippingService()->calculateLocalCn($product))->toEqual(0.0);
});

test('ongkir lokal cn dihitung dari harga varian', function () {
    $product = productWithStore(200, 100, 7);
    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'price_rmb' => 58,
    ]);

    expect(shippingService()->calculateLocalCn($product, $variant))->toEqual(12180.0);
});

test('ongkir internasional: CN-BTM tarif penuh, BTM-JKT dikali faktor 0,5 (keputusan pemilik 3 Des)', function () {
    // CN-BTM 25.000/kg · BTM-JKT 60.000/kg × faktor 0,5 = 30.000/kg efektif
    expect(shippingService()->calculateCnBtm(50))->toEqual(1250.0)
        ->and(shippingService()->calculateBtmJkt(50))->toEqual(1500.0)
        ->and(shippingService()->calculateCnBtm(200))->toEqual(5000.0)
        ->and(shippingService()->calculateBtmJkt(200))->toEqual(6000.0)
        ->and(shippingService()->calculateCnBtm(500))->toEqual(12500.0)
        ->and(shippingService()->calculateBtmJkt(500))->toEqual(15000.0)
        ->and(shippingService()->calculateCnBtm(1000))->toEqual(25000.0)
        ->and(shippingService()->calculateBtmJkt(1000))->toEqual(30000.0)
        ->and(shippingService()->calculateCnBtm(2500))->toEqual(62500.0)
        ->and(shippingService()->calculateBtmJkt(2500))->toEqual(75000.0);
});

test('faktor BTM-JKT bisa diubah lewat setting tanpa sentuh code', function () {
    Setting::updateOrCreate(['key' => 'ongkir_btm_jkt_factor'], ['value' => '1', 'type' => 'string', 'group' => 'pricing']);

    expect(shippingService()->calculateBtmJkt(1000))->toEqual(60000.0); // tarif penuh lagi
});

test('harga bersih item pakai profit 11 persen dan ceiling 5000', function () {
    // 58 RMB × 3.000 = 174.000 · lokal 12.180 · 50g = 1.250 + 1.500 (BTM-JKT ×0,5)
    // modal 188.930 → +11% = 209.712,3 → CEILING ke 210.000
    $product = productWithStore(58, 100, 7, 50);

    $result = shippingService()->calculateItemShipping($product);

    expect($result['harga_produk_idr'])->toEqual(174000.0)
        ->and($result['ongkir_lokal_cn_idr'])->toEqual(12180.0)
        ->and($result['ongkir_cn_btm_idr'])->toEqual(1250.0)
        ->and($result['ongkir_btm_jkt_idr'])->toEqual(1500.0)
        ->and($result['ongkir_total_idr'])->toEqual(14930.0)
        ->and($result['base_price_bersih'])->toEqual(210000.0)
        ->and($result['final_price_bersih'])->toEqual(210000.0);
});

test('harga bersih item memotong diskon aktif (RMB dikonversi ke rupiah)', function () {
    $product = productWithStore(58, 100, 7, 50);
    $product->update([
        'discount_amount' => 5, // 5 RMB x rate 3.000 = Rp 15.000
        'discount_start' => now()->subDay(),
        'discount_end' => now()->addDay(),
    ]);

    $result = shippingService()->calculateItemShipping($product);

    expect($result['base_price_bersih'])->toEqual(210000.0)
        ->and($result['discount_amount'])->toEqual(15000.0)
        ->and($result['final_price_bersih'])->toEqual(195000.0);
});

test('konversi diskon mengikuti setting rate_rmb_idr', function () {
    Setting::create(['key' => 'rate_rmb_idr', 'value' => '4000', 'type' => 'int', 'group' => 'pricing', 'description' => 'test']);
    Cache::forget('app_settings_all');

    $product = productWithStore(58, 100, 7, 50);
    $product->update([
        'discount_amount' => 5, // 5 RMB x rate 4.000 = Rp 20.000
        'discount_start' => now()->subDay(),
        'discount_end' => now()->addDay(),
    ]);

    $result = shippingService()->calculateItemShipping($product);

    // Rate baru juga menggeser base; yang diuji di sini besar potongan dalam rupiah.
    expect($result['discount_amount'])->toEqual(20000.0)
        ->and($result['final_price_bersih'])->toEqual($result['base_price_bersih'] - 20000.0);
});

test('diskon tidak berlaku di luar periode', function () {
    $product = productWithStore(58, 100, 7, 50);
    $product->update([
        'discount_amount' => 5,
        'discount_start' => now()->subDays(10),
        'discount_end' => now()->subDays(5),
    ]);

    $result = shippingService()->calculateItemShipping($product);

    expect($result['discount_amount'])->toEqual(0.0)
        ->and($result['final_price_bersih'])->toEqual(210000.0);
});

test('item shipping memakai harga dan berat varian bila ada', function () {
    $product = productWithStore(200, 100, 7, 500);
    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'price_rmb' => 58,
        'weight_gram' => 50,
    ]);

    $result = shippingService()->calculateItemShipping($product, $variant);

    // varian 58 RMB & 50g → sama dengan kasus produk polos
    expect($result['price_rmb'])->toEqual(58.0)
        ->and($result['weight_gram'])->toEqual(50)
        ->and($result['base_price_bersih'])->toEqual(210000.0);
});

test('varian tanpa harga dan berat fallback ke produk', function () {
    $product = productWithStore(58, 100, 7, 50);
    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'price_rmb' => null,
        'weight_gram' => null,
    ]);

    $result = shippingService()->calculateItemShipping($product, $variant);

    expect($result['price_rmb'])->toEqual(58.0)
        ->and($result['weight_gram'])->toEqual(50)
        ->and($result['base_price_bersih'])->toEqual(210000.0);
});

test('checkout menggunakan setting dp dan fee qris yang aktif', function () {
    Setting::create(['key' => 'dp_minimum_percent', 'value' => '60', 'type' => 'int', 'group' => 'pricing']);
    Setting::create(['key' => 'qris_threshold', 'value' => '100000', 'type' => 'int', 'group' => 'pricing']);
    Setting::create(['key' => 'fee_qris_percent', 'value' => '0.03', 'type' => 'string', 'group' => 'pricing']);
    Cache::forget('app_settings_all');

    $result = shippingService()->calculateCheckoutTotal(
        [['final_price_bersih' => 200000, 'qty' => 1]],
        scheme: 'dp',
        platform: 'shopee',
        method: 'qris',
    );

    expect($result['fee_qris'])->toEqual(36.0)
        ->and($result['tagihan_web'])->toEqual(120036.0)
        ->and($result['estimasi_co_marketplace'])->toEqual(100000.0);
});

test('diskon varian menimpa diskon produk', function () {
    $product = productWithStore(58, 100, 7, 50);
    $product->update([
        'discount_amount' => 5, // produk: 5 RMB = Rp 15.000
        'discount_start' => now()->subDay(),
        'discount_end' => now()->addDay(),
    ]);

    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'price_rmb' => 58,
        'weight_gram' => 50,
        'discount_amount' => 2, // varian: 2 RMB = Rp 6.000 (menimpa produk)
    ]);

    $withVariant = shippingService()->calculateItemShipping($product, $variant);
    $withoutVariant = shippingService()->calculateItemShipping($product);

    expect($withVariant['discount_amount'])->toEqual(6000.0)
        ->and($withoutVariant['discount_amount'])->toEqual(15000.0);
});

test('varian tanpa nominal diskon memakai diskon produk', function () {
    $product = productWithStore(58, 100, 7, 50);
    $product->update([
        'discount_amount' => 5,
        'discount_start' => now()->subDay(),
        'discount_end' => now()->addDay(),
    ]);

    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'price_rmb' => 58,
        'weight_gram' => 50,
        'discount_amount' => null,
    ]);

    $result = shippingService()->calculateItemShipping($product, $variant);

    expect($result['discount_amount'])->toEqual(15000.0);
});

test('tanggal diskon produk membatasi diskon varian (warisan)', function () {
    $product = productWithStore(58, 100, 7, 50);
    $product->update([
        'discount_amount' => null,
        'discount_start' => now()->subDays(10),
        'discount_end' => now()->subDays(5), // periode sudah lewat
    ]);

    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'price_rmb' => 58,
        'weight_gram' => 50,
        'discount_amount' => 2,
    ]);

    expect($variant->hasActiveDiscount())->toBeFalse()
        ->and(shippingService()->calculateItemShipping($product, $variant)['discount_amount'])->toEqual(0.0);

    // Periode dibuka → diskon varian kembali aktif, tanpa mengubah baris varian.
    $product->update([
        'discount_start' => now()->subDay(),
        'discount_end' => now()->addDay(),
    ]);

    expect($variant->fresh()->hasActiveDiscount())->toBeTrue()
        ->and(shippingService()->calculateItemShipping($product->fresh(), $variant->fresh())['discount_amount'])->toEqual(6000.0);
});
