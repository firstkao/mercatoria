<?php

use App\Models\AdminLog;
use App\Models\Cart;
use App\Models\Coin;
use App\Models\CoinTransaction;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\SplitBoxBatchSlot;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\UserVoucher;
use App\Services\Cart\CheckoutService;
use App\Services\Payment\RefundService;
use App\Services\SplitBox\SplitBoxService;
use App\Services\User\UserNotificationService;

function refundReady(array $orderPair): array
{
    [$user, $order] = $orderPair;
    $order->update(['status' => 'ditahan']);

    return [$user, $order];
}

test('requestFull membuat refund requested dan notif', function () {
    $admin = User::factory()->admin()->create();
    [$user, $order] = refundReady(placeTestOrder());

    $refund = app(RefundService::class)->requestFull($order, 'Semua barang kosong', $admin);

    expect($refund->status)->toBe('requested')
        ->and($refund->type)->toBe('full')
        ->and((float) $refund->amount)->toBe((float) $order->tagihan_web)
        ->and($refund->reason)->toBe('Semua barang kosong')
        ->and($refund->requested_by)->toBe($admin->id);

    $notif = UserNotification::where('user_id', $user->id)->where('type', 'refund_requested')->firstOrFail();
    expect($notif->title)->toContain('Refund pesanan #'.$order->no_order)
        ->toContain('sedang diproses');
});

test('requestPartial menyimpan amount benar dan notif', function () {
    $admin = User::factory()->admin()->create();
    [$user, $order] = refundReady(placeTestOrder());

    $refund = app(RefundService::class)->requestPartial($order, 100000, '1 dari 2 barang kosong', $admin);

    expect($refund->status)->toBe('requested')
        ->and($refund->type)->toBe('partial')
        ->and((float) $refund->amount)->toBe(100000.0)
        ->and(UserNotification::where('user_id', $user->id)->where('type', 'refund_requested')->exists())->toBeTrue();
});

test('complete mengembalikan koin dan mengubah order jadi dana_dikembalikan', function () {
    $admin = User::factory()->admin()->create();
    [$user, $order] = refundReady(placeOrderUsingCoin(12750));

    $refund = app(RefundService::class)->requestFull($order, 'Kosong', $admin);
    app(RefundService::class)->complete($refund, $admin);

    $order->refresh();
    $refund->refresh();

    expect($refund->status)->toBe('completed')
        ->and($refund->completed_at)->not->toBeNull()
        ->and($refund->handled_by)->toBe($admin->id)
        ->and($order->status)->toBe('dana_dikembalikan');

    // Koin kembali penuh ke wallet
    expect((int) Coin::where('user_id', $user->id)->value('balance'))->toBe(12750)
        ->and(CoinTransaction::where('order_id', $order->id)->where('type', 'refund_returned')->exists())->toBeTrue();

    $notif = UserNotification::where('user_id', $user->id)->where('type', 'refund_completed')->firstOrFail();
    expect($notif->title)->toContain('selesai')
        ->toContain('Koin');
});

test('complete mengembalikan voucher ke active', function () {
    $admin = User::factory()->admin()->create();
    [$user, $order, $userVoucher] = placeOrderUsingVoucher();
    $order->update(['status' => 'ditahan']);

    $refund = app(RefundService::class)->requestFull($order, 'Kosong', $admin);
    app(RefundService::class)->complete($refund, $admin);

    $userVoucher->refresh();

    expect($userVoucher->status)->toBe(UserVoucher::STATUS_ACTIVE)
        ->and($userVoucher->used_at)->toBeNull()
        ->and($userVoucher->status)->not->toBe(UserVoucher::STATUS_HANGUS);

    $notif = UserNotification::where('user_id', $user->id)->where('type', 'refund_completed')->firstOrFail();
    expect($notif->title)->toContain('Voucher');
});

test('reject menyimpan alasan, notif, dan order tidak berubah', function () {
    $admin = User::factory()->admin()->create();
    [$user, $order] = refundReady(placeTestOrder());

    $refund = app(RefundService::class)->requestFull($order, 'Kosong', $admin);
    app(RefundService::class)->reject($refund, 'Barang sudah dikirim', $admin);

    $refund->refresh();
    $order->refresh();

    expect($refund->status)->toBe('rejected')
        ->and($refund->rejection_reason)->toBe('Barang sudah dikirim')
        ->and($refund->handled_by)->toBe($admin->id)
        ->and($order->status)->toBe('ditahan');

    $notif = UserNotification::where('user_id', $user->id)->where('type', 'refund_rejected')->firstOrFail();
    expect($notif->title)->toContain('ditolak')
        ->toContain('Barang sudah dikirim');
});

