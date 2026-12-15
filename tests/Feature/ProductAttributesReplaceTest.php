<?php

use App\Models\Product;
use App\Models\User;

/**
 * "Simpan & Isi Varian" (`office.products.attributes-replace`): mengganti nilai
 * atribut DAN mengisi baris tabel varian dalam satu transaksi, supaya harga,
 * berat, dan SKU yang sudah diisi tidak hilang saat rekonsiliasi menghapus
 * baris lama dan membuat yang baru.
 */
function replaceAdmin(): User
{
    return User::factory()->admin()->create();
}

function replaceProduct(): Product
{
    return Product::factory()->create([
        'type' => Product::TYPE_VARIABLE,
        'sku' => 'GANTI-001',
        'price_rmb' => 0,
    ]);
}

test('Simpan & Isi Varian: harga, berat, dan SKU baris baru ikut tersimpan', function () {
    $admin = replaceAdmin();
    $product = replaceProduct();

    $attr = $product->attributes()->create(['name' => 'Karakter', 'position' => 0]);
    $lamaA = $attr->values()->create(['value' => 'Chibi', 'modifier' => 0]);

    $this->actingAs($admin)
        ->postJson("/office/products/{$product->id}/attributes", [
            'attributes' => [['id' => $attr->id, 'name' => 'Karakter', 'values' => [['id' => $lamaA->id, 'value' => 'Chibi', 'modifier' => 0]]]],
            'attributes_present' => '1',
        ])->assertOk();

    // Nilai awal belum ada harganya — kondisi nyata sesudah "Simpan Atribut".
    $varian = $product->variants()->firstOrFail();

    $this->actingAs($admin)
        ->postJson("/office/products/{$product->id}/attributes-replace", [
            'attributes' => [['id' => $attr->id, 'name' => 'Karakter', 'values' => [['value' => 'Action Figure', 'modifier' => 0]]]],
            'previous_attribute_ids' => [$attr->id],
            'rows' => [
                $varian->id => [
                    'sku' => 'GANTI-001-AF',
                    'price_rmb' => 77.5,
                    'weight_gram' => 320,
                    'availability' => 'tersedia',
                ],
            ],
        ])->assertOk()->assertJsonPath('success', true);

    $baru = $product->variants()->with('attributeValues')->get();

    expect($baru)->toHaveCount(1)
        ->and($baru->first()->name)->toBe('Action Figure')
        ->and($baru->first()->sku)->toBe('GANTI-001-AF')
        ->and((float) $baru->first()->price_rmb)->toEqual(77.5)
        ->and((int) $baru->first()->weight_gram)->toBe(320)
        ->and($baru->first()->attributeValues->pluck('value')->all())->toBe(['Action Figure']);
});

test('Simpan & Isi Varian: baris dipetakan lewat daftar id nilai atribut (attr), bukan urutan', function () {
    $admin = replaceAdmin();
    $product = replaceProduct();

    $attr = $product->attributes()->create(['name' => 'Ukuran', 'position' => 0]);
    $s = $attr->values()->create(['value' => 'S', 'modifier' => 0]);
    $m = $attr->values()->create(['value' => 'M', 'modifier' => 0]);

    $this->actingAs($admin)
        ->postJson("/office/products/{$product->id}/attributes", [
            'attributes' => [['id' => $attr->id, 'name' => 'Ukuran', 'values' => [
                ['id' => $s->id, 'value' => 'S'], ['id' => $m->id, 'value' => 'M'],
            ]]],
            'attributes_present' => '1',
        ])->assertOk();

    $rows = [];
    foreach ($product->variants()->with('attributeValues')->get() as $variant) {
        $valueId = $variant->attributeValues->first()->id;
        $rows[$variant->id] = [
            'attr' => json_encode([(string) $valueId => 'x']),
            'price_rmb' => $valueId === $s->id ? 10 : 20,
            'weight_gram' => 100,
        ];
    }

    $this->actingAs($admin)
        ->postJson("/office/products/{$product->id}/attributes-replace", [
            'attributes' => [['id' => $attr->id, 'name' => 'Ukuran', 'values' => [
                ['id' => $s->id, 'value' => 'S'], ['id' => $m->id, 'value' => 'M'],
            ]]],
            'previous_attribute_ids' => [$attr->id],
            // Dibalik urutannya: pemetaan atribut harus tetap benar.
            'rows' => array_reverse($rows, true),
        ])->assertOk();

    $harga = $product->variants()->with('attributeValues')->get()
        ->mapWithKeys(fn ($v) => [$v->attributeValues->first()->value => (float) $v->price_rmb]);

    expect($harga->all())->toEqual(['S' => 10.0, 'M' => 20.0]);
});

