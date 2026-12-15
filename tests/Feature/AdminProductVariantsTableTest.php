<?php

use App\Models\AdminLog;
use App\Models\Product;
use App\Models\User;

use function Pest\Laravel\actingAs;

/**
 * Tabel varian ala WooCommerce: pagination + tombol Simpan Varians yang
 * terpisah dari Simpan produk utama (request pemilik).
 */
test('tabel varian dipaginasi 15 per halaman dan bisa tampilkan semua', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create([
        'type' => Product::TYPE_VARIABLE,
        'sku' => 'VAR-PAGE-1',
        'price_rmb' => 0,
    ]);

    for ($i = 1; $i <= 17; $i++) {
        $product->variants()->create([
            'name' => 'Varian '.$i,
            'price_rmb' => 10 + $i,
            'weight_gram' => 100 + $i,
            'availability' => 'tersedia',
        ]);
    }

    // Halaman 1: 15 baris pertama + info pagination + tombol berikutnya.
    $html = actingAs($admin)->get(route('office.products.variants-table', $product))
        ->assertOk()->getContent();

    expect(str_contains($html, 'Varian 1'))->toBeTrue()
        ->and(str_contains($html, 'Varian 15'))->toBeTrue()
        ->and(str_contains($html, 'Varian 16'))->toBeFalse()
        ->and(str_contains($html, 'Menampilkan 1–15 dari 17 varian'))->toBeTrue()
        ->and(str_contains($html, 'aria-current="page"'))->toBeTrue()
        ->and(str_contains($html, 'aria-label="Halaman berikutnya"'))->toBeTrue();

    // Halaman 2: sisa 2 varian.
    $html = actingAs($admin)->get(route('office.products.variants-table', ['product' => $product, 'vpage' => 2]))
        ->assertOk()->getContent();

    expect(str_contains($html, 'Varian 16'))->toBeTrue()
        ->and(str_contains($html, 'Varian 17'))->toBeTrue()
        ->and(str_contains($html, 'Menampilkan 16–17 dari 17 varian'))->toBeTrue();

    // Tampilkan semua: 17 baris sekaligus.
    $html = actingAs($admin)->get(route('office.products.variants-table', ['product' => $product, 'vall' => 1]))
        ->assertOk()->getContent();

    expect(str_contains($html, 'Varian 17'))->toBeTrue()
        ->and(str_contains($html, 'Menampilkan 17 varian'))->toBeTrue();

    // Halaman di luar jangkauan dibatasi ke halaman terakhir.
    $html = actingAs($admin)->get(route('office.products.variants-table', ['product' => $product, 'vpage' => 99]))
        ->assertOk()->getContent();

    expect(str_contains($html, 'Varian 17'))->toBeTrue();
});

test('Simpan Varians menyimpan baris tabel tanpa menyentuh produk utama', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create([
        'type' => Product::TYPE_VARIABLE,
        'name' => 'Produk Varian Simpan',
        'sku' => 'VAR-SAVE-1',
        'price_rmb' => 0,
    ]);
    $variant = $product->variants()->create([
        'name' => 'Varian A',
        'price_rmb' => 10,
        'weight_gram' => 100,
        'availability' => 'kosong',
    ]);

    $originalName = $product->name;
    $originalPrice = $product->price_rmb;

    $res = actingAs($admin)->post(route('office.products.variants-save', $product), [
        'variants' => [
            $variant->id => [
                'sku' => 'VAR-A-1',
                'price_rmb' => '25.5',
                'weight_gram' => '250',
                'availability' => 'tersedia',
            ],
        ],
    ]);

    $res->assertOk()->assertJson(['success' => true]);

    $variant->refresh();
    $product->refresh();

    expect($variant->sku)->toBe('VAR-A-1')
        ->and((float) $variant->price_rmb)->toBe(25.5)
        ->and($variant->weight_gram)->toBe(250)
        ->and($variant->availability)->toBe('tersedia')
        // Produk induk tidak tersentuh oleh Simpan Varians.
        ->and($product->name)->toBe($originalName)
        ->and($product->price_rmb)->toBe($originalPrice)
        // Tercatat Admin Log.
        ->and(AdminLog::where('model', 'Product')->where('model_id', $product->id)
            ->where('action', 'update')->where('description', 'Simpan varian (tabel)')->exists())->toBeTrue()
        // Response berisi HTML partial untuk ditukar in-place.
        ->and($res->json('html'))->toContain('name="variants['.$variant->id.'][sku]"')
        ->and($res->json('variantCount'))->toBe(1);
});

test('Simpan Varians menolak SKU duplikat dengan 422 + pesan', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create([
        'type' => Product::TYPE_VARIABLE,
        'sku' => 'VAR-DUP-1',
        'price_rmb' => 0,
    ]);
    $a = $product->variants()->create(['name' => 'A', 'price_rmb' => 10, 'weight_gram' => 100, 'availability' => 'tersedia']);
    $b = $product->variants()->create(['name' => 'B', 'price_rmb' => 20, 'weight_gram' => 100, 'availability' => 'tersedia', 'sku' => 'SKU-DIPAKAI']);

    actingAs($admin)->post(route('office.products.variants-save', $product), [
        'variants' => [
            $a->id => ['sku' => 'SKU-DIPAKAI'],
        ],
    ])->assertStatus(422)->assertJsonValidationErrors(['variants.'.$a->id.'.sku']);

    expect($a->refresh()->sku)->toBeNull();
    expect($b->refresh()->sku)->toBe('SKU-DIPAKAI');
});

