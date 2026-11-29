<?php

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/**
 * P1 audit (tabel utama): guard berat/harga varian, batas ukuran gambar,
 * dan urutan harga tayang.
 */
test('varian tanpa berat ditolak validasi saat dibuat (PRD 13.4 — kosong = 0 gram = ongkir 0)', function () {
    $admin = User::factory()->admin()->create();

    $product = Product::factory()->create([
        'type' => Product::TYPE_VARIABLE,
        'is_active' => true,
        'status' => Product::STATUS_PUBLISHED,
        'price_rmb' => 0,
        'weight_gram' => null,
    ]);

    $this->actingAs($admin)
        ->post(route('office.products.variants.store', $product), [
            'name' => 'Varian Kosong',
            'sku' => 'V-KOSONG',
            'price_rmb' => 60,
            'weight_gram' => null,
            'availability' => 'tersedia',
        ])
        ->assertSessionHasErrors('weight_gram');

    // Defense-in-depth: guard aturan terbit jalan setelah CRUD varian —
    // varian yang lolos via jalur non-HTTP pun produk tidak tinggal terbit 0 gram.
    $variant = $product->variants()->create([
        'name' => 'Varian Model',
        'price_rmb' => 60,
        'weight_gram' => null, // langsung model — bypass validasi HTTP
        'availability' => 'tersedia',
    ]);
    $variant->refresh();

    $product->refresh();

    // enforcePublishRules dipanggil controller; di jalur model ini produk tetap
    // terbit HANYA bila berat varian terisi. Simulasi: berat null dijalankan
    // lewat guard yang sama seperti storeVariant.
    $guard = app(\App\Http\Controllers\Admin\ProductController::class);
    $ref = new ReflectionMethod($guard, 'enforcePublishRules');
    $ref->setAccessible(true);

    expect($ref->invoke($guard, $product))->not->toBeNull()
        ->and($product->fresh()->is_active)->toBeFalse();
});

test('gambar produk ditolak di atas 1 MB dan gambar deskripsi di atas 2 MB (PRD 13.6)', function () {
    $admin = User::factory()->admin()->create();
    $game = App\Models\Game::factory()->create();

    $payload = fn (array $overrides = []) => array_merge([
        'game_id' => $game->id,
        'developer_id' => \App\Models\Developer::factory()->create()->id,
        'store_id' => \App\Models\Store::factory()->create()->id,
        'name' => 'Produk Gambar',
        'sku' => 'IMG-'.uniqid(),
        'price_rmb' => 58,
        'weight_gram' => 100,
        'type' => 'single',
        'availability' => 'tersedia',
        'is_active' => 1,
    ], $overrides);

    // 1.5 MB foto utama -> ditolak
    $oversized = UploadedFile::fake()->create('besar.jpg', 1536, 'image/jpeg');

    $this->actingAs($admin)
        ->post(route('office.products.store'), $payload(['image' => $oversized]))
        ->assertSessionHasErrors('image');

    // Gambar deskripsi 3 MB -> ditolak
    $bigDesc = UploadedFile::fake()->create('deskripsi.jpg', 3072, 'image/jpeg');

    $this->actingAs($admin)
        ->post(route('office.products.store'), $payload(['description_image' => $bigDesc]))
        ->assertSessionHasErrors('description_image');
});

test('termurah/termahal mengurutkan harga tayang lintas produk variable (PRD 13.7)', function () {
    // Varian termurah 50 RMB < produk single 100 RMB — meski price_rmb induk
    // variable = 0, ia TIDAK boleh dianggap termurah.
    $game = \App\Models\Game::factory()->create();
    $store = \App\Models\Store::factory()->create(['min_belanja_rmb' => 100, 'ongkir_rmb' => 7]);

    $cheapVariable = Product::factory()->create([
        'game_id' => $game->id, 'store_id' => $store->id,
        'developer_id' => \App\Models\Developer::factory()->create()->id,
        'type' => Product::TYPE_VARIABLE, 'is_active' => true,
        'price_rmb' => 0, 'weight_gram' => null,
    ]);
    ProductVariant::factory()->create([
        'product_id' => $cheapVariable->id, 'price_rmb' => 50, 'weight_gram' => 50,
    ]);

    $expensiveSingle = Product::factory()->create([
        'game_id' => $game->id, 'store_id' => $store->id,
        'developer_id' => \App\Models\Developer::factory()->create()->id,
        'type' => 'single', 'is_active' => true,
        'price_rmb' => 100, 'weight_gram' => 200,
    ]);

    $cheap = Product::factory()->create([
        'game_id' => $game->id, 'store_id' => $store->id,
        'developer_id' => \App\Models\Developer::factory()->create()->id,
        'type' => 'single', 'is_active' => true,
        'price_rmb' => 20, 'weight_gram' => 50,
    ]);

    $svc = app(\App\Services\Product\CatalogFilterService::class);

    $asc = $svc->sort(\App\Models\Product::query()->visible(), 'termurah')->pluck('products.id')->all();
    expect($asc)->toBe([$cheap->id, $cheapVariable->id, $expensiveSingle->id]);

    $desc = $svc->sort(\App\Models\Product::query()->visible(), 'termahal')->pluck('products.id')->all();
    expect($desc)->toBe([$expensiveSingle->id, $cheapVariable->id, $cheap->id]);
});

test('filter ketersediaan Kosong menampilkan produk kosong (PRD 13.7)', function () {
    $game = \App\Models\Game::factory()->create();
    $store = \App\Models\Store::factory()->create(['min_belanja_rmb' => 100, 'ongkir_rmb' => 7]);

    $kosongSingle = Product::factory()->create([
        'game_id' => $game->id, 'store_id' => $store->id,
        'developer_id' => \App\Models\Developer::factory()->create()->id,
        'type' => 'single', 'is_active' => true,
        'price_rmb' => 50, 'weight_gram' => 50,
        'availability' => Product::AVAIL_KOSONG,
    ]);

    $tersediaSingle = Product::factory()->create([
        'game_id' => $game->id, 'store_id' => $store->id,
        'developer_id' => \App\Models\Developer::factory()->create()->id,
        'type' => 'single', 'is_active' => true,
        'price_rmb' => 50, 'weight_gram' => 50,
        'availability' => Product::AVAIL_TERSEDIA,
    ]);

    $request = \Illuminate\Http\Request::create('/search', 'GET', ['availability' => 'kosong']);
    $svc = app(\App\Services\Product\CatalogFilterService::class);
    $ids = $svc->apply(\App\Models\Product::query(), $request)->pluck('products.id')->all();

    expect($ids)->toContain($kosongSingle->id)
        ->and($ids)->not->toContain($tersediaSingle->id);

    // Tanpa filter = hanya produk bersetok (perilaku lama terjaga).
    $idsDefault = $svc->apply(\App\Models\Product::query(), \Illuminate\Http\Request::create('/search', 'GET'))
        ->pluck('products.id')->all();
    expect($idsDefault)->toContain($tersediaSingle->id)
        ->and($idsDefault)->not->toContain($kosongSingle->id);
});

test('urutan Relevansi eksplisit tersedia dan mempertahankan urutan standar (PRD 13.7)', function () {
    expect(\App\Services\Product\CatalogFilterService::SORTS)->toContain('relevansi');

    $svc = app(\App\Services\Product\CatalogFilterService::class);
    $q = $svc->sort(\App\Models\Product::query(), 'relevansi');
    expect($q->getQuery()->orders ?? [])->toBe([]);
});
