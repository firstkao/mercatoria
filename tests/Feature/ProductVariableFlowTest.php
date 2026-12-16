<?php

use App\Models\Developer;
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
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => Store::factory()->create()->id,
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
        'developer_id' => Developer::factory()->create()->id,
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

    // Umpan pemilik 14 Des: produk variable baru dengan atribut langsung punya
    // varian — generate ulang tinggal mempertahankan, tanpa duplikasi.
    $this->actingAs($admin)
        ->post("/office/products/{$product->id}/generate-variations")
        ->assertOk()
        ->assertJson(['success' => true, 'created' => 0, 'kept' => 2, 'deleted' => 0, 'variantCount' => 2]);

    $variants = $product->variants()->orderBy('id')->get();
    expect($variants)->toHaveCount(2)
        ->and($variants->every(fn ($v) => $v->attributeValues()->count() === 1))->toBeTrue();

    [$s, $m] = [$variants[0], $variants[1]];

    // Isi harga & berat per varian (harga beda) → terbitkan.
    $this->actingAs($admin)->put("/office/products/{$product->id}", [
        'game_id' => $game->id,
        'developer_id' => Developer::factory()->create()->id,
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
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => Store::factory()->create()->id,
        'price_rmb' => 50, 'weight_gram' => 100, 'availability' => 'tersedia',
    ])->assertSessionHasErrors('sku');

    $this->actingAs($admin)->post('/office/products', [
        'game_id' => $game->id, 'name' => 'Var Tanpa SKU', 'type' => 'variable',
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => Store::factory()->create()->id,
        'availability' => 'tersedia',
    ])->assertSessionHasErrors('sku');

    // Variable: harga/berat yang dikirim di General diabaikan (produk 0/null).
    $this->actingAs($admin)->post('/office/products', [
        'game_id' => $game->id, 'name' => 'Var General', 'sku' => 'VG-'.uniqid(),
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => Store::factory()->create()->id,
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
        'developer_id' => Developer::factory()->create()->id,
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
        'developer_id' => Developer::factory()->create()->id,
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

    $res = $this->actingAs($admin)->put("/office/products/{$product->id}", $payload);
    $res->assertSessionHasNoErrors();

    // Berat varian kosong -> otomatis disimpan sebagai draft, bukan ditolak.
    expect($product->fresh()->is_active)->toBeFalse()
        ->and($product->fresh()->status)->toBe(Product::STATUS_DRAFT)
        ->and($product->variants()->first()->weight_gram)->toBeNull()
        ->and((string) $res->getSession()->get('warning'))->toContain('Draf');

    // Setelah berat varian diisi, produk boleh terbit.
    $payload['variants'][$variant->id]['weight_gram'] = 300;

    $this->actingAs($admin)->put("/office/products/{$product->id}", $payload)
        ->assertSessionHasNoErrors();

    expect($product->fresh()->is_active)->toBeTrue()
        ->and($product->fresh()->status)->toBe(Product::STATUS_PUBLISHED);
});

test('bulk publikasikan menolak produk variable yang berat variannya kosong', function () {
    $admin = User::factory()->admin()->create();
    $game = Game::factory()->create();

    $product = Product::factory()->create([
        'game_id' => $game->id,
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => Store::factory()->create()->id,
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
        'action' => 'publikasikan',
        'ids' => [$product->id],
    ])->assertSessionHasErrors('publish');

    expect($product->fresh()->is_active)->toBeFalse();

    $variant->update(['weight_gram' => 300]);

    $this->actingAs($admin)->post('/office/products/bulk', [
        'action' => 'publikasikan',
        'ids' => [$product->id],
    ])->assertSessionHasNoErrors();

    expect($product->fresh()->is_active)->toBeTrue();
});

