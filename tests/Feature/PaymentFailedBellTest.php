<?php

use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Setting;
use App\Models\UserNotification;
use App\Services\Order\OrderStatusService;
use Illuminate\Support\Facades\Cache;

function setPaymentDeadlineHours(int $hours): void
{
    Setting::updateOrCreate(
        ['key' => 'payment_deadline_hours'],
        ['value' => (string) $hours, 'type' => 'int', 'group' => 'pricing']
    );

    Cache::forget('app_settings_all');
}

function bellForPaymentFailed(Order $order): UserNotification
{
    app(OrderStatusService::class)->changeStatus($order, OrderStatus::PembayaranGagal, 'system');

    return UserNotification::where('user_id', $order->user_id)
        ->where('type', 'order_status')
        ->latest('id')
        ->firstOrFail();
}

// setting() menyimpan hasilnya di cache 'file' yang bertahan lintas test dalam satu
// proses, jadi nilai yang diubah satu test harus dibersihkan sesudahnya.
afterEach(function () {
    Cache::forget('app_settings_all');
});

test('bell pembayaran gagal menyebut bukti bayar tidak diunggah', function () {
    setPaymentDeadlineHours(24);

    [, $order] = placeTestOrder();

    $bell = bellForPaymentFailed($order);

    expect($bell->title)->toBe('Pesanan '.$order->no_order.' dibatalkan karena bukti bayar tidak diunggah dalam 24 jam.')
        ->and($bell->title)->not->toContain('hangus');
});

test('bell pembayaran gagal menambahkan keterangan koin hangus', function () {
    setPaymentDeadlineHours(24);

    [, $order] = placeTestOrder();
    $order->update(['coin_spent' => 500]);

    $bell = bellForPaymentFailed($order);

    expect($bell->title)->toContain('tidak diunggah dalam 24 jam')
        ->and($bell->title)->toContain('Koin/voucher yang dipakai hangus.');
});

test('bell pembayaran gagal menambahkan keterangan voucher hangus', function () {
    setPaymentDeadlineHours(24);

    [, $order] = placeOrderUsingVoucher();

    $bell = bellForPaymentFailed($order);

    expect($bell->title)->toContain('Koin/voucher yang dipakai hangus.');
});

test('bell mengikuti panjang tenggat dari setting bukan angka mati', function () {
    setPaymentDeadlineHours(48);

    [, $order] = placeTestOrder();

    $bell = bellForPaymentFailed($order);

    expect($bell->title)->toContain('dalam 48 jam.')
        ->and($bell->title)->not->toContain('24 jam');
});

test('bell status lain tetap memakai pesan generik', function () {
    setPaymentDeadlineHours(24);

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
