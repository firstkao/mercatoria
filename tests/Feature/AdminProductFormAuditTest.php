<?php

use App\Models\Developer;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;

/**
 * Model varian ala WooCommerce: atribut & varian dipisah tegas.
 *  - Simpan Atribut / Simpan Perubahan = TIDAK menyentuh varian.
 *  - Varian hanya digerakkan dari tab Varian: Generate Varian,
 *    Tambah Manual, Simpan Varians, Hapus Terpilih / Hapus Semua.
 */
function auditProduct(string $sku, array $extra = []): Product
{
    return Product::factory()->create(array_merge([
        'type' => Product::TYPE_VARIABLE,
        'sku' => $sku,
        'price_rmb' => 0,
        'weight_gram' => null,
    ], $extra));
}

function auditStore(): Store
{
    // Toko tanpa slug — tabel stores memang tidak punya kolom itu.
    return Store::where('min_belanja_rmb', 0)->where('ongkir_rmb', 0)->first()
        ?? Store::factory()->create([
            'name' => 'Toko Audit',
            'min_belanja_rmb' => 0,
            'ongkir_rmb' => 0,
        ]);
}

function auditUpdatePayload(Product $product, array $attributes): array
{
    return [
        'game_id' => $product->game_id,
        'developer_id' => $product->developer_id ?? Developer::factory()->create()->id,
        'store_id' => auditStore()->id,
        'name' => $product->name,
        'sku' => $product->sku,
        'slug' => $product->slug,
        'type' => Product::TYPE_VARIABLE,
        'attributes' => $attributes,
        'attributes_present' => '1',
    ];
}

test('Simpan Perubahan: mengganti nilai atribut TIDAK menyentuh varian sama sekali', function () {
    $admin = User::factory()->admin()->create();
    $product = auditProduct('AUDIT-UPD-1');

    $attr = $product->attributes()->create(['name' => 'Karakter', 'position' => 0]);
    $chibi = $attr->values()->create(['value' => 'Chibi', 'modifier' => 0]);

    $variant = $product->variants()->create([
        'name' => 'Chibi',
        'sku' => 'AUDIT-UPD-1-CH',
        'price_rmb' => 55,
        'weight_gram' => 300,
        'availability' => 'tersedia',
    ]);
    $variant->attributeValues()->attach([$chibi->id]);

    // "Simpan Perubahan" dengan nilai atribut diganti — varian harus tetap utuh.
    $this->actingAs($admin)->put("/office/products/{$product->id}", auditUpdatePayload(
        $product,
        [['id' => $attr->id, 'name' => 'Karakter', 'values' => [['value' => 'Action Figure']]]]
    ))->assertRedirect();

    $variant = $variant->fresh();

    // Varian yang sama, isian tidak berubah — rekonsiliasi bukan urusan Simpan Perubahan.
    expect($product->variants()->count())->toBe(1)
        ->and($variant->id)->toBe($variant->id)
        ->and($variant->sku)->toBe('AUDIT-UPD-1-CH')
        ->and((float) $variant->price_rmb)->toEqual(55.0)
        ->and((int) $variant->weight_gram)->toBe(300)
        // Atribut lama hilang, yang baru tersimpan.
        ->and($product->attributes()->first()?->values->pluck('value'))->toContain('Action Figure')
        ->and($product->attributes()->first()?->values->pluck('value'))->not->toContain('Chibi');
});

test('halaman edit produk variable memuat Generate Varian + tabel varian kontrak Simpan Varians', function () {
    $admin = User::factory()->admin()->create();
    $product = auditProduct('AUDIT-VIEW-1', ['game_id' => \App\Models\Game::factory()->create()->id]);
    // Baris varian di-render dengan input yang menempel ke form-variants-save.
    $product->variants()->create(['name' => 'Chibi', 'price_rmb' => 10, 'weight_gram' => 100, 'availability' => 'tersedia']);

    $html = $this->actingAs($admin)->get(route('office.products.edit', $product))
        ->assertOk()
        ->getContent();

    // Input tabel varian menempel ke form-variants-save (bukan form produk) —
    // Simpan Varians = aksi sendiri, terpisah dari Simpan produk utama.
    expect($html)->toContain('id="btn-generate-variants"')
        ->toContain('id="btn-save-variants"')
        ->toContain('form="form-variants-save"')
        ->not->toContain('form-attributes-replace');
});