test('generate varian 4 x 2 menghasilkan 8 kombinasi', function () {
    $admin = User::factory()->admin()->create();
    $game = Game::factory()->create();

    $this->actingAs($admin)->post('/office/products', [
        'game_id' => $game->id,
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => Store::factory()->create()->id,
        'name' => 'Badge Series',
        'sku' => 'VAR8-'.uniqid(),
        'type' => 'variable',
        'availability' => 'tersedia',
        'attributes_present' => 1,
        'attributes' => [
            ['name' => 'Karakter', 'values' => [
                ['value' => 'Phainon'], ['value' => 'Mydei'], ['value' => 'Anaxa'], ['value' => 'Screwllum'],
            ]],
            ['name' => 'Ukuran', 'values' => [['value' => 'S'], ['value' => 'M']]],
        ],
    ])->assertRedirect();

    $product = Product::where('name', 'Badge Series')->firstOrFail();

    // Umpan pemilik 14 Des: varian 4×2 sudah terbentuk otomatis saat create —
    // generate ulang = 0 baru, 8 dipertahankan.
    expect($product->variants()->count())->toBe(8);

    $this->actingAs($admin)->postJson("/office/products/{$product->id}/generate-variations")
        ->assertOk()
        ->assertJson(['success' => true, 'created' => 0, 'kept' => 8, 'deleted' => 0, 'variantCount' => 8]);

    $variants = $product->variants()->withCount('attributeValues')->get();

    expect($variants)->toHaveCount(8)
        ->and($variants->every(fn ($v) => $v->attribute_values_count === 2))->toBeTrue()
        ->and($variants->pluck('name')->sort()->values()->all())
        ->toBe(collect(['Phainon / S', 'Phainon / M', 'Mydei / S', 'Mydei / M', 'Anaxa / S', 'Anaxa / M', 'Screwllum / S', 'Screwllum / M'])->sort()->values()->all());
});

test('generate ulang tidak menduplikasi dan mempertahankan sku/harga/berat varian', function () {
    $admin = User::factory()->admin()->create();
    $game = Game::factory()->create();
    $store = Store::factory()->create(['min_belanja_rmb' => 100, 'ongkir_rmb' => 7]);

    $this->actingAs($admin)->post('/office/products', variableProductPayload($game->id, $store->id))->assertRedirect();
    $product = Product::where('name', 'Kaos Variable')->firstOrFail();

    $this->actingAs($admin)->postJson("/office/products/{$product->id}/generate-variations")
        ->assertJson(['created' => 0, 'kept' => 2]);

    $variant = $product->variants()->orderBy('id')->first();
    $variant->update(['sku' => 'VAR-KEEP-1', 'price_rmb' => 12, 'weight_gram' => 200]);

    $this->actingAs($admin)->postJson("/office/products/{$product->id}/generate-variations")
        ->assertOk()
        ->assertJson(['created' => 0, 'kept' => 2, 'deleted' => 0]);

    $variant->refresh();

    expect($product->variants()->count())->toBe(2)
        ->and($variant->sku)->toBe('VAR-KEEP-1')
        ->and((float) $variant->price_rmb)->toBe(12.0)
        ->and($variant->weight_gram)->toBe(200);
});

test('menambah atribut lalu generate menghapus varian yang sudah basi', function () {
    $admin = User::factory()->admin()->create();
    $game = Game::factory()->create();
    $store = Store::factory()->create(['min_belanja_rmb' => 100, 'ongkir_rmb' => 7]);

    $this->actingAs($admin)->post('/office/products', variableProductPayload($game->id, $store->id))->assertRedirect();
    $product = Product::where('name', 'Kaos Variable')->firstOrFail();

    $this->actingAs($admin)->postJson("/office/products/{$product->id}/generate-variations");
    expect($product->variants()->count())->toBe(2);

    $ukuran = $product->attributes()->first();

    $this->actingAs($admin)->put("/office/products/{$product->id}", [
        'game_id' => $game->id,
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => $store->id,
        'name' => 'Kaos Variable',
        'sku' => $product->sku,
        'type' => 'variable',
        'availability' => 'tersedia',
        'is_active' => 0,
        'attributes_present' => 1,
        'attributes' => [
            ['id' => $ukuran->id, 'name' => 'Ukuran', 'values' => $ukuran->values->map(fn ($v) => ['id' => $v->id, 'value' => $v->value, 'modifier' => 0])->all()],
            ['name' => 'Karakter', 'values' => [['value' => 'Phainon'], ['value' => 'Mydei']]],
        ],
    ])->assertSessionHasNoErrors();

    // Model WooCommerce: Simpan Perubahan GAK menyentuh varian — atribut baru
    // tersimpan, varian lama tetap utuh sampai pemilik menekan Generate.
    expect($product->variants()->count())->toBe(2);

    $this->actingAs($admin)->postJson("/office/products/{$product->id}/generate-variations")
        ->assertOk()
        ->assertJson(['created' => 4, 'kept' => 0, 'deleted' => 2]);

    expect($product->variants()->count())->toBe(4);
});

