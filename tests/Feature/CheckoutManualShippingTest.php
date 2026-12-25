<?php

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\Cart\CheckoutService;
use App\Services\Order\ShippingCalculatorService;

/**
 * Jalur kurir manual (JNE) — keputusan pemilik:
 * hanya `platform = manual` yang membawa berat & courier, dan jalur pengiriman
 * dibekukan setelah order dibuat.
 */
function placeManualOrder(int $qty = 1): Order
{
    $user = User::factory()->create();

    $cart = Cart::factory()->create([
        'user_id' => $user->id,
        'product_id' => productFinal255()->id, // berat 500 g
        'qty' => $qty,
    ]);

    return app(CheckoutService::class)->placeOrder($user, [$cart->id], [
        'platform' => 'manual',
        'courier' => 'jne',
        'scheme' => 'fp',
        'payment_method' => 'bca',
        'discount_type' => 'none',
        'customer_note' => null,
    ]);
}

test('order kurir menyimpan courier jne dan berat efektif x qty', function () {
    $order = placeManualOrder(2);

    expect($order->platform)->toBe('manual')
        ->and($order->courier)->toBe('jne')
        ->and($order->weight_gram)->toBe(1000)
        ->and($order->isManualShipment())->toBeTrue()
        ->and($order->platformLabel())->toBe('JNE');

    // Berat dibekukan juga per item supaya dokumen & klaim kurir bisa dicek ulang.
    $items = OrderItem::where('order_id', $order->id)->get();
    expect($items)->toHaveCount(1)
        ->and((int) $items->first()->weight_gram)->toBe(500);
});

test('order kurir membekukan alamat kirim dari profil saat order dibuat', function () {
    $order = placeManualOrder();
    $user = $order->user;

    expect($order->shipping_address)->toBe($user->alamat)
        ->and($order->shipping_phone)->toBe($user->no_hp)
        ->and($order->shipping_province)->toBe($user->provinsi)
        ->and($order->shipping_city)->toBe($user->kota)
        ->and($order->shipping_district)->toBe($user->kecamatan)
        ->and($order->shipping_postal_code)->toBe($user->kode_pos);

    // Alamat beku: perubahan profil setelah order tidak boleh menimpa resi lama.
    $user->update(['alamat' => 'Jl. Lain No. 9, RT 01/RW 02']);
    expect($order->fresh()->shipping_address)->toBe($order->shipping_address);
});

test('order marketplace tidak membekukan alamat kirim', function () {
    $user = User::factory()->create();
    $cart = Cart::factory()->create([
        'user_id' => $user->id,
        'product_id' => productFinal255()->id,
        'qty' => 1,
    ]);

    $order = app(CheckoutService::class)->placeOrder($user, [$cart->id], [
        'platform' => 'toco',
        'scheme' => 'fp',
        'payment_method' => 'bca',
        'discount_type' => 'none',
    ]);

    expect($order->shipping_address)->toBeNull()
        ->and($order->shipping_phone)->toBeNull()
        ->and($order->shipping_province)->toBeNull()
        ->and($order->shipping_city)->toBeNull()
        ->and($order->shipping_district)->toBeNull()
        ->and($order->shipping_postal_code)->toBeNull();
});

test('order kurir tidak dikenai fee CO marketplace', function () {
    $order = placeManualOrder();

    expect((float) $order->fee_co_marketplace)->toEqual(0.0)
        ->and((float) ($order->estimasi_co_marketplace ?? 0))->toEqual(0.0);
});

test('order marketplace tidak membawa courier dan beratnya nol', function () {
    $user = User::factory()->create();
    $cart = Cart::factory()->create([
        'user_id' => $user->id,
        'product_id' => productFinal255()->id,
        'qty' => 1,
    ]);

    $order = app(CheckoutService::class)->placeOrder($user, [$cart->id], [
        'platform' => 'toco',
        'scheme' => 'fp',
        'payment_method' => 'bca',
        'discount_type' => 'none',
    ]);

    expect($order->courier)->toBeNull()
        ->and((int) $order->weight_gram)->toBe(0)
        ->and($order->isManualShipment())->toBeFalse();

    // Fee CO Toco tetap dihitung untuk marketplace — nolnya khusus jalur kurir.
    expect((float) $order->fee_co_marketplace)->toBeGreaterThan(0);
});

test('ongkir masuk total barang dan tidak mengubah subtotal', function () {
    $shipping = app(ShippingCalculatorService::class);

    $tanpa = $shipping->calculateCheckoutTotal([['final_price_bersih' => 255000, 'qty' => 1]], 0, 'fp', 'manual', 'bca');
    $dengan = $shipping->calculateCheckoutTotal([['final_price_bersih' => 255000, 'qty' => 1]], 0, 'fp', 'manual', 'bca', 18000);

    expect($tanpa['subtotal'])->toEqual(255000.0)
        ->and($tanpa['total_barang'])->toEqual(255000.0)
        ->and($dengan['subtotal'])->toEqual(255000.0)
        ->and($dengan['total_barang'])->toEqual(273000.0)
        ->and($dengan['tagihan_web'])->toEqual(273000.0);
});

test('totalWeightGram menjumlahkan berat x qty', function () {
    $shipping = app(ShippingCalculatorService::class);

    expect($shipping->totalWeightGram([
        ['weight_gram' => 500, 'qty' => 2],
        ['weight_gram' => 250, 'qty' => 3],
    ]))->toBe(1750);

    expect($shipping->totalWeightGram([]))->toBe(0);
});

test('jalur pengiriman terkunci setelah order dibuat', function () {
    $order = placeManualOrder();

    $this->actingAs($order->user)->patch("/profile/orders/{$order->no_order}/payment-options", [
        'platform' => 'toco',
        'scheme' => 'fp',
        'payment_method' => 'bca',
    ])->assertSessionHasErrors('platform');

    expect($order->fresh()->platform)->toBe('manual');
});

test('order marketplace tidak bisa dipindah ke kurir setelah dibuat', function () {
    $user = User::factory()->create();
    $cart = Cart::factory()->create([
        'user_id' => $user->id,
        'product_id' => productFinal255()->id,
        'qty' => 1,
    ]);

    $order = app(CheckoutService::class)->placeOrder($user, [$cart->id], [
        'platform' => 'toco',
        'scheme' => 'fp',
        'payment_method' => 'bca',
        'discount_type' => 'none',
    ]);

    $this->actingAs($user)->patch("/profile/orders/{$order->no_order}/payment-options", [
        'platform' => 'manual',
        'courier' => 'jne',
        'scheme' => 'fp',
        'payment_method' => 'bca',
    ])->assertSessionHasErrors('platform');

    expect($order->fresh()->platform)->toBe('toco');
});

test('order kurir tetap boleh mengganti skema dan metode bayar', function () {
    $order = placeManualOrder();

    $this->actingAs($order->user)->patch("/profile/orders/{$order->no_order}/payment-options", [
        'platform' => 'manual',
        'courier' => 'jne',
        'scheme' => 'dp',
        'payment_method' => 'qris',
    ])->assertSessionHasNoErrors();

    $fresh = $order->fresh();
    expect($fresh->platform)->toBe('manual')
        ->and($fresh->courier)->toBe('jne')
        ->and($fresh->scheme)->toBe('dp');
});
