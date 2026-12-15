<?php

use App\Models\Product;
use App\Models\SplitBoxBatch;
use App\Models\User;

/**
 * Rekonsiliasi varian pada produk Split Box: slot yang kloternya sudah memakai
 * stok (qty_taken > 0) tidak boleh ikut hilang saat karakter diganti — order
 * lama merujuk batch slot lewat order_items.split_box_batch_slot_id.
 */
beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->product = Product::factory()->create([
        'type' => Product::TYPE_VARIABLE,
        'sku' => 'SPLIT-001',
        'price_rmb' => 0,
        'is_split_box' => true,
    ]);
});

test('ganti karakter Split Box: slot berkloter tetap ada lewat baris pengganti (qty_taken utuh)', function () {
    $attr = $this->product->attributes()->create(['name' => 'Karakter', 'position' => 0]);
    $chibi = $attr->values()->create(['value' => 'Chibi', 'modifier' => 0]);

    $this->actingAs($this->admin)
        ->postJson("/office/products/{$this->product->id}/attributes", [
            'attributes' => [['id' => $attr->id, 'name' => 'Karakter', 'values' => [['id' => $chibi->id, 'value' => 'Chibi', 'modifier' => 0]]]],
            'attributes_present' => '1',
        ])->assertOk();

    $splitBox = $this->product->splitBox()->firstOrFail();
    $slot = $splitBox->slots()->firstOrFail();
    $slot->update(['qty_per_box' => 2, 'sort_order' => 7]);

    // Kloter sudah berjalan dan memakai 1 stok slot ini.
    $batch = $splitBox->batches()->create(['batch_no' => 1, 'status' => SplitBoxBatch::STATUS_OPEN]);
    $batchSlot = $batch->batchSlots()->create([
        'slot_id' => $slot->id,
        'qty_total' => 3,
        'qty_taken' => 1,
    ]);

    // Ganti seluruh nilai: Chibi -> Action Figure.
    $this->actingAs($this->admin)
        ->postJson("/office/products/{$this->product->id}/attributes", [
            'attributes' => [['id' => $attr->id, 'name' => 'Karakter', 'values' => [['value' => 'Action Figure', 'modifier' => 0]]]],
            'attributes_present' => '1',
        ])->assertOk();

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
    $karakterBaru = $this->product->variants()->where('name', 'Action Figure')->firstOrFail();
    expect($karakterBaru->id)->not->toBe($slot->variant_id)
        ->and($splitBox->slots()->where('variant_id', $karakterBaru->id)->exists())->toBeTrue();
});

test('ganti karakter Split Box tanpa kloter terpakai: slot ikut dibangun ulang fresh', function () {
    $attr = $this->product->attributes()->create(['name' => 'Karakter', 'position' => 0]);
    $attr->values()->create(['value' => 'Chibi', 'modifier' => 0]);

    $this->actingAs($this->admin)
        ->postJson("/office/products/{$this->product->id}/attributes", [
            'attributes' => [['id' => $attr->id, 'name' => 'Karakter', 'values' => [['value' => 'Chibi', 'modifier' => 0]]]],
            'attributes_present' => '1',
        ])->assertOk();

    $slotLamaId = $this->product->splitBox()->firstOrFail()->slots()->value('id');

    $this->actingAs($this->admin)
        ->postJson("/office/products/{$this->product->id}/attributes", [
            'attributes' => [['id' => $attr->id, 'name' => 'Karakter', 'values' => [['value' => 'Phainon', 'modifier' => 0]]]],
            'attributes_present' => '1',
        ])->assertOk();

    $variants = $this->product->variants()->get();
    $slots = $this->product->splitBox()->firstOrFail()->slots()->get();

    expect($variants->pluck('name')->all())->toBe(['Phainon'])
        ->and($slots)->toHaveCount(1)
        ->and($slots->first()->variant_id)->toBe($variants->first()->id)
        ->and($slots->first()->id)->not->toBe($slotLamaId);
});
