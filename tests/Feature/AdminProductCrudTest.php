<?php

use App\Models\AdminNotification;
use App\Models\Game;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\Tag;
use App\Models\User;

function adminUser(): User
{
    return User::factory()->admin()->create();
}

test('admin dapat membuat produk baru', function () {
    $admin = adminUser();
    $game = Game::factory()->create();

    $this->actingAs($admin)->post('/office/products', [
        'game_id' => $game->id,
        'developer_id' => \App\Models\Developer::factory()->create()->id,
        'store_id' => \App\Models\Store::factory()->create()->id,
        'name' => 'Cosmic Fragrance',
        'sku' => 'COS-001',
        'slug' => 'cosmic-fragrance',
        'price_rmb' => 58,
        'weight_gram' => 500,
        'type' => 'single',
        'availability' => 'tersedia',
        'is_active' => 1,
    ])->assertRedirect();

    $product = Product::where('sku', 'COS-001')->firstOrFail();
    expect($product->name)->toBe('Cosmic Fragrance')
        ->and($product->weight_gram)->toBe(500);
});

test('admin dapat mengubah produk dan varian', function () {
    $admin = adminUser();
    $product = Product::factory()->create(['name' => 'Nama Lama']);

    $this->actingAs($admin)->put("/office/products/{$product->id}", [
        'game_id' => $product->game_id,
        'developer_id' => \App\Models\Developer::factory()->create()->id,
        'store_id' => \App\Models\Store::factory()->create()->id,
        'name' => 'Nama Baru',
        'sku' => $product->sku,
        'slug' => $product->slug,
        'price_rmb' => 80,
        'weight_gram' => 250,
        'type' => 'variable',
        'availability' => 'tersedia',
        'is_active' => 1,
    ])->assertRedirect();

    expect($product->fresh()->name)->toBe('Nama Baru')
        ->and((float) $product->fresh()->price_rmb)->toEqual(0.0); // variable: harga ada di varian, General diabaikan

    $this->flushSession();
    $this->actingAs($admin)->post("/office/products/{$product->id}/variants", [
        'name' => 'Tartaglia',
        'sku' => 'VAR-TART-1',
        'price_rmb' => 58,
        'weight_gram' => 50,
        'availability' => 'tersedia',
    ])->assertRedirect();

    expect($product->variants()->count())->toBe(1);
});

test('hard delete produk — order_items set null, snapshot tetap utuh', function () {
    $admin = adminUser();
    [, $order] = placeTestOrder();
    $snapshot = $order->items->first()->snapshot;
    $productId = $order->items->first()->product_id;
    $namaAsli = $snapshot->product_name;

    $this->actingAs($admin)->delete("/office/products/{$productId}")->assertRedirect();

    expect(Product::where('id', $productId)->exists())->toBeFalse()
        ->and($order->items->first()->fresh()->product_id)->toBeNull()
        ->and($snapshot->fresh()->product_name)->toBe($namaAsli);
});

test('bulk jadikan draft produk', function () {
    $admin = adminUser();
    $a = Product::factory()->create(['is_active' => true]);
    $b = Product::factory()->create(['is_active' => true]);

    $this->actingAs($admin)->post('/office/products/bulk', [
        'action' => 'draf',
        'ids' => [$a->id, $b->id],
    ])->assertRedirect();

    expect($a->fresh()->is_active)->toBeFalse()
        ->and($b->fresh()->is_active)->toBeFalse();
});

test('bulk edit berat varian set same', function () {
    $admin = adminUser();
    $product = Product::factory()->create(['type' => 'variant']);
    $v1 = ProductVariant::factory()->create(['product_id' => $product->id, 'weight_gram' => 100]);
    $v2 = ProductVariant::factory()->create(['product_id' => $product->id, 'weight_gram' => 200]);

    $this->actingAs($admin)->post("/office/products/{$product->id}/variants/bulk-weight", [
        'weight_gram' => 250,
        'ids' => [$v1->id, $v2->id],
    ])->assertRedirect();

    expect($v1->fresh()->weight_gram)->toBe(250)
        ->and($v2->fresh()->weight_gram)->toBe(250);
});

test('field produk wajib divalidasi', function () {
    $admin = adminUser();

    $this->actingAs($admin)->post('/office/products', [
        'name' => '',
        'sku' => '',
        'price_rmb' => -5,
        'type' => 'single',
        'is_active' => 1,
    ])->assertSessionHasErrors(['name', 'sku', 'price_rmb']);
});

