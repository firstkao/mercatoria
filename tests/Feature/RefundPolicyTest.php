<?php

use App\Models\Cart;
use App\Models\Coin;
use App\Models\CoinTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Models\UserVoucher;
use App\Models\Voucher;
use App\Services\Payment\RefundService;
use App\Services\User\CoinWalletService;

/**
 * Aturan refund final — diskusi pemilik 28 Nov 2026 (ref. kasus nyata WC #321).
 * Angka di test ini adalah angka yang disepakati di diskusi (contoh E-1 s/d E-4).
 */
/**
 * Helper pembayaran terverifikasi tanpa lewat upload file: buat Payment VERIFIED
 * langsung (FP = tagihan_web; DP = tagihan_web yang isinya DP + fee),
 * lalu order di-advance ke Ditahan (jalur upload bukti) supaya status refundable.
 */
function refundPolicyPay(Order $order, float $amount, string $type): Payment
{
    app(App\Services\Order\OrderStatusService::class)->changeStatus($order, 'ditahan', 'system', 'Bukti bayar diunggah');

    return Payment::create([
        'order_id' => $order->id,
        'type' => $type,
        'method' => 'bca',
        'amount' => $amount,
        'file_path' => 'test/'.$order->no_order.'.jpg',
        'status' => Payment::STATUS_VERIFIED,
        'verified_by' => 1,
        'verified_at' => now(),
        'uploaded_at' => now(),
    ]);
}

test('E-1 FP + voucher: refund semua = yang dibayar (proporsional), voucher kembali aktif', function () {
    $user = User::factory()->create();

    $cartA = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal255()->id, 'qty' => 1]);
    $cartB = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal85()->id, 'qty' => 1]);

    $voucher = Voucher::factory()->create(['nominal' => 25000, 'min_belanja' => 0, 'is_active' => true]);
    $uv = UserVoucher::factory()->create(['user_id' => $user->id, 'voucher_id' => $voucher->id, 'status' => UserVoucher::STATUS_ACTIVE]);

    $order = app(App\Services\Cart\CheckoutService::class)->placeOrder($user, [$cartA->id, $cartB->id], [
        'platform' => 'toco', 'scheme' => 'fp', 'payment_method' => 'bca', 'customer_note' => null,
        'discount_type' => Order::DISCOUNT_VOUCHER, 'user_voucher_id' => $uv->id,
    ]);

    $itemA = $order->items->first(fn ($i) => $i->qty === 1) ?? $order->items->first();
    [$itemA, $itemB] = $order->items->sortBy('id')->values()->all();
    $priceA = (float) $itemA->snapshot->final_price;
    $priceB = (float) $itemB->snapshot->final_price;
    $subtotal = $priceA + $priceB;

    // FP dibayar penuh.
    refundPolicyPay($order, (float) $order->tagihan_web, Payment::TYPE_FULL);

    $refund = app(RefundService::class)->refundItems($order, [$itemA->id => 1, $itemB->id => 1], 'Barang habis', User::factory()->admin()->create());

    $shareA = 25000 * ($priceA / $subtotal);
    $shareB = 25000 * ($priceB / $subtotal);

    expect((float) $refund->amount)->toBe(round(($priceA - $shareA) + ($priceB - $shareB), 2))
        ->and((float) $refund->amount)->toBe(round((float) $order->total, 2))
        ->and($refund->type)->toBe(Refund::TYPE_FULL)
        // Voucher kembali aktif.
        ->and($uv->fresh()->status)->toBe(UserVoucher::STATUS_ACTIVE)
        // Status → Dana Dikembalikan.
        ->and($order->fresh()->status)->toBe('dana_dikembalikan');
});

