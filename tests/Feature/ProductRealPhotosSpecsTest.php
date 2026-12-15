<?php

use App\Models\Developer;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
 * Foto IRL + keterangan barang di halaman produk (umpan tester beta:
 * deskripsi kurang kaya — butuh foto asli barang dan spesifikasi teks).
 */

function productWithGame(): Product
{
    return Product::factory()->create([
        'status' => Product::STATUS_PUBLISHED,
        'is_active' => true,
    ]);
}

test('admin menyimpan keterangan barang & foto irl — storefront merendernya', function () {
    Storage::fake('local');
    $admin = User::factory()->admin()->create();
    $product = productWithGame();

    $this->actingAs($admin)->post('/office/products', [
        'name' => $product->name,
        'game_id' => $product->game_id,
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => Store::factory()->create()->id,
        'sku' => 'IRL-TEST-1',
        'price_rmb' => 50,
        'weight_gram' => 120,
        'availability' => 'tersedia',
        'status' => 'published',
        'type' => 'single',
        'specs' => "Material: Akrilik\nUkuran: 15 cm\nBerat: 120 gram",
        'real_photos' => [
            UploadedFile::fake()->image('irl-1.png', 400, 400),
            UploadedFile::fake()->image('irl-2.jpg', 400, 400),
        ],
    ]);
    $saved = Product::where('name', $product->name)->latest('id')->firstOrFail();

    expect($saved->specs)->toContain('Material: Akrilik')
        ->and($saved->real_photos)->toHaveCount(2);

    $page = $this->actingAs(User::factory()->create())
        ->get("/{$saved->game->slug}/{$saved->slug}");
    $page->assertOk();
    $page->assertSee('Keterangan Barang', false);
    $page->assertSee('Foto Produk', false);
    $page->assertDontSee('<dt>Akrilik</dt>', false);
    $page->assertSee('<dt>Material</dt>', false);
    $page->assertSee('<dt>Ukuran</dt>', false);
    foreach ($saved->real_photos as $path) {
        // Optimizer mengubah ekstensi (-compressed.webp) — cukup cocokkan nama dasar.
        $page->assertSee(pathinfo($path, PATHINFO_FILENAME), false);
    }
});

test('produk tanpa keterangan & foto irl tidak merender seksi kosong', function () {
    $product = productWithGame();

    expect($product->specs)->toBeNull()->and($product->real_photos)->toBeNull();

    $this->actingAs(User::factory()->create())
        ->get("/{$product->game->slug}/{$product->slug}")
        ->assertOk()
        ->assertDontSee('Keterangan Barang', false)
        ->assertDontSee('Foto Produk', false);
});

test('admin menghapus sebagian foto irl via checkbox — sisanya tetap', function () {
    Storage::fake('local');
    $admin = User::factory()->admin()->create();
    $product = productWithGame();
    $product->update(['real_photos' => ['products/irl-a.png', 'products/irl-b.png']]);

    $this->actingAs($admin)->put("/office/products/{$product->id}", [
        'name' => $product->name,
        'game_id' => $product->game_id,
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => Store::factory()->create()->id,
        'sku' => $product->sku,
        'price_rmb' => $product->price_rmb,
        'availability' => 'tersedia',
        'type' => 'single',
        'remove_real_photos' => ['products/irl-a.png'],
    ])->assertRedirect();

    $product->refresh();

    expect($product->real_photos)->toBe(['products/irl-b.png']);
});
