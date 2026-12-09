<?php

namespace App\Services\Payment;

use App\Models\CoinTransaction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatus;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RefundItem;
use App\Models\User;
use App\Models\UserVoucher;
use App\Services\Admin\AdminNotificationService;
use App\Services\Order\OrderStatusService;
use App\Services\Product\SoldCountService;
use App\Services\User\CoinWalletService;
use App\Services\User\UserNotificationService;
use App\Services\User\UserTierService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RefundService
{
    public function __construct(
        private CoinWalletService $coins,
        private UserNotificationService $notifications,
    ) {}

    /**
     * Alasan refund tidak bisa diajukan (null = boleh). Dipakai admin & customer.
     */
    public function blockedReason(Order $order): ?string
    {
        if (! OrderStatus::tryFrom($order->status)?->canTransitionTo(OrderStatus::DanaDikembalikan->value)) {
            return 'Status pesanan saat ini tidak dapat direfund.';
        }

        if ($order->refunds()->where('status', Refund::STATUS_REQUESTED)->exists()) {
            return 'Masih ada permintaan refund yang belum diproses untuk pesanan ini.';
        }

        $hasVerifiedPayment = $order->payments()
            ->where('status', Payment::STATUS_VERIFIED)
            ->where('type', '!=', Payment::TYPE_REFUND)
            ->exists();

        return $hasVerifiedPayment ? null : 'Pesanan belum memiliki pembayaran terverifikasi.';
    }

    /**
     * PRD 22.4: customer meminta refund full; admin memproses lewat /office/refunds.
     */
    public function requestByCustomer(Order $order, string $reason, User $customer): Refund
    {
        return $this->request($order, Refund::TYPE_FULL, (float) $order->tagihan_web, $reason, $customer);
    }

    public function requestFull(Order $order, string $reason, User $admin): Refund
    {
        return $this->request($order, Refund::TYPE_FULL, (float) $order->tagihan_web, $reason, $admin);
    }

    public function requestPartial(Order $order, float $amount, string $reason, User $admin): Refund
    {
        return $this->request($order, Refund::TYPE_PARTIAL, $amount, $reason, $admin);
    }

    /**
     * Refund berbasis qty per baris item (WooCommerce-style).
     *
     * Baris order_items TIDAK dihapus & qty asli tidak diubah — hanya `refunded_qty`
     * yang bertambah. Nominal memakai harga snapshot saat order dibuat.
     *
     * Aturan final (diskusi pemilik 28 Nov 2026 — dipatenkan dari kasus nyata WC #321):
     * - Nilai refund per baris = harga bersih × qty − share diskon level-order
     *   PROPORSIONAL (koin + voucher digabung satu kuali; dipilih pemilik: proporsional,
     *   bukan rata per item, sama seperti Shopee/Lazada/Tokopedia).
     * - FP: uang keluar sebesar nilai refund. Koin/voucher share HANGUS untuk partial
     *   (kasus WC #321); refund FULL → koin kembali sebagai koin + voucher kembali aktif.
     * - DP: nilai refund = harga penuh (TANPA share — koin/voucher tidak direfund,
     *   keputusan pemilik "biar tidak repot"). Refund mengurangi sisa pelunasan dulu:
     *   sisa = total − refund − yang sudah dibayar. Sisa > 0 → uang TIDAK keluar,
     *   order lanjut (kasus barang habis); sisa < 0 → kelebihan kembali sebagai uang
     *   dan status → Dana Dikembalikan. Fee QRIS tidak ikut direfund.
     * - Total order (subtotal/total/tagihan_web) TIDAK dimutasi — refund tercatat di
     *   tabel refund; sisa pelunasan dihitung live dari pembayaran − refund.
     * - Cap (revisi aturan A, pemilik 4 Des 2026): order tanpa pembayaran
     *   terverifikasi tidak boleh direfund; uang yang keluar ≤ pembayaran
     *   terverifikasi − refund requested+completed (kredit ke sisa pelunasan
     *   tidak dihitung uang keluar). Dievaluasi dalam transaksi dengan lock
     *   baris order — konsisten dengan disiplin complete().
     *
     * @param  array<int, int>  $items  [order_item_id => qty yang direfund]
     */
    public function refundItems(Order $order, array $items, string $reason, User $admin, bool $historicalRecord = false): Refund
    {
        return DB::transaction(function () use ($order, $items, $reason, $admin, $historicalRecord) {
            // ATOMIC (uang): guard dievaluasi terhadap baris order yang DIKUNCI,
            // bukan snapshot luar transaksi — dua klik serentak tidak boleh lolos
            // dua kali (disiplin yang sama dengan complete()).
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->first() ?? $order;

            // Guard jalur refund lain (blockedReason) yang wajib juga di jalur item:
            // (1) tidak boleh ada permintaan refund pending — kalau request itu
            //     kemudian diselesaikan admin, uang keluar dua kali;
            // (2) order yang sudah Dana Dikembalikan tidak boleh direfund lagi —
            //     semua jalur refund penuh (complete/directRefund)
            //     berakhir di status ini, jadi ini menyekat refund kedua atas
            //     uang yang sama (double payout + reversal tier ganda).
            // (3) order yang belum pernah punya pembayaran terverifikasi tidak
            //     boleh direfund — aturan A revisi pemilik 4 Des 2026
            //     ("masa belum bayar kita suruh refund"), mencabut aturan A
            //     lama 28 Nov 2026 (commit c3470a6). Pengecualian: pencatatan
            //     historis inject order (uang lama di luar sistem).
            if ($order->refunds()->where('status', Refund::STATUS_REQUESTED)->exists()) {
                throw ValidationException::withMessages([
                    'items' => 'Masih ada permintaan refund yang belum diproses untuk pesanan ini.',
                ]);
            }

            if ($order->status === OrderStatus::DanaDikembalikan->value) {
                throw ValidationException::withMessages([
                    'items' => 'Pesanan sudah direfund penuh (status Dana Dikembalikan).',
                ]);
            }

            if (! $historicalRecord && ! $order->payments()
                ->where('status', Payment::STATUS_VERIFIED)
                ->where('type', '!=', Payment::TYPE_REFUND)
                ->exists()) {
                throw ValidationException::withMessages([
                    'items' => 'Pesanan belum memiliki pembayaran terverifikasi.',
                ]);
            }

            $locked = $order->items()->with('snapshot')->lockForUpdate()->get()->keyBy('id');

            $rows = [];

            foreach ($items as $itemId => $qty) {
                $qty = (int) $qty;
                if ($qty <= 0) {
                    continue;
                }

                $item = $locked->get((int) $itemId);

                if (! $item) {
                    throw ValidationException::withMessages(['items' => 'Baris pesanan tidak ditemukan.']);
                }

                if ($qty > $item->refundableQty()) {
                    throw ValidationException::withMessages([
                        'items' => "Jumlah refund melebihi sisa untuk {$item->snapshot?->product_name}.",
                    ]);
                }

                $unitPrice = (float) ($item->snapshot?->final_price);
                $amount = $unitPrice * $qty;

                $rows[] = ['item' => $item, 'qty' => $qty, 'amount' => $amount];
            }

            if ($rows === []) {
                throw ValidationException::withMessages(['items' => 'Pilih minimal satu item untuk direfund.']);
            }

            // Subtotal ASLI (semua item, qty penuh) — basis share yang stabil.
            $originalSubtotal = $locked->sum(
                fn (OrderItem $item): float => (float) ($item->snapshot?->final_price) * (int) $item->qty
            );
            $orderDiscount = (float) $order->discount_amount;
            $isDp = $order->scheme === 'dp';

            foreach ($rows as $i => $row) {
                // DP: tanpa share — harga penuh (pemilik: koin/voucher tidak direfund di DP).
                // FP: harga bersih − share diskon proporsional.
                $share = (! $isDp && $originalSubtotal > 0 && $orderDiscount > 0)
                    ? $orderDiscount * ($row['amount'] / $originalSubtotal)
                    : 0.0;

                $rows[$i]['refund_amount'] = max(0.0, round($row['amount'] - $share, 2));
            }

            $refundValue = (float) array_sum(array_column($rows, 'refund_amount'));

            // Uang yang benar-benar keluar:
            // - FP: penuh sebesar nilai refund.
            // - DP: dikredit ke sisa pelunasan dulu; kelebihan barulah uang kembali.
            // Dihitung SEBELUM mutasi refunded_qty — refund yang ditolak cap
            // tidak boleh meninggalkan jejak.
            $cash = $refundValue;

            if ($isDp) {
                $paid = (float) $order->payments()
                    ->whereIn('status', [Payment::STATUS_VERIFIED])
                    ->whereIn('type', [Payment::TYPE_DP, Payment::TYPE_SETTLEMENT, Payment::TYPE_FULL])
                    ->sum('amount');
                $sisa = max(0.0, (float) $order->total - $paid);
                $cash = max(0.0, $refundValue - $sisa);
            }

            // Cap (aturan A revisi pemilik 4 Des 2026): uang yang keluar tidak
            // boleh melebihi sisa pembayaran terverifikasi − refund
            // (requested+completed). Refund DP yang cuma dikredit ke sisa
            // pelunasan (tanpa uang keluar) tidak kena cap — semantik
            // "barang habis → order lanjut" tetap hidup. Pencatatan historis
            // inject order tidak kena cap (uang lama di luar sistem).
            if (! $historicalRecord && $cash > 0) {
                $paidVerified = (float) $order->payments()
                    ->where('status', Payment::STATUS_VERIFIED)
                    ->where('type', '!=', Payment::TYPE_REFUND)
                    ->sum('amount');
                $alreadyRefunded = (float) $order->refunds()
                    ->whereIn('status', [Refund::STATUS_REQUESTED, Refund::STATUS_COMPLETED])
                    ->sum('amount');
                $refundable = max(0.0, $paidVerified - $alreadyRefunded);

                if ($isDp) {
                    // Refund DP berbasis harga PENUH bisa menghasilkan "kelebihan"
                    // fiktif di atas uang yang benar-benar masuk kalau order
                    // dipotong koin/voucher (koin hangus, bukan uang) — temuan
                    // audit run-1 refundItems.dp-gross-price-basis. Uang keluar
                    // dipotong ke sisa pembayaran terverifikasi, bukan ditolak:
                    // refund tetap tercatat sesuai aturan penuh, uangnya realistis.
                    $cash = min($cash, $refundable);
                } elseif ($cash > $refundable) {
                    throw ValidationException::withMessages([
                        'items' => 'Total refund melebihi sisa pembayaran terverifikasi (Rp '
                            .number_format($refundable, 0, ',', '.').').',
                    ]);
                }
            }

            foreach ($rows as $row) {
                $row['item']->increment('refunded_qty', $row['qty']);
            }

            $itemsAfter = $order->items()->with('snapshot')->get();
            $fullyRefunded = $itemsAfter->every(fn (OrderItem $item): bool => $item->refundableQty() === 0);

            // Refund FULL di FP → koin kembali sebagai koin + voucher kembali aktif.
            // DP → koin/voucher hangus (tidak pernah direfund, keputusan pemilik).
            if ($fullyRefunded && ! $isDp) {
                $this->returnDiscounts($order);
            }

            $note = $reason;

            if ($isDp && $cash < $refundValue) {
                $note = $reason.' — dikredit ke sisa pelunasan'.
                    ($cash > 0 ? ', kelebihan Rp '.number_format($cash, 0, ',', '.').' dikembalikan' : ' (tanpa uang keluar)');
            }

            $refund = Refund::create([
                'order_id' => $order->id,
                'type' => $fullyRefunded ? Refund::TYPE_FULL : Refund::TYPE_PARTIAL,
                'method' => 'manual',
                'amount' => $refundValue,
                'reason' => $note,
                'status' => Refund::STATUS_COMPLETED,
                'requested_by' => $admin->id,
                'handled_by' => $admin->id,
                'completed_at' => now(),
            ]);

            foreach ($rows as $row) {
                RefundItem::create([
                    'refund_id' => $refund->id,
                    'order_item_id' => $row['item']->id,
                    'qty' => $row['qty'],
                    'amount' => $row['refund_amount'],
                ]);
            }

            // PRD 50: refund harus ikut mereversal nilai order yang dihitung ke tier.
            // Full refund memakai jalur status (side effect changeStatus yang menghitung
            // reversal penuh); partial refund tidak boleh memindah status order yang
            // masih berjalan, jadi reversal-nya dilakukan langsung sesuai nominal.
            $canMoveToRefunded = OrderStatus::tryFrom($order->status)
                ?->canTransitionTo(OrderStatus::DanaDikembalikan->value) ?? false;

            // Status → Dana Dikembalikan hanya kalau (1) semua item habis direfund, atau
            // (2) DP dan uang benar-benar keluar (sisa pelunasan jebol). Partial lain:
            // status tetap (kasus WC #321 — "Sedang diproses" tidak berubah).
            $moveToRefunded = ($fullyRefunded || ($isDp && $cash > 0)) && $canMoveToRefunded;

            if ($moveToRefunded) {
                app(OrderStatusService::class)->changeStatus(
                    $order,
                    OrderStatus::DanaDikembalikan->value,
                    'admin',
                    $reason
                );
            } else {
                app(UserTierService::class)->uncount($order, $fullyRefunded ? null : $refundValue);
            }

            // Umpan pemilik 5 Des: qty yang direfund mengurangi hitungan terjual produk.
            app(SoldCountService::class)->syncForOrder($order);

            return $refund;
        });
    }

    /**
     * Refund langsung (WooCommerce-style): nominal + metode → status completed dalam satu langkah.
     */
    public function directRefund(Order $order, float $amount, string $method, string $reason, User $admin): Refund
    {
        return DB::transaction(function () use ($order, $amount, $method, $reason, $admin) {
            // Re-cek cap di dalam transaksi (baris order terkunci) — cek controller
            // di luar transaksi saja rawan check-then-act (temuan audit run-1 LOW).
            $this->assertRefundCapWithinTransaction($order, $amount);
            $full = $amount >= (float) $order->tagihan_web;

            if ($full) {
                $this->returnDiscounts($order);
            }

            $refund = Refund::create([
                'order_id' => $order->id,
                'type' => $full ? Refund::TYPE_FULL : Refund::TYPE_PARTIAL,
                'method' => $method,
                'amount' => $amount,
                'reason' => $reason,
                'status' => Refund::STATUS_COMPLETED,
                'requested_by' => $admin->id,
                'handled_by' => $admin->id,
                'completed_at' => now(),
            ]);

            // Order yang sudah Selesai bersifat terminal: statusnya tidak bisa pindah ke
            // Dana Dikembalikan, tetapi nilai order tetap harus dilepas dari tier.
            $canMoveToRefunded = OrderStatus::tryFrom($order->status)
                ?->canTransitionTo(OrderStatus::DanaDikembalikan->value) ?? false;

            if ($canMoveToRefunded) {
                app(OrderStatusService::class)->changeStatus(
                    $order,
                    OrderStatus::DanaDikembalikan->value,
                    'admin',
                    $reason
                );
            } else {
                app(UserTierService::class)->uncount($order, $full ? null : $amount);
            }

            $this->notifications->notify(
                $order->user,
                'refund_completed',
                $this->completedMessage($order),
                '/profile/orders/'.$order->no_order
            );

            return $refund;
        });
    }

    public function complete(Refund $refund, User $admin): Refund
    {
        if ($refund->status !== Refund::STATUS_REQUESTED) {
            throw new \RuntimeException('Refund sudah diproses sebelumnya.');
        }

        // ATOMIC (uang): koin/voucher + status refund + status order + notif — satu transaksi.
        return DB::transaction(function () use ($refund, $admin) {
            // Re-cek dengan row lock: dua klik "selesai" serentak tidak boleh lolos dua kali.
            if (Refund::query()->whereKey($refund->id)->lockForUpdate()->value('status') !== Refund::STATUS_REQUESTED) {
                throw new \RuntimeException('Refund sudah diproses sebelumnya.');
            }

            $order = $refund->order;

            // Re-cek cap uang di dalam transaksi (baris order terkunci): nominal refund
            // ini (dikluar dari alreadyRefunded — jangan menghitung dirinya sendiri)
            // tidak boleh melebihi sisa pembayaran terverifikasi. Menutup skenario dua
            // refund request serentak yang kemudian diselesaikan berurutan.
            $this->assertRefundCapWithinTransaction($order, (float) $refund->amount, $refund->id);

            // PRD 9.3/34: hanya Full Refund yang mengembalikan koin/voucher; Partial Refund → hangus.
            // Dikembalikan SEBELUM status dana_dikembalikan (jalur terpisah dari DiscountForfeitureService).
            if ($refund->type === Refund::TYPE_FULL) {
                $this->returnDiscounts($order);
            }

            $refund->update([
                'status' => Refund::STATUS_COMPLETED,
                'handled_by' => $admin->id,
                'completed_at' => now(),
            ]);

            app(OrderStatusService::class)->changeStatus(
                $order,
                OrderStatus::DanaDikembalikan->value,
                'admin',
                'Refund selesai'
            );

            $this->notifications->notify(
                $order->user,
                'refund_completed',
                $this->completedMessage($order),
                '/profile/orders/'.$order->no_order
            );

            return $refund->refresh();
        });
    }

    public function reject(Refund $refund, string $reason, User $admin): Refund
    {
        if ($refund->status !== Refund::STATUS_REQUESTED) {
            throw new \RuntimeException('Refund sudah diproses sebelumnya.');
        }

        $order = $refund->order;

        DB::transaction(function () use ($refund, $reason, $admin): void {
            if (Refund::query()->whereKey($refund->id)->lockForUpdate()->value('status') !== Refund::STATUS_REQUESTED) {
                throw new \RuntimeException('Refund sudah diproses sebelumnya.');
            }

            $refund->update([
                'status' => Refund::STATUS_REJECTED,
                'rejection_reason' => $reason,
                'handled_by' => $admin->id,
            ]);
        });

        $this->notifications->notify(
            $order->user,
            'refund_rejected',
            'Refund pesanan #'.$order->no_order.' ditolak. Alasan: '.$reason,
            '/profile/orders/'.$order->no_order
        );

        return $refund->refresh();
    }

    private function request(Order $order, string $type, float $amount, string $reason, User $admin): Refund
    {
        return DB::transaction(function () use ($order, $type, $amount, $reason, $admin): Refund {
            // Audit ronde 10: guard blockedReason harus SAH juga di dalam lock —
            // check-then-act di controller bisa lolos dua request pending untuk satu
            // order (dua admin klik bareng), dan request() juga dipanggil dari
            // jalur tanpa pemeriksaan (tutup kloter split box). Sama seperti
            // disiplin refundItems(). Guard Diletakkan SEBELUM cap-check supaya
            // pesan yang keluar selalu penyebab utamanya (pending, bukan cap).
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->first() ?? $order;

            if ($locked->refunds()->where('status', Refund::STATUS_REQUESTED)->exists()) {
                throw ValidationException::withMessages([
                    'amount' => 'Masih ada permintaan refund yang belum diproses untuk pesanan ini.',
                ]);
            }

            if ($locked->status === OrderStatus::DanaDikembalikan->value) {
                throw ValidationException::withMessages([
                    'amount' => 'Pesanan sudah direfund penuh (status Dana Dikembalikan).',
                ]);
            }

            if (! $locked->payments()
                ->where('status', Payment::STATUS_VERIFIED)
                ->where('type', '!=', Payment::TYPE_REFUND)
                ->exists()) {
                throw ValidationException::withMessages([
                    'amount' => 'Pesanan belum memiliki pembayaran terverifikasi.',
                ]);
            }

            // Re-cek cap di dalam transaksi (baris order terkunci) — dua sesi admin
            // yang bikin request serentak tidak boleh lolos berduaan melampaui
            // sisa pembayaran terverifikasi (temuan audit run-1 LOW).
            $this->assertRefundCapWithinTransaction($order, $amount);

            $refund = Refund::create([
                'order_id' => $order->id,
                'type' => $type,
                'amount' => $amount,
                'reason' => $reason,
                'status' => Refund::STATUS_REQUESTED,
                'requested_by' => $admin->id,
            ]);

            // PRD 41.1: bell admin — refund request.
            app(AdminNotificationService::class)->notify(
                'refund_request',
                'Refund #'.$order->no_order.' diminta',
                '/office/orders/'.$order->no_order
            );

            $this->notifications->notify(
                $order->user,
                'refund_requested',
                'Refund pesanan #'.$order->no_order.' sedang diproses.',
                '/profile/orders/'.$order->no_order
            );

            return $refund;
        });
    }

    /**
     * Keputusan refund: koin (debit checkout) & voucher DIPAKAI KEMBALI — bukan salah user.
     * Idempotent: koin hanya dikredit sekali per order; voucher hanya yang masih used_at_checkout.
     */
    /**
     * Cap refund (aturan A revisi, pemilik 4 Des 2026): total refund
     * (requested+completed) tidak boleh melebihi pembayaran terverifikasi.
     * WAJIB dipanggil DI DALAM transaksi — baris order dikunci lalu cap
     * dihitung ulang dari data terkunci, jadi dua sesi admin yang submit
     * serentak tidak bisa lolos berduaan (menutup race check-then-act
     * temuan audit run-1 LOW; disiplin yang sama dengan complete()).
     *
     * @param  int|null  $excludeRefundId  id refund yang sedang diselesaikan
     *                                     (complete()) — nominalnya sendiri
     *                                     tidak boleh ikut terhitung dua kali.
     */
    private function assertRefundCapWithinTransaction(Order $order, float $amount, ?int $excludeRefundId = null): void
    {
        $locked = Order::query()->whereKey($order->id)->lockForUpdate()->first() ?? $order;

        $paid = (float) $locked->payments()
            ->where('status', Payment::STATUS_VERIFIED)
            ->where('type', '!=', Payment::TYPE_REFUND)
            ->sum('amount');
        $alreadyRefunded = (float) $locked->refunds()
            ->whereIn('status', [Refund::STATUS_REQUESTED, Refund::STATUS_COMPLETED])
            ->when($excludeRefundId !== null, fn ($q) => $q->where('id', '!=', $excludeRefundId))
            ->sum('amount');

        if ($amount > $paid - $alreadyRefunded) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal refund melebihi sisa pembayaran terverifikasi (Rp '
                    .number_format(max(0.0, $paid - $alreadyRefunded), 0, ',', '.').').',
            ]);
        }
    }

    private function returnDiscounts(Order $order): void
    {
        if ($order->coin_spent > 0) {
            $alreadyReturned = CoinTransaction::query()
                ->where('order_id', $order->id)
                ->where('type', CoinTransaction::TYPE_REFUND_RETURNED)
                ->exists();

            if (! $alreadyReturned) {
                // PRD 9.3: koin hasil refund mempertahankan masa berlaku asli —
                // pakai lot aktif paling cepat kedaluwarsa milik user. Kalau
                // semua lot sudah lewat (order terlalu lama), kasih masa berlaku baru.
                $earliestActiveLot = CoinTransaction::query()
                    ->where('user_id', $order->user_id)
                    ->where('amount', '>', 0)
                    ->where('expired_at', '>', now())
                    ->orderBy('expired_at')
                    ->first();

                $this->coins->credit(
                    $order->user,
                    (int) $order->coin_spent,
                    $order,
                    CoinTransaction::TYPE_REFUND_RETURNED,
                    'Pengembalian koin dari refund order '.$order->no_order,
                    $earliestActiveLot?->expired_at
                );
            }
        }

        if ($order->user_voucher_id) {
            UserVoucher::where('id', $order->user_voucher_id)
                ->where('status', UserVoucher::STATUS_USED_AT_CHECKOUT)
                ->update(['status' => UserVoucher::STATUS_ACTIVE, 'used_at' => null]);
        }
    }

    private function completedMessage(Order $order): string
    {
        $message = 'Refund pesanan #'.$order->no_order.' selesai. Dana sudah ditransfer.';

        $parts = [];
        if ($order->coin_spent > 0) {
            $parts[] = 'Koin dikembalikan';
        }
        if ($order->user_voucher_id) {
            $parts[] = 'Voucher dikembalikan';
        }

        return $parts ? $message.' '.implode(' & ', $parts).'.' : $message;
    }
}