test('sku varian bisa diisi dari form, kosong jatuh ke sku induk', function () {
    $admin = User::factory()->admin()->create();
    $game = Game::factory()->create();
    $store = Store::factory()->create(['min_belanja_rmb' => 100, 'ongkir_rmb' => 7]);

    $this->actingAs($admin)->post('/office/products', variableProductPayload($game->id, $store->id))->assertRedirect();
    $product = Product::where('name', 'Kaos Variable')->firstOrFail();
    $this->actingAs($admin)->postJson("/office/products/{$product->id}/generate-variations");

    [$s, $m] = $product->variants()->orderBy('id')->get()->all();
    $ukuran = $product->attributes()->first();

    $this->actingAs($admin)->put("/office/products/{$product->id}", [
        'game_id' => $game->id,
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => $store->id,
        'name' => 'Kaos Variable',
        'sku' => $product->sku,
        'type' => 'variable',
        'availability' => 'tersedia',
        'is_active' => 0,
        'attributes_present' => 1,
        'attributes' => [
            ['id' => $ukuran->id, 'name' => 'Ukuran', 'values' => $ukuran->values->map(fn ($v) => ['id' => $v->id, 'value' => $v->value, 'modifier' => 0])->all()],
        ],
        'variants' => [
            $s->id => ['sku' => 'VAR-S-1', 'price_rmb' => 10, 'weight_gram' => 100],
            $m->id => ['sku' => '', 'price_rmb' => 20, 'weight_gram' => 100],
        ],
    ])->assertSessionHasNoErrors();

    expect($s->fresh()->sku)->toBe('VAR-S-1')
        ->and($m->fresh()->sku)->toBeNull()
        ->and($m->fresh()->effectiveSku())->toBe($product->sku)
        ->and($s->fresh()->effectiveSku())->toBe('VAR-S-1');
});

test('sku varian duplikat ditolak', function () {
    $admin = User::factory()->admin()->create();
    $game = Game::factory()->create();
    $store = Store::factory()->create(['min_belanja_rmb' => 100, 'ongkir_rmb' => 7]);

    $this->actingAs($admin)->post('/office/products', variableProductPayload($game->id, $store->id))->assertRedirect();
    $product = Product::where('name', 'Kaos Variable')->firstOrFail();
    $this->actingAs($admin)->postJson("/office/products/{$product->id}/generate-variations");

    [$s, $m] = $product->variants()->orderBy('id')->get()->all();

    $this->actingAs($admin)->put("/office/products/{$product->id}", [
        'game_id' => $game->id,
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => $store->id,
        'name' => 'Kaos Variable',
        'sku' => $product->sku,
        'type' => 'variable',
        'availability' => 'tersedia',
        'is_active' => 0,
        'attributes_present' => 1,
        'variants' => [
            $s->id => ['sku' => 'VAR-DUP-1', 'price_rmb' => 10, 'weight_gram' => 100],
            $m->id => ['sku' => 'VAR-DUP-1', 'price_rmb' => 20, 'weight_gram' => 100],
        ],
    ])->assertSessionHasErrors();

    expect($s->fresh()->sku)->toBeNull()
        ->and($m->fresh()->sku)->toBeNull();
});