test('hapus varian lewat endpoint AJAX membalas HTML partial yang baru', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create([
        'type' => Product::TYPE_VARIABLE,
        'sku' => 'VAR-DEL-1',
        'price_rmb' => 0,
    ]);
    $a = $product->variants()->create(['name' => 'A', 'price_rmb' => 10, 'weight_gram' => 100, 'availability' => 'tersedia']);
    $b = $product->variants()->create(['name' => 'B', 'price_rmb' => 20, 'weight_gram' => 100, 'availability' => 'tersedia']);

    actingAs($admin)->post(route('office.products.variants.destroy', ['product' => $product, 'variant' => $a]), [
        '_method' => 'DELETE',
    ], ['Accept' => 'application/json'])->assertOk()->assertJson(['success' => true, 'variantCount' => 1]);

    expect($product->variants()->count())->toBe(1);

    // Hapus semua lewat endpoint yang sama.
    actingAs($admin)->post(route('office.products.variants.destroy-all', $product), [
        '_method' => 'DELETE',
    ], ['Accept' => 'application/json'])->assertOk()->assertJson(['success' => true, 'variantCount' => 0]);

    expect($product->variants()->count())->toBe(0)
        ->and($product->attributes()->count())->toBe(0);
});

test('form edit memuat partial varian dan Simpan Varians tidak ikut form utama', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create([
        'type' => Product::TYPE_VARIABLE,
        'sku' => 'VAR-FORM-1',
        'price_rmb' => 0,
    ]);
    $variant = $product->variants()->create([
        'name' => 'Varian X',
        'price_rmb' => 10,
        'weight_gram' => 100,
        'availability' => 'tersedia',
    ]);

    $html = actingAs($admin)->get("/office/products/{$product->id}/edit")->assertOk()->getContent();

    expect(str_contains($html, 'Simpan Varians'))->toBeTrue()
        // Input baris milik form di luar form produk utama — kini
        // form-attributes-replace, yang mengirim atribut + isian tabel varian
        // sekaligus ("Simpan & Isi Varian") sehingga harga/berat tidak hilang
        // saat daftar nilai atribut diganti.
        ->and(str_contains($html, 'id="form-attributes-replace"'))->toBeTrue()
        ->and(str_contains($html, 'form="form-attributes-replace" name="rows['.$variant->id.'][sku]"'))->toBeTrue()
        // Form hapus per varian yang lama sudah tidak ada (hapus via AJAX).
        ->and(str_contains($html, 'form-variant-del'))->toBeFalse();
});

test('hapus varian tiap baris & Hapus Terpilih TIDAK memakai data-confirm (bentrok modal deklaratif)', function () {
    // Umpan 15 Des: tombol hapus varian pakai AJAX + modal sendiri di JS. Selama
    // atribut data-confirm masih menempel, klik pertama ditelan interseptor
    // app-modal.js/confirm-modal sehingga action tak pernah dieksekusi.
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create([
        'type' => Product::TYPE_VARIABLE,
        'sku' => 'VAR-CONFIRM-1',
        'price_rmb' => 0,
    ]);
    $variant = $product->variants()->create([
        'name' => 'Varian Y',
        'price_rmb' => 10,
        'weight_gram' => 100,
        'availability' => 'tersedia',
    ]);

    $html = actingAs($admin)->get(route('office.products.variants-table', $product))
        ->assertOk()->getContent();

    expect(str_contains($html, 'data-variant-delete='))->toBeTrue()
        ->and(str_contains($html, 'data-bulk-delete='))->toBeTrue()
        ->and(str_contains($html, 'data-variant-delete="'.route('office.products.variants.destroy', ['product' => $product, 'variant' => $variant]).'" data-confirm'))->toBeFalse()
        ->and(str_contains($html, 'data-confirm="Hapus varian'))->toBeFalse()
        ->and(str_contains($html, 'data-bulk-delete="'.route('office.products.variants.bulk-delete', $product).'" data-confirm'))->toBeFalse()
        ->and(str_contains($html, 'data-confirm="Hapus SEMUA varian'))->toBeFalse();
});

test('Terapkan massal di tabel varian hanya menyentuh baris di halaman ini', function () {
    // 17 varian = halaman 1 (15 baris) + halaman 2 (2 baris). JS memakai
    // [data-variant-row] di dalam #variants-list sebagai cakupan (dulu
    // document-wide sehingga halaman 2 bisa mengubah nilai halaman 1).
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create([
        'type' => Product::TYPE_VARIABLE,
        'sku' => 'VAR-PAGE-BULK-1',
        'price_rmb' => 0,
    ]);

    for ($i = 1; $i <= 17; $i++) {
        $product->variants()->create([
            'name' => 'Varian '.$i,
            'price_rmb' => 10,
            'weight_gram' => 100,
            'availability' => 'tersedia',
        ]);
    }

    // Setiap baris tabel membawa penanda data-variant-row — cakupan yang
    // dibaca Terapkan massal di JS.
    $html = actingAs($admin)->get(route('office.products.variants-table', ['product' => $product, 'vpage' => 2]))
        ->assertOk()->getContent();

    expect(substr_count($html, 'data-variant-row'))->toBe(2);
});
