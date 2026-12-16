<?php

use App\Models\Developer;
use App\Models\Game;
use App\Models\Product;
use App\Models\Store;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\UploadedFile;

test('duplicate produk variable menyalin atribut, varian, harga, dan relasi atribut', function () {
    $admin = User::factory()->admin()->create();
    $game = Game::factory()->create();
    $store = Store::factory()->create(['min_belanja_rmb' => 100, 'ongkir_rmb' => 7]);
    $tag = Tag::factory()->create();

    $this->actingAs($admin)->post('/office/products', [
        'game_id' => $game->id,
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => Store::factory()->create()->id,
        'store_id' => $store->id,
        'name' => 'Kaos Variable',
        'sku' => 'VAR-'.uniqid(),
        'type' => 'variable',
        'availability' => 'tersedia',
        'is_active' => 1,
        'attributes_present' => 1,
        'attributes' => [['name' => 'Ukuran', 'values' => [['value' => 'S'], ['value' => 'M']]]],
        'tags' => [$tag->id],
    ])->assertRedirect();

    $product = Product::where('name', 'Kaos Variable')->firstOrFail();
    $this->flushSession();
    $this->actingAs($admin)->post("/office/products/{$product->id}/generate-variations")
        // Varian sudah terbentuk saat create — generate = pertahankan
        // (respons memuat ringkasan created/kept/deleted + partial tabel varian).
        ->assertJson(['success' => true, 'created' => 0, 'kept' => 2, 'deleted' => 0, 'variantCount' => 2]);

    $variants = $product->variants()->orderBy('id')->get();
    [$s, $m] = [$variants[0], $variants[1]];

    // Isi harga + berat per varian supaya ikut ke-salin.
    $this->flushSession();
    $this->actingAs($admin)->put("/office/products/{$product->id}", [
        'game_id' => $game->id,
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => Store::factory()->create()->id,
        'store_id' => $store->id,
        'name' => 'Kaos Variable',
        'sku' => $product->sku,
        'type' => 'variable',
        'availability' => 'tersedia',
        'is_active' => 1,
        'attributes_present' => 1,
        'tags' => [$tag->id],
        'attributes' => [
            ['id' => $product->attributes()->first()->id, 'name' => 'Ukuran', 'values' => $product->attributes()->first()->values->map(fn ($v) => ['id' => $v->id, 'value' => $v->value, 'modifier' => 0])->all()],
        ],
        'variants' => [
            $s->id => ['price_rmb' => 10, 'weight_gram' => 300, 'availability' => 'tersedia'],
            $m->id => ['price_rmb' => 20, 'weight_gram' => 300, 'availability' => 'kosong'],
        ],
    ])->assertRedirect();

    // Duplicate
    $this->flushSession();
    $this->actingAs($admin)->post("/office/products/{$product->id}/duplicate")->assertRedirect();

    $copy = Product::where('name', 'Kaos Variable (Salinan)')->latest('id')->firstOrFail();

    expect($copy->is_active)->toBeFalse()
        ->and($copy->sku)->toStartWith($product->sku.'-COPY-')
        ->and($copy->slug)->not->toBe($product->slug)
        ->and($copy->game_id)->toBe($product->game_id)
        ->and($copy->store_id)->toBe($product->store_id)
        ->and($copy->type)->toBe('variable');

    // Atribut + nilai tersalin
    expect($copy->attributes()->count())->toBe(1);
    $copyAttr = $copy->attributes()->first();
    expect($copyAttr->name)->toBe('Ukuran')
        ->and($copyAttr->values()->pluck('value')->sort()->values()->all())->toBe(['M', 'S']);

    // Varian tersalin (2), harga/berat/stok ikut, relasi atribut ke-relink
    $copyVariants = $copy->variants()->orderBy('id')->get();
    expect($copyVariants)->toHaveCount(2);
    expect($copyVariants->pluck('price_rmb')->sort()->values()->all())->toEqual(['10.00', '20.00']);
    expect($copyVariants->every(fn ($v) => (int) $v->weight_gram === 300))->toBeTrue();
    expect($copyVariants->pluck('availability')->sort()->values()->all())->toBe(['kosong', 'tersedia']);
    expect($copyVariants->every(fn ($v) => $v->attributeValues()->count() === 1))->toBeTrue();

    // Tags tersalin
    expect($copy->tags->pluck('id')->all())->toBe([$tag->id]);
});

