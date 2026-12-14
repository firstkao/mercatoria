<?php

use App\Models\Cart;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\Cart\CheckoutService;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\Middleware\AuthenticateSession;

/**
 * Bug dari log pemakaian nyata (local.ERROR 3-4 Des 2026): aksi admin pada order yang
 * statusnya tidak mengizinkan transisi melempar InvalidOrderTransitionException tanpa
 * ditangkap → halaman error 500. Kini uang tetap tercatat dan admin dapat pesan jelas.
 */
// Ganti actingAs admin <-> user membuat AuthenticateSession (auth.session) logout —
// tidak relevan untuk test ini.
beforeEach(fn () => $this->withoutMiddleware(AuthenticateSession::class));
test('verifikasi bukti di order menunggu_pembayaran: dana tercatat, tanpa 500, admin diarahkan', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $cart = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal255()->id, 'qty' => 1]);
    $order = app(CheckoutService::class)->placeOrder($user, [$cart->id], [
        'platform' => 'toco', 'scheme' => 'fp', 'payment_method' => 'bca', 'discount_type' => 'none', 'customer_note' => null,
    ]);

    // Pembayaran dibuat lewat jalur manual (Tambah Pembayaran) — status order tetap
    // menunggu_pembayaran karena bukti tidak lewat jalur upload pembeli.
    $payment = Payment::create([
        'order_id' => $order->id, 'type' => Payment::TYPE_FULL, 'method' => 'bca',
        'amount' => (float) $order->tagihan_web, 'file_path' => 'test/'.$order->no_order.'.jpg',
        'status' => Payment::STATUS_PENDING, 'uploaded_at' => now(),
    ]);

    $response = $this->actingAs($admin)
        ->post(route('office.payments.verify', [$order->no_order, $payment->id]));

    $response->assertRedirect(route('office.orders.show', $order->no_order))
        ->assertSessionHas('status', function (string $message): bool {
            return str_contains($message, 'Pembayaran terverifikasi')
                && str_contains($message, 'tidak bisa langsung menjadi Pembayaran Diterima');
        });

    // Dana masuk tetap tercatat (fakta uang), status order tidak berubah paksa.
    expect($payment->fresh()->status)->toBe(Payment::STATUS_VERIFIED)
        ->and($order->fresh()->status)->toBe('menunggu_pembayaran');
});

test('verifikasi bukti di order jalur normal tetap memindahkan status', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $cart = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal255()->id, 'qty' => 1]);
    $order = app(CheckoutService::class)->placeOrder($user, [$cart->id], [
        'platform' => 'toco', 'scheme' => 'fp', 'payment_method' => 'bca', 'discount_type' => 'none', 'customer_note' => null,
    ]);

    // Jalur normal: upload bukti (order → ditahan), lalu admin verifikasi.
    $this->actingAs($user)->post("/profile/orders/{$order->no_order}/payments", [
        'proof' => UploadedFile::fake()->image('bukti.jpg'),
    ]);

    $payment = $order->payments()->where('status', Payment::STATUS_PENDING)->firstOrFail();

    $this->actingAs($admin)
        ->post(route('office.payments.verify', [$order->no_order, $payment->id]))
        ->assertRedirect(route('office.orders.show', $order->no_order));

    expect($payment->fresh()->status)->toBe(Payment::STATUS_VERIFIED)
        ->and($order->fresh()->status)->toBe('pembayaran_diterima');
});

test('verifikasi sukses memunculkan flash (keputusan desain: jalur normal tidak boleh senyap)', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $cart = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal255()->id, 'qty' => 1]);
    $order = app(CheckoutService::class)->placeOrder($user, [$cart->id], [
        'platform' => 'toco', 'scheme' => 'fp', 'payment_method' => 'bca', 'discount_type' => 'none', 'customer_note' => null,
    ]);

    // Jalur normal: upload bukti (order -> ditahan), lalu admin verifikasi.
    $this->actingAs($user)->post("/profile/orders/{$order->no_order}/payments", [
        'proof' => UploadedFile::fake()->image('bukti.jpg'),
    ]);
    $payment = $order->payments()->where('status', Payment::STATUS_PENDING)->firstOrFail();

    $this->actingAs($admin)->post(route('office.payments.verify', [$order->no_order, $payment->id]))
        ->assertRedirect()
        ->assertSessionHas('status', fn ($m) => str_contains($m, 'Bukti bayar diverifikasi'));
});

test('penolakan sukses memunculkan flash (keputusan desain)', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $cart = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal255()->id, 'qty' => 1]);
    $order = app(CheckoutService::class)->placeOrder($user, [$cart->id], [
        'platform' => 'toco', 'scheme' => 'fp', 'payment_method' => 'bca', 'discount_type' => 'none', 'customer_note' => null,
    ]);

    // Bukti diupload dulu (order -> ditahan), baru admin menolak.
    $this->actingAs($user)->post("/profile/orders/{$order->no_order}/payments", [
        'proof' => UploadedFile::fake()->image('bukti.jpg'),
    ]);
    $payment = $order->payments()->where('status', Payment::STATUS_PENDING)->firstOrFail();

    $this->actingAs($admin)->post(route('office.payments.reject', [$order->no_order, $payment->id]), ['reason' => 'Bukti tidak jelas'])
        ->assertRedirect()
        ->assertSessionHas('status', fn ($m) => str_contains($m, 'ditolak'));
});
