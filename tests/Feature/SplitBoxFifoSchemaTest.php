<?php

use App\Models\Order;
use App\Models\OrderItemSplitAllocation;
use App\Models\OrderStatus;
use App\Models\SplitBoxBatch;
use App\Models\SplitBoxBatchSlot;
use App\Models\User;
use App\Services\Order\LatePenaltyService;
use App\Services\SplitBox\SplitBoxService;
use Illuminate\Support\Facades\Schema;

function addBatchWithStock(array $fx, int $batchNo, int $stock): SplitBoxBatch
{
    $batch = SplitBoxBatch::create(['split_box_id' => $fx['splitBox']->id, 'batch_no' => $batchNo, 'status' => 'open']);

    foreach ([$fx['hot'], $fx['normalA'], $fx['normalB']] as $slot) {
        SplitBoxBatchSlot::create(['batch_id' => $batch->id, 'slot_id' => $slot->id, 'qty_total' => $stock, 'qty_taken' => 0]);
    }

    return $batch;
}

test('FIFO memakai batch_no terkecil walau batch_id lebih besar', function () {
    $fx = splitBoxFixture(stockPerSlot: 1);
    $fx['batch']->update(['batch_no' => 5]);
    $low = addBatchWithStock($fx, 2, 1);

    [, $order] = placeSplitBoxOrder($fx['user'], $fx['product'], [$fx['normalA']]);

    expect(app(SplitBoxService::class)->lockSlotsForOrder($order))->toBeTrue();

    $item = $order->items()->first();
    expect($item->splitBoxBatchSlot->batch_id)->toBe($low->id);
});

test('item qty 2 terisi gabungan dua kloter (FIFO lintas kloter)', function () {
    $fx = splitBoxFixture(stockPerSlot: 1);
    $b2 = addBatchWithStock($fx, 2, 1);

    [, $order] = placeSplitBoxOrder($fx['user'], $fx['product'], [$fx['normalA']], qty: 2);

    // P1 #6: satu baris order boleh dipenuhi gabungan beberapa kloter.
    expect(app(SplitBoxService::class)->lockSlotsForOrder($order))->toBeTrue();

    $item = $order->items()->first();
    $allocs = $item->splitAllocations()->orderBy('id')->get();

    expect($allocs)->toHaveCount(2)
        // Slot utama (FK lama) = kloter FIFO pertama
        ->and($item->splitBoxBatchSlot->batch_id)->toBe($fx['batch']->id)
        // kloter kedua ikut terisi sisa qty
        ->and($allocs->where('split_box_batch_slot_id', $b2->batchSlots()->where('slot_id', $fx['normalA']->id)->first()->id)->first()->qty)->toBe(1)
        // snapshot membawa batch_no kloter utama
        ->and($item->snapshot->split_batch_no)->toBe(1);
});

test('item qty melebihi total stok semua kloter gagal utuh', function () {
    $fx = splitBoxFixture(stockPerSlot: 1);
    addBatchWithStock($fx, 2, 1);

    [, $order] = placeSplitBoxOrder($fx['user'], $fx['product'], [$fx['normalA']], qty: 3);

    expect(app(SplitBoxService::class)->lockSlotsForOrder($order))->toBeFalse()
        ->and((int) SplitBoxBatchSlot::where('slot_id', $fx['normalA']->id)->sum('qty_taken'))->toBe(0)
        // tidak ada baris alokasi yang tertinggal
        ->and(app(SplitBoxService::class))->toBeInstanceOf(SplitBoxService::class);

    expect(OrderItemSplitAllocation::count())->toBe(0);
});

test('pair boleh lintas kloter', function () {
    $fx = splitBoxFixture(stockPerSlot: 1);
    $fx['batch']->batchSlots()->where('slot_id', $fx['normalA']->id)->update(['qty_taken' => 1]);
    $b2 = addBatchWithStock($fx, 2, 1);

    [, $order] = placeSplitBoxOrder($fx['user'], $fx['product'], [$fx['hot'], $fx['normalA']]);

    expect(app(SplitBoxService::class)->lockSlotsForOrder($order))->toBeTrue();

    $batchIds = $order->items()->get()->map(fn ($i) => $i->splitBoxBatchSlot->batch_id)->all();
    expect($batchIds)->toContain($fx['batch']->id, $b2->id);
});

test('kolom skema tambahan tersedia', function () {
    expect(Schema::hasColumns('orders', ['penalty_per_day', 'penalty_days']))->toBeTrue()
        ->and(Schema::hasColumn('carts', 'split_box_slot_id'))->toBeTrue()
        ->and(Schema::hasColumns('split_box_batches', ['opened_at', 'closed_at']))->toBeTrue();
});

test('penalty_per_day dan penalty_days dibekukan saat unlock', function () {
    [, $order] = placeTestOrder();
    $order->update(['status' => OrderStatus::Hangus, 'hangus_at' => now()->subDays(3)]);
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $order = app(LatePenaltyService::class)->unlockViaPenalty($order, $admin);
    $order = Order::find($order->id);

    expect((int) $order->penalty_per_day)->toBe(1000)
        ->and($order->penalty_days)->toBe(3)
        ->and((int) $order->penalty_amount)->toBe(3000);
});

test('split_role hot/normal dibekukan di snapshot order item (P1 #3)', function () {
    $fx = splitBoxFixture(stockPerSlot: 1);

    [, $order] = placeSplitBoxOrder($fx['user'], $fx['product'], [$fx['hot'], $fx['normalA']]);

    $snapshots = $order->items()->with('snapshot')->get()->pluck('snapshot');

    expect($snapshots->first(fn ($s) => $s->variant_id_audit === $fx['hot']->variant_id)->split_role)->toBe('hot')
        ->and($snapshots->first(fn ($s) => $s->variant_id_audit === $fx['normalA']->variant_id)->split_role)->toBe('normal');
});