test('buat split box menyalin produk tanpa varian dengan is_split_box aktif', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create(['name' => 'Figure Asli', 'price_rmb' => 100, 'is_active' => true]);
    ProductVariant::factory()->create(['product_id' => $product->id]);

    $this->actingAs($admin)->post("/office/products/{$product->id}/split-clone", [
        'split_name' => 'Figure Asli (Split Box)',
        'split_price_rmb' => 25,
    ])->assertRedirect();

    $copy = Product::where('name', 'Figure Asli (Split Box)')->firstOrFail();

    expect($copy->is_split_box)->toBeTrue()
        ->and($copy->is_active)->toBeFalse()
        ->and((float) $copy->price_rmb)->toBe(25.0)
        ->and($copy->variants()->count())->toBe(0)
        ->and($product->fresh()->is_split_box)->toBeFalse();
});

test('varian, bulk produk dan bulk berat divalidasi lewat form request khusus', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create();

    $this->actingAs($admin)->post("/office/products/{$product->id}/variants", [])->assertSessionHasErrors(['name', 'price_rmb', 'weight_gram', 'availability']);
    $this->flushSession();
    $this->actingAs($admin)->post('/office/products/bulk', ['action' => 'hapus'])->assertSessionHasErrors('ids');
    $this->flushSession();
    $this->actingAs($admin)->post("/office/products/{$product->id}/variants/bulk-weight", ['weight_gram' => 0])->assertSessionHasErrors(['weight_gram', 'ids']);
});

test('admin dapat menandai satu notifikasi dibaca', function () {
    $admin = User::factory()->admin()->create();
    $notification = AdminNotification::create(['type' => 'bukti_bayar', 'title' => 'Tes', 'target_url' => '/office/orders', 'is_read' => false]);

    $this->actingAs($admin)->post("/office/notifications/{$notification->id}/read")->assertRedirect('/office/orders');

    expect($notification->fresh()->is_read)->toBeTrue();
});

test('user terverifikasi yang membuka halaman verifikasi dialihkan, bukan error 500', function () {
    $this->actingAs(User::factory()->create())->get('/email/verify')->assertRedirect('/');
});

test('admin tidak dapat menghapus atau menurunkan role akunnya sendiri', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->delete("/office/users/{$admin->id}")->assertSessionHasErrors('delete');
    $this->flushSession();
    $this->actingAs($admin)->put("/office/users/{$admin->id}", [
        'name' => $admin->name, 'email' => $admin->email, 'role' => 'customer',
    ])->assertForbidden();

    expect($admin->fresh()->role)->toBe('admin');
});

test('edit user crush mempertahankan role crush', function () {
    $admin = User::factory()->admin()->create();
    $crush = User::factory()->create(['role' => 'crush']);

    $this->actingAs($admin)->put("/office/users/{$crush->id}", [
        'name' => $crush->name, 'email' => $crush->email, 'role' => 'crush',
    ])->assertRedirect();

    expect($crush->fresh()->role)->toBe('crush');
});

test('admin dapat mengunduh packing list PDF tanpa alamat; customer tidak bisa', function () {
    [$buyer, $order] = placeTestOrder();
    $order->update(['customer_note' => 'Bubble wrap ekstra']);

    $this->actingAs($buyer)->get("/office/orders/{$order->no_order}/packing-list")->assertForbidden();

    $this->flushSession();
    $response = $this->actingAs(User::factory()->admin()->create())->get("/office/orders/{$order->no_order}/packing-list");
    $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF');

    $html = view('admin.orders.packing-list', ['order' => $order->load(['items.snapshot', 'user'])])->render();
    expect($html)->toContain('Bubble wrap ekstra')->and($html)->not->toContain($buyer->alamat);
    $this->assertDatabaseHas('admin_logs', ['action' => 'download_packing_list']);
});

test('bulk edit harga RMB varian: hanya varian produk itu, validasi harga positif', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create();
    $a = ProductVariant::factory()->create(['product_id' => $product->id, 'price_rmb' => 10]);
    $other = ProductVariant::factory()->create(['price_rmb' => 10]);
    $url = route('office.products.variants.bulk-price', $product);

    $this->actingAs($admin)->postJson($url, ['price_rmb' => 55.5, 'ids' => [$a->id, $other->id]])
        ->assertOk()->assertJson(['updated' => 1]);
    expect((float) $a->fresh()->price_rmb)->toBe(55.5)->and((float) $other->fresh()->price_rmb)->toBe(10.0);

    $this->flushSession();
    $this->actingAs($admin)->postJson($url, ['price_rmb' => 0, 'ids' => [$a->id]])->assertJsonValidationErrors('price_rmb');
    $this->flushSession();
    $this->actingAs(User::factory()->create())->postJson($url, ['price_rmb' => 5, 'ids' => [$a->id]])->assertForbidden();
});

