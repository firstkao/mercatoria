<?php

use App\Models\Developer;
use App\Models\Game;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\UploadedFile;

function productAdmin(): User
{
    return User::factory()->admin()->create();
}

function variableProduct(): Product
{
    return Product::factory()->create([
        'type' => 'variable',
        'name' => 'Kaos Genshin',
        'sku' => 'KGS-001',
        'price_rmb' => 0,
    ]);
}

test('simpan atribut via endpoint ajax memperbarui atribut tanpa menyentuh field lain', function () {
    $admin = productAdmin();
    $product = variableProduct();

    $attr = $product->attributes()->create(['name' => 'Ukuran', 'position' => 0]);
    $attr->values()->create(['value' => 'S', 'modifier' => 0]);

    $response = $this->actingAs($admin)
        ->postJson("/office/products/{$product->id}/attributes", [
            'attributes' => [
                [
                    'id' => $attr->id,
                    'name' => 'Ukuran Ganti',
                    'values' => [
                        ['id' => $attr->values->first()->id, 'value' => 'S', 'modifier' => 0],
                        ['value' => 'M', 'modifier' => 0],
                    ],
                ],
            ],
            'attributes_present' => '1',
        ]);

    $response->assertOk()
        ->assertJsonStructure(['success', 'html', 'attrCount']);

    $fresh = $product->fresh();
    $attr = $fresh->attributes()->with('values')->first();

    expect($attr->name)->toBe('Ukuran Ganti')
        ->and($attr->values->pluck('value'))->toContain('S')->toContain('M')
        ->and($response->json('attrCount'))->toBe(1)
        ->and($response->json('html'))->toContain('Ukuran Ganti')->toContain('M');
});

test('hapus atribut terpakai varian ditolak lewat endpoint ajax', function () {
    $admin = productAdmin();
    $product = variableProduct();

    $attr = $product->attributes()->create(['name' => 'Ukuran', 'position' => 0]);
    $value = $attr->values()->create(['value' => 'L', 'modifier' => 0]);
    $variant = $product->variants()->create([
        'name' => 'Ukuran L',
        'sku' => 'KGS-001-L',
        'price_rmb' => 120,
        'weight_gram' => 300,
        'availability' => 'tersedia',
    ]);
    $variant->attributeValues()->attach([$value->id]);

    $response = $this->actingAs($admin)
        ->postJson("/office/products/{$product->id}/attributes", [
            'attributes' => [],
            'attributes_present' => '1',
        ]);

    $response->assertStatus(422)
        ->assertJson(['success' => false]);

    expect($product->fresh()->attributes()->count())->toBe(1);
});

test('simpan atribut di produk baru lewat silent store ajax mengembalikan product_id', function () {
    $admin = productAdmin();
    $game = Game::factory()->create();

    $response = $this->actingAs($admin)
        ->postJson('/office/products', [
            'game_id' => $game->id,
            'developer_id' => Developer::factory()->create()->id,
            'store_id' => Store::factory()->create()->id,
            'sku' => 'NEW-VAR-001',
            'type' => 'variable',
            'availability' => 'tersedia',
            'attributes_present' => '1',
            'attributes' => [
                ['name' => 'Karakter', 'values' => [['value' => 'Hu Tao', 'modifier' => 0]]],
            ],
            // field file wajib ada di FormData browser; test kirim file nyata:
            'image' => UploadedFile::fake()->image('t.jpg', 10, 10),
        ]);

    $response->assertOk()
        ->assertJsonStructure(['success', 'product_id']);

    $product = Product::where('sku', 'NEW-VAR-001')->firstOrFail();

    expect($product->attributes()->with('values')->first()?->name)->toBe('Karakter')
        ->and($product->attributes->first()->values->pluck('value'))->toContain('Hu Tao')
        ->and($response->json('product_id'))->toBe($product->id);
});

test('guest tidak boleh menyimpan atribut', function () {
    $product = variableProduct();

    $this->postJson("/office/products/{$product->id}/attributes", ['attributes' => []])
        ->assertUnauthorized();
});
