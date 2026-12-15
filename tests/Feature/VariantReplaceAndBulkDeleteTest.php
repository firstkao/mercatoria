<?php

use App\Models\Product;
use App\Models\User;

function variantAdmin(): User
{
    return User::factory()->admin()->create();
}

function variableProductForReplace(): Product
{
    return Product::factory()->create([
        'type' => 'variable',
        'name' => 'Gantungan Kunci PO',
        'sku' => 'GKP-001',
        'price_rmb' => 0,
    ]);
}

test('ganti nilai atribut = varian lama terganti penuh, tidak nyangkut (pivot cascade + rekonsiliasi)', function () {
    $admin = variantAdmin();
    $product = variableProductForReplace();

    $attr = $product->attributes()->create(['name' => 'Karakter', 'position' => 0]);
    foreach (['a', 'b', 'c'] as $v) {
        $attr->values()->create(['value' => $v, 'modifier' => 0]);
    }

    // Rekonsiliasi pertama: 3 varian dari nilai a, b, c.
    $this->actingAs($admin)
        ->postJson("/office/products/{$product->id}/attributes", [
            'attributes' => [['id' => $attr->id, 'name' => 'Karakter', 'values' => $attr->values->map(fn ($val) => ['id' => $val->id, 'value' => $val->value, 'modifier' => 0])->all()]],
            'attributes_present' => '1',
        ])->assertOk();

    expect($product->variants()->count())->toBe(3);

    // Pemilik mengganti seluruh nilai jadi d, e, f (a, b, c dihapus dari form).
    $newValues = [
        ['value' => 'd', 'modifier' => 0],
        ['value' => 'e', 'modifier' => 0],
        ['value' => 'f', 'modifier' => 0],
    ];

    $this->actingAs($admin)
        ->postJson("/office/products/{$product->id}/attributes", [
            'attributes' => [['id' => $attr->id, 'name' => 'Karakter', 'values' => $newValues]],
            'attributes_present' => '1',
        ])->assertOk();

    // Varian a/b/c ilang semua — tinggal d/e/f.
    expect($product->variants()->count())->toBe(3)
        ->and($product->variants()->pluck('name')->sort()->values()->toArray())->toEqual(['d', 'e', 'f']);
});

test('varian manual (Tambah Manual) tetap dilindungi rekonsiliasi lewat penanda is_manual', function () {
    $admin = variantAdmin();
    $product = variableProductForReplace();

    $attr = $product->attributes()->create(['name' => 'Karakter', 'position' => 0]);
    $attr->values()->create(['value' => 'a', 'modifier' => 0]);

    $this->actingAs($admin)
        ->postJson("/office/products/{$product->id}/attributes", [
            'attributes' => [['id' => $attr->id, 'name' => 'Karakter', 'values' => [['value' => 'a', 'modifier' => 0]]]],
            'attributes_present' => '1',
        ])->assertOk();

    // Tambah Manual: varian bebas tanpa nilai atribut, ditandai is_manual.
    $manual = $product->variants()->create(['name' => 'Varian Spesial', 'is_manual' => true, 'availability' => 'tersedia']);

    // Ganti nilai a → z: varian hasil atribut terganti, varian manual tetap hidup.
    $this->actingAs($admin)
        ->postJson("/office/products/{$product->id}/attributes", [
            'attributes' => [['id' => $attr->id, 'name' => 'Karakter', 'values' => [['value' => 'z', 'modifier' => 0]]]],
            'attributes_present' => '1',
        ])->assertOk();

    $names = $product->variants()->pluck('name')->toArray();

    expect($names)->toContain('Varian Spesial')->toContain('z')
        ->and($manual->fresh()->exists)->toBeTrue();
});

test('hapus varian terpilih (bulk) menghapus hanya yang dicentang', function () {
    $admin = variantAdmin();
    $product = variableProductForReplace();

    $keep = $product->variants()->create(['name' => 'Tetap', 'availability' => 'tersedia']);
    $gone1 = $product->variants()->create(['name' => 'Hilang Satu', 'availability' => 'tersedia']);
    $gone2 = $product->variants()->create(['name' => 'Hilang Dua', 'availability' => 'tersedia']);

    $response = $this->actingAs($admin)
        ->postJson("/office/products/{$product->id}/variants/bulk-delete", [
            'ids' => [$gone1->id, $gone2->id],
        ]);

    $response->assertOk()
        ->assertJsonStructure(['success', 'html', 'variantCount', 'message']);

    expect($product->variants()->pluck('id'))->toContain($keep->id)
        ->and($gone1->fresh())->toBeNull()
        ->and($gone2->fresh())->toBeNull()
        ->and($product->variants()->count())->toBe(1)
        ->and($response->json('message'))->toContain('2 varian dihapus');
});
