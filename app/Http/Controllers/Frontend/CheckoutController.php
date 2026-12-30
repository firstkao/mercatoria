<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\CheckoutRequest;
use App\Models\ActivityLog;
use App\Models\Cart;
use App\Models\Coin;
use App\Models\Customer;
use App\Models\PaymentMethod;
use App\Models\UserVoucher;
use App\Models\Order;
use App\Services\Cart\CheckoutService;
use App\Services\Order\RajaOngkirService;
use App\Services\Order\ShippingCalculatorService;
use App\Services\Seo\Ga4EventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private CheckoutService $checkout,
        private ShippingCalculatorService $shipping,
        private RajaOngkirService $rajaOngkir,
    ) {}

    /**
     * Tarif kurir untuk pembeli ini: tujuan dari profil, berat dari keranjang.
     *
     * @param  array<int, array{final_price_bersih: float, qty: int, weight_gram: int}>  $lines
     * @return array{cost: float, option: ?array<string, mixed>, options: array<int, array<string, mixed>>, groups: array<int, array<string, mixed>>}
     */
    private function quoteFor($user, array $lines, ?string $selected = null): array
    {
        $weight = $this->shipping->totalWeightGram($lines);

        return $this->rajaOngkir->quote(
            $this->rajaOngkir->resolveDestinationId($user->kode_pos, $user->kecamatan, $user->kota),
            $weight,
            $selected,
        );
    }

    public function show(Request $request): View
    {
        // PRD 38: metode pembayaran dilihat di halaman checkout.
        app(Ga4EventService::class)->track('payment_method_viewed');

        $selectedIds = collect($request->query('items', []))->map(fn ($id) => (int) $id)->all();

        $bundleIds = Cart::where('user_id', $request->user()->id)
            ->whereIn('id', $selectedIds)
            ->whereNotNull('bundle_group_id')
            ->pluck('bundle_group_id');

        // PRD 49.9: item satu bundle dicentang bersama.
        $items = Cart::with(['product.game.defaultStore', 'product.store', 'variant.attributeValues.attribute'])
            ->where('user_id', $request->user()->id)
            ->where(fn ($q) => $q->whereIn('id', $selectedIds)->orWhereIn('bundle_group_id', $bundleIds))
            ->get();

        abort_if($items->isEmpty(), 404);

        $customer = Customer::firstWhere('user_id', $request->user()->id);
        $lines = $this->buildLines($items);
        $quote = $this->quoteFor($request->user(), $lines);

        return view('frontend.checkout.show', [
            'items' => $items,
            'lines' => $lines,
            // Tarif sudah dihitung di server dan dirender sebagai optgroup;
            // pembeli hanya memilih, tidak pernah mengirim nominal.
            'shippingGroups' => $quote['groups'],
            // Dua angka: berat produk CN (dasar) dan berat tagih yang dikirim ke kurir.
            'shippingWeightGram' => $this->shipping->totalWeightGram($lines),
            'shippingBillableGram' => $this->rajaOngkir->billableWeight($this->shipping->totalWeightGram($lines)),
            'insurancePercent' => \App\Services\Order\RajaOngkirService::insurancePercentFor('jne'),
            'insuranceRates' => \App\Services\Order\RajaOngkirService::insuranceRates(),
            'methods' => PaymentMethod::where('is_active', true)->get(),
            'coinBalance' => (int) Coin::where('user_id', $request->user()->id)->value('balance'),
            'maxCoin' => (int) $this->shipping->maxCoinDiscount(
                (float) $items->sum(fn (Cart $c) => $this->shipping->calculateItemShipping($c->product, $c->variant)['final_price_bersih'] * $c->qty)
            ),
            'userVouchers' => UserVoucher::with('voucher')
                ->where('user_id', $request->user()->id)
                ->where('status', UserVoucher::STATUS_ACTIVE)
                ->get(),
            // PRD §52 v4.20: Sócio aktif — tanpa DP/koin/voucher/split box + field Catatan Bonusan.
            // 'needsDob' false untuk Sócio: mereka tidak mengisi tanggal lahir saat daftar (revisi v4.21).
            'isReseller' => $customer?->isSocio() ?? false,
            'needsDob' => ! $customer?->isSocio() && ! $request->user()->hasCompletedProfile(),
        ]);
    }

    /**
     * Ringkasan harga live (PRD 17.3: fee berubah saat pilihan berubah).
     */
    public function summary(CheckoutRequest $request): JsonResponse
    {
        $items = Cart::with(['product.game.defaultStore', 'product.store', 'variant.attributeValues.attribute'])
            ->where('user_id', $request->user()->id)
            ->whereIn('id', $request->input('cart_item_ids'))
            ->get();

        $lines = $this->buildLines($items);
        $subtotal = (float) collect($lines)->sum(fn ($line) => $line['final_price_bersih'] * $line['qty']);

        $discount = 0.0;
        $data = $request->checkoutData();

        if (($data['discount_type'] ?? null) === 'coin') {
            $discount = (float) min((int) $data['coin_amount'], (int) $this->shipping->maxCoinDiscount($subtotal));
        }

        if (($data['discount_type'] ?? null) === 'voucher') {
            $userVoucher = UserVoucher::with('voucher')
                ->where('user_id', $request->user()->id)
                ->find($data['user_voucher_id']);

            if ($userVoucher && $userVoucher->isUsable() && $subtotal >= (float) $userVoucher->voucher->min_belanja) {
                $discount = (float) $userVoucher->voucher->nominal;
            }
        }

        // Ongkir & asuransi dihitung dari tarif server, bukan dari payload:
        // klien hanya mengirim kode layanan, nominalnya selalu diambil ulang.
        $quote = $data['platform'] === Order::PLATFORM_MANUAL
            ? $this->quoteFor($request->user(), $lines, $data['shipping_service'] ?? null)
            : ['cost' => 0.0, 'option' => null];

        $totals = $this->shipping->calculateCheckoutTotal(
            $lines,
            $discount,
            $data['scheme'],
            $data['platform'],
            $data['payment_method'] ?? 'bca',
            (float) ($quote['cost'] ?? 0),
            ($data['shipping_service'] ?? null) !== null
                ? $this->shipping->insuranceCost($subtotal, $discount, $data['platform'], $data['courier'] ?? null)
                : 0.0,
        );

        return response()->json($totals);
    }

    /**
     * Validasi kode voucher manual → feedback ke user (valid/alasan gagal).
     */
    public function validateVoucher(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:60'],
            'cart_item_ids' => ['nullable', 'array'],
        ]);

        $code = strtoupper(trim($data['code']));

        $items = Cart::with(['product.game.defaultStore', 'product.store', 'variant.attributeValues.attribute'])
            ->where('user_id', $request->user()->id)
            ->whereIn('id', $data['cart_item_ids'] ?? [])
            ->get();
        $lines = $this->buildLines($items);
        $subtotal = (float) collect($lines)->sum(fn ($line) => $line['final_price_bersih'] * $line['qty']);

        $userVoucher = UserVoucher::with('voucher')
            ->where('user_id', $request->user()->id)
            ->whereHas('voucher', fn ($q) => $q->where('code', $code))
            ->first();

        if (! $userVoucher) {
            return response()->json(['valid' => false, 'message' => 'Kode voucher tidak ditemukan di akun kamu.']);
        }
        if (! $userVoucher->isUsable()) {
            return response()->json(['valid' => false, 'message' => 'Voucher sudah kedaluwarsa atau tidak berlaku.']);
        }
        if ($subtotal < (float) $userVoucher->voucher->min_belanja) {
            return response()->json([
                'valid' => false,
                'message' => 'Minimal belanja '.format_rp($userVoucher->voucher->min_belanja).' belum terpenuhi.',
            ]);
        }

        return response()->json([
            'valid' => true,
            'message' => 'Voucher berhasil dipakai — potong '.format_rp($userVoucher->voucher->nominal).'.',
            'user_voucher_id' => $userVoucher->id,
        ]);
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $order = $this->checkout->placeOrder(
            $request->user(),
            collect($request->input('cart_item_ids'))->map(fn ($id) => (int) $id)->all(),
            $request->checkoutData(),
        );

        ActivityLog::record('order_created', 'Buat pesanan '.$order->no_order, ['no_order' => $order->no_order]);

        // PRD 38: checkout dengan catatan pembeli.
        if (filled($order->customer_note)) {
            app(Ga4EventService::class)->track('checkout_with_note', [
                'no_order' => $order->no_order,
            ]);
        }

        return redirect()->route('orders.pay', $order->no_order);
    }

    /**
     * @param  Collection<int, Cart>  $items
     * @return array<int, array{final_price_bersih: float, qty: int, weight_gram: int}>
     */
    private function buildLines($items): array
    {
        return $items->map(function (Cart $cart): array {
            $pricing = $this->shipping->calculateItemShipping($cart->product, $cart->variant);

            return [
                'final_price_bersih' => $pricing['final_price_bersih'],
                'qty' => $cart->qty,
                // Berat efektif per unit — totalnya dipakai jalur kurir manual.
                'weight_gram' => (int) ($pricing['weight_gram'] ?? 0),
            ];
        })->all();
    }
}
