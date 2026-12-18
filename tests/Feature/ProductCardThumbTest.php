<?php

use App\Services\Image\ImageOptimizerService;
use App\Services\Order\ShippingCalculatorService;
use Illuminate\Support\Facades\Storage;

/**
 * Regresi performa katalog: kartu produk (±30 per halaman) wajib memakai varian
 * thumb 300x300, bukan master ber-watermark. Detail produk tetap pakai full-res
 * untuk zoom (lihat ProductZoomImageTest).
 */
test('kartu produk memakai varian thumb, bukan gambar master', function () {
    $product = productFinal255();
    $product->update(['image_path' => 'products/card-thumb-test-'.uniqid().'.jpg']);
    $base = str_replace('.jpg', '', $product->image_path);

    // Master + varian thumb tersedia di disk privat (root app/private).
    Storage::disk('local')->put($base.'.jpg', str_repeat('x', 1024));
    Storage::disk('local')->put($base.'-thumb.jpg', str_repeat('x', 128));

    $html = (string) $this->blade('<x-product-card :product="$product" :shipping="$shipping" />', [
        'product' => $product->fresh(),
        'shipping' => app(ShippingCalculatorService::class),
    ]);

    expect(str_contains($html, $base.'-thumb.jpg'))->toBeTrue()
        ->and(str_contains($html, 'loading="lazy"'))->toBeTrue();
});

test('kartu produk tetap menyala tanpa varian thumb (fallback ke file asli)', function () {
    $product = productFinal255();
    $product->update(['image_path' => 'products/card-fallback-'.uniqid().'.jpg']);
    $base = str_replace('.jpg', '', $product->image_path);

    // Hanya master ada — tanpa thumb maupun compressed.
    Storage::disk('local')->put($base.'.jpg', str_repeat('x', 1024));

    $html = (string) $this->blade('<x-product-card :product="$product" :shipping="$shipping" />', [
        'product' => $product->fresh(),
        'shipping' => app(ShippingCalculatorService::class),
    ]);

    expect(str_contains($html, basename($product->image_path)))->toBeTrue()
        ->and(str_contains($html, $base.'-thumb'))->toBeFalse();
});

test('kartu produk tanpa gambar menampilkan placeholder', function () {
    $product = productFinal255();
    $product->update(['image_path' => null]);

    $html = (string) $this->blade('<x-product-card :product="$product" :shipping="$shipping" />', [
        'product' => $product->fresh(),
        'shipping' => app(ShippingCalculatorService::class),
    ]);

    expect($html)->toContain('img/placeholder/placeholder-produk-800x800.png')
        ->and($html)->not->toContain('Tanpa Foto')
        ->and(ImageOptimizerService::url(null, 'thumb'))->toBeNull();
});

test('kartu produk dengan file gambar hilang menampilkan placeholder', function () {
    $product = productFinal255();
    $product->update(['image_path' => 'products/hilang-'.uniqid().'.jpg']);

    $html = (string) $this->blade('<x-product-card :product="$product" :shipping="$shipping" />', [
        'product' => $product->fresh(),
        'shipping' => app(ShippingCalculatorService::class),
    ]);

    expect($html)->toContain('img/placeholder/placeholder-produk-800x800.png')
        ->and($html)->toContain('alt="Foto produk belum tersedia:');
});
