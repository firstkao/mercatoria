<?php

use App\Models\Product;
use App\Models\User;

/**
 * Tombol Split Box di sidebar form produk: dulu openSplitCloneModal() sudah ada di
 * product-form.js tapi tidak ada tombol/modal yang memanggilnya — produk dengan
 * atribut "Tipe" (Random/Set) jadi tidak punya jalan membuat Split Box dari UI.
 */
test('form produk menampilkan tombol Split Box dan modalnya', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create(['type' => Product::TYPE_VARIABLE, 'sku' => 'SPLIT-BTN-1', 'price_rmb' => 0]);

    $attr = $product->attributes()->create(['name' => 'Tipe', 'position' => 0]);
    foreach (['Random', 'Set'] as $i => $value) {
        $attr->values()->create(['value' => $value, 'modifier' => 0, 'position' => $i]);
    }

    $html = $this->actingAs($admin)->get(route('office.products.edit', $product))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('id="btn-open-split-clone"')
        ->toContain('id="modal-split-clone"')
        ->toContain(route('office.products.split-clone', $product))
        ->toContain('name="split_name"')
        ->toContain('name="split_price_rmb"');
});

test('tombol Split Box tidak aktif untuk produk yang belum disimpan', function () {
    $admin = User::factory()->admin()->create();

    $html = $this->actingAs($admin)->get(route('office.products.create'))
        ->assertOk()
        ->getContent();

    expect($html)->not->toContain('id="modal-split-clone"');
});
