<?php

use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\UserNotification;
use App\Services\Order\OrderStatusService;

function bellForPaymentFailed(Order $order): UserNotification
{
    app(OrderStatusService::class)->changeStatus($order, OrderStatus::PembayaranGagal, 'system');

    return UserNotification::where('user_id', $order->user_id)
        ->where('type', 'order_status')
        ->latest('id')
        ->firstOrFail();
}

test('bell pembayaran gagal menyebut bukti bayar tidak diunggah', function () {
    [, $order] = placeTestOrder();

    $bell = bellForPaymentFailed($order);

    expect($bell->title)->toBe('Pesanan '.$order->no_order.' dibatalkan karena bukti bayar tidak diunggah dalam 24 jam.')
        ->and($bell->title)->not->toContain('hangus');
});

test('bell pembayaran gagal menambahkan keterangan koin hangus', function () {
    [, $order] = placeTestOrder();
    $order->update(['coin_spent' => 500]);

    $bell = bellForPaymentFailed($order);

    expect($bell->title)->toContain('tidak diunggah dalam 24 jam')
        ->and($bell->title)->toContain('Koin/voucher yang dipakai hangus.');
});

test('bell pembayaran gagal menambahkan keterangan voucher hangus', function () {
    [, $order] = placeOrderUsingVoucher();

    $bell = bellForPaymentFailed($order);

    expect($bell->title)->toContain('Koin/voucher yang dipakai hangus.');
});

test('bell status lain tetap memakai pesan generik', function () {
    [, $order] = placeTestOrder();
    $order->update(['coin_spent' => 500]);

    app(OrderStatusService::class)->changeStatus($order, OrderStatus::Ditahan, 'system');

    $bell = UserNotification::where('user_id', $order->user_id)
        ->where('type', 'order_status')
        ->latest('id')
        ->firstOrFail();

    expect($bell->title)->toBe('Status pesanan '.$order->no_order.' kini Ditahan')
        ->and($bell->title)->not->toContain('hangus');
});
