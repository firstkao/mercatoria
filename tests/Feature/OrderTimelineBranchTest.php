<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemSnapshot;
use App\Models\OrderStatusLog;
use App\Models\User;
use App\Services\Order\OrderTimelineService;

/**
 * Umpan pemilik 6 Des — timeline cabang: rel utama = status order, pergerakan
 * item jadi cabang per item/kloter. Item pre-order berbagi kloter digabung.
 */
function timelineOrder(): array
{
    $user = User::factory()->create(['name' => 'Budi Pembeli']);
    [$user, $order] = placeTestOrder($user);

    $order->forceFill(['status' => 'pembayaran_diterima'])->save();
    $order->items()->update(['status' => null]);

    $second = OrderItem::create(['order_id' => $order->id, 'qty' => 1]);
    OrderItemSnapshot::create([
        'order_item_id' => $second->id,
        'product_name' => 'Album Kedua Beda Nama',
        'product_sku' => 'SKU-KEDUA',
        'base_price' => 205000,
        'final_price' => 205000,
        'subtotal' => 205000,
        'qty' => 1,
        'snapshot_at' => now(),
    ]);

    return [$user, $order->fresh()];
}

function moveItem(User $admin, OrderItem $item, string $status): void
{
    test()->actingAs($admin)
        ->post('/office/progress-item/items/'.$item->id, ['status' => $status])
        ->assertRedirect();
}

test('pergerakan item menyimpan order_item_id (bukan cuma nama di note)', function () {
    [$user, $order] = timelineOrder();
    $admin = User::factory()->admin()->create();

    moveItem($admin, $order->items->first(), 'bea_cukai');

    $log = OrderStatusLog::query()
        ->where('order_id', $order->id)
        ->where('code', OrderStatusLog::CODE_ITEM_STATUS)
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->order_item_id)->toBe($order->items->first()->id);
});

test('timeline build: item terpisah jadi cabang masing-masing, rel utama bersih', function () {
    [$user, $order] = timelineOrder();
    $admin = User::factory()->admin()->create();

    [$first, $second] = $order->items;

    moveItem($admin, $first, 'bea_cukai');
    moveItem($admin, $first, 'sampai_wh_china');
    moveItem($admin, $second, 'sampai_wh_china');

    $timeline = app(OrderTimelineService::class)->build($order->statusLogs);

    // Rel utama tidak ada event item.
    expect($timeline['main']->pluck('code')->contains(OrderStatusLog::CODE_ITEM_STATUS))->toBeFalse()
        // Dua cabang, satu per item.
        ->and($timeline['branches'])->toHaveCount(2)
        ->and($timeline['branches'][0]['title'])->toBe($first->snapshot->product_name)
        ->and($timeline['branches'][0]['events'])->toHaveCount(2)
        ->and($timeline['branches'][1]['title'])->toBe($second->snapshot->product_name)
        ->and($timeline['branches'][1]['events'])->toHaveCount(1);

    // Cabang item pertama menempel setelah log utama terakhir sebelum move pertama.
    $mainTitles = $timeline['main']->pluck('label')->filter()->values();
    expect($timeline['branches'][0]['anchor'])->toBe($timeline['main']->count() - 1 - 2);
});

test('item berbagi kloter digabung satu cabang "Kloter N"', function () {
    [$user, $order] = timelineOrder();
    $admin = User::factory()->admin()->create();

    $order->items->each(fn ($item) => $item->snapshot->update(['split_batch_no' => 3]));

    moveItem($admin, $order->items[0], 'sampai_wh_china');
    moveItem($admin, $order->items[1], 'sampai_wh_china');

    $timeline = app(OrderTimelineService::class)->build($order->statusLogs);

    expect($timeline['branches'])->toHaveCount(1)
        ->and($timeline['branches'][0]['title'])->toBe('Kloter 3')
        ->and($timeline['branches'][0]['items'])->toBe(2)
        ->and($timeline['branches'][0]['events'])->toHaveCount(2);
});

