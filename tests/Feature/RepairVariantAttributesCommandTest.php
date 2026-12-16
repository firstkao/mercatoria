<?php

use App\Models\Game;
use App\Models\Product;
use App\Models\ProductVariant;

/**
 * Obat data yang sudah terlanjur masuk DB sebelum perbaikan impor: produk
 * variable dengan varian tetapi nol atribut (tab Atribut kosong, halaman
 * produk error). Command `products:repair-attributes` membangunnya kembali
 * dari nama varian & pola SKU induk — tanpa menebak nama atribut yang tidak
 * ada di data.
 */
test('produk:repair-attributes membangun atribut dari nama varian berlabel', function () {
    $product = Product::factory()->create(['type' => Product::TYPE_VARIABLE, 'sku' => 'REP-1']);
    $variant = $product->variants()->create(['name' => 'Karakter: Phainon • Ukuran: M', 'sku' => 'REP-1-PH']);

    expect($product->attributes()->count())->toBe(0);

    $this->artisan('products:repair-attributes')
        ->expectsOutputToContain('1 produk variable')
        ->assertExitCode(0);

    $product = $product->fresh();

    expect($product->attributes->pluck('name')->sort()->values()->all())->toEqual(['Karakter', 'Ukuran'])
        ->and($variant->fresh()->attributeValues()->count())->toBe(2)
        ->and($variant->fresh()->attributeValues()->pluck('value')->sort()->values()->all())->toEqual(['M', 'Phainon']);
});

test('produk:repair-attributes memahami pola induk "a/b/c" (berkas imigrasi WooCommerce)', function () {
    Game::factory()->create();

    $product = Product::factory()->create([
        'type' => Product::TYPE_VARIABLE,
        'sku' => '签名板-梦源之地系列 琴柳/莱恩哈特/初雪',
    ]);
    $product->variants()->create(['name' => 'Saileach', 'sku' => '琴柳']);
    $product->variants()->create(['name' => 'Pramanix', 'sku' => '初雪']);

    $this->artisan('products:repair-attributes')->assertExitCode(0);

    $product = $product->fresh();

    expect($product->attributes)->toHaveCount(1)
        ->and($product->attributes->first()->name)->toBe('Karakter')
        ->and($product->attributes->first()->values->pluck('value')->sort()->values()->all())
        ->toEqual(['初雪', '琴柳'])
        ->and($product->variants()->has('attributeValues')->count())->toBe(2);
});

test('produk:repair-attributes melewati produk yang atributnya sudah ada', function () {
    $product = Product::factory()->create(['type' => Product::TYPE_VARIABLE, 'sku' => 'SEHAT-1']);
    $attr = $product->attributes()->create(['name' => 'Karakter']);
    $attr->values()->create(['value' => 'Phainon']);
    $product->variants()->create(['name' => 'Phainon', 'sku' => 'SEHAT-1-PH']);

    $this->artisan('products:repair-attributes')
        ->expectsOutputToContain('Bersih')
        ->assertExitCode(0);

    expect($product->fresh()->attributes)->toHaveCount(1);
});

test('produk:repair-attributes --dry-run tidak menulis apa pun', function () {
    $product = Product::factory()->create(['type' => Product::TYPE_VARIABLE, 'sku' => 'DRY-1']);
    $product->variants()->create(['name' => 'Phainon', 'sku' => 'DRY-1-PH']);

    $this->artisan('products:repair-attributes', ['--dry-run' => true])->assertExitCode(0);

    expect($product->fresh()->attributes()->count())->toBe(0);
});

test('produk lama tanpa atribut tetap bisa dibuka di halaman edit sebelum diperbaiki', function () {
    $admin = \App\Models\User::factory()->admin()->create();
    $product = Product::factory()->create(['type' => Product::TYPE_VARIABLE, 'sku' => 'BUKA-1']);
    ProductVariant::create(['product_id' => $product->id, 'name' => 'Phainon', 'sku' => 'BUKA-1-PH', 'price_rmb' => 10]);

    // Halaman tidak boleh 500 walau matriks atributnya kosong.
    $this->actingAs($admin)->get(route('office.products.edit', $product))
        ->assertOk()
        ->assertSee('Tambah Atribut');
});
