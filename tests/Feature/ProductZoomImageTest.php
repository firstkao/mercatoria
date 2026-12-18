<?php

use App\Models\User;
use App\Services\Image\ImageOptimizerService;
use Illuminate\Support\Facades\Storage;

test('halaman produk memakai gambar full-res untuk zoom, bukan compressed/thumb', function () {
    $product = productFinal255();
    $product->update(['image_path' => 'products/zoom-test-'.uniqid().'.jpg']);
    Storage::disk('local')->put($product->image_path, 'x');

    $response = $this->actingAs(User::factory()->create())
        ->get("/{$product->game->slug}/{$product->slug}")
        ->assertOk();
    $html = $response->getContent();

    $full = ImageOptimizerService::fullUrl($product->image_path);

    expect(preg_match('/id="product-main-img"[^>]*src="([^"]+)"/', $html, $m))->toBe(1);
    expect($m[1])->toBe($full)
        ->and($html)->toContain('data-full="'.$full.'"');
});
