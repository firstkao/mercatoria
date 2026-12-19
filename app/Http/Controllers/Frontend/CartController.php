<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\AddToCartRequest;
use App\Models\ActivityLog;
use App\Models\Cart;
use App\Models\Coin;
use App\Models\Customer;
use App\Models\Product;
use App\Models\UserNotification;
use App\Models\UserVoucher;
use App\Providers\AppServiceProvider;
use App\Services\Cart\CartService;
use App\Services\SplitBox\SplitBoxService;
use App\Services\User\UserStateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private CartService $carts) {}

    public function index(Request $request): View
    {
        $items = Cart::with(['product.game.defaultStore', 'product.store', 'variant.attributeValues.attribute'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get()
            ->sortBy(fn (Cart $cart) => $cart->bundle_group_id ?? 'z'.$cart->id)
            ->values();

        // PRD 49.8: toast saat bundle Split Box di keranjang terjual ke pembeli lain.
        $purged = UserNotification::where('user_id', $request->user()->id)
            ->where('type', 'split_cart_purged')
            ->where('is_read', false);
        $purgedNotice = $purged->exists() ? SplitBoxService::CART_PURGED_MESSAGE : null;
        $purged->update(['is_read' => true]);

        // Info ringkas untuk keranjang; pemilihan voucher/koin tetap dilakukan di halaman checkout.
        $voucherCount = UserVoucher::where('user_id', $request->user()->id)
            ->where('status', UserVoucher::STATUS_ACTIVE)
            ->count();
        $coinBalance = (int) Coin::where('user_id', $request->user()->id)->value('balance');

        // Keputusan pemilik 19 Des 2026: kuota view habis → barang yang sudah di
        // keranjang tetap bisa dibayar, tapi tautan ke detail produknya dimatikan
        // (detail produk akan memantulkan ke dashboard).
        $states = app(UserStateService::class);

        return view('frontend.cart.index', [
            'items' => $items,
            'purgedNotice' => $purgedNotice,
            'voucherCount' => $voucherCount,
            'coinBalance' => $coinBalance,
            'kuotaHabis' => $states->isQuotaExhausted($request->user()),
        ]);
    }

    public function store(AddToCartRequest $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        // Sócio yang belum verifikasi email: statusnya murni “menunggu verifikasi”
        // (keputusan pemilik 8 Des 2026) — isinya hanya dashboard & profil, jadi
        // keranjang tidak diberi isi sampai email terverifikasi.
        $pendingCustomer = Customer::firstWhere('user_id', $user->id);

        if ($pendingCustomer?->isSocio() && ! $user->hasVerifiedEmail()) {
            $message = 'Verifikasi email dulu — Sócio baru aktif setelah email terverifikasi (harga khusus langsung jalan).';

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $message], 403)
                : redirect()->route('dashboard')->with('error', $message);
        }

        $product = Product::findOrFail($request->input('product_id'));
        $variant = $request->filled('variant_id')
            ? $product->variants()->findOrFail($request->input('variant_id'))
            : null;

        // Penjaga: varian produk VARIABLE tanpa harga tidak pernah masuk
        // keranjang — bisa jadi hasil impor yang belum diisi harganya (ala
        // WooCommerce, varian tanpa harga tidak diperdagangkan). Di produk
        // single, harga varian kosong jatuh ke harga induk — tetap sah.
        if ($variant && $product->isVariable() && $variant->price_rmb === null) {
            $message = 'Varian ini belum diatur harganya — pilih varian lain atau hubungi admin.';

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $message], 422)
                : redirect()->route('product.show', [$product->game?->slug, $product->slug])->withErrors(['qty' => $message]);
        }

        $this->carts->add($request->user(), $product, $variant, (int) $request->input('qty', 1));

        ActivityLog::record('add_to_cart', 'Tambah ke keranjang');

        // AJAX dari halaman produk: balas JSON (angka keranjang di header ikut diperbarui tanpa reload).
        if ($request->expectsJson()) {
            [$total, $count] = AppServiceProvider::cartSummary($request->user());

            return response()->json([
                'ok' => true,
                'count' => $count,
                'total' => $total,
                'total_formatted' => format_rp($total),
            ]);
        }

        return redirect()->route('cart.index');
    }

    public function update(Request $request, Cart $cart): RedirectResponse|JsonResponse
    {
        abort_unless($cart->user_id === $request->user()->id, 403);

        // PRD 49.9: qty item dalam bundle Split Box tidak bisa diubah satu per satu.
        if ($cart->bundle_group_id) {
            $message = 'Jumlah item paket Split Box tidak dapat diubah. Hapus paket lalu pilih ulang.';

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $message], 422)
                : redirect()->route('cart.index')->withErrors(['qty' => $message]);
        }

        $validated = $request->validate(['qty' => ['required', 'integer', 'min:1', 'max:999']]);

        $cart->update(['qty' => $validated['qty']]);

        if ($request->expectsJson()) {
            return $this->summaryResponse($request);
        }

        return redirect()->route('cart.index');
    }

    public function destroy(Request $request, Cart $cart): RedirectResponse|JsonResponse
    {
        abort_unless($cart->user_id === $request->user()->id, 403);

        // PRD 49.9: hapus 1 karakter = hapus seluruh bundle (anti-curang syarat pair).
        if ($cart->bundle_group_id) {
            Cart::where('bundle_group_id', $cart->bundle_group_id)
                ->where('user_id', $request->user()->id)
                ->delete();
        } else {
            $cart->delete();
        }

        ActivityLog::record('remove_from_cart', 'Hapus dari keranjang');

        if ($request->expectsJson()) {
            return $this->summaryResponse($request);
        }

        return redirect()->route('cart.index');
    }

    /** Ringkasan keranjang (jumlah + total) untuk header; dipakai respons AJAX. */
    private function summaryResponse(Request $request): JsonResponse
    {
        [$total, $count] = AppServiceProvider::cartSummary($request->user());

        return response()->json([
            'ok' => true,
            'count' => $count,
            'total' => $total,
            'total_formatted' => format_rp($total),
        ]);
    }
}
