<?php

use App\Models\Developer;
use App\Models\Game;
use App\Models\Product;
use App\Models\SplitBoxBatch;
use App\Models\Store;
use App\Models\User;

/**
 * Rekonsiliasi varian pada produk Split Box: slot yang kloternya sudah memakai
 * stok (qty_taken > 0) tidak boleh ikut hilang saat karakter diganti — order
 * lama merujuk batch slot lewat order_items.split_box_batch_slot_id.
 *
 * Alur model WooCommerce: Simpan Atribut murni atribut, rekonsiliasi lewat
 * Generate Varian (slot ikut dibangun ulang oleh syncSplitBox di Generate).
 */
function splitBoxAdmin(): User
{
    return User::factory()->admin()->create();
}

function splitBoxProduct(User $admin): Product
{
    $game = Game::factory()->create();
    $store = Store::factory()->create();

    $admin = $admin->fresh();
    test()->actingAs($admin)->post('/office/products', [
        'game_id' => $game->id,
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => $store->id,
        'name' => 'Split Box Uji',
        'sku' => 'SPLIT-001',
        'price_rmb' => 0,
        'weight_gram' => 100,
        'availability' => 'tersedia',
        'type' => 'variable',
        'is_split_box' => true,
        'attributes' => [
            ['name' => 'Karakter', 'values' => [['value' => 'Chibi', 'modifier' => 0]]],
        ],
        'attributes_present' => '1',
    ])->assertRedirect();

    return Product::where('sku', 'SPLIT-001')->firstOrFail();
}

test('ganti karakter Split Box: slot berkloter tetap ada lewat baris pengganti (qty_taken utuh)', function () {
    $admin = splitBoxAdmin();
    $product = splitBoxProduct($admin);

    $attr = $product->attributes()->firstOrFail();
    $splitBox = $product->splitBox()->firstOrFail();
    $slot = $splitBox->slots()->firstOrFail();
    $slot->update(['qty_per_box' => 2, 'sort_order' => 7]);

    // Kloter sudah berjalan dan memakai 1 stok slot ini.
    $batch = $splitBox->batches()->create(['batch_no' => 1, 'status' => SplitBoxBatch::STATUS_OPEN]);
    $batchSlot = $batch->batchSlots()->create([
        'slot_id' => $slot->id,
        'qty_total' => 3,
        'qty_taken' => 1,
    ]);

    // Ganti seluruh nilai: Chibi -> Action Figure. Simpan Atribut murni atribut.
    $this->actingAs($admin)
        ->postJson("/office/products/{$product->id}/attributes", [
            'attributes' => [['id' => $attr->id, 'name' => 'Karakter', 'values' => [['value' => 'Action Figure', 'modifier' => 0]]]],
            'attributes_present' => '1',
        ])->assertOk();

    expect($product->variants()->count())->toBe(1); // belum Generate — varian lama masih ada

    // Generate Varian: rekonsiliasi + slot ikut disinkronkan.
    $this->actingAs($admin)
        ->postJson("/office/products/{$product->id}/generate-variations")->assertOk();

    // Riwayat kloter tetap menempel di slot lama (via baris pengganti).
    $batchSlot->refresh();
    expect($batchSlot->exists)->toBeTrue()
        ->and($batchSlot->qty_taken)->toBe(1);

    $slotBaru = $splitBox->slots()->whereKey($slot->id)->first();
    expect($slotBaru)->not->toBeNull()
        ->and($slotBaru->qty_per_box)->toBe(2)
        ->and($slotBaru->sort_order)->toBe(7)
        ->and($slotBaru->variant->availability)->toBe(Product::AVAIL_KOSONG);

    // Karakter baru tetap dibuat & dapat slot sendiri.
    $karakterBaru = $product->variants()->where('name', 'Action Figure')->firstOrFail();
    expect($karakterBaru->id)->not->toBe($slot->variant_id)
        ->and($splitBox->slots()->where('variant_id', $karakterBaru->id)->exists())->toBeTrue();
});

test('ganti karakter Split Box tanpa kloter terpakai: slot ikut dibangun ulang fresh', function () {
    $admin = splitBoxAdmin();
    $product = splitBoxProduct($admin);

    $attr = $product->attributes()->firstOrFail();
    $slotLamaId = $product->splitBox()->firstOrFail()->slots()->value('id');

    $this->actingAs($admin)
        ->postJson("/office/products/{$product->id}/attributes", [
            'attributes' => [['id' => $attr->id, 'name' => 'Karakter', 'values' => [['value' => 'Phainon', 'modifier' => 0]]]],
            'attributes_present' => '1',
        ])->assertOk();

    $this->actingAs($admin)
        ->postJson("/office/products/{$product->id}/generate-variations")->assertOk();

    $variants = $product->variants()->get();
    $slots = $product->splitBox()->firstOrFail()->slots()->get();

    expect($variants->pluck('name')->all())->toBe(['Phainon'])
        ->and($slots)->toHaveCount(1)
        ->and($slots->first()->variant_id)->toBe($variants->first()->id)
        ->and($slots->first()->id)->not->toBe($slotLamaId);
});