test('varian: SKU boleh kosong (tidak auto-generate), nama, harga, dan berat wajib', function () {
    $admin = adminUser();
    $product = Product::factory()->create(['sku' => 'PRD-1']);

    $this->actingAs($admin)->post("/office/products/{$product->id}/variants", [
        'name' => 'Size L', 'price_rmb' => 10, 'weight_gram' => 100, 'availability' => 'tersedia',
    ])->assertSessionHasNoErrors();

    expect($product->variants()->first()->sku)->toBeNull();

    $this->flushSession();
    $this->actingAs($admin)->post("/office/products/{$product->id}/variants", [
        'name' => 'Size M', 'sku' => 'X-1', 'price_rmb' => 10, 'weight_gram' => 100, 'availability' => 'tersedia',
    ])->assertSessionHasNoErrors();

    expect($product->variants()->latest('id')->first()->sku)->toBe('X-1');

    $this->flushSession();
    $this->actingAs($admin)->post("/office/products/{$product->id}/variants", [
        'sku' => 'X-2', 'price_rmb' => 10, 'weight_gram' => 100, 'availability' => 'tersedia',
    ])->assertSessionHasErrors('name');

    $this->flushSession();
    $this->actingAs($admin)->post("/office/products/{$product->id}/variants", [
        'name' => 'Tanpa Harga', 'weight_gram' => 100, 'availability' => 'tersedia',
    ])->assertSessionHasErrors('price_rmb');

    // Berat tanpa fallback ke berat induk: kosong = 0 gram = ongkir 0.
    $this->flushSession();
    $this->actingAs($admin)->post("/office/products/{$product->id}/variants", [
        'name' => 'Tanpa Berat', 'price_rmb' => 10, 'availability' => 'tersedia',
    ])->assertSessionHasErrors('weight_gram');
});

test('varian tidak dibuat inline saat buat produk — via generate variations', function () {
    $admin = adminUser();
    $game = Game::factory()->create();

    $this->actingAs($admin)->post('/office/products', [
        'game_id' => $game->id, 'name' => 'Inline', 'sku' => 'INL-1', 'slug' => 'inline',
        'developer_id' => \App\Models\Developer::factory()->create()->id,
        'store_id' => \App\Models\Store::factory()->create()->id,
        'price_rmb' => 50, 'weight_gram' => 100, 'type' => 'variable', 'availability' => 'tersedia',
        'variants' => [['name' => 'A', 'price_rmb' => 5]],
    ])->assertRedirect();

    expect(Product::where('sku', 'INL-1')->first()->variants()->count())->toBe(0);
});

test('Buat Split Box: nama diberi suffix (Split Box) dan slug di-regenerate dari nama', function () {
    $admin = adminUser();
    $product = Product::factory()->create(['name' => 'Millennium T-Shirt', 'slug' => 'millennium-tshirt']);

    $this->actingAs($admin)->post(route('office.products.split-clone', $product), [
        'split_name' => 'Millennium T-Shirt', 'split_price_rmb' => 10,
    ])->assertRedirect();

    $copy = Product::where('is_split_box', true)->firstOrFail();
    expect($copy->name)->toBe('Millennium T-Shirt (Split Box)')
        ->and($copy->slug)->toBe('millennium-t-shirt-split-box');

    // Nama diedit manual (suffix dihapus / diganti kapitalisasi) tetap dinormalisasi; slug dijamin unik.
    $this->flushSession();
    $this->actingAs($admin)->post(route('office.products.split-clone', $product), [
        'split_name' => 'Millennium T-Shirt (split box)', 'split_price_rmb' => 10,
    ])->assertRedirect();

    $second = Product::where('is_split_box', true)->latest('id')->firstOrFail();
    expect($second->name)->toBe('Millennium T-Shirt (Split Box)')
        ->and($second->slug)->toBe('millennium-t-shirt-split-box-2');
});

