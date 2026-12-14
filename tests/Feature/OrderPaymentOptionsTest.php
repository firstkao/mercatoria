<?php

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

// PRD 16.1: fee QRIS/marketplace bisa diganti SEBELUM maupun SESUDAH
// "Buat Pesanan" — sesama order yang masih menunggu pembayaran.

it('mengubah platform/metode bayar setelah Buat Pesanan dan fee dihitung ulang', function () {
    [$user, $order] = placeTestOrder();

    expect($order->payment_method)->toBe('bca')
        ->and((float) $order->fee_qris)->toBe(0.0);

    actingAs($user)
        ->patchJson(route('orders.payment-options.update', $order->no_order), [
            'platform' => 'toco',
            'scheme' => 'fp',
            'payment_method' => 'qris',
        ])
        ->assertRedirect();

    $order->refresh();

    // final 255.000 >= threshold 500.000? Tidak — fee qris 0, tapi metode berubah.
    expect($order->payment_method)->toBe('qris')
        ->and($order->scheme)->toBe('fp')
        ->and($order->platform)->toBe('toco')
        ->and($order->tagihan_web)->not->toBeNull();

    // Subtotal tidak berubah (harga barang tetap frozen).
    expect((float) $order->subtotal)->toBe(255000.0);

    // Timeline tercatat + activity log.
    expect(OrderStatusLog::where('order_id', $order->id)
        ->where('code', OrderStatusLog::CODE_PAYMENT_OPTIONS_CHANGED)->exists())->toBeTrue()
        ->and(ActivityLog::where('action', 'edit_payment_options')->exists())->toBeTrue();
});

it('ganti skema ke DP menghitung tagihan web 50% dan estimasi CO', function () {
    [$user, $order] = placeTestOrder();

    actingAs($user)
        ->patch(route('orders.payment-options.update', $order->no_order), [
            'platform' => 'shopee',
            'scheme' => 'dp',
            'payment_method' => 'bca',
        ])
        ->assertRedirect();

    $order->refresh();

    expect($order->scheme)->toBe('dp')
        ->and((float) $order->tagihan_web)->toBe(127500.0) // 50% dari 255.000
        ->and((float) $order->estimasi_co_marketplace)->toBeGreaterThan(0.0);
});

it('menolak perubahan setelah bukti bayar dikirim', function () {
    [$user, $order] = placeTestOrder();

    $order->payments()->create([
        'amount' => $order->tagihan_web,
        'method' => $order->payment_method,
        'status' => Payment::STATUS_PENDING,
        'file_path' => 'payments/fake.jpg',
        'uploaded_at' => now(),
    ]);

    actingAs($user)
        ->patch(route('orders.payment-options.update', $order->no_order), [
            'platform' => 'shopee',
            'scheme' => 'fp',
            'payment_method' => 'bca',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors(['status'], errorBag: 'payment_options');

    $order->refresh();
    expect($order->platform)->toBe('toco');
});

it('menolak perubahan bila status bukan menunggu pembayaran', function () {
    [$user, $order] = placeTestOrder();
    $order->forceFill(['status' => OrderStatus::PembayaranDiterima->value])->save();

    actingAs($user)
        ->patch(route('orders.payment-options.update', $order->no_order), [
            'platform' => 'shopee',
            'scheme' => 'fp',
            'payment_method' => 'bca',
        ])
        ->assertSessionHasErrors(['status'], errorBag: 'payment_options');

    expect($order->fresh()->platform)->toBe('toco');
});

it('menolak order milik user lain', function () {
    [$user, $order] = placeTestOrder();
    $penyusup = User::factory()->create();

    actingAs($penyusup)
        ->patch(route('orders.payment-options.update', $order->no_order), [
            'platform' => 'shopee',
            'scheme' => 'fp',
            'payment_method' => 'bca',
        ])
        ->assertForbidden();

    expect($order->fresh()->platform)->toBe('toco');
});

it('validasi enum platform/scheme/method', function () {
    [$user, $order] = placeTestOrder();

    actingAs($user)
        ->patch(route('orders.payment-options.update', $order->no_order), [
            'platform' => 'tokopedia',
            'scheme' => 'cicil',
            'payment_method' => 'gopay',
        ])
        ->assertSessionHasErrors(['platform', 'scheme', 'payment_method']);

    expect($order->fresh()->platform)->toBe('toco');
});