test('baris lama tanpa order_item_id dikelompokkan dari note', function () {
    [$user, $order] = timelineOrder();

    // Dua baris legacy utk produk sama (satu grup) + satu produk lain.
    OrderStatusLog::create([
        'order_id' => $order->id, 'kind' => 'event', 'code' => 'item_status',
        'note' => 'Item Starlight Snapshot kini Masuk QC', 'changed_by' => 'admin', 'actor_type' => 'admin',
    ]);
    OrderStatusLog::create([
        'order_id' => $order->id, 'kind' => 'event', 'code' => 'item_status',
        'note' => 'Item Starlight Snapshot kini Selesai QC', 'changed_by' => 'admin', 'actor_type' => 'admin',
    ]);
    OrderStatusLog::create([
        'order_id' => $order->id, 'kind' => 'event', 'code' => 'item_status',
        'note' => 'Item Radiant Folio kini Masuk QC', 'changed_by' => 'admin', 'actor_type' => 'admin',
    ]);

    $timeline = app(OrderTimelineService::class)->build($order->statusLogs);

    expect($timeline['branches'])->toHaveCount(2)
        ->and($timeline['branches'][0]['title'])->toBe('Item Starlight Snapshot')
        ->and($timeline['branches'][0]['events'])->toHaveCount(2)
        ->and($timeline['branches'][1]['title'])->toBe('Item Radiant Folio');
});

test('cabang dirender di posisi kronologis yang benar', function () {
    [$user, $order] = timelineOrder();
    $admin = User::factory()->admin()->create();

    [$first, $second] = $order->items;

    moveItem($admin, $first, 'sampai_wh_china');
    moveItem($admin, $second, 'sampai_wh_china');

    $html = $this->actingAs($admin)->get('/office/orders/'.$order->no_order)->assertOk()->getContent();

    // Cabang harus muncul SETELAH "Sedang Diproses" (log utama terakhir saat itu)
    // dan SEBELUM log utama berikutnya tidak ada lagi — posisinya sebelum "Saat ini".
    $posDiproses = mb_strpos($html, 'Sedang Diproses');
    $posCabang = mb_strpos($html, (string) $first->snapshot->product_name);
    $posSaatIni = mb_strpos($html, 'Saat ini');

    expect($posDiproses)->toBeLessThan($posCabang)
        ->and($posCabang)->toBeLessThan($posSaatIni);
});

test('cabang dengan lebih dari 4 pergerakan memadatkan yang terlama', function () {
    [$user, $order] = timelineOrder();
    $admin = User::factory()->admin()->create();

    $first = $order->items[0];
    foreach (['sedang_diproses', 'sampai_wh_china', 'dikirim_ke_indonesia', 'bea_cukai', 'sampai_wh_indonesia'] as $status) {
        moveItem($admin, $first, $status);
    }

    $timeline = app(OrderTimelineService::class)->build($order->statusLogs);

    expect($timeline['branches'])->toHaveCount(1)
        ->and($timeline['branches'][0]['events'])->toHaveCount(5);

    $html = $this->actingAs($admin)->get('/office/orders/'.$order->no_order)->assertOk()->getContent();

    expect($html)->toContain('1 perubahan lebih awal')
        // Yang terbaru tetap terlihat tanpa membuka details.
        ->and($html)->toContain($first->snapshot->product_name);
});

test('order tanpa pergerakan item tidak punya cabang (tampilan tidak berubah)', function () {
    $user = User::factory()->create();
    [$user, $order] = placeTestOrder($user);
    $order->forceFill(['status' => 'pembayaran_diterima'])->save();

    $timeline = app(OrderTimelineService::class)->build($order->statusLogs);

    expect($timeline['branches'])->toBeEmpty()
        ->and($timeline['main'])->toHaveCount($order->statusLogs->count());

    $this->actingAs(User::factory()->admin()->create())
        ->get('/office/orders/'.$order->no_order)
        ->assertOk()
        ->assertSee('Order Dibuat');
});
