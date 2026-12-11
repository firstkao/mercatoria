<?php

use App\Models\OrderItem;
use App\Models\OrderItemSnapshot;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/**
 * Skenario pemilik 11 Des: produk A dipakai order (termasuk injeksi), lalu
 * produknya di-REUSE jadi produk B (ganti foto) — foto yang dibekukan snapshot
 * TIDAK boleh terhapus dari disk. Tanpa snapshot → boleh dihapus (hemat storage).
 */
it('ganti foto produk yang dipakai snapshot: file lama tetap ada di disk', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/office/products', snapshotGuardUploadPayload([
        'image' => noisyUploadedImage('a.jpg', 400, 400),
    ]))->assertRedirect();

    $product = Product::where('sku', 'like', 'IMG-%')->latest('id')->firstOrFail();
    $old = $product->image_path;
    expect(file_exists(storage_path('app/private/'.$old)))->toBeTrue();

    // Order (injeksi) memakai produk ini → snapshot menyimpan path fotonya.
    $order = Order::factory()->for($admin)->create();
    $item = OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'qty' => 1, 'status' => 'baru']);
    OrderItemSnapshot::create([
        'order_item_id' => $item->id, 'qty' => 1,
        'product_name' => $product->name, 'product_sku' => $product->sku, 'snapshot_at' => now(),
        'product_image_path' => $old,
        'final_price' => 100000, 'subtotal' => 100000, 'base_price' => 100000,
    ]);

    // Reuse: ganti foto A (produk jadi B).
    $this->actingAs($admin)->put("/office/products/{$product->id}", productUpdatePayload($product, [
        'name' => 'Produk B',
        'image' => noisyUploadedImage('b.jpg', 400, 400),
    ]))->assertRedirect();

    $product->refresh();
    expect($product->image_path)->not->toBe($old)
        ->and($product->name)->toBe('Produk B')
        // File foto A tetap ada — dipakai snapshot order.
        ->and(file_exists(storage_path('app/private/'.$old)))->toBeTrue()
        // Snapshot tetap menunjuk foto A.
        ->and(OrderItemSnapshot::first()->product_image_path)->toBe($old);
});

it('ganti foto produk TANPA snapshot: file lama terhapus (hemat storage tetap jalan)', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/office/products', snapshotGuardUploadPayload([
        'image' => noisyUploadedImage('a.jpg', 400, 400),
    ]))->assertRedirect();

    $product = Product::where('sku', 'like', 'IMG-%')->latest('id')->firstOrFail();
    $old = $product->image_path;

    $this->actingAs($admin)->put("/office/products/{$product->id}", productUpdatePayload($product, [
        'image' => noisyUploadedImage('b.jpg', 400, 400),
    ]))->assertRedirect();

    expect($product->fresh()->image_path)->not->toBe($old)
        ->and(file_exists(storage_path('app/private/'.$old)))->toBeFalse();
});

it('hard delete produk dipakai snapshot: file gambar ikut snapshot tetap ada', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/office/products', snapshotGuardUploadPayload([
        'image' => noisyUploadedImage('a.jpg', 400, 400),
    ]))->assertRedirect();

    $product = Product::where('sku', 'like', 'IMG-%')->latest('id')->firstOrFail();
    $old = $product->image_path;

    $order = Order::factory()->for($admin)->create();
    $item = OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'qty' => 1, 'status' => 'baru']);
    OrderItemSnapshot::create([
        'order_item_id' => $item->id, 'qty' => 1,
        'product_name' => $product->name, 'product_sku' => $product->sku, 'snapshot_at' => now(),
        'product_image_path' => $old,
        'final_price' => 100000, 'subtotal' => 100000, 'base_price' => 100000,
    ]);

    $this->actingAs($admin)->delete("/office/products/{$product->id}")->assertRedirect();

    expect($product->fresh())->toBeNull()
        // Produk mati, tapi foto yang dibekukan snapshot tidak ikut lenyap.
        ->and(file_exists(storage_path('app/private/'.$old)))->toBeTrue();
});

// Helper update sesuai validasi ProductFormRequest (lengkap: developer/store/sku/availability).
function snapshotGuardUploadPayload(array $overrides = []): array
{
    return array_merge([
        'game_id' => \App\Models\Game::factory()->create()->id,
        'developer_id' => \App\Models\Developer::factory()->create()->id,
        'store_id' => \App\Models\Store::factory()->create()->id,
        'name' => 'Produk Gambar',
        'sku' => 'IMG-'.uniqid(),
        'price_rmb' => 58,
        'weight_gram' => 100,
        'type' => 'single',
        'availability' => 'tersedia',
        'is_active' => 1,
    ], $overrides);
}

function productUpdatePayload(Product $product, array $overrides = []): array
{
    return array_merge([
        'game_id' => $product->game_id,
        'developer_id' => $product->developer_id ?: \App\Models\Developer::factory()->create()->id,
        'store_id' => $product->store_id ?: \App\Models\Store::factory()->create()->id,
        'name' => $product->name,
        'sku' => $product->sku,
        'slug' => $product->slug,
        'price_rmb' => $product->price_rmb,
        'weight_gram' => $product->weight_gram ?: 100,
        'type' => 'single',
        'availability' => 'tersedia',
        'is_active' => 1,
    ], $overrides);
}
