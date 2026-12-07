<?php

use App\Models\Order;
use App\Models\OrderStatus;
use App\Services\Order\OrderStatusService;

/**
 * Kartu "Pelunasan & Denda" lama di FP dihapus saat polish timeline cabang
 * (komit 74c3e2b — kolom Status per item + badge menggantikan kartu).
 * Test ini menjaga perilaku penggantinya di halaman FP.
 */
test('FP menampilkan kartu tagihan dengan status tanpa denda', function () {
    [$user, $order] = placeTestOrder();

    $html = $this->actingAs($user)
        ->get(route('orders.show', $order->no_order))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('Tagihan Belum Dibayar')
        ->and($html)->toContain('Bayar Sekarang')
        // kartu lama (Denda & Hangus / Sisa pelunasan) sengaja dihapus
        ->and($html)->not->toContain('Tidak ada denda aktif untuk status pesanan ini.')
        ->and($html)->not->toContain('Denda &amp; Hangus');
});

test('FP order DP menampilkan ringkasan bayar CO tanpa baris sudah dibayar', function () {
    [$user, $order] = placeTestOrder();
    $order->forceFill(['scheme' => 'dp', 'estimasi_co_marketplace' => 170000])->save();

    $html = $this->actingAs($user)
        ->get(route('orders.show', $order->no_order))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('Tagihan Belum Dibayar')
        ->and($html)->toContain('Bayar di CO')
        ->and($html)->not->toContain('Sudah dibayar') // belum ada pembayaran terverifikasi
        ->and($html)->not->toContain('Pelunasan &amp; Denda'); // kartu lama dihapus
});

test('FP order hangus tampil dengan badge hangus tanpa aksi admin', function () {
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

    expect($html)->toContain('Hangus')
        ->and($html)->not->toContain('Tebus via Denda') // aksi admin tidak bocor ke customer
        // pelunasan marketplace tetap dijelaskan lewat box Batas Waktu saat menunggu pelunasan
        ->and($html)->not->toContain('Denda berjalan'); // kartu lama dihapus
});