test('tutup kloter split box membuat permintaan refund (transfer manual) lalu koin kembali saat selesai', function () {
    $admin = User::factory()->admin()->create();
    $f = splitBoxFixture();
    Coin::factory()->create(['user_id' => $f['user']->id, 'balance' => 100]);
    [$user, $order] = placeSplitBoxOrder($f['user'], $f['product'], [$f['hot'], $f['normalA']], 1, [
        'discount_type' => 'coin',
        'coin_amount' => 100,
    ]);
    $order->update(['status' => 'ditahan']);

    // Kunci item ke batch slot (kondisi nyata: terjadi saat upload bukti)
    foreach ($order->items as $item) {
        $slot = collect([$f['hot'], $f['normalA'], $f['normalB']])->firstWhere('variant_id', $item->variant_id);
        $batchSlot = SplitBoxBatchSlot::where('batch_id', $f['batch']->id)->where('slot_id', $slot->id)->firstOrFail();
        $item->update(['split_box_batch_slot_id' => $batchSlot->id]);
    }

    app(SplitBoxService::class)->closeBatchAndRefund($f['batch'], $admin);

    $refund = Refund::where('order_id', $order->id)->sole();

    expect($refund->type)->toBe('full')
        ->and($refund->status)->toBe('requested')
        ->and($refund->reason)->toBe('Slot split box tidak terpenuhi')
        ->and($order->fresh()->status)->toBe('ditahan')
        ->and(UserNotification::where('user_id', $user->id)->where('type', 'refund_requested')->exists())->toBeTrue();

    app(RefundService::class)->complete($refund, $admin);

    expect((int) Coin::where('user_id', $user->id)->value('balance'))->toBe(100)
        ->and($order->fresh()->status)->toBe('dana_dikembalikan');
});

test('pengembalian koin voucher tidak memicu jalur forfeit', function () {
    $admin = User::factory()->admin()->create();
    [$user, $order] = refundReady(placeOrderUsingCoin(12750));

    $refund = app(RefundService::class)->requestFull($order, 'Kosong', $admin);
    app(RefundService::class)->complete($refund, $admin);

    // Forfeit = TYPE_FORFEIT_AT_CHECKOUT / TYPE_HANGUS_PAYMENT_FAILED — tidak boleh ada
    expect(CoinTransaction::where('order_id', $order->id)->where('type', 'forfeit_at_checkout')->exists())->toBeFalse()
        ->and(CoinTransaction::where('order_id', $order->id)->where('type', 'hangus_payment_failed')->exists())->toBeFalse()
        ->and(CoinTransaction::where('order_id', $order->id)->where('type', 'refund_returned')->exists())->toBeTrue();
});

test('rollback saat gagal di tengah: koin dan status tidak berubah', function () {
    $admin = User::factory()->admin()->create();
    [$user, $order] = refundReady(placeOrderUsingCoin(12750));
    $refund = app(RefundService::class)->requestFull($order, 'Kosong', $admin);

    // Notif akhir melempar exception → SELURUH transaksi wajib batal
    $this->mock(UserNotificationService::class, function ($mock) {
        $mock->shouldReceive('notify')->andReturnUsing(function ($u, $type) {
            if ($type === 'refund_completed') {
                throw new RuntimeException('gagal di tengah');
            }

            return new UserNotification;
        });
    });

    try {
        app(RefundService::class)->complete($refund, $admin);
    } catch (Throwable) {
    }

    // Semua tulisan DB harus berguling: saldo koin, transaksi, status refund & order
    expect((int) Coin::where('user_id', $user->id)->value('balance'))->toBe(0)
        ->and(CoinTransaction::where('order_id', $order->id)->where('type', 'refund_returned')->exists())->toBeFalse()
        ->and($refund->fresh()->status)->toBe('requested')
        ->and($refund->fresh()->completed_at)->toBeNull()
        ->and($order->fresh()->status)->toBe('ditahan');
});

