<?php

use App\Models\Cart;
use App\Models\Coin;
use App\Models\CoinTransaction;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Services\Cart\CheckoutService;
use App\Services\Order\OrderStatusService;
use App\Services\Payment\RefundService;

/**
 * Order yang slot Split Box-nya direbut user lain tetap bisa menerima transfer.
 * Uang itu harus bisa dicatat dan dikembalikan, bukan menggantung di luar sistem.
 *
 * @return array{0: User, 1: Order, 2: Payment}
 */
function slotSoldOrderWithProof(int $coinSpent = 12750): array
{
    $user = User::factory()->create();
    Coin::factory()->create(['user_id' => $user->id, 'balance' => $coinSpent]);

    $product = productFinal255();
    $cart = Cart::factory()->create([
        'user_id' => $user->id,
        'product_id' => $product->id,
        'qty' => 1,
    ]);

    $order = app(CheckoutService::class)->placeOrder($user, [$cart->id], [
        'platform' => 'toco',
        'scheme' => 'fp',
        'payment_method' => 'bca',
        'discount_type' => 'coin',
        'coin_amount' => $coinSpent,
        'customer_note' => null,
    ]);

    // Jalur slot_sold: kunci slot gagal → order gagal, tapi bukti transfer sudah tersimpan.
    $order->update(['cancel_reason' => Order::CANCEL_SLOT_SOLD]);
    app(OrderStatusService::class)->changeStatus($order, OrderStatus::PembayaranGagal->value, 'system', 'slot_sold');

    $payment = Payment::create([
        'order_id' => $order->id,
        'type' => Payment::TYPE_FULL,
        'method' => $order->payment_method,
        'amount' => $order->tagihan_web,
        'file_path' => 'payment-proofs/'.$order->no_order.' - full - bca.jpg',
        'status' => Payment::STATUS_PENDING,
        'uploaded_at' => now(),
    ]);

    return [$user, $order->fresh(), $payment];
}

test('dana pada order slot_sold bisa diverifikasi admin tanpa mengubah status order', function () {
    [$user, $order, $payment] = slotSoldOrderWithProof();
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $this->actingAs($admin)
        ->post(route('office.payments.verify', [$order->no_order, $payment->id]))
        ->assertRedirect(route('office.orders.show', $order->no_order))
        ->assertSessionHas('status');

    expect($payment->fresh()->status)->toBe(Payment::STATUS_VERIFIED)
        // Order gagal tetap terminal: tidak boleh masuk Pembayaran Diterima.
        ->and($order->fresh()->status)->toBe(OrderStatus::PembayaranGagal->value);
});

test('setelah dana tercatat, refund penuh menyelesaikan order gagal', function () {
    [$user, $order, $payment] = slotSoldOrderWithProof();
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $this->actingAs($admin)->post(route('office.payments.verify', [$order->no_order, $payment->id]));

    app(RefundService::class)->directRefund(
        $order->fresh(),
        (float) $order->tagihan_web,
        'transfer',
        'Slot Split Box diambil user lain',
        $admin
    );

    expect($order->fresh()->status)->toBe(OrderStatus::DanaDikembalikan->value)
        ->and(Refund::where('order_id', $order->id)->value('status'))->toBe(Refund::STATUS_COMPLETED);
});

test('koin tidak dikembalikan dua kali saat order slot_sold direfund', function () {
    [$user, $order, $payment] = slotSoldOrderWithProof(12750);

    // Koin sudah kembali sekali saat order gagal (slot_sold bukan salah customer).
    expect((int) Coin::where('user_id', $user->id)->value('balance'))->toBe(12750)
        ->and(CoinTransaction::where('order_id', $order->id)
            ->where('type', CoinTransaction::TYPE_REFUND_RETURNED)->count())->toBe(1);

    // Cap refund (aturan A revisi) butuh pembayaran terverifikasi.
    payOrderVerified($order->fresh());

    app(RefundService::class)->directRefund(
        $order->fresh(),
        (float) $order->tagihan_web,
        'transfer',
        'Slot Split Box diambil user lain',
        User::factory()->create(['role' => User::ROLE_ADMIN])
    );

    expect((int) Coin::where('user_id', $user->id)->value('balance'))->toBe(12750)
        ->and(CoinTransaction::where('order_id', $order->id)
            ->where('type', CoinTransaction::TYPE_REFUND_RETURNED)->count())->toBe(1);
});

test('order yang sedang menunggu refund tidak bisa diverifikasi', function () {
    [$user, $order] = placeTestOrder();
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $order->update(['status' => OrderStatus::Ditahan->value]);

    $payment = Payment::create([
        'order_id' => $order->id,
        'type' => Payment::TYPE_FULL,
        'method' => $order->payment_method,
        'amount' => $order->tagihan_web,
        'file_path' => 'payment-proofs/'.$order->no_order.' - full - bca.jpg',
        'status' => Payment::STATUS_PENDING,
        'uploaded_at' => now(),
    ]);

    // Kloter Split Box ditutup → refund penuh diajukan, tapi order masih Ditahan.
    Refund::create([
        'order_id' => $order->id,
        'type' => Refund::TYPE_FULL,
        'amount' => (float) $order->tagihan_web,
        'reason' => 'Slot split box tidak terpenuhi',
        'status' => Refund::STATUS_REQUESTED,
        'requested_by' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->post(route('office.payments.verify', [$order->no_order, $payment->id]))
        ->assertSessionHas('error');

    expect($payment->fresh()->status)->toBe(Payment::STATUS_PENDING)
        ->and($order->fresh()->status)->toBe(OrderStatus::Ditahan->value);
});
