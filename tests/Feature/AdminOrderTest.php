<?php

use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\UploadedFile;

test('urutan kartu halaman inject dan detail order identik', function () {
    $admin = User::factory()->admin()->create();
    [, $order] = placeTestOrder();

    $titles = function (string $html): array {
        preg_match_all('/ord-card-header">\s*<h2>(.*?)<\/h2>/s', $html, $matches);

        return array_map(fn ($title) => html_entity_decode(trim(strip_tags($title))), $matches[1]);
    };

    $inject = $titles($this->actingAs($admin)->get('/office/orders/inject')->assertOk()->getContent());
    $show = $titles($this->actingAs($admin)->get('/office/orders/'.$order->no_order)->assertOk()->getContent());

    expect($inject)->not->toBeEmpty()
        ->and($show)->toBe($inject);
});

test('halaman detail order memakai tabel item & ringkasan ala woocommerce', function () {
    $admin = User::factory()->admin()->create();
    [$user, $order] = placeTestOrder();

    $order->items()->firstOrFail()->forceFill(['refunded_qty' => 1])->save();

    \App\Models\Refund::create([
        'order_id' => $order->id,
        'type' => \App\Models\Refund::TYPE_PARTIAL,
        'method' => 'manual',
        'amount' => 50000,
        'reason' => 'Refund uji',
        'status' => \App\Models\Refund::STATUS_COMPLETED,
        'requested_by' => $admin->id,
        'handled_by' => $admin->id,
        'completed_at' => now(),
    ]);

    $html = $this->actingAs($admin)->get('/office/orders/'.$order->no_order)->assertOk()->getContent();

    expect($html)->toContain('>Gambar</th>')
        ->toContain('SKU:')
        ->toContain('Total Pesanan')
        ->toContain('Dana Dikembalikan')
        ->toContain('Pembayaran Bersih')
        ->toContain('Pengembalian Dana')
        ->toContain('−1');
});

test('admin mengubah status order single', function () {
    $admin = User::factory()->admin()->create();
    [, $order] = placeTestOrder();

    $this->actingAs($admin)
        ->patch("/office/orders/{$order->no_order}/status", ['status' => 'ditahan'])
        ->assertRedirect();

    expect($order->fresh()->status)->toBe('ditahan');
});

test('admin mengubah status banyak order sekaligus', function () {
    $admin = User::factory()->admin()->create();
    [, $orderA] = placeTestOrder();
    [, $orderB] = placeTestOrder();

    $this->actingAs($admin)->post('/office/orders/bulk-status', [
        'status' => 'ditahan',
        'no_orders' => [$orderA->no_order, $orderB->no_order],
    ])->assertRedirect();

    expect($orderA->fresh()->status)->toBe('ditahan')
        ->and($orderB->fresh()->status)->toBe('ditahan');
});

test('bulk status melewati baris dengan transisi tidak sah dan melaporkannya', function () {
    $admin = User::factory()->admin()->create();
    [, $orderA] = placeTestOrder();
    [, $orderB] = placeTestOrder();

    $orderB->forceFill(['status' => 'selesai'])->save();

    $this->actingAs($admin)->post('/office/orders/bulk-status', [
        'status' => 'ditahan',
        'no_orders' => [$orderA->no_order, $orderB->no_order],
    ])->assertRedirect()->assertSessionHas('status', fn ($message) => str_contains($message, '1 order diperbarui')
        && str_contains($message, '1 dilewati'));

    expect($orderA->fresh()->status)->toBe('ditahan')
        ->and($orderB->fresh()->status)->toBe('selesai');
});

test('admin verifikasi dan menolak bukti bayar', function () {
    $admin = User::factory()->admin()->create();
    [$user, $order] = placeTestOrder();

    $this->actingAs($user)->post("/profile/orders/{$order->no_order}/payments", [
        'proof' => UploadedFile::fake()->image('bukti.jpg'),
    ]);

    $payment = Payment::where('order_id', $order->id)->firstOrFail();

    $this->flushSession();
    $this->actingAs($admin)->post("/office/orders/{$order->no_order}/payments/{$payment->id}/verify");
    expect($order->fresh()->status)->toBe('pembayaran_diterima');

    [$userB, $orderB] = placeTestOrder();
    $this->flushSession();
    $this->actingAs($userB)->post("/profile/orders/{$orderB->no_order}/payments", [
        'proof' => UploadedFile::fake()->image('bukti2.jpg'),
    ]);
    $paymentB = Payment::where('order_id', $orderB->id)->firstOrFail();

    $this->flushSession();
    $this->actingAs($admin)->post("/office/orders/{$orderB->no_order}/payments/{$paymentB->id}/reject", ['reason' => 'blur']);
    expect($orderB->fresh()->status)->toBe('menunggu_pembayaran')
        ->and($paymentB->fresh()->status)->toBe('rejected');
});

test('admin dapat melihat daftar pembayaran yang menunggu verifikasi', function () {
    $admin = User::factory()->admin()->create();
    [$user, $order] = placeTestOrder();

    $this->actingAs($user)->post("/profile/orders/{$order->no_order}/payments", [
        'proof' => UploadedFile::fake()->image('bukti.jpg'),
    ]);

    $this->flushSession();
    $this->actingAs($admin)->get('/office/payments')
        ->assertOk()
        ->assertSee($order->no_order);
});

test('admin mencatat pelunasan settlement', function () {
    $admin = User::factory()->admin()->create();
    [, $order] = placeTestOrder();

    $this->actingAs($admin)->post("/office/orders/{$order->no_order}/settlements", [
        'amount' => 100000,
    ])->assertRedirect();

    $settlement = Payment::where('order_id', $order->id)->where('type', 'settlement')->firstOrFail();
    expect($settlement->status)->toBe('verified')
        ->and((float) $settlement->amount)->toEqual(100000.0);
});