test('Simpan & Isi Varian: varian manual (is_manual) tetap hidup dan tidak diisi baris lain', function () {
    $admin = replaceAdmin();
    $product = replaceProduct();

    $attr = $product->attributes()->create(['name' => 'Karakter', 'position' => 0]);
    $attr->values()->create(['value' => 'Chibi', 'modifier' => 0]);

    $this->actingAs($admin)
        ->postJson("/office/products/{$product->id}/attributes", [
            'attributes' => [['id' => $attr->id, 'name' => 'Karakter', 'values' => [['value' => 'Chibi']]]],
            'attributes_present' => '1',
        ])->assertOk();

    $manual = $product->variants()->create(['name' => 'Spesial', 'price_rmb' => 5, 'weight_gram' => 50, 'is_manual' => true]);

    $this->actingAs($admin)
        ->postJson("/office/products/{$product->id}/attributes-replace", [
            'attributes' => [['id' => $attr->id, 'name' => 'Karakter', 'values' => [['value' => 'Action Figure']]]],
            'previous_attribute_ids' => [$attr->id],
            'rows' => [],
        ])->assertOk();

    expect($manual->fresh())->not->toBeNull()
        ->and((float) $manual->fresh()->price_rmb)->toEqual(5.0)
        ->and($product->variants()->pluck('name'))->toContain('Action Figure')->toContain('Spesial');
});

test('Simpan & Isi Varian: SKU ganda di beberapa baris ditolak 422, tidak menulis apa pun', function () {
    $admin = replaceAdmin();
    $product = replaceProduct();

    $attr = $product->attributes()->create(['name' => 'Karakter', 'position' => 0]);
    $attr->values()->create(['value' => 'A', 'modifier' => 0]);
    $attr->values()->create(['value' => 'B', 'modifier' => 0]);

    $this->actingAs($admin)
        ->postJson("/office/products/{$product->id}/attributes", [
            'attributes' => [['id' => $attr->id, 'name' => 'Karakter', 'values' => [['value' => 'A'], ['value' => 'B']]]],
            'attributes_present' => '1',
        ])->assertOk();

    $ids = $product->variants()->pluck('id')->all();

    $this->actingAs($admin)
        ->postJson("/office/products/{$product->id}/attributes-replace", [
            'attributes' => [['id' => $attr->id, 'name' => 'Karakter', 'values' => [['value' => 'A'], ['value' => 'B']]]],
            'previous_attribute_ids' => [$attr->id],
            'rows' => [
                $ids[0] => ['sku' => 'SAMA-001', 'price_rmb' => 10, 'weight_gram' => 100],
                $ids[1] => ['sku' => 'SAMA-001', 'price_rmb' => 20, 'weight_gram' => 100],
            ],
        ])->assertStatus(422);

    expect($product->variants()->whereNotNull('sku')->count())->toBe(0);
});

test('Simpan & Isi Varian: produk single ditolak', function () {
    $admin = replaceAdmin();
    $product = Product::factory()->create(['type' => Product::TYPE_SINGLE]);

    $this->actingAs($admin)
        ->postJson("/office/products/{$product->id}/attributes-replace", [
            'attributes' => [],
        ])->assertStatus(422);
});
