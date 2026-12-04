<?php

use App\Models\User;

test('order menunggu pembayaran menampilkan link bayar di daftar pesanan', function () {
    $user = User::factory()->create();
    [$user, $order] = placeTestOrder($user);
    $order->update(['status' => 'menunggu_pembayaran']);

    $html = $this->actingAs($user)->get(route('orders.index'))->getContent();

    expect($html)->toContain(route('orders.pay', $order->no_order))
        ->toContain('class="ac-btn is-sm"')
        ->toContain('>Bayar</a>');
});

test('order menunggu denda menampilkan link bayar di daftar pesanan', function () {
    $user = User::factory()->create();
    [$user, $order] = placeTestOrder($user);
    $order->update(['status' => 'menunggu_denda']);

    $html = $this->actingAs($user)->get(route('orders.index'))->getContent();

    expect($html)->toContain(route('orders.pay', $order->no_order))
        ->toContain('class="ac-btn is-sm"')
        ->toContain('>Bayar</a>');
});

test('order yang sudah dibayar tidak menampilkan link bayar', function () {
    $user = User::factory()->create();
    [$user, $order] = placeTestOrder($user);
    $order->update(['status' => 'pembayaran_diterima']);

    $html = $this->actingAs($user)->get(route('orders.index'))->getContent();

    expect($html)->toContain(route('orders.show', $order->no_order))
        ->toContain('class="ac-btn is-sm"')
        ->toContain('>Detail</a>')
        ->not->toContain(route('orders.pay', $order->no_order));
});

test('daftar pesanan tidak menampilkan link bayar milik user lain', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    [$user, $mine] = placeTestOrder($user);
    [, $theirs] = placeTestOrder($other);

    $mine->update(['status' => 'menunggu_pembayaran']);
    $theirs->update(['status' => 'menunggu_pembayaran']);

    $html = $this->actingAs($user)->get(route('orders.index'))->getContent();

    expect($html)->toContain(route('orders.pay', $mine->no_order))
        ->not->toContain($theirs->no_order)
        ->not->toContain(route('orders.pay', $theirs->no_order));
});