test('E-2 FP + voucher: refund SEBAGIAN — uang = harga − share, voucher hangus, status tetap', function () {
    $user = User::factory()->create();
    $cartA = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal255()->id, 'qty' => 1]);
    $cartB = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal85()->id, 'qty' => 1]);

    $voucher = Voucher::factory()->create(['nominal' => 25000, 'min_belanja' => 0, 'is_active' => true]);
    $uv = UserVoucher::factory()->create(['user_id' => $user->id, 'voucher_id' => $voucher->id, 'status' => UserVoucher::STATUS_ACTIVE]);

    $order = app(App\Services\Cart\CheckoutService::class)->placeOrder($user, [$cartA->id, $cartB->id], [
        'platform' => 'toco', 'scheme' => 'fp', 'payment_method' => 'bca', 'customer_note' => null,
        'discount_type' => Order::DISCOUNT_VOUCHER, 'user_voucher_id' => $uv->id,
    ]);

    [$itemA, $itemB] = $order->items->sortBy('id')->values()->all();
    $priceA = (float) $itemA->snapshot->final_price;
    $priceB = (float) $itemB->snapshot->final_price;
    $subtotal = $priceA + $priceB;

    refundPolicyPay($order, (float) $order->tagihan_web, Payment::TYPE_FULL);
    $statusSebelum = $order->status;

    $refund = app(RefundService::class)->refundItems($order, [$itemA->id => 1], 'Barang abis', User::factory()->admin()->create());

    expect((float) $refund->amount)->toBe(round($priceA - 25000 * ($priceA / $subtotal), 2))
        ->and($refund->type)->toBe(Refund::TYPE_PARTIAL)
        // Voucher TIDAK kembali (share hangus).
        ->and($uv->fresh()->status)->toBe(UserVoucher::STATUS_USED_AT_CHECKOUT)
        // Status global tetap (kasus WC #321: "Sedang diproses" tidak berubah).
        ->and($order->fresh()->status)->toBe($statusSebelum);
});

test('E-3 FP + koin: refund semua = uang (harga − share koin) + koin kembali ke saldo', function () {
    $user = User::factory()->create();
    Coin::factory()->create(['user_id' => $user->id, 'balance' => 30000]);

    $cartA = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal255()->id, 'qty' => 1]);
    $cartB = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal85()->id, 'qty' => 1]);

    // Koin maks 5% subtotal — subtotal 340rb → maks 17.000; pakai 12.500.
    $order = app(App\Services\Cart\CheckoutService::class)->placeOrder($user, [$cartA->id, $cartB->id], [
        'platform' => 'toco', 'scheme' => 'fp', 'payment_method' => 'bca', 'customer_note' => null,
        'discount_type' => Order::DISCOUNT_COIN, 'coin_amount' => 12500,
    ]);

    [$itemA, $itemB] = $order->items->sortBy('id')->values()->all();
    $priceA = (float) $itemA->snapshot->final_price;
    $priceB = (float) $itemB->snapshot->final_price;
    $subtotal = $priceA + $priceB;

    refundPolicyPay($order, (float) $order->tagihan_web, Payment::TYPE_FULL);

    $refund = app(RefundService::class)->refundItems($order, [$itemA->id => 1, $itemB->id => 1], 'Semua barang habis', User::factory()->admin()->create());

    $shareA = 12500 * ($priceA / $subtotal);
    $shareB = 12500 * ($priceB / $subtotal);

    expect((float) $refund->amount)->toBe(round(($priceA - $shareA) + ($priceB - $shareB), 2))
        // Koin kembali sebagai koin (saldo 30000 − debit 12500 + kembali 12500).
        ->and((int) Coin::where('user_id', $user->id)->value('balance'))->toBe(30000)
        ->and(CoinTransaction::where('user_id', $user->id)->where('type', CoinTransaction::TYPE_REFUND_RETURNED)->count())->toBe(1)
        ->and($order->fresh()->status)->toBe('dana_dikembalikan');
});

