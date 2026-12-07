<?php

use App\Models\OrderStatus;
use App\Services\Order\OrderStatusService;

/**
 * Tenggat pengambilan ditegakkan cron (order jadi Hangus, koin/voucher hangus),
 * jadi pelanggan harus melihat batas waktunya di halaman order.
 */
test('order Menunggu Pelunasan menampilkan tenggat pengambilan 7 hari', function () {
    [$user, $order] = placeTestOrder();

    $statuses = app(OrderStatusService::class);

    foreach ([
        OrderStatus::Ditahan,
        OrderStatus::PembayaranDiterima,
        OrderStatus::SedangDiproses,
        OrderStatus::SampaiWhChina,
        OrderStatus::DikirimKeIndonesia,
        OrderStatus::BeaCukai,
        OrderStatus::SampaiWhIndonesia,
        OrderStatus::MenungguPelunasanPengambilan,
    ] as $status) {
        $statuses->changeStatus($order, $status, 'admin');
    }

    $order = $order->fresh();
    expect($order->pickup_deadline_at)->not->toBeNull();

    $this->actingAs($user)
        ->get(route('orders.show', $order->no_order))
        ->assertOk()
        ->assertSee('Batas Waktu Pelunasan')
        ->assertSee($order->pickup_deadline_at->translatedFormat('d M Y, H:i'))
        ->assertSee('tidak dikembalikan');
});

test('tenggat pengambilan tidak ditampilkan untuk status lain', function () {
    [$user, $order] = placeTestOrder();

    $this->actingAs($user)
        ->get(route('orders.show', $order->no_order))
        ->assertOk()
        ->assertDontSee('Batas Waktu Pelunasan');
});
