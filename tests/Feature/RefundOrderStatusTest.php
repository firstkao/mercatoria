<?php

use App\Models\Cart;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Payment;
use App\Models\User;
use App\Services\Cart\CheckoutService;
use App\Services\Order\OrderStatusService;
use App\Services\Payment\RefundService;

/**
 * Order dengan qty tertentu, dimajukan lewat jalur status resmi sampai target.
 *
 * @return array{0: User, 1: Order, 2: User}
 */
function refundOrderFixture(int $qty, array $until): array
{
    $user = User::factory()->create();
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $cart = Cart::factory()->create([
        'user_id' => $user->id,
        'product_id' => productFinal255()->id,
        'qty' => $qty,
    ]);

    $order = app(CheckoutService::class)->placeOrder($user, [$cart->id], [
        'platform' => 'toco',
        'scheme' => 'fp',
        'payment_method' => 'bca',
        'discount_type' => 'none',
        'customer_note' => null,
    ]);

    // Cap aturan A revisi: refund butuh pembayaran terverifikasi.
    Payment::create([
        'order_id' => $order->id, 'type' => Payment::TYPE_FULL, 'method' => 'bca',
        'amount' => (float) $order->tagihan_web, 'file_path' => 'test/'.$order->no_order.'.jpg',
        'status' => Payment::STATUS_VERIFIED, 'verified_by' => 1,
        'verified_at' => now(), 'uploaded_at' => now(),
    ]);

    $statuses = app(OrderStatusService::class);

    foreach ($until as $status) {
        $statuses->changeStatus($order, $status, 'admin');
    }

    return [$user, $order->fresh(), $admin];
}

test('refund seluruh item memindahkan order ke Dana Dikembalikan', function () {
    [$user, $order, $admin] = refundOrderFixture(2, [
        OrderStatus::Ditahan,
        OrderStatus::PembayaranDiterima,
        OrderStatus::SedangDiproses,
    ]);

    $item = $order->items()->first();

    app(RefundService::class)->refundItems($order, [$item->id => 2], 'Stok supplier kosong', $admin);

    expect($order->fresh()->status)->toBe(OrderStatus::DanaDikembalikan->value);
});

test('refund seluruh item melepas nilai order dari tier', function () {
    [$user, $order, $admin] = refundOrderFixture(2, [
        OrderStatus::Ditahan,
        OrderStatus::PembayaranDiterima,
        OrderStatus::SedangDiproses,
    ]);

    $totalSebelum = (float) Customer::where('user_id', $user->id)->value('total_belanja');
    expect($totalSebelum)->toBeGreaterThan(0.0);

    $item = $order->items()->first();
    app(RefundService::class)->refundItems($order, [$item->id => 2], 'Stok supplier kosong', $admin);

    expect((float) Customer::where('user_id', $user->id)->value('total_belanja'))->toBe(0.0)
        ->and($order->fresh()->tier_counted_at)->toBeNull();
});

test('refund sebagian tidak memindah status order yang masih berjalan', function () {
    [$user, $order, $admin] = refundOrderFixture(2, [
        OrderStatus::Ditahan,
        OrderStatus::PembayaranDiterima,
        OrderStatus::SedangDiproses,
    ]);

    $item = $order->items()->first();
    $totalSebelum = (float) Customer::where('user_id', $user->id)->value('total_belanja');

    app(RefundService::class)->refundItems($order, [$item->id => 1], 'Satu item rusak', $admin);

    $totalSesudah = (float) Customer::where('user_id', $user->id)->value('total_belanja');

    expect($order->fresh()->status)->toBe(OrderStatus::SedangDiproses->value)
        ->and($totalSesudah)->toBeLessThan($totalSebelum)
        ->and($totalSesudah)->toBeGreaterThan(0.0);
});

test('refund pada order Selesai tidak melempar transisi tidak sah', function () {
    [$user, $order, $admin] = refundOrderFixture(1, [
        OrderStatus::Ditahan,
        OrderStatus::PembayaranDiterima,
        OrderStatus::SedangDiproses,
        OrderStatus::SampaiWhChina,
        OrderStatus::DikirimKeIndonesia,
        OrderStatus::BeaCukai,
        OrderStatus::SampaiWhIndonesia,
        OrderStatus::MenungguPelunasanPengambilan,
        OrderStatus::SedangDikemas,
        OrderStatus::SedangDikirim,
        OrderStatus::Selesai,
    ]);

    $totalSebelum = (float) Customer::where('user_id', $user->id)->value('total_belanja');
    expect($totalSebelum)->toBeGreaterThan(0.0);

    $refund = app(RefundService::class)->directRefund($order, (float) $order->tagihan_web, 'transfer', 'Komplain', $admin);

    expect($refund->status)->toBe('completed')
        ->and($order->fresh()->status)->toBe(OrderStatus::Selesai->value)
        ->and((float) Customer::where('user_id', $user->id)->value('total_belanja'))->toBe(0.0);
});