test('E-4 DP + voucher: refund sebagian dikredit ke sisa pelunasan — uang tidak keluar, order lanjut', function () {
    $user = User::factory()->create();
    $cartA = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal255()->id, 'qty' => 1]);
    $cartB = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal85()->id, 'qty' => 1]);

    $voucher = Voucher::factory()->create(['nominal' => 100000, 'min_belanja' => 0, 'is_active' => true]);
    $uv = UserVoucher::factory()->create(['user_id' => $user->id, 'voucher_id' => $voucher->id, 'status' => UserVoucher::STATUS_ACTIVE]);

    $order = app(App\Services\Cart\CheckoutService::class)->placeOrder($user, [$cartA->id, $cartB->id], [
        'platform' => 'toco', 'scheme' => 'dp', 'payment_method' => 'bca', 'customer_note' => null,
        'discount_type' => Order::DISCOUNT_VOUCHER, 'user_voucher_id' => $uv->id,
    ]);

    [$itemA, $itemB] = $order->items->sortBy('id')->values()->all();

    // DP dibayar (tagihan_web untuk DP = dp + fee, tanpa QRIS di sini → = dp).
    $dpPaid = (float) $order->tagihan_web;
    refundPolicyPay($order, $dpPaid, Payment::TYPE_DP);
    $statusSebelum = $order->status;

    // Refund B (item kecil): nilai = harga PENUH B (DP: tanpa share, voucher hangus).
    $priceB = (float) $itemB->snapshot->final_price;
    $refund = app(RefundService::class)->refundItems($order, [$itemB->id => 1], 'Barang abis', User::factory()->admin()->create());

    $sisaBaru = (float) $order->total - $priceB - $dpPaid;

    expect((float) $refund->amount)->toBe($priceB)
        ->and(str_contains($refund->reason, 'dikredit ke sisa pelunasan'))->toBeTrue()
        ->and($sisaBaru)->toBeGreaterThan(0.0)
        // Voucher tidak kembali (aturan DP).
        ->and($uv->fresh()->status)->toBe(UserVoucher::STATUS_USED_AT_CHECKOUT)
        // Status global tetap — order lanjut.
        ->and($order->fresh()->status)->toBe($statusSebelum)
        ->and((float) $order->total)->toBe((float) $order->fresh()->total);
});

test('E-4b DP: refund semua item → sisa jebol, uang kembali sebesar DP, status Dana Dikembalikan', function () {
    $user = User::factory()->create();
    $cartA = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal255()->id, 'qty' => 1]);
    $cartB = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal85()->id, 'qty' => 1]);

    $order = app(App\Services\Cart\CheckoutService::class)->placeOrder($user, [$cartA->id, $cartB->id], [
        'platform' => 'toco', 'scheme' => 'dp', 'payment_method' => 'bca', 'customer_note' => null,
        'discount_type' => 'none',
    ]);

    [$itemA, $itemB] = $order->items->sortBy('id')->values()->all();

    $dpPaid = (float) $order->tagihan_web;
    refundPolicyPay($order, $dpPaid, Payment::TYPE_DP);

    $refund = app(RefundService::class)->refundItems($order, [$itemA->id => 1, $itemB->id => 1], 'Semua barang habis', User::factory()->admin()->create());

    // Nilai refund = harga penuh semua item (tanpa share); uang keluar = kelebihan dari sisa = DP dibayar.
    $refundValue = (float) $itemA->snapshot->final_price + (float) $itemB->snapshot->final_price;

    expect((float) $refund->amount)->toBe($refundValue)
        ->and($refund->type)->toBe(Refund::TYPE_FULL)
        // Uang yang keluar tidak melebihi yang dibayar (DP) — fee tidak direfund.
        ->and(str_contains($refund->reason, 'dikembalikan'))->toBeTrue()
        ->and($order->fresh()->status)->toBe('dana_dikembalikan');
});

test('aturan A revisi (4 Des 2026): refund per item ditolak pada order tanpa pembayaran terverifikasi', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $cartA = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal255()->id, 'qty' => 1]);

    $order = app(App\Services\Cart\CheckoutService::class)->placeOrder($user, [$cartA->id], [
        'platform' => 'toco', 'scheme' => 'fp', 'payment_method' => 'bca', 'customer_note' => null,
        'discount_type' => 'none',
    ]);

    $item = $order->items->firstOrFail();

    // Tidak ada pembayaran terverifikasi sama sekali — refund DITOLAK
    // (aturan A revisi pemilik 4 Des 2026: "masa belum bayar kita suruh refund").
    expect(fn () => app(RefundService::class)->refundItems($order, [$item->id => 1], 'Tanpa bayar', $admin))
        ->toThrow(\Illuminate\Validation\ValidationException::class, 'Pesanan belum memiliki pembayaran terverifikasi.');

    expect($item->fresh()->refunded_qty)->toBe(0)
        ->and($order->refunds()->count())->toBe(0);
});