test('hapus semua varian membuka jalan untuk mengubah atribut', function () {
    $admin = User::factory()->admin()->create();
    $game = Game::factory()->create();
    $store = Store::factory()->create(['min_belanja_rmb' => 100, 'ongkir_rmb' => 7]);

    $this->actingAs($admin)->post('/office/products', variableProductPayload($game->id, $store->id))->assertRedirect();
    $product = Product::where('name', 'Kaos Variable')->firstOrFail();
    $this->actingAs($admin)->postJson("/office/products/{$product->id}/generate-variations");

    $ukuran = $product->attributes()->first();
    $hanyaS = $ukuran->values->firstWhere('value', 'S');

    $payload = fn () => [
        'game_id' => $game->id,
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => $store->id,
        'name' => 'Kaos Variable',
        'sku' => $product->sku,
        'type' => 'variable',
        'availability' => 'tersedia',
        'is_active' => 0,
        'attributes_present' => 1,
        'attributes' => [
            ['id' => $ukuran->id, 'name' => 'Ukuran', 'values' => [['id' => $hanyaS->id, 'value' => 'S', 'modifier' => 0]]],
        ],
    ];

    // Ganti nilai S + M jadi S saja langsung lolos — atribut tersimpan, tapi
    // varian TIDAK disentuh (model WooCommerce: atribut & varian dipisah).
    $this->actingAs($admin)->put("/office/products/{$product->id}", $payload())
        ->assertSessionHasNoErrors();

    expect($ukuran->values()->count())->toBe(1)
        ->and($product->variants()->count())->toBe(2);

    // Admin menekan "Hapus Semua Varian" — bersih dan atribut tetap utuh.
    $this->actingAs($admin)->delete("/office/products/{$product->id}/variants")->assertRedirect();

    expect($product->variants()->count())->toBe(0)
        ->and($product->attributes()->count())->toBe(1);

    // Generate ulang: hanya kombinasi dari nilai yang tersisa (S) yang muncul.
    $this->actingAs($admin)->postJson("/office/products/{$product->id}/generate-variations")
        ->assertOk()
        ->assertJson(['created' => 1, 'kept' => 0, 'deleted' => 0]);

    expect($ukuran->values()->count())->toBe(1)
        ->and($product->variants()->count())->toBe(1);
});

test('snapshot pesanan memakai sku induk bila sku varian kosong', function () {
    $admin = User::factory()->admin()->create();
    $game = Game::factory()->create();
    $store = Store::factory()->create(['min_belanja_rmb' => 100, 'ongkir_rmb' => 7]);

    $this->actingAs($admin)->post('/office/products', variableProductPayload($game->id, $store->id))->assertRedirect();
    $product = Product::where('name', 'Kaos Variable')->firstOrFail();
    $this->actingAs($admin)->postJson("/office/products/{$product->id}/generate-variations");

    [$s, $m] = $product->variants()->orderBy('id')->get()->all();
    $s->update(['price_rmb' => 10, 'weight_gram' => 100]);
    $product->update(['is_active' => true]);

    $user = User::factory()->create();
    $cart = app(CartService::class)->add($user, $product, $s, 1);

    $order = app(CheckoutService::class)->placeOrder($user, [$cart->id], [
        'platform' => 'toco', 'scheme' => 'fp', 'payment_method' => 'bca',
        'discount_type' => 'none', 'customer_note' => null,
    ]);

    $snapshot = $order->items()->first()->snapshot;

    expect($snapshot->variant_sku)->toBe($product->sku)
        ->and($snapshot->product_sku)->toBe($product->sku);
});

