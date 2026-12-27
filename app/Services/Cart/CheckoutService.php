<?php

namespace App\Services\Cart;

use App\Models\ActivityLog;
use App\Models\Cart;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemSnapshot;
use App\Models\OrderStatus;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\SplitBoxSlot;
use App\Models\User;
use App\Models\UserVoucher;
use App\Notifications\OrderCreatedNotification;
use App\Services\Admin\AdminNotificationService;
use App\Services\Order\OrderStatusService;
use App\Services\Order\RajaOngkirService;
use App\Services\Order\ShippingCalculatorService;
use App\Services\Order\SnapshotImageService;
use App\Services\Seo\Ga4EventService;
use App\Services\SplitBox\SplitBoxService;
use App\Services\User\CoinWalletService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(
        private ShippingCalculatorService $shipping,
        private CoinWalletService $coins,
        private RajaOngkirService $rajaOngkir,
    ) {}

    /**
     * Buat pesanan dari item keranjang terpilih (PRD 16.1 / 21).
     *
     * Satu transaksi DB: order + order_items + order_item_snapshots (freeze harga,
     * ongkir 3 komponen, berat, nama store) + potong koin / pakai voucher + bersihkan cart.
     * Gagal di tengah = semua batal (tidak ada order setengah jadi).
     *
     * @param  array<int, int>  $cartItemIds
     * @param  array{platform: string, scheme: string, payment_method: string, discount_type?: ?string, coin_amount?: ?int, user_voucher_id?: ?int, customer_note?: ?string}  $data
     */
    public function placeOrder(User $user, array $cartItemIds, array $data): Order
    {
        // PRD §52 v4.21: koin, voucher, split box, dan DP MATI untuk SEMUA status
        // Sócio (pending/aktif/ditangguhkan) — keputusan pemilik, bukan hanya aktif;
        // harga khusus baru berjalan untuk aktif (lihat kalkulator diskon).
        $isReseller = Customer::where('user_id', $user->id)
            ->whereNotNull('reseller_status')
            ->where('reseller_status', '!=', 'none')
            ->exists();
        // Jaring pengaman kedua: walaupun CheckoutRequest sudah menolak
        // platform=manual + scheme=dp dengan pesan jelas, jalur lain (API,
        // retry lama, atau pemanggil langsung) tetap dinormalkan ke FP supaya
        // order kurir tidak pernah tersimpan sebagai cicilan.
        if (($data['platform'] ?? null) === Order::PLATFORM_MANUAL) {
            $data['scheme'] = 'fp';
        }

        if ($isReseller) {
            $data['scheme'] = 'fp';
            // Koin & voucher bukan benefit Sócio (keputusan pemilik).
            $data['discount_type'] = null;
            $data['coin_amount'] = null;
            $data['user_voucher_id'] = null;
        }

        return DB::transaction(function () use ($user, $cartItemIds, $data, $isReseller) {
            $carts = Cart::query()
                ->with(['product.game.defaultStore', 'product.store', 'variant'])
                ->where('user_id', $user->id)
                ->whereIn('id', $cartItemIds)
                ->lockForUpdate()
                ->get();

            if ($carts->count() !== count($cartItemIds)) {
                throw ValidationException::withMessages([
                    'cart_item_ids' => 'Item keranjang tidak valid.',
                ]);
            }

            if ($carts->contains(fn (Cart $cart) => ! $cart->product?->is_active)) {
                throw ValidationException::withMessages([
                    'cart_item_ids' => 'Ada produk di keranjang yang sudah tidak tersedia. Hapus dari keranjang lalu coba lagi.',
                ]);
            }

            // Stok boolean: 'kosong' bisa berubah setelah item masuk keranjang.
            $soldOut = $carts->first(
                fn (Cart $cart) => (optional($cart->variant)->availability ?? optional($cart->product)->availability) !== 'tersedia'
            );

            if ($soldOut) {
                throw ValidationException::withMessages([
                    'cart_item_ids' => 'Ada item di keranjang yang stoknya sedang kosong. Hapus dari keranjang lalu coba lagi.',
                ]);
            }

            // Guard DB hanya menolak metode yang ADA lalu dinonaktifkan admin — tabel
            // ini bisa kosong (env test tanpa PaymentMethodSeeder), jadi kode tak dikenal
            // tidak bisa ditolak di sini. Validasi kode yang sesungguhnya ada di
            // CheckoutRequest ('in:bca,qris,shopeepay').
            if (PaymentMethod::where('code', $data['payment_method'])->where('is_active', false)->exists()) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Metode pembayaran tidak tersedia.',
                ]);
            }

            $lines = $carts->map(fn (Cart $cart) => [
                'cart' => $cart,
                'pricing' => $this->shipping->calculateItemShipping($cart->product, $cart->variant),
            ]);

            // PRD §52: order reseller tidak ikut split box (satu kotak per item).
            $slotsByVariant = $isReseller
                ? collect()
                : SplitBoxSlot::whereIn('variant_id', $carts->pluck('variant_id')->filter()->unique())
                    ->with('variant.attributeValues')
                    ->get()
                    ->unique('variant_id')
                    ->keyBy('variant_id');

            if (! $isReseller) {
                $this->validateSplitBoxPairs($carts, $slotsByVariant);
            }

            $subtotal = (float) $lines->sum(fn ($line) => $line['pricing']['final_price_bersih'] * $line['cart']->qty);

            [$discountType, $discountAmount, $coinSpent, $userVoucher] = $this->resolveDiscount($user, $data, $subtotal);

            // Kurir manual (JNE) saja yang membawa berat & courier: order
            // marketplace tidak dihitung ongkir kirimnya sama sekali, jadi
            // beratnya sengaja 0 supaya tidak terbaca sebagai tarif yang hilang.
            $isManual = $data['platform'] === Order::PLATFORM_MANUAL;
            $weightGram = $isManual
                ? $this->shipping->totalWeightGram($lines->map(fn ($line) => [
                    'weight_gram' => $line['pricing']['weight_gram'] ?? 0,
                    'qty' => $line['cart']->qty,
                ])->all())
                : 0;

            // Ongkir dihitung ulang dari tarif server, BUKAN dari angka kiriman
            // browser: kalau nominal dari klien dipercaya, siapa pun bisa
            // checkout dengan ongkir Rp 1. Pilihan kurir hanya menentukan tarif
            // mana yang diambil dari daftar hasil API.
            $quote = $isManual
                ? $this->rajaOngkir->quote(
                    $this->rajaOngkir->resolveDestinationId(
                        $user->kode_pos,
                        $user->kecamatan,
                        $user->kota,
                    ),
                    $weightGram,
                    $data['shipping_service'] ?? null,
                )
                : ['cost' => 0.0, 'option' => null, 'options' => [], 'groups' => []];

            // Tolak order yang minta kurir tapi tarifnya tidak bisa dipastikan.
            // Membiarkannya lewat berarti order terbuat dengan ongkir 0 dan
            // selisihnya ditanggung toko tanpa jejak.
            //
            // Pengecualian: selama RajaOngkir belum dikonfigurasi admin, sistem
            // kembali ke perilaku lama (ongkir ditagih admin terpisah) supaya
            // toko yang belum mengisi ID tujuan asal tidak jadi tidak bisa
            // menerima pesanan sama sekali.
            if ($isManual && ($data['shipping_service'] ?? null) !== null && $this->rajaOngkir->isConfigured() && $quote['option'] === null) {
                throw ValidationException::withMessages([
                    'shipping_service' => 'Ongkir untuk alamat ini belum bisa dihitung. Pilih ulang layanan pengiriman, atau hubungi admin.',
                ]);
            }

            $shippingCost = (float) $quote['cost'];
            $insuranceCost = $this->shipping->insuranceCost($subtotal, $discountAmount, $data['platform'], $isManual ? ($data['courier'] ?? 'jne') : null);

            $totals = $this->shipping->calculateCheckoutTotal(
                $lines->map(fn ($line) => [
                    'final_price_bersih' => $line['pricing']['final_price_bersih'],
                    'qty' => $line['cart']->qty,
                ])->all(),
                $discountAmount,
                $data['scheme'],
                $data['platform'],
                $data['payment_method'],
                $shippingCost,
                $insuranceCost,
            );

            $order = Order::create([
                'user_id' => $user->id,
                'no_order' => generate_order_number(),
                'status' => OrderStatus::MenungguPembayaran->value,
                'scheme' => $data['scheme'],
                'platform' => $data['platform'],
                'courier' => $isManual ? ($data['courier'] ?? Order::COURIER_JNE) : null,
                'courier_service' => $quote['option']['service'] ?? null,
                'shipping_etd' => $quote['option']['etd'] ?? null,
                'shipping_cost' => $totals['shipping_cost'],
                'insurance_cost' => $totals['insurance_cost'],
                'insurance_percent' => $isManual ? $this->rajaOngkir->insurancePercentFor($data['courier'] ?? 'jne') : null,
                'weight_gram' => $weightGram,
                // Berat yang benar-benar dikirim ke kurir: sudah dikali faktor
                // btm→jkt dan dibulatkan ke atas per kg. Disimpan terpisah supaya
                // label gudang tetap mencetak angka yang ditagih kurir, sementara
                // berat produk CN tetap bisa ditelusuri dari `weight_gram`.
                'billable_weight_gram' => $isManual
                    ? $this->rajaOngkir->billableWeight($weightGram)
                    : 0,
                // Alamat kirim dibekukan dari profil saat order dibuat HANYA untuk
                // kurir manual: label pengiriman & invoice membaca kolom ini, dan
                // alamat setelah checkout bisa berubah tanpa mengubah resi lama.
                // Marketplace tidak dikirim admin, jadi kolomnya dibiarkan kosong.
                'shipping_address' => $isManual ? $user->alamat : null,
                'shipping_phone' => $isManual ? $user->no_hp : null,
                'shipping_province' => $isManual ? $user->provinsi : null,
                'shipping_city' => $isManual ? $user->kota : null,
                'shipping_district' => $isManual ? $user->kecamatan : null,
                'shipping_postal_code' => $isManual ? $user->kode_pos : null,
                'payment_method' => $data['payment_method'],
                'subtotal' => $totals['subtotal'],
                'discount_type' => $discountType,
                'discount_amount' => $totals['discount'],
                'coin_spent' => $coinSpent,
                'user_voucher_id' => $userVoucher?->id,
                'total' => $totals['total_barang'],
                'fee_qris' => $totals['fee_qris'],
                'tagihan_web' => $totals['tagihan_web'],
                'estimasi_co_marketplace' => $totals['estimasi_co_marketplace'] ?? null,
                'fee_co_marketplace' => $totals['fee_co_marketplace'] ?? null,
                'customer_note' => $data['customer_note'] ?? null,
                'bonus_note' => $data['bonus_note'] ?? null,
                'payment_deadline_at' => now()->addHours((int) setting('payment_deadline_hours', 24)),
            ]);

            // Timeline order dibuat ditulis lewat satu pintu service (event + status).
            app(OrderStatusService::class)->recordOrderCreated($order);

            foreach ($lines as $line) {
                $cart = $line['cart'];
                $splitSlot = $cart->variant_id ? $slotsByVariant->get($cart->variant_id) : null;
                $splitRole = null;

                if ($splitSlot) {
                    // P1 #3 audit: role hot/normal dibekukan di snapshot (PRD 49.4)
                    // supaya jejak audit pair Split Box tidak hilang.
                    $modifier = (int) $splitSlot->variant?->attributeValues->max('modifier');
                    $splitRole = $modifier > 0 ? 'hot' : 'normal';
                }

                $item = OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $cart->product_id,
                    'variant_id' => $cart->variant_id,
                    'qty' => $cart->qty,
                    'weight_gram' => $isManual ? (int) ($line['pricing']['weight_gram'] ?? 0) : 0,
                    'bundle_group_id' => $cart->bundle_group_id,
                    'split_box_slot_id' => $splitSlot?->id,
                ]);

                OrderItemSnapshot::create([
                    'order_item_id' => $item->id,
                    'product_id_audit' => $cart->product_id,
                    'variant_id_audit' => $cart->variant_id,
                    'item_type' => $cart->variant_id ? 'variant' : 'single',
                    'bundle_group_id' => $cart->bundle_group_id,
                    'split_role' => $splitRole,
                    'product_name' => $cart->product->name,
                    'product_sku' => $cart->product->sku,
                    'variant_name' => $cart->variant?->name,
                    'variant_sku' => $cart->variant?->effectiveSku() ?: $cart->product->sku,
                    'base_price' => $line['pricing']['base_price_bersih'],
                    'discount_amount' => $line['pricing']['discount_amount'],
                    'final_price' => $line['pricing']['final_price_bersih'],
                    'qty' => $cart->qty,
                    'subtotal' => $line['pricing']['final_price_bersih'] * $cart->qty,
                    'product_image_path' => $this->copySnapshotImage($cart->product->image_path, $order->no_order),
                    'variant_image_path' => $this->copySnapshotImage($cart->variant?->image_path, $order->no_order),
                    'weight_gram' => $line['pricing']['weight_gram'],
                    'store_name' => $line['pricing']['store_name'],
                    'ongkir_lokal_cn_idr' => $line['pricing']['ongkir_lokal_cn_idr'],
                    'ongkir_cn_btm_idr' => $line['pricing']['ongkir_cn_btm_idr'],
                    'ongkir_btm_jkt_idr' => $line['pricing']['ongkir_btm_jkt_idr'],
                    'ongkir_total_idr' => $line['pricing']['ongkir_total_idr'],
                    'snapshot_at' => now(),
                ]);
            }

            if ($coinSpent > 0) {
                $this->coins->debitForOrder($user, $coinSpent, $order);
            }

            if ($userVoucher) {
                $this->markVoucherUsed($userVoucher, $order);

                // PRD 38: voucher dipakai di checkout.
                app(Ga4EventService::class)->track('use_voucher', [
                    'no_order' => $order->no_order,
                ]);
            }

            Cart::whereIn('id', $carts->pluck('id'))->delete();

            // Email konfirmasi order (PRD 37 — 3 mailer). Template DB `order_created`
            // meng-override; kill-switch pause_customer_emails menahan lewat
            // listener MessageSending + mencatat suppressed_maintenance (PRD 24.5).
            $user->notify(new OrderCreatedNotification($order));

            // PRD 41.1: bell admin — order baru (user checkout).
            app(AdminNotificationService::class)->notify(
                'order_baru',
                'Order baru #'.$order->no_order,
                '/office/orders/'.$order->no_order
            );

            return $order;
        });
    }

    /**
     * PRD 16.1: fee QRIS/marketplace bisa diganti SEBELUM maupun SESUDAH
     * "Buat Pesanan". Order masih menunggu pembayaran dan belum punya
     * bukti bayar (pending/verified) — fee dihitung ulang dengan nilai
     * subtotal & diskon yang sudah di-freeze, jadi harga barang tidak
     * berubah sama sekali.
     *
     * @param  array{platform: string, scheme: string, payment_method: string}  $data
     */
    public function updatePaymentOptions(User $user, Order $order, array $data): Order
    {
        return DB::transaction(function () use ($user, $order, $data) {
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->user_id !== $user->id) {
                abort(403);
            }

            // PRD §52: Sócio tidak pernah bisa beralih ke DP.
            if ($data['scheme'] === 'dp' && Customer::where('user_id', $user->id)
                ->whereNotNull('reseller_status')->where('reseller_status', '!=', 'none')->exists()) {
                throw ValidationException::withMessages([
                    'scheme' => 'Order reseller hanya menerima pembayaran lunas penuh di muka.',
                ]);
            }

            // Guard paraitas placeOrder: metode yang usai dinonaktifkan admin
            // tidak boleh dicap via ganti opsi pembayaran (temuan audit run-2).
            if (PaymentMethod::where('code', $data['payment_method'])->where('is_active', false)->exists()) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Metode pembayaran tidak tersedia.',
                ]);
            }

            if ($order->status !== OrderStatus::MenungguPembayaran->value) {
                throw ValidationException::withMessages([
                    'status' => 'Pilihan pembayaran hanya bisa diubah saat order masih menunggu pembayaran.',
                ]);
            }

            $hasActivePayment = $order->payments()
                ->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_VERIFIED])
                ->lockForUpdate()
                ->exists();

            if ($hasActivePayment) {
                throw ValidationException::withMessages([
                    'status' => 'Bukti bayar sudah dikirim — hubungi admin untuk perubahan.',
                ]);
            }

            $totals = $this->shipping->calculateCheckoutTotal(
                [['final_price_bersih' => (float) $order->subtotal, 'qty' => 1]],
                (float) $order->discount_amount,
                $data['scheme'],
                $data['platform'],
                $data['payment_method'],
            );

            $order->forceFill([
                'platform' => $data['platform'],
                'scheme' => $data['scheme'],
                'payment_method' => $data['payment_method'],
                'total' => $totals['total_barang'],
                'fee_qris' => $totals['fee_qris'],
                'tagihan_web' => $totals['tagihan_web'],
                'estimasi_co_marketplace' => $totals['estimasi_co_marketplace'] ?? null,
                'fee_co_marketplace' => $totals['fee_co_marketplace'] ?? null,
            ])->save();

            // Timeline: perubahan opsi pembayaran tercatat sebagai event.
            app(OrderStatusService::class)->recordEvent(
                $order,
                OrderStatusLog::CODE_PAYMENT_OPTIONS_CHANGED,
                $user,
                'Ubah opsi pembayaran ('.$data['platform'].' / '.$data['scheme'].' / '.$data['payment_method'].')',
            );

            ActivityLog::record('edit_payment_options', 'Ubah opsi pembayaran '.$order->no_order, ['no_order' => $order->no_order]);

            return $order->refresh();
        });
    }

    /**
     * Validasi pair Split Box per bundle (PRD 49.2 / 49.9 — dijalankan ulang di checkout).
     *
     * @param  Collection<int, Cart>  $carts
     */
    private function validateSplitBoxPairs($carts, $slotsByVariant): void
    {
        $bundles = $carts->filter(fn (Cart $cart) => $cart->bundle_group_id !== null)->groupBy('bundle_group_id');

        $splitBoxService = app(SplitBoxService::class);

        foreach ($bundles as $bundleId => $bundleCarts) {
            $bundleSize = Cart::where('user_id', $bundleCarts->first()->user_id)
                ->where('bundle_group_id', $bundleId)
                ->count();

            if ($bundleSize !== $bundleCarts->count()) {
                throw ValidationException::withMessages([
                    'cart_item_ids' => 'Item paket Split Box harus di-checkout bersama.',
                ]);
            }

            $lines = [];

            foreach ($bundleCarts as $cart) {
                $slot = $slotsByVariant->get($cart->variant_id);

                if ($slot) {
                    $lines[] = ['slot' => $slot, 'qty' => $cart->qty];
                }
            }

            if ($lines !== [] && ! $splitBoxService->validatePair($lines)) {
                throw ValidationException::withMessages([
                    'cart_item_ids' => 'Syarat Split Box belum terpenuhi (karakter + butuh pasangan karakter normal).',
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: ?string, 1: float, 2: int, 3: ?UserVoucher}
     */
    private function resolveDiscount(User $user, array $data, float $subtotal): array
    {
        $type = $data['discount_type'] ?? null;

        if ($type === Order::DISCOUNT_COIN) {
            $amount = (int) ($data['coin_amount'] ?? 0);
            $max = (int) $this->shipping->maxCoinDiscount($subtotal);

            if ($amount <= 0 || $amount > $max) {
                throw ValidationException::withMessages([
                    'coin_amount' => "Maksimal koin yang bisa dipakai {$max} (5% dari subtotal).",
                ]);
            }

            return [Order::DISCOUNT_COIN, (float) $amount, $amount, null];
        }

        if ($type === Order::DISCOUNT_VOUCHER) {
            $userVoucher = UserVoucher::query()
                ->where('user_id', $user->id)
                ->where('id', $data['user_voucher_id'] ?? 0)
                ->lockForUpdate()
                ->first();

            if (! $userVoucher || ! $userVoucher->isUsable()) {
                throw ValidationException::withMessages([
                    'user_voucher_id' => 'Voucher tidak dapat digunakan.',
                ]);
            }

            if ($subtotal < (float) $userVoucher->voucher->min_belanja) {
                throw ValidationException::withMessages([
                    'user_voucher_id' => 'Subtotal belum memenuhi minimum belanja voucher.',
                ]);
            }

            return [Order::DISCOUNT_VOUCHER, (float) $userVoucher->voucher->nominal, 0, $userVoucher];
        }

        return [null, 0.0, 0, null];
    }

    private function markVoucherUsed(UserVoucher $userVoucher, Order $order): void
    {
        // WHERE status='active' + lockForUpdate: percobaan kedua tidak mengubah apa pun.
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

    /**
     * PRD 46/13.6: snapshot gambar = COPY fisik ke order-snapshots/ (lihat SnapshotImageService).
     */
    private function copySnapshotImage(?string $imagePath, string $noOrder): ?string
    {
        return app(SnapshotImageService::class)->copy($imagePath, $noOrder);
    }
}