test('aturan A revisi (4 Des 2026): uang keluar refund tidak boleh melebihi sisa pembayaran terverifikasi', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $cartA = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal255()->id, 'qty' => 1]);
    $cartB = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal85()->id, 'qty' => 1]);

    $order = app(App\Services\Cart\CheckoutService::class)->placeOrder($user, [$cartA->id, $cartB->id], [
        'platform' => 'toco', 'scheme' => 'fp', 'payment_method' => 'bca', 'customer_note' => null,
        'discount_type' => 'none',
    ]);

    [$itemA, $itemB] = $order->items->sortBy('id')->values()->all();

    // Baru 100 ribu yang terverifikasi — jauh di bawah nilai item A (255 rb).
    refundPolicyPay($order, 100000, Payment::TYPE_FULL);

    expect(fn () => app(RefundService::class)->refundItems($order, [$itemA->id => 1], 'Kelebihan', $admin))
        ->toThrow(\Illuminate\Validation\ValidationException::class, 'Total refund melebihi sisa pembayaran terverifikasi (Rp 100.000).');

    // Tidak ada jejak: refunded_qty tetap 0, tidak ada refund tercatat.
    expect($itemA->fresh()->refunded_qty)->toBe(0)
        ->and($order->refunds()->count())->toBe(0);

    // Item kecil (85 rb ≤ 100 rb sisa) tetap boleh direfund.
    $refund = app(RefundService::class)->refundItems($order, [$itemB->id => 1], 'Barang abis', $admin);

    expect((float) $refund->amount)->toBe((float) $itemB->snapshot->final_price)
        ->and($refund->status)->toBe(Refund::STATUS_COMPLETED);

    // Sisa refundable tinggal 15 rb — item A kini pasti ditolak.
    expect(fn () => app(RefundService::class)->refundItems($order, [$itemA->id => 1], 'Sisa', $admin))
        ->toThrow(\Illuminate\Validation\ValidationException::class, 'Total refund melebihi sisa pembayaran terverifikasi (Rp 15.000).');
});

test('UI: detail order menampilkan harga coret + refund per baris dan sisa pelunasan DP', function () {
    // Test ini berganti actingAs admin <-> user; AuthenticateSession (auth.session)
    // menganggap itu sesi berbeda dan me-logout. Test memang tidak perlu proteksinya.
    $this->withoutMiddleware(\Illuminate\Session\Middleware\AuthenticateSession::class);

    $user = User::factory()->create();
    $cartA = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal255()->id, 'qty' => 1]);
    $cartB = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal85()->id, 'qty' => 1]);

    $voucher = Voucher::factory()->create(['nominal' => 25000, 'min_belanja' => 0, 'is_active' => true]);
    $uv = UserVoucher::factory()->create(['user_id' => $user->id, 'voucher_id' => $voucher->id, 'status' => UserVoucher::STATUS_ACTIVE]);

    $order = app(App\Services\Cart\CheckoutService::class)->placeOrder($user, [$cartA->id, $cartB->id], [
        'platform' => 'toco', 'scheme' => 'fp', 'payment_method' => 'bca', 'customer_note' => null,
        'discount_type' => Order::DISCOUNT_VOUCHER, 'user_voucher_id' => $uv->id,
    ]);

    [$itemA, $itemB] = $order->items->sortBy('id')->values()->all();
    refundPolicyPay($order, (float) $order->tagihan_web, Payment::TYPE_FULL);

    app(RefundService::class)->refundItems($order, [$itemA->id => 1], 'Barang abis', User::factory()->admin()->create());

    $admin = User::factory()->admin()->create();

    // Admin: baris direfund dicoret + keterangan "(direfund)".
    $adminHtml = $this->actingAs($admin)->get('/office/orders/'.$order->no_order)->assertOk()->getContent();
    expect($adminHtml)->toContain('direfund')
        ->and($adminHtml)->toContain('text-decoration:line-through');

    // Frontend: baris direfund terlihat oleh pembeli.
    $frontHtml = $this->actingAs($user)->get('/profile/orders/'.$order->no_order)->assertOk()->getContent();
    expect($frontHtml)->toContain('direfund');

    // Order DP: card biaya punya "Sisa Pelunasan" + "Sudah Dibayar".
    $dpUser = User::factory()->create();
    $dpCartA = Cart::factory()->create(['user_id' => $dpUser->id, 'product_id' => productFinal255()->id, 'qty' => 1]);
    $dpCartB = Cart::factory()->create(['user_id' => $dpUser->id, 'product_id' => productFinal85()->id, 'qty' => 1]);

    $dpOrder = app(App\Services\Cart\CheckoutService::class)->placeOrder($dpUser, [$dpCartA->id, $dpCartB->id], [
        'platform' => 'toco', 'scheme' => 'dp', 'payment_method' => 'bca', 'customer_note' => null,
        'discount_type' => 'none',
    ]);

    // Order DP: card biaya admin cukup sampai total pembayaran (umpan pemilik 5 Des);
    // rincian per tahap hanya di kartu Pelunasan & Denda: Pelunasan di CO (dibayar
    // customer, termasuk fee) + rincian nilai barang/selisih fee.
    $dpAdminHtml = $this->actingAs($admin)->get('/office/orders/'.$dpOrder->no_order)->assertOk()->getContent();
    expect($dpAdminHtml)->toContain('Pelunasan di Toco')
        ->and($dpAdminHtml)->toContain('Sisa Pelunasan')
        ->and($dpAdminHtml)->toContain('Selisih = fee marketplace')
        // Card Item Pesanan tanpa breakdown per tahap lagi.
        ->and($dpAdminHtml)->not->toContain('Bayar di Web')
        ->and($dpAdminHtml)->not->toContain('(Marketplace)')
        ->and($dpAdminHtml)->not->toContain('Sudah Dibayar (Web)');

    $dpFrontHtml = $this->actingAs($dpUser)->get('/profile/orders/'.$dpOrder->no_order)->assertOk()->getContent();
    expect($dpFrontHtml)->toContain('Bayar di Web')
        ->and($dpFrontHtml)->toContain('Bayar di CO Toco') // label menyebut platform terpilih (umpan pemilik 6 Des)
        ->and($dpFrontHtml)->not->toContain('Sudah dibayar'); // belum ada pembayaran terverifikasi

    // FP: CO Marketplace tetap ada — minimal fee CO (Rp 1 toco / Rp 2.000 shopee).
    $fpHtml = $this->actingAs($user)->get('/profile/orders/'.$order->no_order)->assertOk()->getContent();
    expect($fpHtml)->toContain('Bayar di CO Toco')
        ->and($fpHtml)->not->toContain('Estimasi CO Marketplace');
});

