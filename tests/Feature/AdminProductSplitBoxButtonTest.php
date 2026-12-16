<?php

use App\Models\Product;
use App\Models\User;

/**
 * Tombol Split Box di sidebar form produk:
 *  - dulu openSplitCloneModal() nyangkut di product-form.js tanpa tombol/modal apa pun;
 *  - sekarang hanya boleh muncul untuk produk sumber paket: atribut "Tipe" yang
 *    memuat nilai Random DAN Set â€” selain itu tidak boleh nongol.
 */
function produkDenganAtributTipe(array $nilai, array $atributTambahan = []): Product
{
    $product = Product::factory()->create([
        'type' => Product::TYPE_VARIABLE,
        'sku' => 'SPLIT-BTN-'.strtoupper(bin2hex(random_bytes(3))),
        'price_rmb' => 0,
    ]);

    $attr = $product->attributes()->create(['name' => 'Tipe', 'position' => 0]);
    foreach ($nilai as $i => $value) {
        $attr->values()->create(['value' => $value, 'modifier' => 0, 'position' => $i]);
    }

    foreach ($atributTambahan as $nama => $values) {
        $extra = $product->attributes()->create(['name' => $nama, 'position' => 1]);
        foreach ($values as $i => $value) {
            $extra->values()->create(['value' => $value, 'modifier' => 0, 'position' => $i]);
        }
    }

    return $product;
}

test('tombol Split Box muncul untuk produk Tipe Random + Set', function () {
    $admin = User::factory()->admin()->create();
    $product = produkDenganAtributTipe(['Random', 'Set']);

    $html = $this->actingAs($admin)->get(route('office.products.edit', $product))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('id="btn-open-split-clone"')
        ->toContain('id="modal-split-clone"')
        ->toContain(route('office.products.split-clone', $product))
        ->toContain('name="split_name"')
        ->toContain('name="split_price_rmb"');
});

test('tombol Split Box muncul meski ada atribut lain (mis. Karakter) dan penulisan nilai beda huruf', function () {
    $admin = User::factory()->admin()->create();
    $product = produkDenganAtributTipe(['random', 'SET'], ['Karakter' => ['Phainon']]);

    $this->actingAs($admin)->get(route('office.products.edit', $product))
        ->assertOk()
        ->assertSee('id="btn-open-split-clone"', false);
});

test('tombol Split Box TIDAK muncul kalau Tipe bukan Random + Set', function () {
    $admin = User::factory()->admin()->create();

    $tanpaAtribut = Product::factory()->create(['type' => 'single', 'sku' => 'SPLIT-NO-1', 'price_rmb' => 10]);
    $hanyaRandom = produkDenganAtributTipe(['Random']);
    $hanyaSet = produkDenganAtributTipe(['Set']);
    $tipeLain = produkDenganAtributTipe(['Biasa', 'Terbatas']);
    $atributLain = Product::factory()->create(['type' => Product::TYPE_VARIABLE, 'sku' => 'SPLIT-NO-5', 'price_rmb' => 0]);
    $lain = $atributLain->attributes()->create(['name' => 'Karakter', 'position' => 0]);
    $lain->values()->create(['value' => 'Random', 'modifier' => 0]);
    $lain->values()->create(['value' => 'Set', 'modifier' => 0]);

    foreach ([$tanpaAtribut, $hanyaRandom, $hanyaSet, $tipeLain, $atributLain] as $product) {
        $html = $this->actingAs($admin)->get(route('office.products.edit', $product))
            ->assertOk()
            ->getContent();

        expect($html)->not->toContain('id="btn-open-split-clone"')
            ->not->toContain('id="modal-split-clone"');
    }
});

test('produk single dengan Tipe Random + Set pun TIDAK dapat tombol Split Box', function () {
    $admin = User::factory()->admin()->create();

    $product = Product::factory()->create(['type' => 'single', 'sku' => 'SPLIT-NO-6', 'price_rmb' => 10]);
    $attr = $product->attributes()->create(['name' => 'Tipe', 'position' => 0]);
    $attr->values()->create(['value' => 'Random', 'modifier' => 0]);
    $attr->values()->create(['value' => 'Set', 'modifier' => 0]);

    $this->actingAs($admin)->get(route('office.products.edit', $product))
        ->assertOk()
        ->assertDontSee('id="btn-open-split-clone"', false)
        ->assertDontSee('id="modal-split-clone"', false);
});

test('endpoint split-clone menolak produk yang tidak memenuhi syarat', function () {
    $admin = User::factory()->admin()->create();

    // Produk single (bukan variable): tombolnya gak ada, endpoint pun menolak.
    $product = Product::factory()->create(['type' => 'single', 'sku' => 'SPLIT-NO-7', 'price_rmb' => 10]);
    $attr = $product->attributes()->create(['name' => 'Tipe', 'position' => 0]);
    $attr->values()->create(['value' => 'Random', 'modifier' => 0]);
    $attr->values()->create(['value' => 'Set', 'modifier' => 0]);

    $this->actingAs($admin)->post(route('office.products.split-clone', $product), [
        'split_name' => $product->name.' (Split Box)',
        'split_price_rmb' => 100,
    ])->assertSessionHasErrors('split_name');

    expect(Product::where('name', 'like', '%(Split Box)%')->exists())->toBeFalse();
});

test('tombol Split Box juga tidak muncul di produk yang sudah Split Box', function () {
    $admin = User::factory()->admin()->create();
    $product = produkDenganAtributTipe(['Random', 'Set']);
    $product->update(['is_split_box' => true]);

    $this->actingAs($admin)->get(route('office.products.edit', $product))
        ->assertOk()
        ->assertDontSee('id="btn-open-split-clone"', false);
});

test('halaman produk baru tidak merender modal Split Box', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('office.products.create'))
        ->assertOk()
        ->assertDontSee('id="modal-split-clone"', false);
});