test('produk variable membuang diskon induk dan menyimpan diskon per varian', function () {
    $admin = User::factory()->admin()->create();
    $game = Game::factory()->create();
    $store = Store::factory()->create(['min_belanja_rmb' => 100, 'ongkir_rmb' => 7]);

    $this->actingAs($admin)->post('/office/products', variableProductPayload($game->id, $store->id))->assertRedirect();
    $product = Product::where('name', 'Kaos Variable')->firstOrFail();
    $this->actingAs($admin)->postJson("/office/products/{$product->id}/generate-variations");

    [$s, $m] = $product->variants()->orderBy('id')->get()->all();
    $ukuran = $product->attributes()->first();

    $this->actingAs($admin)->put("/office/products/{$product->id}", [
        'game_id' => $game->id,
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => $store->id,
        'name' => 'Kaos Variable',
        'sku' => $product->sku,
        'type' => 'variable',
        'availability' => 'tersedia',
        'is_active' => 0,
        'discount_amount' => 5, // nominal induk harus dibuang
        'discount_start' => now()->subDay()->toDateString(),
        'discount_end' => now()->addDay()->toDateString(),
        'attributes_present' => 1,
        'attributes' => [
            ['id' => $ukuran->id, 'name' => 'Ukuran', 'values' => $ukuran->values->map(fn ($v) => ['id' => $v->id, 'value' => $v->value, 'modifier' => 0])->all()],
        ],
        'variants' => [
            $s->id => ['price_rmb' => 10, 'weight_gram' => 100, 'discount_amount' => 2],
            $m->id => ['price_rmb' => 20, 'weight_gram' => 100, 'discount_amount' => ''],
        ],
    ])->assertSessionHasNoErrors();

    $product->refresh();

    expect($product->discount_amount)->toBeNull()
        ->and((float) $s->fresh()->discount_amount)->toBe(2.0)
        ->and($m->fresh()->discount_amount)->toBeNull()
        ->and($product->discount_start)->not->toBeNull();

    // Tanggal dari General membatasi diskon varian.
    expect($s->fresh()->hasActiveDiscount())->toBeTrue();
});

test('diskon varian yang melebihi harga varian ditolak', function () {
    $admin = User::factory()->admin()->create();
    $game = Game::factory()->create();
    $store = Store::factory()->create(['min_belanja_rmb' => 100, 'ongkir_rmb' => 7]);

    $this->actingAs($admin)->post('/office/products', variableProductPayload($game->id, $store->id))->assertRedirect();
    $product = Product::where('name', 'Kaos Variable')->firstOrFail();
    $this->actingAs($admin)->postJson("/office/products/{$product->id}/generate-variations");

    [$s] = $product->variants()->orderBy('id')->get()->all();
    $ukuran = $product->attributes()->first();

    $this->actingAs($admin)->put("/office/products/{$product->id}", [
        'game_id' => $game->id,
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => $store->id,
        'name' => 'Kaos Variable',
        'sku' => $product->sku,
        'type' => 'variable',
        'availability' => 'tersedia',
        'is_active' => 0,
        'attributes_present' => 1,
        'attributes' => [
            ['id' => $ukuran->id, 'name' => 'Ukuran', 'values' => $ukuran->values->map(fn ($v) => ['id' => $v->id, 'value' => $v->value, 'modifier' => 0])->all()],
        ],
        'variants' => [
            $s->id => ['price_rmb' => 10, 'weight_gram' => 100, 'discount_amount' => 11],
        ],
    ])->assertSessionHasErrors("variants.{$s->id}.discount_amount");

    expect($s->fresh()->discount_amount)->toBeNull();
});

