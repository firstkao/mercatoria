<?php

use App\Models\Order;
use App\Models\OrderStatus;
use App\Services\Order\OrderStatusService;

/**
 * Umpan pemilik: kartu "Pelunasan & Denda" juga tampil di halaman FP
 * (versi customer — tanpa aksi admin), termasuk info Denda & Hangus.
 */
test('FP menampilkan kartu Denda & Hangus dengan status tanpa denda', function () {
    [$user, $order] = placeTestOrder();

    $html = $this->actingAs($user)
        ->get(route('orders.show', $order->no_order))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('Denda &amp; Hangus')
        ->and($html)->toContain('Tidak ada denda aktif untuk status pesanan ini.');
});

test('FP order DP menampilkan kartu Pelunasan & Denda berisi sisa pelunasan', function () {
    [$user, $order] = placeTestOrder();
    $order->forceFill(['scheme' => 'dp', 'estimasi_co_marketplace' => 170000])->save();

    $html = $this->actingAs($user)
        ->get(route('orders.show', $order->no_order))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('Pelunasan &amp; Denda')
        ->and($html)->toContain('Sisa pelunasan')
        ->and($html)->toContain('Bayar lewat Toco')
        ->and($html)->not->toContain('Sudah dibayar') // belum ada pembayaran terverifikasi
        ->and($html)->toContain('Denda &amp; Hangus')
        ->and($html)->toContain('Tidak ada denda aktif untuk status pesanan ini.');
});

test('FP order hangus menampilkan denda berjalan tanpa aksi admin', function () {
    [$user, $order] = placeTestOrder();

    // Walk transisi sah sampai Menunggu Pelunasan, lalu Hangus (jalur cron).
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
    $statuses->changeStatus($order, OrderStatus::Hangus, 'admin');
    $order->refresh();

    $html = $this->actingAs($user)
        ->get(route('orders.show', $order->no_order))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('Denda berjalan')
        ->and($html)->toContain('Hitungan')
        ->and($html)->not->toContain('Hangus Permanen')
        ->and($html)->not->toContain('Tebus via Denda');
});
