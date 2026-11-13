<?php

use App\Models\Game;
use App\Models\Product;
use App\Models\User;

test('tombol tambah ke keranjang nonaktif saat produk single stok kosong', function () {
    $user = User::factory()->create();
    $game = Game::factory()->create(['slug' => 'genshin-impact', 'is_active' => true]);
    $product = Product::factory()->create([
        'game_id' => $game->id,
        'name' => 'Keychain Habis',
        'slug' => 'keychain-habis',
        'availability' => 'kosong',
    ]);

    $html = $this->actingAs($user)->get('/genshin-impact/keychain-habis')->assertOk()->getContent();

    expect(preg_match('/id="pp-add-btn"\s+disabled/', $html))->toBe(1);

    $product->update(['availability' => 'tersedia']);

    $htmlTersedia = $this->actingAs($user)->get('/genshin-impact/keychain-habis')->assertOk()->getContent();

    expect(preg_match('/id="pp-add-btn"\s+disabled/', $htmlTersedia))->toBe(0);
});
