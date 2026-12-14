<?php

use App\Models\Refund;
use App\Models\RefundItem;
use App\Models\User;
use App\Services\Order\InvoiceDataService;

test('InvoiceDataService mengatribusi refund per item dari refund_items', function () {
    [$user, $order] = placeTestOrder();
    $order->load(['items.snapshot', 'refunds.items']);

    $item = $order->items->first();
    $admin = User::factory()->admin()->create();

    // Refund penuh 1 unit item pertama, status completed (ala RefundService).
    $refund = Refund::query()->create([
        'order_id' => $order->id,
        'type' => Refund::TYPE_PARTIAL,
        'method' => 'manual',
        'amount' => (float) $item->snapshot->final_price,
        'reason' => 'Uji atribusi per item',
        'status' => Refund::STATUS_COMPLETED,
        'requested_by' => $admin->id,
        'handled_by' => $admin->id,
        'completed_at' => now(),
    ]);
    RefundItem::query()->create([
        'refund_id' => $refund->id,
        'order_item_id' => $item->id,
        'qty' => 1,
        'amount' => (float) $item->snapshot->final_price,
    ]);
    $item->increment('refunded_qty', 1);

    $data = app(InvoiceDataService::class)->derived($order->fresh(['items.snapshot', 'refunds.items']));

    expect($data['refundedQtyByItem'][$item->id])->toBe(1)
        ->and($data['refundTotal'])->toBe((float) $item->snapshot->final_price);
});

test('invoice menampilkan badge refunded tanpa catatan dana kembali & badge status', function () {
    [$user, $order] = placeTestOrder();
    $order->load(['items.snapshot', 'refunds.items']);

    $item = $order->items->first();

    $refund = Refund::query()->create([
        'order_id' => $order->id,
        'type' => Refund::TYPE_PARTIAL,
        'method' => 'manual',
        'amount' => 50_000,
        'reason' => 'Sebagian rusak',
        'status' => Refund::STATUS_COMPLETED,
        'requested_by' => $user->id,
        'handled_by' => $user->id,
        'completed_at' => now(),
    ]);
    RefundItem::query()->create([
        'refund_id' => $refund->id,
        'order_item_id' => $item->id,
        'qty' => 1,
        'amount' => 50_000,
    ]);

    $data = app(InvoiceDataService::class)->derived($order->fresh(['items.snapshot', 'refunds.items']));
    $html = view('frontend.order.invoice', ['order' => $order] + $data)->render();

    expect($html)->toContain('REFUNDED 1')
        ->and($html)->toContain('Pengembalian Dana')
        // keputusan desain: catatan dana kembali & badge status per item tidak perlu.
        ->and($html)->not->toContain('Dana kembali')
        ->and($html)->not->toContain('Sedang Diproses');
});

test('pengiriman tampil dari toko snapshot; baris rute & ongkir sudah dihapus (keputusan desain)', function () {
    [$user, $order] = placeTestOrder();
    $order->load(['items.snapshot']);

    $item = $order->items->first();
    $item->snapshot->update([
        'store_name' => 'Toko Contoh',
        'ongkir_lokal_cn_idr' => 12_180,
        'ongkir_cn_btm_idr' => 30_000,
        'ongkir_btm_jkt_idr' => 19_000,
        'ongkir_total_idr' => 61_180,
    ]);

    $data = app(InvoiceDataService::class)->derived($order->fresh(['items.snapshot']));
    $html = view('frontend.order.invoice', ['order' => $order] + $data)->render();

    expect($data['shipStores'])->toBe(['Toko Contoh'])
        ->and($data['shipOngkir'])->toBe(61_180.0)
        ->and($html)->toContain('Toko Contoh')
        // Desain dokumen yang disetujui tidak punya blok rute/ongkir di invoice.
        ->and($html)->not->toContain('Rute&nbsp;Pengiriman')
        ->and($html)->not->toContain('China → Batam → Jakarta')
        ->and($html)->not->toContain('termasuk di harga');
});

test('ongkir nol maupun terisi tidak lagi menampilkan baris ongkir di invoice', function () {
    [$user, $order] = placeTestOrder();
    $order->load(['items.snapshot']);

    $order->items->first()->snapshot->update([
        'ongkir_lokal_cn_idr' => 0,
        'ongkir_cn_btm_idr' => 0,
        'ongkir_btm_jkt_idr' => 0,
        'ongkir_total_idr' => 0,
    ]);

    $data = app(InvoiceDataService::class)->derived($order->fresh(['items.snapshot']));
    $html = view('frontend.order.invoice', ['order' => $order] + $data)->render();

    expect($data['shipOngkir'])->toBe(0.0)
        ->and($html)->not->toContain('Gratis Ongkir')
        ->and($html)->not->toContain('Rute&nbsp;Pengiriman');
});
