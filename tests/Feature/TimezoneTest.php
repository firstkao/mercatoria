<?php

use App\Models\Payment;
use App\Models\User;
use App\Services\Order\OrderStatusService;

test('timezone aplikasi adalah asia jakarta', function () {
    expect(config('app.timezone'))->toBe('Asia/Jakarta')
        ->and(now()->timezone->getName())->toBe('Asia/Jakarta');
});

test('timestamp order ditampilkan dalam wib', function () {
    $user = User::factory()->create();
    [$user, $order] = placeTestOrder($user);

    // Carbon dari cast Eloquent memakai timezone aplikasi = WIB
    expect($order->fresh()->created_at->timezone->getName())->toBe('Asia/Jakarta');

    // Batas waktu upload dirender saat status Menunggu Pembayaran
    $html = $this->actingAs($user)->get('/profile/orders/'.$order->no_order)->getContent();
    expect($html)->toContain($order->fresh()->payment_deadline_at->translatedFormat('d M Y, H:i'));

    // Waktu log status dirender di timeline (format konsisten d M Y, H:i)
    app(OrderStatusService::class)->changeStatus($order, 'ditahan', 'user');
    $log = $order->statusLogs()->latest('id')->firstOrFail();
    $html = $this->actingAs($user)->get('/profile/orders/'.$order->no_order)->getContent();

    expect($html)->toContain($log->created_at->translatedFormat('d M Y, H:i'));
});

test('invoice menampilkan tanggal dalam wib', function () {
    $user = User::factory()->create();
    [$user, $order] = placeTestOrder($user);

    // Desain receipt baru: Tanggal Order "02 December 2026" (tanggal saja,
    // dilokalkan Indonesia), Tanggal Bayar memakai waktu verifikasi — WIB eksplisit.
    $payment = Payment::factory()->create([
        'order_id' => $order->id,
        'status' => 'verified',
        'verified_at' => now(),
    ]);

    $html = view('frontend.order.invoice', ['order' => $order->load('items.snapshot')])->render();

    expect($html)->toContain($order->created_at->translatedFormat('d F Y'))
        ->and($html)->toContain($payment->verified_at->translatedFormat('d M Y, H:i').' WIB');
});

test('log status order memakai waktu wib', function () {
    $user = User::factory()->create();
    [$user, $order] = placeTestOrder($user);
    app(OrderStatusService::class)->changeStatus($order, 'ditahan', 'user');

    $log = $order->statusLogs()->latest('id')->firstOrFail();

    expect($log->created_at->timezone->getName())->toBe('Asia/Jakarta');
});