test('penerbitan ditolak bila ada varian tanpa harga', function () {
    $admin = User::factory()->admin()->create();
    $game = Game::factory()->create();
    $store = Store::factory()->create(['min_belanja_rmb' => 100, 'ongkir_rmb' => 7]);

    $this->actingAs($admin)->post('/office/products', variableProductPayload($game->id, $store->id))->assertRedirect();
    $product = Product::where('name', 'Kaos Variable')->firstOrFail();
    $this->actingAs($admin)->postJson("/office/products/{$product->id}/generate-variations");

    [$s, $m] = $product->variants()->orderBy('id')->get()->all();
    $ukuran = $product->attributes()->first();

    $payload = fn (bool $lengkapi) => [
        'game_id' => $game->id,
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => $store->id,
        'name' => 'Kaos Variable',
        'sku' => $product->sku,
        'type' => 'variable',
        'availability' => 'tersedia',
        'is_active' => 1,
        'attributes_present' => 1,
        'attributes' => [
            ['id' => $ukuran->id, 'name' => 'Ukuran', 'values' => $ukuran->values->map(fn ($v) => ['id' => $v->id, 'value' => $v->value, 'modifier' => 0])->all()],
        ],
        'variants' => [
            $s->id => ['price_rmb' => 10, 'weight_gram' => 100],
            $m->id => $lengkapi
                ? ['price_rmb' => 20, 'weight_gram' => 100]
                : ['weight_gram' => 100],
        ],
    ];

    $res = $this->actingAs($admin)->put("/office/products/{$product->id}", $payload(false));
    $res->assertSessionHasNoErrors();

    // Harga varian belum lengkap -> otomatis draft + warning.
    expect($product->fresh()->is_active)->toBeFalse()
        ->and($product->fresh()->status)->toBe(Product::STATUS_DRAFT)
        ->and((string) $res->getSession()->get('warning'))->toContain('Draf');

    // Setelah semua harga terisi, produk boleh terbit.
    $this->actingAs($admin)->put("/office/products/{$product->id}", $payload(true))
        ->assertSessionHasNoErrors();

    expect($product->fresh()->is_active)->toBeTrue()
        ->and($product->fresh()->status)->toBe(Product::STATUS_PUBLISHED);
});

test('harga varian 0 ditolak walau masih draft', function () {
    $admin = User::factory()->admin()->create();
    $game = Game::factory()->create();
    $store = Store::factory()->create(['min_belanja_rmb' => 100, 'ongkir_rmb' => 7]);

    $this->actingAs($admin)->post('/office/products', variableProductPayload($game->id, $store->id))->assertRedirect();
    $product = Product::where('name', 'Kaos Variable')->firstOrFail();
    $this->actingAs($admin)->postJson("/office/products/{$product->id}/generate-variations");

    [$s] = $product->variants()->orderBy('id')->get()->all();
    $ukuran = $product->attributes()->first();

    $this->actingAs($admin)->put("/office/products/{$product->id}", [
        'game_id' => $game->id,
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => $store->id,
        'name' => 'Kaos Variable',
        'sku' => $product->sku,
        'type' => 'variable',
        'availability' => 'tersedia',
        'is_active' => 0,
        'attributes_present' => 1,
        'attributes' => [
            ['id' => $ukuran->id, 'name' => 'Ukuran', 'values' => $ukuran->values->map(fn ($v) => ['id' => $v->id, 'value' => $v->value, 'modifier' => 0])->all()],
        ],
        'variants' => [
            $s->id => ['price_rmb' => 0, 'weight_gram' => 100],
        ],
    ])->assertSessionHasErrors("variants.{$s->id}.price_rmb");

    // Draft tanpa harga (kosong) tetap boleh disimpan.
    $this->actingAs($admin)->put("/office/products/{$product->id}", [
        'game_id' => $game->id,
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => $store->id,
        'name' => 'Kaos Variable',
        'sku' => $product->sku,
        'type' => 'variable',
        'availability' => 'tersedia',
        'is_active' => 0,
        'attributes_present' => 1,
        'attributes' => [
            ['id' => $ukuran->id, 'name' => 'Ukuran', 'values' => $ukuran->values->map(fn ($v) => ['id' => $v->id, 'value' => $v->value, 'modifier' => 0])->all()],
        ],
        'variants' => [
            $s->id => ['price_rmb' => '', 'weight_gram' => 100],
        ],
    ])->assertSessionHasNoErrors();
});