test('endpoint refund admin mencatat admin_logs dan non-admin ditolak 403', function () {
    $admin = User::factory()->admin()->create();
    [$user, $order] = refundReady(placeTestOrder());
    Payment::factory()->create(['order_id' => $order->id, 'amount' => 100000, 'status' => Payment::STATUS_VERIFIED]);

    // Refund langsung (satu langkah): nominal + metode → status completed.
    $this->actingAs($admin)->post("/office/orders/{$order->no_order}/refund", [
        'amount' => 100000,
        'method' => 'manual',
        'reason' => 'Barang kosong semua',
    ])->assertRedirect();

    $refund = Refund::where('order_id', $order->id)->sole();
    expect($refund->status)->toBe('completed')
        ->and($refund->method)->toBe('manual')
        ->and($order->fresh()->status)->toBe('dana_dikembalikan');

    $logs = AdminLog::where('model', 'Refund');
    expect($logs->count())->toBe(1)
        ->and($logs->pluck('action')->all())->toContain('refund_direct');

    $sample = $logs->first();
    expect($sample->new_value)->toHaveKeys(['order_id', 'refund_id', 'amount']);

    // Non-admin 403.
    $customer = User::factory()->create();
    $this->flushSession();
    $this->actingAs($customer)->post("/office/orders/{$order->no_order}/refund", ['amount' => 1, 'method' => 'manual'])->assertForbidden();
});

test('partial refund TIDAK mengembalikan koin (PRD 9.3), full refund mengembalikan', function () {
    $admin = User::factory()->admin()->create();

    [, $partialOrder] = refundReady(placeTestOrder());
    $partialOrder->update(['coin_spent' => 500]);
    $partial = app(RefundService::class)->requestPartial($partialOrder, 1000, 'sebagian kosong', $admin);
    app(RefundService::class)->complete($partial, $admin);

    expect(CoinTransaction::where('order_id', $partialOrder->id)->where('type', CoinTransaction::TYPE_REFUND_RETURNED)->exists())->toBeFalse();

    [, $fullOrder] = refundReady(placeTestOrder());
    $fullOrder->update(['coin_spent' => 500]);
    $full = app(RefundService::class)->requestFull($fullOrder, 'semua kosong', $admin);
    app(RefundService::class)->complete($full, $admin);

    expect(CoinTransaction::where('order_id', $fullOrder->id)->where('type', CoinTransaction::TYPE_REFUND_RETURNED)->exists())->toBeTrue();
});

test('refund per item FP: uang = harga bersih tanpa share diskon, total order beku, partial tidak pindah status', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $cart = Cart::factory()->create([
        'user_id' => $user->id,
        'product_id' => productFinal255()->id,
        'qty' => 2,
    ]);

    $order = app(CheckoutService::class)->placeOrder($user, [$cart->id], [
        'platform' => 'toco',
        'scheme' => 'fp',
        'payment_method' => 'bca',
        'discount_type' => 'none',
        'customer_note' => null,
    ]);

    $item = $order->items()->firstOrFail();
    $unit = (float) $item->snapshot->final_price;
    $oldSubtotal = (float) $order->subtotal;
    $oldTotal = (float) $order->total;
    $orderFresh = $order->fresh();
    $statusBefore = $orderFresh->status;

    $refund = app(RefundService::class)->refundItems($order, [$item->id => 1], 'Rusak 1 unit', $admin);

    $item->refresh();
    $order->refresh();

    expect($item->refunded_qty)->toBe(1)
        ->and($item->qty)->toBe(2)
        ->and($order->items()->count())->toBe(1)
        ->and((float) $refund->amount)->toBe($unit)
        ->and($refund->type)->toBe(Refund::TYPE_PARTIAL)
        ->and($refund->items()->count())->toBe(1)
        ->and((float) $order->subtotal)->toBe($oldSubtotal)
        ->and((float) $order->total)->toBe($oldTotal)
        ->and((float) $order->tagihan_web)->toBe((float) $orderFresh->tagihan_web)
        ->and($order->fresh()->status)->toBe($statusBefore);

    // Refund sisa 1 unit → full refund, baris tetap ada, koin 1% kembali sebagai koin.
    $refund2 = app(RefundService::class)->refundItems($order->fresh(), [$item->id => 1], 'Sisa direfund', $admin);

    expect($item->fresh()->refunded_qty)->toBe(2)
        ->and($order->fresh()->items()->count())->toBe(1)
        ->and($refund2->type)->toBe(Refund::TYPE_FULL)
        ->and((float) $order->fresh()->total)->toBe($oldTotal);
});

test('refund per item menolak qty melebihi sisa', function () {
    $admin = User::factory()->admin()->create();
    [$user, $order] = placeTestOrder();
    $item = $order->items()->firstOrFail();

    expect(fn () => app(RefundService::class)->refundItems($order, [$item->id => 99], 'Kebanyakan', $admin))
        ->toThrow(\Illuminate\Validation\ValidationException::class);

    expect($item->fresh()->refunded_qty)->toBe(0)
        ->and($order->refunds()->count())->toBe(0);
});
