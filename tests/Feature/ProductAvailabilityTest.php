<?php

use App\Models\Game;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;

test('tombol tambah ke keranjang selalu bisa diklik, stok ditandai data-stock', function () {
    $user = User::factory()->create();
    $game = Game::factory()->create(['slug' => 'genshin-impact', 'is_active' => true]);
    $product = Product::factory()->create([
        'game_id' => $game->id,
        'name' => 'Keychain Habis',
        'slug' => 'keychain-habis',
        'availability' => 'kosong',
    ]);

    $html = $this->actingAs($user)->get('/genshin-impact/keychain-habis')->assertOk()->getContent();

    // CTA tidak pernah disabled; validasi stok & S&K dilakukan JS lewat alert saat submit.
    expect(preg_match('/id="pp-add-btn"\s+disabled/', $html))->toBe(0)
        ->and(str_contains($html, 'data-stock="0"'))->toBeTrue()
        ->and(str_contains($html, 'id="tnc-check"'))->toBeTrue();

    $product->update(['availability' => 'tersedia']);

    $htmlTersedia = $this->actingAs($user)->get('/genshin-impact/keychain-habis')->assertOk()->getContent();

    expect(preg_match('/id="pp-add-btn"\s+disabled/', $htmlTersedia))->toBe(0)
        ->and(str_contains($htmlTersedia, 'data-stock="1"'))->toBeTrue();
});

test('produk variable yang semua variannya kosong tetap bisa dibuka tapi tidak bisa dibeli', function () {
    $user = User::factory()->create();
    $game = Game::factory()->create(['slug' => 'genshin-impact', 'is_active' => true]);
    $product = Product::factory()->create([
        'game_id' => $game->id,
        'name' => 'Varian Habis',
        'slug' => 'varian-habis',
        'type' => Product::TYPE_VARIABLE,
        'price_rmb' => 0,
        'availability' => 'tersedia',
    ]);
    ProductVariant::factory()->create([
        'product_id' => $product->id,
        'price_rmb' => 10,
        'weight_gram' => 100,
        'availability' => 'kosong',
    ]);

    $html = $this->actingAs($user)->get('/genshin-impact/varian-habis')->assertOk()->getContent();

    expect(str_contains($html, 'Stok Habis'))->toBeTrue()
        ->and(preg_match('/id="pp-add-btn"\s+disabled/', $html))->toBe(0)
        ->and(str_contains($html, 'data-stock="0"'))->toBeTrue();
});

test('produk yang stoknya habis tidak muncul di daftar produk terkait', function () {
    $user = User::factory()->create();
    $game = Game::factory()->create(['slug' => 'genshin-impact', 'is_active' => true]);
    $main = Product::factory()->create([
        'game_id' => $game->id,
        'name' => 'Produk Utama',
        'slug' => 'produk-utama',
        'availability' => 'tersedia',
    ]);
    Product::factory()->create([
        'game_id' => $game->id,
        'name' => 'Terkait Kosong',
        'availability' => 'kosong',
    ]);
    Product::factory()->create([
        'game_id' => $game->id,
        'name' => 'Terkait Tersedia',
        'availability' => 'tersedia',
    ]);

    $response = $this->actingAs($user)->get('/genshin-impact/produk-utama')->assertOk();

    expect($response->viewData('related')->pluck('name')->all())->toBe(['Terkait Tersedia']);
});
