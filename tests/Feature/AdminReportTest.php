<?php

use App\Models\Cart;
use App\Models\Payment;
use App\Models\User;
use App\Services\Cart\CheckoutService;

test('laporan menampilkan kartu dasar dengan angka benar', function () {
    $admin = User::factory()->admin()->create();

    // Order selesai 255.000 (penjualan)
    [, $selesai] = placeTestOrder();
    advanceToSelesai($selesai);

    // Order DP dengan pembayaran dp 127.500 terverifikasi + settlement 100.000
    $user = User::factory()->create();
    $cart = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal255()->id, 'qty' => 1]);
    $dpOrder = app(CheckoutService::class)->placeOrder($user, [$cart->id], [
        'platform' => 'toco', 'scheme' => 'dp', 'payment_method' => 'bca', 'discount_type' => 'none', 'customer_note' => null,
    ]);
    Payment::factory()->create([
        'order_id' => $dpOrder->id,
        'type' => 'dp',
        'amount' => 127500,
        'status' => 'verified',
    ]);
    Payment::factory()->create([
        'order_id' => $dpOrder->id,
        'type' => 'settlement',
        'amount' => 100000,
        'status' => 'verified',
    ]);

    // Order hangus dengan pembayaran full 200.000 terverifikasi
    [, $hangus] = placeTestOrder();
    Payment::factory()->create([
        'order_id' => $hangus->id,
        'type' => 'full',
        'amount' => 200000,
        'status' => 'verified',
    ]);
    $hangus->update(['status' => 'hangus']);

    $this->actingAs($admin)->get('/office/reports')
        ->assertOk()
        ->assertSee('Total DP Diterima')
        ->assertSee('Total Pelunasan')
        ->assertSee('Bayar Penuh Diterima')
        ->assertSee('Total Penjualan')
        ->assertSee('Pesanan Dibuat')
        ->assertSee('Dana Dikembalikan')
        ->assertSee('127.500')
        ->assertSee('100.000')
        ->assertSee('255.000');
});

test('kartu dana dikembalikan & hangus pakai basis refund/order', function () {
    $admin = User::factory()->admin()->create();

    [, $order] = placeTestOrder();
    // Hangus basis order: nilai order yang hangus di periode ini (tanggal hangus).
    $order->forceFill(['status' => 'hangus', 'hangus_at' => now()])->save();

    // Refund selesai → uang keluar per tanggal refund selesai.
    \App\Models\Refund::create([
        'order_id' => $order->id,
        'type' => \App\Models\Refund::TYPE_PARTIAL,
        'method' => 'manual',
        'amount' => 50000,
        'reason' => 'tes',
        'status' => \App\Models\Refund::STATUS_COMPLETED,
        'requested_by' => $admin->id,
        'handled_by' => $admin->id,
        'completed_at' => now(),
    ]);

    $this->actingAs($admin)->get('/office/reports')
        ->assertOk()
        ->assertSee('50.000')
        ->assertSee('1 refund selesai')
        ->assertSee('255.000') // nilai order hangus (basis order, bukan pembayaran)
        ->assertSee('1 order hangus');
});

test('kartu denda diterima tampil di laporan', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/office/reports')
        ->assertOk()
        ->assertSee('Denda Diterima');
});

test('filter tanggal terbalik (from > to) tidak merusak grafik — dibalik rapi', function () {
    $admin = User::factory()->admin()->create();

    [, $order] = placeTestOrder();
    advanceToSelesai($order);

    $today = now()->toDateString();
    $yesterday = now()->subDay()->toDateString();

    $res = $this->actingAs($admin)->get('/office/reports?from='.$today.'&to='.$yesterday);

    $res->assertOk();
    // from/to di-view sudah dibalik (from = kemarin, to = hari ini) — chart tidak kosong aneh.
    expect($res->viewData('from'))->toBe($yesterday)
        ->and($res->viewData('to'))->toBe($today);
    // Chart punya 2 titik (kemarin + hari ini), bukan 2 titik tanggal aneh/kosong.
    expect(count($res->viewData('chartData')))->toBe(2);
});