test('DP + koin: uang keluar refund dipotong ke uang yang benar-benar masuk (dp-gross-price-basis audit)', function () {
    // Klaim lead: refund DP berbasis harga PENUH + koin hangus bisa menghasilkan
    // "kelebihan" fiktif di atas uang yang masuk (refund 175 rb padahal masuk 165 rb).
    $user = User::factory()->create();
    Coin::factory()->create(['user_id' => $user->id, 'balance' => 20000]);

    $cartA = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal255()->id, 'qty' => 1]);
    $cartB = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal85()->id, 'qty' => 1]);

    // Koin 10 rb (≤ 5% × 340 rb) → total = 330 rb (net), subtotal 340 rb (gross).
    $order = app(App\Services\Cart\CheckoutService::class)->placeOrder($user, [$cartA->id, $cartB->id], [
        'platform' => 'toco', 'scheme' => 'dp', 'payment_method' => 'bca', 'customer_note' => null,
        'discount_type' => Order::DISCOUNT_COIN, 'coin_amount' => 10000,
    ]);

    $dpPaid = (float) $order->tagihan_web;
    refundPolicyPay($order, $dpPaid, Payment::TYPE_DP);

    $refund = app(RefundService::class)->refundItems(
        $order,
        $order->items->mapWithKeys(fn ($i) => [$i->id => $i->qty])->all(),
        'Semua barang habis',
        User::factory()->admin()->create()
    );

    // Nilai refund tercatat = harga penuh (aturan DP), TAPI uang yang keluar
    // (kelebihan atas sisa) dipotong ke yang benar-benar dibayar — bukan
    // dp + nominal koin yang hangus.
    expect((float) $refund->amount)->toBe(340000.0)
        ->and(str_contains($refund->reason, 'kelebihan Rp '.number_format($dpPaid, 0, ',', '.').' dikembalikan'))->toBeTrue()
        // Koin hangus (aturan DP — tidak ikut direfund).
        ->and(CoinTransaction::where('order_id', $order->id)->where('type', CoinTransaction::TYPE_REFUND_RETURNED)->exists())->toBeFalse()
        ->and($order->fresh()->status)->toBe('dana_dikembalikan');
});
