<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Coin;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemSnapshot;
use App\Models\OrderStatus;
use App\Models\Product;
use App\Models\Refund;
use App\Models\User;
use App\Models\UserVoucher;
use App\Services\Order\ShippingCalculatorService;
use App\Services\Order\SnapshotImageService;
use App\Services\Payment\RefundService;
use App\Services\Seo\Ga4EventService;
use App\Services\User\CoinWalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InjectOrderController extends Controller
{
    /**
     * PRD 22.7: Input Order Lama — order historis tanpa bukti bayar.
     * Harga snapshot bisa diedit manual; status bebas; WAJIB admin_logs.
     */
    public function index(): View
    {
        $products = Product::with('variants')->where('is_active', true)->orderBy('name')->get();

        // Harga tayang final (Rp) untuk AUTO-FILL kolom harga — price_rmb bukan rupiah.
        $shipping = app(ShippingCalculatorService::class);
        $productPrices = [];
        $variantPrices = [];

        foreach ($products as $product) {
            $productPrices[$product->id] = (float) $shipping->calculateItemShipping($product)['final_price_bersih'];

            foreach ($product->variants as $variant) {
                $variantPrices[$variant->id] = (float) $shipping->calculateItemShipping($product, $variant)['final_price_bersih'];
            }
        }

        return view('admin.orders.inject', [
            // Agregat pelanggan untuk kartu "Informasi Customer" — pesanan menunggu
            // pembayaran tidak dihitung, sama seperti halaman detail order.
            'users' => User::query()
                ->withCount(['orders as orders_count' => fn ($q) => $q->where('status', '!=', OrderStatus::MenungguPembayaran->value)])
                ->withSum(['orders as orders_total_spent' => fn ($q) => $q->where('status', '!=', OrderStatus::MenungguPembayaran->value)], 'total')
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'no_hp', 'alamat', 'provinsi', 'kota', 'kecamatan', 'kode_pos']),
            'products' => $products,
            'productPrices' => $productPrices,
            'variantPrices' => $variantPrices,
            'statuses' => array_keys(OrderStatus::transitions()),
            // Status per item pakai SEMUA case (termasuk selesai/gagal/refund/hangus),
            // sama persis dengan Rule::in di validasi items.*.status.
            'itemStatuses' => array_map(fn ($status) => $status->value, OrderStatus::cases()),
            'coinBalances' => Coin::pluck('balance', 'user_id'),
            'userVouchers' => UserVoucher::with('voucher')
                ->where('status', UserVoucher::STATUS_ACTIVE)
                ->get()
                ->groupBy('user_id')
                ->map(fn ($rows) => $rows->map(fn (UserVoucher $uv) => [
                    'id' => $uv->id,
                    'label' => (optional($uv->voucher)->name ?? 'Voucher').' — Rp '.number_format((float) (optional($uv->voucher)->nominal ?? 0), 0, ',', '.'),
                    'nominal' => (float) (optional($uv->voucher)->nominal ?? 0),
                ])->values()->all()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Baris item kosong dari form diabaikan sebelum validasi.
        $request->merge([
            'items' => array_values(array_filter(
                (array) $request->input('items', []),
                fn (array $item) => filled($item['product_id'] ?? null)
            )),
        ]);

        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'status' => ['required', 'string', Rule::in(array_map(
                fn ($status) => $status->value,
                OrderStatus::cases()
            ))],
            // PRD 48.2: tanggal order historis (boleh kosong → waktu sekarang).
            'tanggal_order' => ['nullable', 'date', 'before_or_equal:now'],
            'customer_note' => ['nullable', 'string', 'max:'.setting('customer_note_max_chars', 500)],
            'shipping_address' => ['nullable', 'string', 'max:500'],
            'shipping_phone' => ['nullable', 'string', 'max:30'],
            'shipping_province' => ['nullable', 'string', 'max:100'],
            'shipping_city' => ['nullable', 'string', 'max:100'],
            'shipping_district' => ['nullable', 'string', 'max:100'],
            'shipping_postal_code' => ['nullable', 'string', 'max:10'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'coin_amount' => ['nullable', 'integer', 'min:0'],
            'user_voucher_id' => ['nullable', 'integer', 'exists:user_vouchers,id'],
            'refund_amount' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:999'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
            'items.*.status' => ['nullable', 'string', Rule::in(array_map(fn ($s) => $s->value, OrderStatus::cases()))],
            'items.*.refunded_qty' => ['nullable', 'integer', 'min:0'],
        ]);

        foreach ($data['items'] as $index => $item) {
            if ((int) ($item['refunded_qty'] ?? 0) > (int) $item['qty']) {
                throw ValidationException::withMessages([
                    "items.{$index}.refunded_qty" => 'Refund qty tidak boleh melebihi qty item.',
                ]);
            }
        }

        // PRD 18: status global mengikuti status item yang paling awal.
        $itemStatuses = array_map(fn (array $item) => $item['status'] ?? null, $data['items']);

        if (array_filter($itemStatuses) !== []) {
            $data['status'] = OrderStatus::lowestOf($itemStatuses);
        }

        $user = User::findOrFail($data['user_id']);
        $adminId = $request->user()->id;
        $admin = $request->user();

        $order = DB::transaction(function () use ($data, $user, $adminId, $admin) {
            $subtotal = 0.0;

            foreach ($data['items'] as $item) {
                $subtotal += (float) $item['price'] * (int) $item['qty'];
            }

            $manualDiscount = min((float) ($data['discount_amount'] ?? 0), $subtotal);

            $userVoucher = null;
            $voucherAmount = 0.0;

            if (! empty($data['user_voucher_id'])) {
                $userVoucher = UserVoucher::query()
                    ->where('user_id', $user->id)
                    ->where('id', $data['user_voucher_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $userVoucher || ! $userVoucher->isUsable()) {
                    throw ValidationException::withMessages([
                        'user_voucher_id' => 'Voucher tidak dapat digunakan untuk user ini.',
                    ]);
                }

                $voucherAmount = (float) (optional($userVoucher->voucher)->nominal ?? 0);

                if ($voucherAmount > 0 && $subtotal < (float) ($userVoucher->voucher->min_belanja ?? 0)) {
                    throw ValidationException::withMessages([
                        'user_voucher_id' => 'Subtotal belum memenuhi minimum belanja voucher.',
                    ]);
                }
            }

            // Guard "tanpa efek samping" dicabut atas keputusan Tech Lead:
            // inject order ikut memotong saldo koin & memakai voucher user secara nyata.
            // Audit run-2: koin di-clamp ke SISA subtotal setelah diskon manual/voucher —
            // dulu di-cap subtotal penuh, jadi kombinasi manual+voucher+koin bisa
            // mendebit koin lebih besar dari keuntungan diskon yang benar-benar didapat user.
            $sisaUntukKoin = max(0.0, $subtotal - $manualDiscount - $voucherAmount);
            $coinAmount = (int) min((int) ($data['coin_amount'] ?? 0), (int) floor($sisaUntukKoin));

            $discount = min($manualDiscount + $coinAmount + $voucherAmount, $subtotal);
            $total = max(0, $subtotal - $discount);

            $discountType = $coinAmount > 0
                ? Order::DISCOUNT_COIN
                : ($userVoucher ? Order::DISCOUNT_VOUCHER : ($discount > 0 ? 'manual' : null));

            // Status ditulis LANGSUNG tanpa OrderStatusService —
            // GUARD: order inject = catatan historis, tanpa efek samping
            // (koin/voucher/notif tidak jalan, tier/belanja tidak dihitung).
            $order = Order::create([
                'user_id' => $user->id,
                'no_order' => generate_order_number(),
                'status' => $data['status'],
                'scheme' => 'fp',
                'platform' => 'toco',
                'payment_method' => 'bca',
                'subtotal' => $subtotal,
                'discount_type' => $discountType,
                'discount_amount' => $discount,
                'coin_spent' => $coinAmount,
                'user_voucher_id' => $userVoucher?->id,
                'total' => $total,
                'fee_qris' => 0,
                'tagihan_web' => $total,
                'customer_note' => $data['customer_note'] ?? null,
                'shipping_address' => $data['shipping_address'] ?? null,
                'shipping_phone' => $data['shipping_phone'] ?? null,
                'shipping_province' => $data['shipping_province'] ?? null,
                'shipping_city' => $data['shipping_city'] ?? null,
                'shipping_district' => $data['shipping_district'] ?? null,
                'shipping_postal_code' => $data['shipping_postal_code'] ?? null,
            ]);

            if ($coinAmount > 0) {
                // Validasi saldo eksplisit supaya pesan errornya jelas di form.
                $saldo = (int) (Coin::where('user_id', $user->id)->value('balance') ?? 0);

                if ($coinAmount > $saldo) {
                    throw ValidationException::withMessages([
                        'coin_amount' => 'Saldo koin tidak cukup (saldo: '.number_format($saldo, 0, ',', '.').' koin).',
                    ]);
                }

                app(CoinWalletService::class)->debitForOrder($user, $coinAmount, $order);
            }

            if ($userVoucher) {
                $this->markVoucherUsed($userVoucher, $order);
            }

            // PRD 48.2: tanggal order historis ditulis langsung ke timestamps.
            if (! empty($data['tanggal_order'])) {
                $order->forceFill([
                    'created_at' => $data['tanggal_order'],
                    'updated_at' => $data['tanggal_order'],
                ])->save(['timestamps' => false]);
            }

            $snapshotImages = app(SnapshotImageService::class);
            $refundRows = [];

            foreach ($data['items'] as $item) {
                $product = Product::with('variants')->findOrFail($item['product_id']);
                $variant = ! empty($item['variant_id'])
                    ? $product->variants->firstWhere('id', $item['variant_id'])
                    : null;
                $orderItem = OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'qty' => $item['qty'],
                    'status' => $item['status'] ?? $data['status'],
                ]);

                // PRD 22.7: snapshot manual — data terkini dari produk, harga hasil edit admin.
                OrderItemSnapshot::create([
                    'order_item_id' => $orderItem->id,
                    'product_id_audit' => $product->id,
                    'variant_id_audit' => $variant?->id,
                    'item_type' => $variant ? 'variant' : 'single',
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'variant_name' => $variant?->name,
                    'variant_sku' => $variant?->sku,
                    'base_price' => $item['price'],
                    'discount_amount' => 0,
                    'final_price' => $item['price'],
                    'qty' => $item['qty'],
                    'subtotal' => (float) $item['price'] * (int) $item['qty'],
                    'product_image_path' => $snapshotImages->copy($product->image_path, $order->no_order),
                    'variant_image_path' => $snapshotImages->copy($variant?->image_path, $order->no_order),
                    'weight_gram' => optional($variant)->weight_gram ?? $product->weight_gram,
                    'store_name' => $product->effectiveStore()?->name,
                    'ongkir_lokal_cn_idr' => 0,
                    'ongkir_cn_btm_idr' => 0,
                    'ongkir_btm_jkt_idr' => 0,
                    'ongkir_total_idr' => 0,
                    'snapshot_at' => now(),
                ]);

                // Refund qty per item dicatat lewat RefundService supaya muncul di modul refund
                // dan total pesanan ikut menyesuaikan (bukan menulis refunded_qty langsung).
                if ((int) ($item['refunded_qty'] ?? 0) > 0) {
                    $refundRows[$orderItem->id] = (int) $item['refunded_qty'];
                }
            }

            if ($refundRows !== []) {
                // historicalRecord: pesanan inject tidak punya record pembayaran
                // (uang lama di luar sistem) — pencatatan qty refund historis
                // tidak kena guard/cap pembayaran terverifikasi (aturan A revisi).
                app(RefundService::class)->refundItems($order, $refundRows, 'Refund qty (inject order lama)', $admin, historicalRecord: true);
            }

            $refundAmount = (float) ($data['refund_amount'] ?? 0);
            if ($refundAmount > 0) {
                Refund::create([
                    'order_id' => $order->id,
                    'type' => $refundAmount >= $total ? Refund::TYPE_FULL : Refund::TYPE_PARTIAL,
                    'method' => 'manual',
                    'amount' => $refundAmount,
                    'reason' => 'Kelebihan bayar (inject order lama)',
                    'status' => Refund::STATUS_COMPLETED,
                    'requested_by' => $adminId,
                    'handled_by' => $adminId,
                    'completed_at' => now(),
                ]);
            }

            return $order;
        });

        AdminLog::record($request->user(), 'create', 'Order', $order->id, null, [
            'user_id' => $user->id,
            'status' => $data['status'],
            'tanggal_order' => $data['tanggal_order'] ?? (string) $order->created_at,
            'items' => count($data['items']),
        ], 'Inject order lama '.$order->no_order);

        // PRD 38: admin event spesifik.
        app(Ga4EventService::class)->track('inject_data_used', [
            'no_order' => $order->no_order,
        ]);

        return redirect()->route('office.orders.show', $order)->with('status', 'Order lama diinjeksi.');
    }

    /**
     * Tandai voucher terpakai dengan guard status=active (pola sama dengan CheckoutService).
     */
    private function markVoucherUsed(UserVoucher $userVoucher, Order $order): void
    {
        $updated = UserVoucher::query()
            ->where('id', $userVoucher->id)
            ->where('status', UserVoucher::STATUS_ACTIVE)
            ->lockForUpdate()
            ->update([
                'status' => UserVoucher::STATUS_USED_AT_CHECKOUT,
                'order_id' => $order->id,
                'used_at' => now(),
            ]);

        if ($updated === 0) {
            throw ValidationException::withMessages([
                'user_voucher_id' => 'Voucher sudah dipakai.',
            ]);
        }
    }
}
