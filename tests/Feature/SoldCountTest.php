<?php

use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Payment;
use App\Models\Product;
use App\Services\Order\OrderStatusService;
use App\Services\Payment\RefundService;
use App\Services\Product\SoldCountService;
use App\Models\User;

use function Pest\Laravel\actingAs;

/**
 * Umpan pemilik 5 Des: "Produk Terlaris" kosong padahal ada pembayaran
 * terverifikasi — ternyata kolom sold_count tidak pernah di-update.
 * Aturan baru: terhitung terjual sejak pembayaran terverifikasi (bukan
 * nunggu Sedang Diproses); refund/batal menarik balik.
 */

function payVerifiedForSold(Order $order, string $type = Payment::TYPE_FULL): Payment
{
    // Pembayaran langsung terverifikasi (tanpa lewat route verify — hook sync
    // sudah dipanggil manual di test yang relevan).
    return $order->payments()->create([
        'type' => $type,
        'method' => 'bca',
        'amount' => $order->tagihan_web,
        'file_path' => 'test/bukti.jpg',
        'status' => Payment::STATUS_VERIFIED,
        'verified_by' => 1,
        'verified_at' => now(),
        'uploaded_at' => now(),
    ]);
}

test('pembayaran terverifikasi langsung menghitung sold_count produk', function () {
    [$user, $order] = placeTestOrder();
    $product = $order->items->first()->product;

    expect((int) $product->sold_count)->toBe(0);

    app(OrderStatusService::class)->changeStatus($order, OrderStatus::Ditahan, 'admin');
    $payment = $order->payments()->create([
        'type' => Payment::TYPE_FULL,
        'method' => 'bca',
        'amount' => $order->tagihan_web,
        'file_path' => 'test/bukti.jpg',
        'status' => Payment::STATUS_PENDING,
        'uploaded_at' => now(),
    ]);
    actingAs(User::factory()->admin()->create())
        ->post(route('office.payments.verify', [$order->no_order, $payment->id]))
        ->assertRedirect();

    expect($product->fresh()->sold_count)->toBe(1);
});

test('refund item menarik balik sold_count', function () {
    [$user, $order] = placeTestOrder();
    payVerifiedForSold($order);
    app(SoldCountService::class)->syncForOrder($order);

    $item = $order->items->first();
    expect((int) $item->product->sold_count)->toBe(1);

    $admin = User::factory()->admin()->create();
    app(RefundService::class)->refundItems($order, [$item->id => 1], 'unit test', $admin);

    expect($item->product->fresh()->sold_count)->toBe(0);
});

test('order gagal / dana dikembalikan tidak dihitung walau ada pembayaran terverifikasi', function () {
    [$user, $order] = placeTestOrder();
    payVerifiedForSold($order);
    app(SoldCountService::class)->syncForOrder($order);

    $product = $order->items->first()->product;
    expect((int) $product->sold_count)->toBe(1);

    // Real flow: order sudah lewat verifikasi (Ditahan) sebelum dibatalkan penuh.
    app(OrderStatusService::class)->changeStatus($order, OrderStatus::Ditahan, 'admin');
    app(RefundService::class)->directRefund($order, (float) $order->tagihan_web, 'manual', 'batal', User::factory()->admin()->create());

    expect($product->fresh()->sold_count)->toBe(0);
});

test('syncProduct idempotent — dipanggil berkali-kali hasilnya sama', function () {
    [$user, $order] = placeTestOrder();
    payVerifiedForSold($order);

    $svc = app(SoldCountService::class);
    $svc->syncForOrder($order);
    $svc->syncForOrder($order);
    $svc->syncForOrder($order);

    expect((int) $order->items->first()->product->fresh()->sold_count)->toBe(1);
});
