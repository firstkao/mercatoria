<?php

use App\Models\Game;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Cart\CheckoutService;
use App\Services\Order\ShippingCalculatorService;

function variableProductPayload(int $gameId, int $storeId): array
{
    return [
        'game_id' => $gameId,
        'store_id' => $storeId,
        'name' => 'Kaos Variable',
        'sku' => 'VAR-'.uniqid(),
        'type' => 'variable',
        'availability' => 'tersedia',
        'is_active' => 1,
        'attributes_present' => 1,
        'attributes' => [
            ['name' => 'Ukuran', 'values' => [
                ['value' => 'S'],
                ['value' => 'M'],
            ]],
        ],
    ];
}

test('produk single: create via admin, add to cart, checkout lancar', function () {
    $admin = User::factory()->admin()->create();
    $game = Game::factory()->create();
    $store = Store::factory()->create(['min_belanja_rmb' => 100, 'ongkir_rmb' => 7]);

    $this->actingAs($admin)->post('/office/products', [
        'game_id' => $game->id,
        'store_id' => $store->id,
        'name' => 'Kaos Single',
        'sku' => 'SINGLE-'.uniqid(),
        'type' => 'single',
        'price_rmb' => 58,
        'weight_gram' => 500,
        'availability' => 'tersedia',
        'is_active' => 1,
    ])->assertRedirect();

    $product = Product::where('name', 'Kaos Single')->firstOrFail();
    expect($product->type)->toBe('single')
        ->and((float) $product->price_rmb)->toBe(58.0);

    $user = User::factory()->create();
    $cart = app(CartService::class)->add($user, $product, null, 1);
    expect($cart->variant_id)->toBeNull();

    $order = app(CheckoutService::class)->placeOrder($user, [$cart->id], [
        'platform' => 'toco', 'scheme' => 'fp', 'payment_method' => 'bca',
        'discount_type' => 'none', 'customer_note' => null,
    ]);

    $item = $order->items()->first();
    $expected = app(ShippingCalculatorService::class)->calculateItemShipping($product, null)['final_price_bersih'];
    expect($item->variant_id)->toBeNull()
        ->and((float) $item->snapshot->final_price)->toBe((float) $expected);
});

test('produk variable: create, generate variations, harga per varian, checkout', function () {
    $admin = User::factory()->admin()->create();
    $game = Game::factory()->create();
    $store = Store::factory()->create(['min_belanja_rmb' => 100, 'ongkir_rmb' => 7]);

    $this->actingAs($admin)->post('/office/products', variableProductPayload($game->id, $store->id))
        ->assertRedirect();

    $product = Product::where('name', 'Kaos Variable')->firstOrFail();
    expect($product->type)->toBe('variable')
        ->and($product->attributes()->count())->toBe(1)
        ->and($product->attributes()->first()->values()->count())->toBe(2);

    // Generate variasi dari kombinasi atribut (1 atribut × 2 nilai = 2 varian).
    $this->actingAs($admin)
        ->post("/office/products/{$product->id}/generate-variations")
        ->assertOk()
        ->assertJson(['success' => true, 'created' => 2]);

    $variants = $product->variants()->orderBy('id')->get();
    expect($variants)->toHaveCount(2)
        ->and($variants->every(fn ($v) => $v->attributeValues()->count() === 1))->toBeTrue();

    [$s, $m] = [$variants[0], $variants[1]];

    // Isi harga & berat per varian (harga beda) → terbitkan.
    $this->actingAs($admin)->put("/office/products/{$product->id}", [
        'game_id' => $game->id,
        'store_id' => $store->id,
        'name' => 'Kaos Variable',
        'sku' => $product->sku,
        'type' => 'variable',
        'availability' => 'tersedia',
        'is_active' => 1,
        'attributes_present' => 1,
        'attributes' => [
            ['id' => $product->attributes()->first()->id, 'name' => 'Ukuran', 'values' => $product->attributes()->first()->values->map(fn ($v) => ['id' => $v->id, 'value' => $v->value, 'modifier' => 0])->all()],
        ],
        'variants' => [
            $s->id => ['price_rmb' => 10, 'weight_gram' => 300, 'availability' => 'tersedia'],
            $m->id => ['price_rmb' => 20, 'weight_gram' => 300, 'availability' => 'tersedia'],
        ],
    ])->assertRedirect();

    $product->refresh();
    $s = $product->variants()->find($s->id);
    $m = $product->variants()->find($m->id);
    expect((float) $s->price_rmb)->toBe(10.0)
        ->and((float) $m->price_rmb)->toBe(20.0)
        ->and((float) $product->price_rmb)->toBe(10.0); // fillSummaryPrice = harga terendah

    // Halaman produk: opsi varian + harga per varian ada di $variantOptions.
    $response = $this->get("/{$game->slug}/{$product->slug}");
    $response->assertOk()
        ->assertSee('data-attr', false)
        ->assertSee('"id":'.$s->id, false)
        ->assertSee('"id":'.$m->id, false);

    // Harga variant M harus berbeda dari variant S di payload JSON.
    $sPrice = app(ShippingCalculatorService::class)->calculateItemShipping($product, $s)['final_price_bersih'];
    $mPrice = app(ShippingCalculatorService::class)->calculateItemShipping($product, $m)['final_price_bersih'];
    expect($mPrice)->not->toBe($sPrice);

    // Add to cart dengan variant M → variant_id tersimpan.
    $user = User::factory()->create();
    $cart = app(CartService::class)->add($user, $product, $m, 1);
    expect($cart->variant_id)->toBe($m->id);

    // Checkout → order item + snapshot pakai harga variant M.
    $order = app(CheckoutService::class)->placeOrder($user, [$cart->id], [
        'platform' => 'toco', 'scheme' => 'fp', 'payment_method' => 'bca',
        'discount_type' => 'none', 'customer_note' => null,
    ]);

    $item = $order->items()->first();
    expect($item->variant_id)->toBe($m->id)
        ->and((float) $item->snapshot->final_price)->toBe((float) $mPrice)
        ->and($item->snapshot->variant_name)->toBe($m->name);
});

