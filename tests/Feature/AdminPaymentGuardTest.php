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

// ── Penjaga nominal (security 97b7de3d) ───────────────────────────────────
// Nominal bukti dibandingkan dengan yang MEMANG ditagihkan: tagihan_web untuk
// pembayaran biasa, penalty_amount untuk bukti denda. Membandingkan ke
// orders.total (yang sudah memuat ongkir + asuransi) menolak semua bukti sah.

test('verifikasi bukti bernominal salah ditolak 422', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $cart = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal255()->id, 'qty' => 1]);
    $order = app(CheckoutService::class)->placeOrder($user, [$cart->id], [
        'platform' => 'toco', 'scheme' => 'fp', 'payment_method' => 'bca', 'discount_type' => 'none', 'customer_note' => null,
    ]);

    // Admin menambah pembayaran manual dengan nominal yang tidak sesuai tagihan.
    $payment = Payment::create([
        'order_id' => $order->id, 'type' => Payment::TYPE_FULL, 'method' => 'bca',
        'amount' => (float) $order->tagihan_web - 10000, 'file_path' => 'test/'.$order->no_order.'.jpg',
        'status' => Payment::STATUS_PENDING, 'uploaded_at' => now(),
    ]);

    $this->actingAs($admin)
        ->post(route('office.payments.verify', [$order->no_order, $payment->id]))
        ->assertStatus(422);

    expect($payment->fresh()->status)->toBe(Payment::STATUS_PENDING);
});

test('menolak bukti bernominal salah juga ditolak 422 (uang tidak boleh diakui)', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $cart = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal255()->id, 'qty' => 1]);
    $order = app(CheckoutService::class)->placeOrder($user, [$cart->id], [
        'platform' => 'toco', 'scheme' => 'fp', 'payment_method' => 'bca', 'discount_type' => 'none', 'customer_note' => null,
    ]);

    $payment = Payment::create([
        'order_id' => $order->id, 'type' => Payment::TYPE_FULL, 'method' => 'bca',
        'amount' => 1000, 'file_path' => 'test/'.$order->no_order.'.jpg',
        'status' => Payment::STATUS_PENDING, 'uploaded_at' => now(),
    ]);

    $this->actingAs($admin)
        ->post(route('office.payments.reject', [$order->no_order, $payment->id]), ['reason' => 'Nominal salah'])
        ->assertStatus(422);

    expect($payment->fresh()->status)->toBe(Payment::STATUS_PENDING);
});

test('bukti denda dinilai terhadap penalty_amount, bukan tagihan_web', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $cart = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal255()->id, 'qty' => 1]);
    $order = app(CheckoutService::class)->placeOrder($user, [$cart->id], [
        'platform' => 'toco', 'scheme' => 'fp', 'payment_method' => 'bca', 'discount_type' => 'none', 'customer_note' => null,
    ]);
    $order->forceFill(['status' => 'menunggu_denda', 'penalty_amount' => 70000])->save();

    // Nominal sama dengan tagihan_web, tapi untuk bukti denda yang benar adalah
    // penalty_amount — jadi harus ditolak, bukan diterima.
    $salah = Payment::create([
        'order_id' => $order->id, 'type' => Payment::TYPE_PENALTY, 'method' => 'bca',
        'amount' => (float) $order->tagihan_web, 'file_path' => 'test/denda-a.jpg',
        'status' => Payment::STATUS_PENDING, 'uploaded_at' => now(),
    ]);

    $this->actingAs($admin)
        ->post(route('office.payments.verify', [$order->no_order, $salah->id]))
        ->assertStatus(422);

    // Nominal denda yang tepat diterima.
    $benar = Payment::create([
        'order_id' => $order->id, 'type' => Payment::TYPE_PENALTY, 'method' => 'bca',
        'amount' => 70000, 'file_path' => 'test/denda-b.jpg',
        'status' => Payment::STATUS_PENDING, 'uploaded_at' => now(),
    ]);

    $this->actingAs($admin)
        ->post(route('office.payments.verify', [$order->no_order, $benar->id]))
        ->assertRedirect();

    expect($benar->fresh()->status)->toBe(Payment::STATUS_VERIFIED);
});
