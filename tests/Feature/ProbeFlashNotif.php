<?php

use App\Models\Product;
use App\Models\User;
use App\Models\Game;
use App\Models\Developer;
use App\Models\Store;

test('probe: create produk non-AJAX lalu render halaman edit', function () {
    $admin = User::factory()->admin()->create();
    $game = Game::factory()->create();

    $this->actingAs($admin)->post('/office/products', [
        'game_id' => $game->id,
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => Store::factory()->create()->id,
        'name' => 'Probe Flash Notif',
        'sku' => 'PRB-FLSH',
        'slug' => 'probe-flash-notif',
        'price_rmb' => 58,
        'weight_gram' => 500,
        'type' => 'single',
        'availability' => 'tersedia',
        'is_active' => 1,
    ])->assertRedirect();

    $product = Product::where('sku', 'PRB-FLSH')->firstOrFail();

    // Ikuti redirect dari POST create — session status harus tampil di HTML.
    $this->actingAs($admin)
        ->followingRedirects()
        ->post('/office/products', [
            'game_id' => $game->id,
            'developer_id' => Developer::factory()->create()->id,
            'store_id' => Store::factory()->create()->id,
            'name' => 'Probe Flash Notif Dua',
            'sku' => 'PRB-FLSH2',
            'slug' => 'probe-flash-notif-2',
            'price_rmb' => 58,
            'weight_gram' => 500,
            'type' => 'single',
            'availability' => 'tersedia',
            'is_active' => 1,
        ])
        ->assertOk()
        ->assertSee('Produk berhasil dibuat.');

    Product::where('sku', 'PRB-FLSH')->firstOrFail();
});