test('duplicate produk single TIDAK menyalin gambar', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/office/products', [
        'game_id' => Game::factory()->create()->id,
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => Store::factory()->create()->id,
        'name' => 'Kaos Gambar',
        'sku' => 'IMG-'.uniqid(),
        'type' => 'single',
        'price_rmb' => 58,
        'weight_gram' => 500,
        'availability' => 'tersedia',
        'is_active' => 1,
        'image' => UploadedFile::fake()->image('foto.jpg'),
    ])->assertRedirect();

    $product = Product::where('name', 'Kaos Gambar')->latest('id')->firstOrFail();
    expect($product->image_path)->not->toBeNull();

    $this->flushSession();
    $this->actingAs($admin)->post("/office/products/{$product->id}/duplicate")->assertRedirect();

    $copy = Product::where('name', 'Kaos Gambar (Salinan)')->latest('id')->firstOrFail();
    expect($copy->image_path)->toBeNull()
        ->and($copy->description_image_path)->toBeNull()
        ->and($copy->is_active)->toBeFalse();
});

test('upload gambar baru ke produk salinan berjalan normal', function () {
    $admin = User::factory()->admin()->create();
    $product = productFinal255();

    $this->actingAs($admin)->post("/office/products/{$product->id}/duplicate")->assertRedirect();
    $copy = Product::where('name', $product->name.' (Salinan)')->latest('id')->firstOrFail();
    expect($copy->image_path)->toBeNull();

    $this->flushSession();
    $this->actingAs($admin)->put("/office/products/{$copy->id}", [
        'game_id' => $copy->game_id,
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => Store::factory()->create()->id,
        'store_id' => $copy->store_id,
        'name' => $copy->name,
        'sku' => $copy->sku,
        'type' => $copy->type,
        'price_rmb' => $copy->price_rmb,
        'weight_gram' => $copy->weight_gram,
        'availability' => 'tersedia',
        'is_active' => 1,
        'image' => UploadedFile::fake()->image('baru.jpg'),
    ])->assertRedirect();

    $copy->refresh();
    expect($copy->image_path)->not->toBeNull()
        ->and(file_exists(storage_path('app/private/'.$copy->image_path)))->toBeTrue();
});

test('order & invoice tetap tampil setelah produk dihapus', function () {
    [$user, $order] = placeTestOrder();
    $product = $order->items->first()->product;
    $snapshot = $order->items->first()->snapshot;

    $this->actingAs(User::factory()->admin()->create())
        ->delete("/office/products/{$product->id}")->assertRedirect();

    expect(Product::where('id', $product->id)->exists())->toBeFalse();

    $this->flushSession();
    $this->actingAs($user)->get("/profile/orders/{$order->no_order}")->assertOk()
        ->assertSee($snapshot->product_name);

    // Invoice PDF tetap ter-render dari snapshot (tidak crash walau produk hilang).
    $this->flushSession();
    $this->actingAs($user)->get("/profile/orders/{$order->no_order}/invoice")
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $invoiceHtml = view('frontend.order.invoice', ['order' => $order->fresh()->load('items.snapshot', 'user')])->render();
    expect($invoiceHtml)->toContain($snapshot->product_name);
});

test('hapus produk permanen hilang dari daftar dan frontend', function () {
    $admin = User::factory()->admin()->create();
    $product = productFinal255();
    $product->update(['is_active' => true]);

    $this->actingAs(User::factory()->create())
        ->get("/{$product->game->slug}/{$product->slug}")->assertOk();

    $this->flushSession();
    $this->actingAs($admin)->delete("/office/products/{$product->id}")->assertRedirect();

    expect(Product::where('id', $product->id)->exists())->toBeFalse()
        ->and($product->variants()->count())->toBe(0);

    $this->flushSession();
    $this->actingAs(User::factory()->create())
        ->get("/{$product->game->slug}/{$product->slug}")->assertNotFound();
});