test('produk single tidak bisa disimpan dengan harga 0', function () {
    $admin = adminUser();
    $game = Game::factory()->create();

    $payload = [
        'game_id' => $game->id,
        'developer_id' => \App\Models\Developer::factory()->create()->id,
        'store_id' => \App\Models\Store::factory()->create()->id,
        'name' => 'Produk Gratis',
        'sku' => 'ZERO-1',
        'type' => 'single',
        'price_rmb' => 0,
        'weight_gram' => 100,
        'availability' => 'tersedia',
        'is_active' => 1,
    ];

    $this->actingAs($admin)->post('/office/products', $payload)
        ->assertSessionHasErrors('price_rmb');

    expect(Product::where('sku', 'ZERO-1')->exists())->toBeFalse();

    // Harga normal tetap lolos.
    $payload['price_rmb'] = 12;

    $this->flushSession();
    $this->actingAs($admin)->post('/office/products', $payload)->assertSessionHasNoErrors();

    expect(Product::where('sku', 'ZERO-1')->exists())->toBeTrue();
});

test('diskon dalam RMB yang melebihi harga jual ditolak', function () {
    $admin = adminUser();
    $game = Game::factory()->create();
    $store = Store::factory()->create(['min_belanja_rmb' => 100, 'ongkir_rmb' => 7]);

    $payload = [
        'game_id' => $game->id,
        'developer_id' => \App\Models\Developer::factory()->create()->id,
        'store_id' => \App\Models\Store::factory()->create()->id,
        'store_id' => $store->id,
        'name' => 'Produk Diskon',
        'sku' => 'DISC-1',
        'type' => 'single',
        'price_rmb' => 58,
        'weight_gram' => 500, // base bersih Rp 210.000
        'availability' => 'tersedia',
        'is_active' => 1,
        'discount_amount' => 100, // 100 RMB x rate 3.000 = Rp 300.000 > base
    ];

    $this->actingAs($admin)->post('/office/products', $payload)
        ->assertSessionHasErrors('discount_amount');

    expect(Product::where('sku', 'DISC-1')->exists())->toBeFalse();

    // Diskon wajar (5 RMB = Rp 15.000) tetap lolos.
    $payload['discount_amount'] = 5;

    $this->flushSession();
    $this->actingAs($admin)->post('/office/products', $payload)->assertSessionHasNoErrors();

    expect(Product::where('sku', 'DISC-1')->exists())->toBeTrue();
});

test('admin dapat menghapus satu varian dari form produk', function () {
    $admin = adminUser();
    $product = Product::factory()->create(['type' => Product::TYPE_VARIABLE]);
    $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'weight_gram' => 100]);

    $this->actingAs($admin)->delete("/office/products/{$product->id}/variants/{$variant->id}")
        ->assertRedirect(route('office.products.edit', $product));

    expect(ProductVariant::find($variant->id))->toBeNull();
});

test('tab atribut & variasi terpisah, tabel variasi punya SKU, foto, & hapus massal', function () {
    $admin = adminUser();
    $product = Product::factory()->create([
        'type' => Product::TYPE_VARIABLE,
        'sku' => 'PRD-SKU-9',
        'price_rmb' => 0,
    ]);
    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'weight_gram' => 100,
        'image_path' => 'products/varian-contoh.webp',
    ]);

    $html = $this->actingAs($admin)->get("/office/products/{$product->id}/edit")->assertOk()->getContent();

    $expectations = [
        'tombol simpan atribut' => str_contains($html, 'Simpan Atribut'),
        'tombol gabungan lama hilang' => ! str_contains($html, 'Simpan & Generate Varian'),
        'tombol buat variasi otomatis' => str_contains($html, 'Buat Variasi Otomatis'),
        'tombol tambah manual' => str_contains($html, 'Tambah Manual'),
        'tombol hapus semua varian' => str_contains($html, 'Hapus SEMUA varian? Atribut akan tetap ada.'),
        'route hapus semua' => str_contains($html, route('office.products.variants.destroy-all', $product)),
        'form tambah manual' => str_contains($html, 'id="form-variant-new"')
            && str_contains($html, route('office.products.variants.store', $product)),
        'baris tambah manual' => str_contains($html, 'id="variant-new-row"'),
        'input sku varian' => str_contains($html, 'name="variants['.$variant->id.'][sku]"'),
        'input diskon varian' => str_contains($html, 'name="variants['.$variant->id.'][discount_amount]"'),
        'periode diskon di general' => str_contains($html, 'Periode Diskon')
            && str_contains($html, 'name="discount_start"')
            && str_contains($html, 'name="discount_end"'),
        'nominal diskon produk (single)' => str_contains($html, 'name="discount_amount" id="field-discount-amount" data-simple-only'),
        'placeholder sku induk' => str_contains($html, 'placeholder="PRD-SKU-9"'),
        'komponen upload foto varian' => str_contains($html, 'name="variants['.$variant->id.'][image]"')
            && str_contains($html, 'data-up-frame'),
        'tombol hapus foto varian' => str_contains($html, 'variants['.$variant->id.'][remove_image]')
            && str_contains($html, 'data-up-clear'),
        'ringkasan hasil rekonsiliasi' => str_contains($html, 'varian basi dihapus'),
    ];

    foreach ($expectations as $label => $ok) {
        expect($ok)->toBeTrue($label);
    }
});