test('produk variable lengkap bisa terbit walau form utama tidak mengirim data varian (regresi endpoint AJAX)', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create([
        'type' => Product::TYPE_VARIABLE,
        'name' => 'Bisa Terbit',
        'slug' => 'bisa-terbit',
        'sku' => 'TERBIT-1',
        'price_rmb' => 0,
        'game_id' => Game::factory()->create()->id,
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => Store::factory()->create()->id,
        // Factory default is_active=true akan mem-publish produk lewat mutator;
        // set eksplisit biar benar-benar mulai dari draft.
        'is_active' => false,
        'status' => Product::STATUS_DRAFT,
    ]);
    $product->variants()->create(['name' => 'V1', 'price_rmb' => 10, 'weight_gram' => 100, 'availability' => 'tersedia']);

    // Form utama TIDAK mengirim variants[] (input pindah ke form-variants-save).
    $this->actingAs($admin)->put("/office/products/{$product->id}", [
        'status' => Product::STATUS_PUBLISHED,
        'name' => 'Bisa Terbit',
        'slug' => 'bisa-terbit',
        'sku' => 'TERBIT-1',
        'game_id' => $product->game_id,
        'developer_id' => $product->developer_id,
        'store_id' => $product->store_id,
        'type' => 'variable',
        'weight_gram' => 100,
        'price_rmb' => 0,
    ])->assertSessionHasNoErrors()->assertRedirect();

    expect($product->fresh()->status)->toBe(Product::STATUS_PUBLISHED);
});

test('produk variable tanpa varian tetap diturunkan ke draft saat diterbitkan', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create([
        'type' => Product::TYPE_VARIABLE,
        'name' => 'Tanpa Varian',
        'slug' => 'tanpa-varian',
        'sku' => 'DRAFT-1',
        'price_rmb' => 0,
        'game_id' => Game::factory()->create()->id,
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => Store::factory()->create()->id,
        'is_active' => false,
        'status' => Product::STATUS_DRAFT,
    ]);

    $this->actingAs($admin)->put("/office/products/{$product->id}", [
        'status' => Product::STATUS_PUBLISHED,
        'name' => 'Tanpa Varian',
        'slug' => 'tanpa-varian',
        'sku' => 'DRAFT-1',
        'game_id' => $product->game_id,
        'developer_id' => $product->developer_id,
        'store_id' => $product->store_id,
        'type' => 'variable',
        'weight_gram' => 100,
        'price_rmb' => 0,
    ])->assertSessionHasNoErrors()->assertRedirect();

    expect($product->fresh()->status)->toBe(Product::STATUS_DRAFT);
    // Gate DB (enforcePublishRules) menurunkan status + pesan kuning.
    expect(session('warning'))->toContain('varian');
});

test('varian manual selamat dari rekonsiliasi lewat penanda is_manual', function () {
    // Keputusan desain: Tambah Manual = varian bebas di luar matriks atribut —
    // penanda is_manual yang melindunginya, bukan lagi heuristik "tanpa pivot".
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create(['type' => Product::TYPE_VARIABLE]);
    $manual = $product->variants()->create([
        'name' => 'Bonus Poster',
        'sku' => 'BONUS-1',
        'price_rmb' => 5,
        'weight_gram' => 20,
        'availability' => Product::AVAIL_TERSEDIA,
        'is_manual' => true,
    ]);

    $attr = $product->attributes()->create(['name' => 'Ukuran', 'position' => 1]);
    $vals = collect(['S', 'M'])->map(fn ($v, $i) => $attr->values()->create(['value' => $v, 'modifier' => 0, 'position' => $i]));

    // Model WooCommerce: rekonsiliasi hidup di tombol Generate Varian, bukan di
    // Simpan Atribut — varian manual tetap dilindungi lewat penanda is_manual.
    $res = $this->actingAs($admin)->postJson(route('office.products.generate-variations', $product));

    $res->assertOk();

    expect($manual->fresh())->not->toBeNull()
        ->and($product->variants()->count())->toBe(3); // 2 kombinasi + 1 manual
});
