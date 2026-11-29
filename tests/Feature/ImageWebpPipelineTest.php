<?php

use App\Models\Game;
use App\Models\HeroSlide;
use App\Models\Product;
use App\Models\User;
use App\Services\Image\ImageOptimizerService;
use Illuminate\Http\UploadedFile;

test('upload produk gambar besar → resize max 2000px + webp, ukuran lebih kecil', function () {
    $admin = User::factory()->admin()->create();
    $file = noisyUploadedImage('besar.jpg', 1000, 667);
    $originalBytes = filesize($file->getRealPath());

    $this->actingAs($admin)->post('/office/products', [
        'game_id' => Game::factory()->create()->id,
        'developer_id' => \App\Models\Developer::factory()->create()->id,
        'store_id' => \App\Models\Store::factory()->create()->id,
        'name' => 'Produk WebP',
        'sku' => 'WEBP-'.uniqid(),
        'type' => 'single',
        'price_rmb' => 58,
        'weight_gram' => 500,
        'availability' => 'tersedia',
        'is_active' => 1,
        'image' => $file,
    ])->assertRedirect();

    $product = Product::where('name', 'Produk WebP')->firstOrFail();
    expect($product->image_path)->toEndWith('.webp');

    $base = storage_path('app/private/'.$product->image_path);
    $compressed = storage_path('app/private/'.ImageOptimizerService::variantPath($product->image_path, 'compressed'));
    $thumb = storage_path('app/private/'.ImageOptimizerService::variantPath($product->image_path, 'thumb'));

    expect(file_exists($base))->toBeTrue()
        ->and(file_exists($compressed))->toBeTrue()
        ->and(file_exists($thumb))->toBeTrue();

    $info = getimagesize($base);
    expect($info['mime'])->toBe('image/webp')
        ->and($info[0])->toBeLessThanOrEqual(2000)
        ->and($info[1])->toBeLessThanOrEqual(2000)
        ->and(filesize($base))->toBeLessThan($originalBytes);

    // Compressed + thumb juga webp
    expect(getimagesize($compressed)['mime'])->toBe('image/webp')
        ->and(getimagesize($thumb)['mime'])->toBe('image/webp');

    // Tampil di frontend (URL full-res tersedia)
    $url = ImageOptimizerService::fullUrl($product->image_path);
    $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp');
});

test('upload produk gambar kecil → tidak di-upscale', function () {
    $admin = User::factory()->admin()->create();
    $file = noisyUploadedImage('kecil.jpg', 800, 600);

    $this->actingAs($admin)->post('/office/products', [
        'game_id' => Game::factory()->create()->id,
        'developer_id' => \App\Models\Developer::factory()->create()->id,
        'store_id' => \App\Models\Store::factory()->create()->id,
        'name' => 'Produk Kecil',
        'sku' => 'SMALL-'.uniqid(),
        'type' => 'single',
        'price_rmb' => 58,
        'weight_gram' => 500,
        'availability' => 'tersedia',
        'is_active' => 1,
        'image' => $file,
    ])->assertRedirect();

    $product = Product::where('name', 'Produk Kecil')->firstOrFail();
    $info = getimagesize(storage_path('app/private/'.$product->image_path));
    expect($info[0])->toBe(800)->and($info[1])->toBe(600);
});

test('upload hero slide dan game logo → webp', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/office/hero-slides', [
        'image' => UploadedFile::fake()->image('slide.jpg', 1600, 900),
        'sort_order' => 1,
        'is_active' => 1,
    ])->assertRedirect();
    $slide = HeroSlide::latest('id')->firstOrFail();
    expect($slide->image)->toEndWith('.webp')
        ->and(getimagesize(storage_path('app/private/'.$slide->image))['mime'])->toBe('image/webp');

    $this->actingAs($admin)->post('/office/games', [
        'name' => 'Game WebP',
        'logo' => UploadedFile::fake()->image('logo.png', 1000, 1000),
    ])->assertRedirect();
    $game = Game::where('name', 'Game WebP')->firstOrFail();
    expect($game->logo_path)->toEndWith('.webp')
        ->and(getimagesize(storage_path('app/private/'.$game->logo_path))['mime'])->toBe('image/webp');
});

test('backward compat: gambar lama jpg/png tetap tampil', function () {
    @mkdir(storage_path('app/private/products'), 0755, true);
    $old = 'products/old-'.uniqid().'.jpg';
    $im = imagecreatetruecolor(100, 100);
    imagejpeg($im, storage_path('app/private/'.$old));
    imagedestroy($im);

    expect(ImageOptimizerService::fullUrl($old))->toBe('/storage/'.$old);
    $this->get(ImageOptimizerService::fullUrl($old))->assertOk()->assertHeader('Content-Type', 'image/jpeg');

    expect(ImageOptimizerService::displayPath($old, 'thumb'))->toBe($old);

    @unlink(storage_path('app/private/'.$old));
});