test('baris tambah variasi manual tetap tersedia walau belum ada variasi', function () {
    $admin = adminUser();
    $product = Product::factory()->create([
        'type' => Product::TYPE_VARIABLE,
        'sku' => 'PRD-KOSONG-1',
        'price_rmb' => 0,
    ]);

    $html = $this->actingAs($admin)->get("/office/products/{$product->id}/edit")->assertOk()->getContent();

    expect($product->variants()->count())->toBe(0)
        ->and(str_contains($html, 'Belum ada variasi.'))->toBeTrue()
        ->and(str_contains($html, 'id="variant-new-row"'))->toBeTrue()
        ->and(str_contains($html, 'Buat Variasi Otomatis'))->toBeTrue()
        ->and(str_contains($html, 'Hapus Semua Varian'))->toBeFalse();
});

test('bulk hapus menghapus banyak produk sekaligus', function () {
    $admin = adminUser();
    $products = Product::factory()->count(3)->create();

    $this->actingAs($admin)->post('/office/products/bulk', [
        'action' => 'hapus',
        'ids' => $products->pluck('id')->all(),
    ])->assertRedirect();

    expect(Product::whereIn('id', $products->pluck('id'))->count())->toBe(0);
});

test('bulk ubah tag mengganti tag semua produk terpilih', function () {
    $admin = adminUser();
    $tagA = Tag::factory()->create(['name' => 'Presale']);
    $tagB = Tag::factory()->create(['name' => 'Lama']);

    $products = Product::factory()->count(3)->create();
    $products->first()->tags()->attach($tagB);

    $this->actingAs($admin)->post('/office/products/bulk', [
        'action' => 'ubah_tag',
        'ids' => $products->pluck('id')->all(),
        'tag_ids' => [$tagA->id],
    ])->assertRedirect();

    foreach ($products as $product) {
        expect($product->fresh()->tags()->pluck('tags.id')->all())->toBe([$tagA->id]);
    }
});

test('bulk ubah tag tanpa pilihan tag ditolak', function () {
    $admin = adminUser();
    $product = Product::factory()->create();

    $this->actingAs($admin)->post('/office/products/bulk', [
        'action' => 'ubah_tag',
        'ids' => [$product->id],
    ])->assertSessionHasErrors('tag_ids');
});

test('admin dapat mengunduh label pengiriman PDF dengan alamat; customer tidak bisa', function () {
    [$buyer, $order] = placeTestOrder();
    $order->update([
        'shipping_address' => 'Jl. Kenanga No. 99, RT 02 / RW 03',
        'shipping_phone' => '081234567890',
        'shipping_district' => 'Kebayoran Baru',
        'shipping_city' => 'Jakarta Selatan',
        'shipping_province' => 'DKI Jakarta',
        'shipping_postal_code' => '12180',
    ]);

    $this->actingAs($buyer)->get("/office/orders/{$order->no_order}/shipping-label")->assertForbidden();

    $this->flushSession();
    $response = $this->actingAs(User::factory()->admin()->create())->get("/office/orders/{$order->no_order}/shipping-label");
    $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF');

    // Isi label: penerima + alamat lengkap + No HP + No. Order (beda dari packing list).
    $html = view('admin.orders.shipping-label', ['order' => $order->load(['items', 'user'])])->render();
    expect($html)->toContain('Jl. Kenanga No. 99')
        ->and($html)->toContain('Jakarta Selatan')
        ->and($html)->toContain('12180')
        ->and($html)->toContain('081234567890')
        ->and($html)->toContain($order->no_order);
    $this->assertDatabaseHas('admin_logs', ['action' => 'download_shipping_label']);
});
