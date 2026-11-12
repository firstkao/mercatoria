<?php

use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\User;
use App\Services\Order\OrderStatusService;
use App\Services\Order\PaymentProofService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('recordOrderCreated menulis event Order Dibuat + status Menunggu Pembayaran', function () {
    $order = Order::factory()->create(['status' => 'menunggu_pembayaran']);

    app(OrderStatusService::class)->recordOrderCreated($order);

    $logs = $order->statusLogs()->orderBy('id')->get();

    expect($logs)->toHaveCount(2);

    $event = $logs[0];
    expect($event->kind)->toBe('event')
        ->and($event->code)->toBe('order_created')
        ->and($event->label)->toBe('Order Dibuat')
        ->and($event->actor_type)->toBe('system')
        ->and($event->actor_id)->toBeNull()
        ->and($event->status)->toBeNull();

    $status = $logs[1];
    expect($status->kind)->toBe('status')
        ->and($status->status)->toBe('menunggu_pembayaran')
        ->and($status->label)->toBe('Menunggu Pembayaran')
        ->and($status->actor_type)->toBe('system');
});

test('re-upload bukti bayar setelah ditolak mencatat event kedua', function () {
    $order = Order::factory()->create(['status' => 'menunggu_pembayaran']);
    $service = app(OrderStatusService::class);

    // Upload 1: event + status ditahan.
    $service->recordEvent($order, OrderStatusLog::CODE_PAYMENT_PROOF_UPLOADED, null, null, 'user');
    $service->recordStatus($order, 'ditahan', null, null, 'user');

    // Admin tolak → status row menunggu_pembayaran setelah event pertama.
    $order->update(['status' => 'menunggu_pembayaran']);
    $service->recordStatus($order, 'menunggu_pembayaran', null, 'Bukti bayar ditolak', 'admin');

    // Re-upload → event kedua HARUS tercatat (tidak di-skip).
    $service->recordEvent($order, OrderStatusLog::CODE_PAYMENT_PROOF_UPLOADED, null, null, 'user');

    expect(
        $order->statusLogs()->where('kind', 'event')->where('code', 'payment_proof_uploaded')->count()
    )->toBe(2);
});

test('upload bukti bayar menghasilkan event user lalu status system', function () {
    [$user, $order] = placeTestOrder();

    Storage::fake('local');

    $this->actingAs($user)->post("/orders/{$order->no_order}/payments", [
        'proof' => UploadedFile::fake()->image('bukti.jpg'),
    ])->assertRedirect();

    $event = $order->statusLogs()->where('kind', 'event')->where('code', 'payment_proof_uploaded')->latest('id')->first();
    $status = $order->statusLogs()->where('kind', 'status')->where('status', 'ditahan')->latest('id')->first();

    expect($event)->not->toBeNull()
        ->and($event->actor_type)->toBe('user')
        ->and($status)->not->toBeNull()
        ->and($status->actor_type)->toBe('system')
        ->and($status->label)->toBe('Menunggu Verifikasi Admin')
        ->and($event->id)->toBeLessThan($status->id);
});

test('event upload di-rollback kalau changeStatus gagal', function () {
    [$user, $order] = placeTestOrder();
    Storage::fake('local');

    $real = app(OrderStatusService::class);
    $mock = Mockery::mock(OrderStatusService::class);
    $mock->shouldReceive('recordEvent')->andReturnUsing(fn (...$args) => $real->recordEvent(...$args));
    $mock->shouldReceive('changeStatus')->andThrow(new RuntimeException('boom'));

    expect(fn () => app(PaymentProofService::class)->upload(
        $order,
        UploadedFile::fake()->image('bukti.jpg'),
        $user,
        $mock
    ))->toThrow(RuntimeException::class);

    // Event upload DAN Payment tidak boleh tersisa (rollback).
    expect($order->statusLogs()->where('kind', 'event')->where('code', 'payment_proof_uploaded')->count())->toBe(0)
        ->and(Payment::where('order_id', $order->id)->count())->toBe(0);

    // User tetap bisa upload ulang (tidak terkunci PENDING yatim).
    $order->refresh();
    app(PaymentProofService::class)->upload(
        $order,
        UploadedFile::fake()->image('bukti2.jpg'),
        $user,
        $real
    );

    expect(Payment::where('order_id', $order->id)->where('status', 'pending')->count())->toBe(1);
});

test('re-upload nyata lewat service setelah ditolak mencatat event kedua', function () {
    [$user, $order] = placeTestOrder();
    Storage::fake('local');

    // Upload 1.
    $this->actingAs($user)->post("/orders/{$order->no_order}/payments", [
        'proof' => UploadedFile::fake()->image('bukti1.jpg'),
    ])->assertRedirect();

    // Admin tolak.
    $payment = Payment::where('order_id', $order->id)->firstOrFail();
    $this->actingAs(User::factory()->admin()->create())
        ->post("/office/orders/{$order->no_order}/payments/{$payment->id}/reject", [
            'reason' => 'Bukti tidak jelas',
        ])->assertRedirect();

    // Re-upload (harus boleh + event kedua tercatat).
    $this->actingAs($user)->post("/orders/{$order->no_order}/payments", [
        'proof' => UploadedFile::fake()->image('bukti2.jpg'),
    ])->assertRedirect();

    expect(
        $order->statusLogs()->where('kind', 'event')->where('code', 'payment_proof_uploaded')->count()
    )->toBe(2);
});
