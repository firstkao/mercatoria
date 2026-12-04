<?php

use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\User;
use App\Services\Admin\AdminNotificationService;
use App\Services\Order\OrderStatusService;
use App\Services\Order\PaymentProofService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Notification;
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

    $this->actingAs($user)->post("/profile/orders/{$order->no_order}/payments", [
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
    Notification::fake();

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

    // Event upload DAN Payment tidak boleh tersisa (rollback), tanpa notifikasi terkirim.
    expect($order->statusLogs()->where('kind', 'event')->where('code', 'payment_proof_uploaded')->count())->toBe(0)
        ->and(Payment::where('order_id', $order->id)->count())->toBe(0);
    Notification::assertNothingSent();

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

test('notifikasi gagal tidak menggagalkan upload', function () {
    [$user, $order] = placeTestOrder();
    Storage::fake('local');

    $mock = Mockery::mock(AdminNotificationService::class);
    $mock->shouldReceive('notify')->andThrow(new RuntimeException('bell down'));
    $this->instance(AdminNotificationService::class, $mock);

    $payment = app(PaymentProofService::class)->upload(
        $order,
        UploadedFile::fake()->image('bukti.jpg'),
        $user,
        app(OrderStatusService::class)
    );

    expect($payment->exists)->toBeTrue()
        ->and($order->fresh()->status)->toBe('ditahan')
        ->and(Payment::where('order_id', $order->id)->where('status', 'pending')->count())->toBe(1);
});

test('timeline render campuran: baris lama + event baru + status baru', function () {
    [$user, $order] = placeTestOrder();  // event Order Dibuat + status Menunggu Pembayaran

    // Baris lama (label null) → dirender sebagai badge (backward-compat).
    OrderStatusLog::create([
        'order_id' => $order->id,
        'status' => 'menunggu_pembayaran',
        'changed_by' => 'user',
        'note' => 'legacy note',
    ]);

    $service = app(OrderStatusService::class);
    $service->recordEvent($order, OrderStatusLog::CODE_PAYMENT_PROOF_UPLOADED, $user);
    $service->recordStatus($order, 'ditahan', null, null, 'system');
    // Pakai note ASLI forfeit (panjang) — harus disembunyikan di baris event.
    $service->recordEvent($order, OrderStatusLog::CODE_DISCOUNT_FORFEITED, null, 'Koin/voucher hangus permanen (PRD 9.3 — tanpa undo)', 'system', true);

    $response = $this->actingAs($user)->get("/profile/orders/{$order->no_order}")->assertOk();

    $response->assertSee('Order Dibuat')
        ->assertSee('Menunggu Pembayaran')
        ->assertSee('Menunggu Verifikasi Admin')
        ->assertSee('Koin/Voucher Hangus')
        ->assertSee('oleh sistem')
        ->assertSee('oleh user')
        ->assertDontSee('Koin/voucher hangus permanen (PRD 9.3 — tanpa undo)');

    // Bukti runtime: cetak blok timeline yang dirender.
    preg_match('/<ol class="od-tl">.*?<\/ol>/s', (string) $response->getContent(), $m);
    fwrite(STDOUT, "\n===TIMELINE-HTML===\n".str_replace('><', ">\n<", $m[0] ?? 'NOT FOUND')."\n===END===\n");
});

test('timeline render admin: campuran lama + event + status baru', function () {
    [$user, $order] = placeTestOrder();

    OrderStatusLog::create([
        'order_id' => $order->id,
        'status' => 'menunggu_pembayaran',
        'changed_by' => 'user',
        'note' => 'legacy note',
    ]);

    $service = app(OrderStatusService::class);
    $service->recordEvent($order, OrderStatusLog::CODE_PAYMENT_PROOF_UPLOADED, $user);
    $service->recordStatus($order, 'ditahan', null, null, 'system');
    $service->recordEvent($order, OrderStatusLog::CODE_DISCOUNT_FORFEITED, null, 'Koin/voucher hangus permanen (PRD 9.3 — tanpa undo)', 'system', true);

    $admin = User::factory()->admin()->create();
    $response = $this->actingAs($admin)->get("/office/orders/{$order->no_order}")->assertOk();

    $response->assertSee('Order Dibuat')
        ->assertSee('Menunggu Pembayaran')
        ->assertSee('Menunggu Verifikasi Admin')
        ->assertSee('Koin/Voucher Hangus')
        ->assertSee('oleh sistem')
        ->assertSee('oleh user')
        ->assertDontSee('Koin/voucher hangus permanen (PRD 9.3 — tanpa undo)');

    preg_match('/<ol class="mt-3 space-y-2 border-l border-rule pl-4">.*?<\/ol>/s', (string) $response->getContent(), $m);
    fwrite(STDOUT, "\n===ADMIN-TIMELINE-HTML===\n".str_replace('><', ">\n<", $m[0] ?? 'NOT FOUND')."\n===END===\n");
});

test('component timeline row variant admin: :is-last -> bg-ink + text-[15px]', function () {
    $order = Order::factory()->create(['status' => 'menunggu_pembayaran']);
    $log = OrderStatusLog::create([
        'order_id' => $order->id, 'kind' => 'status', 'status' => 'ditahan',
        'label' => 'Menunggu Verifikasi Admin', 'changed_by' => 'system', 'actor_type' => 'system',
    ]);

    $html = Blade::render('<x-order-timeline-row :log="$log" variant="admin" :is-last="true" />', ['log' => $log]);

    expect($html)->toContain('bg-ink')
        ->and($html)->toContain('text-[15px]')
        ->and($html)->toContain('Menunggu Verifikasi Admin')
        ->and($html)->not->toContain('od-dot');
});

test('component timeline row memetakan :is-last ke class dot', function () {
    $order = Order::factory()->create(['status' => 'menunggu_pembayaran']);
    $log = OrderStatusLog::create([
        'order_id' => $order->id, 'kind' => 'status', 'status' => 'ditahan',
        'label' => 'Menunggu Verifikasi Admin', 'changed_by' => 'system', 'actor_type' => 'system',
    ]);

    $html = Blade::render('<x-order-timeline-row :log="$log" variant="frontend" :is-last="true" />', ['log' => $log]);

    expect($html)->toContain('od-dot is-on')
        ->and($html)->toContain('Menunggu Verifikasi Admin')
        ->and($html)->toContain('od-tl-status')
        ->and($html)->toContain('od-tl-meta');
});

test('status unknown dirender "Tidak Diketahui"', function () {
    [$user, $order] = placeTestOrder();

    OrderStatusLog::create([
        'order_id' => $order->id,
        'kind' => 'status',
        'status' => 'unknown',
        'changed_by' => 'system',
        'actor_type' => 'system',
    ]);

    $this->actingAs($user)->get("/profile/orders/{$order->no_order}")
        ->assertOk()
        ->assertSee('Tidak Diketahui');
});

test('forfeit koin menulis event discount_forfeited di timeline', function () {
    $order = Order::factory()->create(['status' => 'menunggu_pembayaran', 'coin_spent' => 500]);

    app(OrderStatusService::class)->changeStatus($order, 'pembayaran_gagal', 'system', 'test');

    $event = $order->statusLogs()->where('kind', 'event')->where('code', 'discount_forfeited')->first();

    expect($event)->not->toBeNull()
        ->and($event->label)->toBe('Koin/Voucher Hangus')
        ->and($event->actor_type)->toBe('system')
        ->and($event->status)->toBeNull();
});

test('forfeit event tidak duplikat saat hangus lalu hangus permanen', function () {
    $order = Order::factory()->create(['status' => 'menunggu_pelunasan_pengambilan', 'coin_spent' => 500]);
    $service = app(OrderStatusService::class);

    $service->changeStatus($order, 'hangus', 'system', 'test');
    $service->changeStatus($order, 'hangus_permanen', 'system', 'test');

    expect(
        $order->statusLogs()->where('kind', 'event')->where('code', 'discount_forfeited')->count()
    )->toBe(1);
});

test('re-upload nyata lewat service setelah ditolak mencatat event kedua', function () {
    [$user, $order] = placeTestOrder();
    Storage::fake('local');

    // Upload 1.
    $this->actingAs($user)->post("/profile/orders/{$order->no_order}/payments", [
        'proof' => UploadedFile::fake()->image('bukti1.jpg'),
    ])->assertRedirect();

    // Admin tolak.
    $payment = Payment::where('order_id', $order->id)->firstOrFail();
    $this->flushSession();
    $this->actingAs(User::factory()->admin()->create())
        ->post("/office/orders/{$order->no_order}/payments/{$payment->id}/reject", [
            'reason' => 'Bukti tidak jelas',
        ])->assertRedirect();

    // Re-upload (harus boleh + event kedua tercatat).
    $this->flushSession();
    $this->actingAs($user)->post("/profile/orders/{$order->no_order}/payments", [
        'proof' => UploadedFile::fake()->image('bukti2.jpg'),
    ])->assertRedirect();

    expect(
        $order->statusLogs()->where('kind', 'event')->where('code', 'payment_proof_uploaded')->count()
    )->toBe(2);
});

test('component admin non-last: bg-rule bukan bg-ink', function () {
    $order = Order::factory()->create(['status' => 'menunggu_pembayaran']);
    $log = OrderStatusLog::create([
        'order_id' => $order->id, 'kind' => 'status', 'status' => 'ditahan',
        'label' => 'Menunggu Verifikasi Admin', 'changed_by' => 'system', 'actor_type' => 'system',
    ]);

    $html = Blade::render('<x-order-timeline-row :log="$log" variant="admin" :is-last="false" />', ['log' => $log]);

    expect($html)->toContain('bg-rule')->and($html)->not->toContain('bg-ink');
});

test('component frontend non-last: dot tanpa is-on', function () {
    $order = Order::factory()->create(['status' => 'menunggu_pembayaran']);
    $log = OrderStatusLog::create([
        'order_id' => $order->id, 'kind' => 'status', 'status' => 'ditahan',
        'label' => 'Menunggu Verifikasi Admin', 'changed_by' => 'system', 'actor_type' => 'system',
    ]);

    $html = Blade::render('<x-order-timeline-row :log="$log" variant="frontend" :is-last="false" />', ['log' => $log]);

    expect($html)->toContain('od-dot')->and($html)->not->toContain('is-on');
});

test('component admin non-last: text-gray-700 bukan font-semibold', function () {
    $order = Order::factory()->create(['status' => 'menunggu_pembayaran']);
    $log = OrderStatusLog::create([
        'order_id' => $order->id, 'kind' => 'status', 'status' => 'ditahan',
        'label' => 'Menunggu Verifikasi Admin', 'changed_by' => 'system', 'actor_type' => 'system',
    ]);

    $html = Blade::render('<x-order-timeline-row :log="$log" variant="admin" :is-last="false" />', ['log' => $log]);

    expect($html)->toContain('text-gray-700')->and($html)->not->toContain('font-semibold');
});

test('component event row: note tidak tampil', function () {
    $order = Order::factory()->create(['status' => 'menunggu_pembayaran']);
    $log = OrderStatusLog::create([
        'order_id' => $order->id, 'kind' => 'event', 'code' => 'discount_forfeited',
        'label' => 'Koin/Voucher Hangus', 'note' => 'Koin/voucher hangus permanen (PRD 9.3 — tanpa undo)',
        'changed_by' => 'system', 'actor_type' => 'system',
    ]);

    $html = Blade::render('<x-order-timeline-row :log="$log" variant="frontend" :is-last="true" />', ['log' => $log]);

    expect($html)->toContain('Koin/Voucher Hangus')->and($html)->not->toContain('Koin/voucher hangus permanen');
});