test('SKU wajib (single & variable) dan variable abaikan harga/berat General', function () {
    $admin = User::factory()->admin()->create();
    $game = Game::factory()->create();

    // SKU kosong → ditolak, single maupun variable.
    $this->actingAs($admin)->post('/office/products', [
        'game_id' => $game->id, 'name' => 'Tanpa SKU', 'type' => 'single',
        'price_rmb' => 50, 'weight_gram' => 100, 'availability' => 'tersedia',
    ])->assertSessionHasErrors('sku');

    $this->actingAs($admin)->post('/office/products', [
        'game_id' => $game->id, 'name' => 'Var Tanpa SKU', 'type' => 'variable',
        'availability' => 'tersedia',
    ])->assertSessionHasErrors('sku');

    // Variable: harga/berat yang dikirim di General diabaikan (produk 0/null).
    $this->actingAs($admin)->post('/office/products', [
        'game_id' => $game->id, 'name' => 'Var General', 'sku' => 'VG-'.uniqid(),
        'type' => 'variable', 'price_rmb' => 99, 'weight_gram' => 999,
        'availability' => 'tersedia',
    ])->assertRedirect();

    $product = Product::where('name', 'Var General')->firstOrFail();
    expect((float) $product->price_rmb)->toBe(0.0)
        ->and($product->weight_gram)->toBeNull();
});

test('produk variable tidak bisa diterbitkan bila berat varian kosong', function () {
    $admin = User::factory()->admin()->create();
    $game = Game::factory()->create();
    $store = Store::factory()->create(['min_belanja_rmb' => 100, 'ongkir_rmb' => 7]);

    $product = Product::factory()->create([
        'game_id' => $game->id,
        'store_id' => $store->id,
        'name' => 'Kaos Tanpa Berat',
        'sku' => 'VAR-'.uniqid(),
        'type' => Product::TYPE_VARIABLE,
        'price_rmb' => 0,
        'is_active' => false,
    ]);
    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'name' => 'S',
        'price_rmb' => 10,
        'weight_gram' => null,
    ]);

    $payload = [
        'game_id' => $game->id,
        'store_id' => $store->id,
        'name' => 'Kaos Tanpa Berat',
        'sku' => $product->sku,
        'type' => 'variable',
        'availability' => 'tersedia',
        'is_active' => 1,
        'variants' => [
            $variant->id => ['price_rmb' => 10, 'availability' => 'tersedia'],
        ],
    ];

    $this->actingAs($admin)->put("/office/products/{$product->id}", $payload)
        ->assertSessionHasErrors("variants.{$variant->id}.weight_gram");

    expect($product->fresh()->is_active)->toBeFalse()
        ->and($product->variants()->first()->weight_gram)->toBeNull();

    // Setelah berat varian diisi, produk boleh terbit.
    $payload['variants'][$variant->id]['weight_gram'] = 300;

    $this->actingAs($admin)->put("/office/products/{$product->id}", $payload)
        ->assertSessionHasNoErrors();

    expect($product->fresh()->is_active)->toBeTrue();
});

test('bulk aktifkan menolak produk variable yang berat variannya kosong', function () {
    $admin = User::factory()->admin()->create();
    $game = Game::factory()->create();

    $product = Product::factory()->create([
        'game_id' => $game->id,
        'name' => 'Kaos Bulk Berat',
        'type' => Product::TYPE_VARIABLE,
        'price_rmb' => 0,
        'is_active' => false,
    ]);
    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'price_rmb' => 10,
        'weight_gram' => null,
    ]);

    $this->actingAs($admin)->post('/office/products/bulk', [
        'action' => 'aktifkan',
        'ids' => [$product->id],
    ])->assertSessionHasErrors('publish');

    expect($product->fresh()->is_active)->toBeFalse();

    $variant->update(['weight_gram' => 300]);

    $this->actingAs($admin)->post('/office/products/bulk', [
        'action' => 'aktifkan',
        'ids' => [$product->id],
    ])->assertSessionHasNoErrors();

    expect($product->fresh()->is_active)->toBeTrue();
});
