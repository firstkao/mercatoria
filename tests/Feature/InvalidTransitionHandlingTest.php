<?php

use App\Models\Order;
use App\Models\User;

test('ubah status ilegal oleh admin dibalas error validasi, bukan 500', function () {
    $admin = User::factory()->admin()->create();
    [, $order] = placeTestOrder();

    $this->actingAs($admin)->from('/office')->patch(route('office.orders.status', $order->no_order), ['status' => 'selesai'])
        ->assertRedirect('/office')
        ->assertSessionHasErrors('status');

    expect($order->fresh()->status)->toBe('menunggu_pembayaran');
});

test('buka kunci denda pada order yang tidak hangus tidak mengubah kolom denda', function () {
    $admin = User::factory()->admin()->create();
    [, $order] = placeTestOrder();

    $this->actingAs($admin)->from('/office')->post(route('office.orders.unlock-penalty', $order->no_order), ['penalty_amount' => 5000])
        ->assertSessionHasErrors('status');

    expect($order->fresh()->penalty_amount)->toBeNull()->and($order->fresh()->status)->toBe('menunggu_pembayaran');
});

test('bulk status melewati transisi tidak sah dan menolak status tak dikenal', function () {
    $admin = User::factory()->admin()->create();
    [, $a] = placeTestOrder();
    [, $b] = placeTestOrder();

    $this->actingAs($admin)->post(route('office.orders.bulk-status'), ['status' => 'ngawur', 'no_orders' => [$a->no_order]])
        ->assertSessionHasErrors('status');

    // 'selesai' bukan transisi sah dari menunggu_pembayaran → semua baris dilewati.
    $this->actingAs($admin)->post(route('office.orders.bulk-status'), ['status' => 'selesai', 'no_orders' => [$a->no_order, $b->no_order]])
        ->assertRedirect()
        ->assertSessionHas('status', fn ($message) => str_contains($message, '0 order diperbarui')
            && str_contains($message, '2 dilewati'));

    expect(Order::whereIn('id', [$a->id, $b->id])->pluck('status')->unique()->all())->toBe(['menunggu_pembayaran']);
});

test('settings menolak pembulatan harga 0 dan per halaman katalog 0', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('office.settings.update'), ['settings' => ['price_rounding' => '0', 'catalog_per_page' => '0', 'late_penalty_pay_hours' => '0']])
        ->assertSessionHasErrors(['settings.price_rounding', 'settings.catalog_per_page', 'settings.late_penalty_pay_hours']);
});

test('ubah status sah oleh admin memunculkan flash sukses (keputusan desain: redirect senyap terasa tombol mati)', function () {
    $admin = User::factory()->admin()->create();
    [, $order] = placeTestOrder(); // menunggu_pembayaran

    // Transisi sah pertama dari menunggu_pembayaran (OrderStatus::transitions()): ditahan.
    $target = 'ditahan';

    $this->actingAs($admin)->patch(route('office.orders.status', $order->no_order), ['status' => $target])
        ->assertRedirect(route('office.orders.show', $order->no_order))
        ->assertSessionHas('status', fn ($message) => str_contains($message, 'Status order diperbarui ke'));

    expect($order->fresh()->status)->toBe($target);
});
