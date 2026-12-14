<?php

use App\Models\Payment;
use App\Models\Refund;
use App\Models\RefundItem;
use App\Models\User;

test('receipt order belum bayar menampilkan stempel belum dibayar dan kartu tagihan', function () {
    [, $order] = placeTestOrder();

    $this->actingAs($order->user)->get("/profile/orders/{$order->no_order}/receipt")
        ->assertOk()
        ->assertSee('BELUM DIBAYAR')
        ->assertSee('Tagihan')
        ->assertSee('Amount Due')
        ->assertSee(format_rp($order->tagihan_web))
        ->assertDontSee('Pembayaran Bersih');
});

test('receipt order lunas tetap menampilkan pembayaran bersih', function () {
    [$user, $order] = placeTestOrder();

    Payment::factory()->create([
        'order_id' => $order->id,
        'type' => Payment::TYPE_FULL,
        'status' => Payment::STATUS_VERIFIED,
        'amount' => $order->tagihan_web,
        'verified_at' => now(),
    ]);
    $order->refresh();

    $this->actingAs($user)->get("/profile/orders/{$order->no_order}/receipt")
        ->assertOk()
        ->assertSee('PAID / LUNAS')
        ->assertSee('Pembayaran Bersih')
        ->assertDontSee('BELUM DIBAYAR');
});

test('receipt web dapat dibuka pemilik order & menampilkan alamat', function () {
    $user = User::factory()->create(['alamat' => 'Jalan Web Receipt Nomor 21']);
    [$user, $order] = placeTestOrder($user);
    $order->update(['shipping_address' => 'Jalan Web Receipt Nomor 21', 'shipping_city' => 'Jakarta Selatan']);

    $this->actingAs($user)->get("/profile/orders/{$order->no_order}/receipt")
        ->assertOk()
        ->assertSee('Jalan Web Receipt Nomor 21')
        ->assertSee('Sembunyikan alamat')
        ->assertSee('Verified Digital Receipt');
});

test('receipt web tidak bisa dibuka user lain', function () {
    [$user, $order] = placeTestOrder();
    $lain = User::factory()->create();

    $this->actingAs($lain)->get("/profile/orders/{$order->no_order}/receipt")
        ->assertForbidden();
});

test('receipt menampilkan badge refund per item seperti invoice', function () {
    [$user, $order] = placeTestOrder();
    $order->load(['items.snapshot', 'refunds.items']);

    $item = $order->items->first();
    $refund = Refund::query()->create([
        'order_id' => $order->id,
        'type' => Refund::TYPE_PARTIAL,
        'method' => 'manual',
        'amount' => 10_000,
        'reason' => 'Rusak sebagian',
        'status' => Refund::STATUS_COMPLETED,
        'requested_by' => $user->id,
        'handled_by' => $user->id,
        'completed_at' => now(),
    ]);
    RefundItem::query()->create([
        'refund_id' => $refund->id,
        'order_item_id' => $item->id,
        'qty' => 1,
        'amount' => 10_000,
    ]);

    $this->actingAs($user)->get("/profile/orders/{$order->no_order}/receipt")
        ->assertOk()
        ->assertSee('REFUNDED 1')
        // keputusan desain: catatan dana kembali per item tidak perlu.
        ->assertDontSee('Dana kembali');
});
