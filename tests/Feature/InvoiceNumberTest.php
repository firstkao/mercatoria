<?php

use App\Models\Order;
use App\Models\User;

test('order mendapat nomor invoice INV-MER', function () {
    [, $order] = placeTestOrder();

    expect($order->invoice_number)->toMatch('/^INV-MER-[A-Z]{4}-\d{4}$/');
});

test('nomor invoice sinkron dengan kode + sequence no_order', function () {
    [, $order] = placeTestOrder();

    expect(str_ends_with($order->invoice_number, substr($order->no_order, 4)))->toBeTrue();
});

test('nomor invoice unik antar order', function () {
    [, $first] = placeTestOrder();
    [, $second] = placeTestOrder();

    expect($first->invoice_number)->not->toBe($second->invoice_number);
});

test('invoice number ikut kode random — sequence sama tetap unik', function () {
    $a = Order::factory()->create(['no_order' => 'MER-AAAA-0001']);
    $b = Order::factory()->create(['no_order' => 'MER-BBBB-0001']);

    expect($a->invoice_number)->toBe('INV-MER-AAAA-0001')
        ->and($b->invoice_number)->toBe('INV-MER-BBBB-0001')
        ->and($a->invoice_number)->not->toBe($b->invoice_number);
});

test('inject order lama juga mendapat nomor invoice', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();

    $this->actingAs($admin)->post('/office/orders/inject', [
        'user_id' => $customer->id,
        'status' => 'selesai',
        'items' => [['product_id' => productFinal255()->id, 'variant_id' => null, 'qty' => 1, 'price' => 10000]],
    ])->assertRedirect();

    $order = Order::where('user_id', $customer->id)->firstOrFail();

    expect($order->invoice_number)->toMatch('/^INV-MER-[A-Z]{4}-\d{4}$/');
});
