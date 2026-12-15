<?php

use App\Models\Developer;
use App\Models\Game;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;

/**
 * Bug form produk yang ditemukan saat audit:
 *  1. "Simpan Perubahan" mengirim `variants` (isian tabel varian) TAPI rekonsiliasi
 *     menghapus varian lama lebih dulu → harga/berat hilang saat nilai atribut diganti.
 *  2. Kolom Diskon di tabel varian tidak pernah tersimpan lewat jalur replace.
 *  3. Produk Split Box bisa dibuat tidak seragam lewat jalur replace.
 *
 * Semua test memakai store yang sama (batas unique + min_belanja) supaya
 * payload "Simpan Perubahan" tidak bentrok dengan validasi request produk.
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
    return Store::where('min_belanja_rmb', 0)->where('ongkir_rmb', 0)->first()
        ?? Store::factory()->create([
            'name' => 'Toko Audit',
            'slug' => 'toko-audit',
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

test('Simpan Perubahan: mengganti nilai atribut TIDAK membuang harga/berat/SKU tabel varian', function () {
    $admin = User::factory()->admin()->create();
    $product = auditProduct('AUDIT-UPD-1');

    $attr = $product->attributes()->create(['name' => 'Karakter', 'position' => 0]);
    $chibi = $attr->values()->create(['value' => 'Chibi', 'modifier' => 0]);

    $this->actingAs($admin)->post("/office/products/{$product->id}/attributes", [
        'attributes' => [['id' => $attr->id, 'name' => 'Karakter', 'values' => [['id' => $chibi->id, 'value' => 'Chibi']]]],
        'attributes_present' => '1',
    ])->assertOk();

    $lama = $product->variants()->firstOrFail();

    // "Simpan Perubahan" dengan nilai atribut diganti + baris varian terisi.
    $this->actingAs($admin)->put("/office/products/{$product->id}", array_merge(
        auditUpdatePayload($product, [['id' => $attr->id, 'name' => 'Karakter', 'values' => [['value' => 'Action Figure']]]]),
        ['variants' => [$lama->id => ['sku' => 'AUDIT-UPD-1-AF', 'price_rmb' => 55, 'weight_gram' => 300]]]
    ))->assertRedirect();

    $baru = $product->variants()->with('attributeValues')->get();

    expect($baru)->toHaveCount(1)
        ->and($baru->first()->id)->not->toBe($lama->id)
        ->and($baru->first()->name)->toBe('Action Figure')
        ->and($baru->first()->sku)->toBe('AUDIT-UPD-1-AF')
        ->and((float) $baru->first()->price_rmb)->toEqual(55.0)
        ->and((int) $baru->first()->weight_gram)->toBe(300);
});

test('Simpan & Isi Varian: kolom Diskon tabel varian ikut tersimpan', function () {
    $admin = User::factory()->admin()->create();
    $product = auditProduct('AUDIT-DISC-1');

    $attr = $product->attributes()->create(['name' => 'Karakter', 'position' => 0]);
    $attr->values()->create(['value' => 'Chibi']);

    $this->actingAs($admin)->postJson("/office/products/{$product->id}/attributes", [
        'attributes' => [['id' => $attr->id, 'name' => 'Karakter', 'values' => [['value' => 'Chibi']]]],
        'attributes_present' => '1',
    ])->assertOk();

    $variant = $product->variants()->firstOrFail();

    $this->actingAs($admin)->postJson("/office/products/{$product->id}/attributes-replace", [
        'attributes' => [['id' => $attr->id, 'name' => 'Karakter', 'values' => [['value' => 'Chibi']]]],
        'previous_attribute_ids' => [$attr->id],
        'rows' => [$variant->id => ['discount_amount' => '7.5', 'price_rmb' => 40, 'weight_gram' => 200]],
    ])->assertOk()->assertJsonPath('success', true);

    expect((float) $variant->fresh()->discount_amount)->toEqual(7.5);
});

test('Simpan & Isi Varian: Split Box menolak harga varian yang tidak seragam', function () {
    $admin = User::factory()->admin()->create();
    $product = auditProduct('AUDIT-SPLIT-1', ['is_split_box' => true]);

    $attr = $product->attributes()->create(['name' => 'Karakter', 'position' => 0]);
    $attr->values()->create(['value' => 'A']);
    $attr->values()->create(['value' => 'B']);

    $this->actingAs($admin)->postJson("/office/products/{$product->id}/attributes", [
        'attributes' => [['id' => $attr->id, 'name' => 'Karakter', 'values' => [['value' => 'A'], ['value' => 'B']]]],
        'attributes_present' => '1',
    ])->assertOk();

    $ids = $product->variants()->orderBy('id')->pluck('id')->all();

    $this->actingAs($admin)->postJson("/office/products/{$product->id}/attributes-replace", [
        'attributes' => [['id' => $attr->id, 'name' => 'Karakter', 'values' => [['value' => 'A'], ['value' => 'B']]]],
        'previous_attribute_ids' => [$attr->id],
        'rows' => [
            $ids[0] => ['price_rmb' => 10, 'weight_gram' => 100],
            $ids[1] => ['price_rmb' => 20, 'weight_gram' => 100],
        ],
    ])->assertStatus(422);

    // Transaksi dibatalkan: tidak ada harga yang tertulis.
    expect($product->variants()->whereNotNull('price_rmb')->count())->toBe(0);
});

test('Simpan & Isi Varian: baris halaman lain (tanpa attr) tetap ikut dipindah', function () {
    $admin = User::factory()->admin()->create();
    $product = auditProduct('AUDIT-PAGE-2');

    $attr = $product->attributes()->create(['name' => 'Karakter', 'position' => 0]);
    $nilai = $attr->values()->create(['value' => 'Chibi']);

    $this->actingAs($admin)->postJson("/office/products/{$product->id}/attributes", [
        'attributes' => [['id' => $attr->id, 'name' => 'Karakter', 'values' => [['id' => $nilai->id, 'value' => 'Chibi']]]],
        'attributes_present' => '1',
    ])->assertOk();

    $variant = $product->variants()->firstOrFail();
    $variant->update(['price_rmb' => 31, 'weight_gram' => 120, 'sku' => 'AUDIT-PAGE-2-X']);

    // Request hanya membawa halaman 1 (rows kosong) — nilai atribut diganti.
    $this->actingAs($admin)->postJson("/office/products/{$product->id}/attributes-replace", [
        'attributes' => [['id' => $attr->id, 'name' => 'Karakter', 'values' => [['id' => $nilai->id, 'value' => 'Arknights']]]],
        'previous_attribute_ids' => [$attr->id],
        'rows' => [],
    ])->assertOk();

    $baru = $product->variants()->with('attributeValues')->get();

    expect($baru)->toHaveCount(1)
        ->and($baru->first()->id)->toBe($variant->id) // kombinasi nilai sama → id dipertahankan
        ->and($baru->first()->name)->toBe('Arknights')
        ->and($baru->first()->sku)->toBe('AUDIT-PAGE-2-X')
        ->and((float) $baru->first()->price_rmb)->toEqual(31.0);
});

test('Simpan Perubahan: rekonsiliasi tetap jalan tanpa isian tabel varian', function () {
    $admin = User::factory()->admin()->create();
    $product = auditProduct('AUDIT-UPD-2');

    $attr = $product->attributes()->create(['name' => 'Karakter', 'position' => 0]);
    $attr->values()->create(['value' => 'A']);
    $attr->values()->create(['value' => 'B']);

    $this->actingAs($admin)->post("/office/products/{$product->id}/attributes", [
        'attributes' => [['id' => $attr->id, 'name' => 'Karakter', 'values' => [['value' => 'A'], ['value' => 'B']]]],
        'attributes_present' => '1',
    ])->assertOk();

    expect($product->variants()->count())->toBe(2);

    $this->actingAs($admin)->put("/office/products/{$product->id}", auditUpdatePayload($product, [
        ['id' => $attr->id, 'name' => 'Karakter', 'values' => [['value' => 'A']]],
    ]))->assertRedirect();

    expect($product->variants()->pluck('name')->all())->toBe(['A']);
    expect(ProductVariant::where('product_id', $product->id)->count())->toBe(1);
});

test('halaman edit produk memuat form atribut-replace & tabel varian', function () {
    $admin = User::factory()->admin()->create();
    $product = auditProduct('AUDIT-VIEW-1', ['game_id' => Game::factory()->create()->id]);

    $html = $this->actingAs($admin)->get(route('office.products.edit', $product))
        ->assertOk()
        ->getContent();

    // Input tabel varian menempel ke form-attributes-replace (bukan form produk).
    expect($html)->toContain('id="form-attributes-replace"')
        ->toContain('form="form-attributes-replace"');
});
