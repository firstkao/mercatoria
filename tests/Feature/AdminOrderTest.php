<?php

use App\Models\Cart;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Services\Cart\CheckoutService;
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

    Refund::create([
        'order_id' => $order->id,
        'type' => Refund::TYPE_PARTIAL,
        'method' => 'manual',
        'amount' => 50000,
        'reason' => 'Refund uji',
        'status' => Refund::STATUS_COMPLETED,
        'requested_by' => $admin->id,
        'handled_by' => $admin->id,
        'completed_at' => now(),
    ]);

    $html = $this->actingAs($admin)->get('/office/orders/'.$order->no_order)->assertOk()->getContent();

    expect($html)->toContain('>Gambar</th>')
        ->toContain('SKU:')
        ->toContain('Total Pesanan')
        ->toContain('Dana Dikembalikan')
        ->toContain('Pengembalian Dana')
        ->toContain('−1')
        // Umpan pemilik 5 Des: "Pembayaran Bersih" dihapus — total pesanan sudah mewakili.
        ->not->toContain('Pembayaran Bersih');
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

test('status Selesai mencatat pelunasan otomatis (terverifikasi, tanpa bukti, nilai barang)', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $cart = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal255()->id, 'qty' => 1]);
    $order = app(CheckoutService::class)->placeOrder($user, [$cart->id], [
        'platform' => 'shopee', 'scheme' => 'dp', 'payment_method' => 'bca', 'discount_type' => 'none', 'customer_note' => null,
    ]);

    // DP terverifikasi dulu, lalu order dibawa sampai Selesai.
    Payment::factory()->create([
        'order_id' => $order->id,
        'type' => 'dp',
        'amount' => $order->tagihan_web,
        'status' => 'verified',
        'verified_by' => $admin->id,
    ]);

    advanceToSelesai($order);

    $settlement = Payment::where('order_id', $order->id)->where('type', 'settlement')->firstOrFail();
    expect($settlement->status)->toBe('verified')
        // Nominal = nilai barang (total − terverifikasi), bukan termasuk fee marketplace.
        ->and((float) $settlement->amount)->toEqual((float) ($order->total - $order->tagihan_web));
});

test('order FP lunas penuh: status Selesai tidak membuat pembayaran settlement', function () {
    $admin = User::factory()->admin()->create();
    [$user, $order] = placeTestOrder();

    Payment::where('order_id', $order->id)->update(['status' => 'verified', 'verified_by' => $admin->id, 'verified_at' => now()]);

    advanceToSelesai($order);

    expect(Payment::where('order_id', $order->id)->where('type', 'settlement')->count())->toBe(0);
});

test('admin dapat mengganti customer pesanan (perbaikan data injeksi/arsip)', function () {
    $admin = User::factory()->admin()->create();
    [$userLama, $order] = placeTestOrder();
    $userBaru = User::factory()->create();

    $this->actingAs($admin)
        ->patch('/office/orders/'.$order->no_order.'/customer', ['user_id' => $userBaru->id])
        ->assertRedirect()
        ->assertSessionHas('status');

    expect($order->fresh()->user_id)->toBe($userBaru->id);

    // Tercatat di log admin dengan konteks sebelum-sesudah.
    $this->assertDatabaseHas('admin_logs', ['action' => 'update', 'model' => 'Order', 'model_id' => $order->id]);
});

test('ganti customer ke orang yang sama tidak melakukan apa-apa', function () {
    $admin = User::factory()->admin()->create();
    [$user, $order] = placeTestOrder();

    $this->actingAs($admin)
        ->patch('/office/orders/'.$order->no_order.'/customer', ['user_id' => $user->id])
        ->assertRedirect()
        ->assertSessionHas('status');

    expect($order->fresh()->user_id)->toBe($user->id);
});

test('ganti customer menolak user_id yang tidak ada', function () {
    $admin = User::factory()->admin()->create();
    [, $order] = placeTestOrder();

    $this->actingAs($admin)
        ->patch('/office/orders/'.$order->no_order.'/customer', ['user_id' => 999999])
        ->assertSessionHasErrors('user_id');
});
