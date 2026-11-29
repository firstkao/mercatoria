<?php

use App\Models\Game;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;

function productPayload(Game $game, array $overrides = []): array
{
    return array_merge([
        'game_id' => $game->id,
        'developer_id' => \App\Models\Developer::factory()->create()->id,
        'store_id' => \App\Models\Store::factory()->create()->id,
        'name' => 'Produk Status Uji',
        'sku' => 'ST-001',
        'slug' => 'produk-status-uji',
        'price_rmb' => 50,
        'weight_gram' => 500,
        'type' => 'single',
        'availability' => 'kosong',
        'status' => 'published',
    ], $overrides);
}

test('publish produk single dengan stok kosong otomatis disimpan sebagai draft', function () {
    $admin = User::factory()->admin()->create();
    $game = Game::factory()->create();

    $res = $this->actingAs($admin)->post('/office/products', productPayload($game));
    $res->assertSessionHasNoErrors();

    $product = Product::where('sku', 'ST-001')->firstOrFail();

    expect($product->status)->toBe(Product::STATUS_DRAFT)
        ->and($product->is_active)->toBeFalse()
        ->and((string) $res->getSession()->get('warning'))->toContain('Draft');
});

test('publish produk variable tanpa varian tersedia otomatis jadi draft', function () {
    $admin = User::factory()->admin()->create();
    $game = Game::factory()->create();

    $payload = productPayload($game, [
        'sku' => 'ST-002',
        'slug' => 'produk-variable-uji',
        'type' => 'variable',
        'price_rmb' => 0,
        'availability' => 'tersedia',
        'variants' => [
            0 => ['name' => 'A', 'sku' => 'ST-002-A', 'price_rmb' => 10, 'weight_gram' => 100, 'availability' => 'kosong'],
        ],
    ]);

    $res = $this->actingAs($admin)->post('/office/products', $payload);
    $res->assertSessionHasNoErrors();

    $product = Product::where('sku', 'ST-002')->firstOrFail();

    expect($product->status)->toBe(Product::STATUS_DRAFT)
        ->and($product->is_active)->toBeFalse()
        ->and((string) $res->getSession()->get('warning'))->toContain('Draft');
});

test('draft dengan stok kosong tetap boleh disimpan', function () {
    $admin = User::factory()->admin()->create();
    $game = Game::factory()->create();

    $this->actingAs($admin)
        ->post('/office/products', productPayload($game, ['status' => 'draft', 'sku' => 'ST-003', 'slug' => 'produk-draft-uji']))
        ->assertSessionHasNoErrors();

    $product = Product::where('sku', 'ST-003')->firstOrFail();

    expect($product->status)->toBe(Product::STATUS_DRAFT)
        ->and($product->is_active)->toBeFalse();
});

test('stok jadi kosong saat published otomatis jadi hidden', function () {
    $admin = User::factory()->admin()->create();
    $game = Game::factory()->create();
    $product = Product::factory()->create([
        'game_id' => $game->id,
        'developer_id' => \App\Models\Developer::factory()->create()->id,
        'store_id' => \App\Models\Store::factory()->create()->id,
        'sku' => 'ST-004',
        'name' => 'Produk Auto Hide',
        'price_rmb' => 50,
        'weight_gram' => 500,
        'type' => 'single',
        'availability' => 'tersedia',
        'status' => Product::STATUS_PUBLISHED,
        'is_active' => true,
    ]);

    expect($product->fresh()->status)->toBe(Product::STATUS_PUBLISHED);

    $product->update(['availability' => 'kosong']);

    expect($product->fresh()->status)->toBe(Product::STATUS_HIDDEN)
        ->and($product->fresh()->is_active)->toBeFalse();
});

test('varian terakhir habis otomatis menyembunyikan produk variable', function () {
    $game = Game::factory()->create();
    $product = Product::factory()->create([
        'game_id' => $game->id,
        'developer_id' => \App\Models\Developer::factory()->create()->id,
        'store_id' => \App\Models\Store::factory()->create()->id,
        'sku' => 'ST-005',
        'name' => 'Produk Variable Auto Hide',
        'price_rmb' => 0,
        'weight_gram' => 500,
        'type' => Product::TYPE_VARIABLE,
        'availability' => 'tersedia',
        'status' => Product::STATUS_PUBLISHED,
        'is_active' => true,
    ]);

    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'name' => 'A',
        'sku' => 'ST-005-A',
        'price_rmb' => 10,
        'weight_gram' => 100,
        'availability' => 'tersedia',
    ]);

    ProductVariant::find($variant->id)->update(['availability' => 'kosong']);

    expect($product->fresh()->status)->toBe(Product::STATUS_HIDDEN);
});
