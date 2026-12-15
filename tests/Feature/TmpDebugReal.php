<?php

use App\Models\Product;
use App\Models\User;

test('debug3', function () {
    Storage::fake('local');
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create();
    $product->update(['real_photos' => ['products/irl-a.png', 'products/irl-b.png']]);

    $res = $this->actingAs($admin)->put("/office/products/{$product->id}", [
        'name' => $product->name,
        'game_id' => $product->game_id,
        'developer_id' => \App\Models\Developer::factory()->create()->id,
        'store_id' => \App\Models\Store::factory()->create()->id,
        'sku' => $product->sku,
        'price_rmb' => $product->price_rmb,
        'availability' => 'tersedia',
        'type' => 'single',
        'remove_real_photos' => ['products/irl-a.png'],
    ]);
    fwrite(STDERR, "\nSTATUS=".$res->status()." target=".($res->headers->get('Location') ?? '-')."\n");
    $errs = session('errors');
    fwrite(STDERR, 'ERRS='.json_encode(is_object($errs) ? $errs->all() : (array) $errs, JSON_UNESCAPED_SLASHES)."\n");
    fwrite(STDERR, 'STATUS_FLASH='.json_encode(session('status'))."\n");
    fwrite(STDERR, 'REAL='.json_encode($product->fresh()->real_photos, JSON_UNESCAPED_SLASHES)."\n");
    expect(true)->toBeTrue();
});
