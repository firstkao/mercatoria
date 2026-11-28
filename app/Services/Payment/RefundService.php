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
     * @param  array<int, int>  $items  [order_item_id => qty yang direfund]
     */
    public function refundItems(Order $order, array $items, string $reason, User $admin): Refund
    {
        return DB::transaction(function () use ($order, $items, $reason, $admin) {
            $locked = $order->items()->with('snapshot')->lockForUpdate()->get()->keyBy('id');

            $rows = [];
            $amountTotal = 0.0;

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
                $amountTotal += $amount;
            }

            if ($rows === []) {
                throw ValidationException::withMessages(['items' => 'Pilih minimal satu item untuk direfund.']);
            }

            foreach ($rows as $row) {
                $row['item']->increment('refunded_qty', $row['qty']);
            }

            $itemsAfter = $order->items()->with('snapshot')->get();
            $subtotal = $itemsAfter->sum(
                fn (OrderItem $item): float => (float) ($item->snapshot?->final_price) * $item->refundableQty()
            );

            $oldTotal = (float) $order->total;
            $total = max(0, $subtotal - (float) $order->discount_amount);
            $tagihan = $oldTotal > 0 ? round((float) $order->tagihan_web * ($total / $oldTotal), 2) : 0.0;

            $order->update([
                'subtotal' => $subtotal,
                'total' => $total,
                'tagihan_web' => min($tagihan, $total),
            ]);

            $fullyRefunded = $itemsAfter->every(fn (OrderItem $item): bool => $item->refundableQty() === 0);

            if ($fullyRefunded) {
                $this->returnDiscounts($order);
            }

            $refund = Refund::create([
                'order_id' => $order->id,
                'type' => $fullyRefunded ? Refund::TYPE_FULL : Refund::TYPE_PARTIAL,
                'method' => 'manual',
                'amount' => $amountTotal,
                'reason' => $reason,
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
                    'amount' => $row['amount'],
                ]);
            }

            // PRD 50: refund harus ikut mereversal nilai order yang dihitung ke tier.
            // Full refund memakai jalur status (side effect changeStatus yang menghitung
            // reversal penuh); partial refund tidak boleh memindah status order yang
            // masih berjalan, jadi reversal-nya dilakukan langsung sesuai nominal.
            $canMoveToRefunded = OrderStatus::tryFrom($order->status)
                ?->canTransitionTo(OrderStatus::DanaDikembalikan->value) ?? false;

            if ($fullyRefunded && $canMoveToRefunded) {
                app(OrderStatusService::class)->changeStatus(
                    $order,
                    OrderStatus::DanaDikembalikan->value,
                    'admin',
                    $reason
                );
            } else {
                app(UserTierService::class)->uncount($order, $fullyRefunded ? null : $amountTotal);
            }

            return $refund;
        });
    }

    /**
     * Refund langsung (WooCommerce-style): nominal + metode → status completed dalam satu langkah.
     */
    public function directRefund(Order $order, float $amount, string $method, string $reason, User $admin): Refund
    {
        return DB::transaction(function () use ($order, $amount, $method, $reason, $admin) {
            $this->assertWithinPaidCap($order, $amount);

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
                '/orders/'.$order->no_order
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

            // Cap diecek ulang saat diproses: dua partial yang di-complete bersamaan
            // tidak boleh melewati total yang dibayar (dirinya sendiri dikecualikan
            // karena masih berstatus REQUESTED saat dihitung).
            $this->assertWithinPaidCap($order, (float) $refund->amount, $refund->id);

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
                '/orders/'.$order->no_order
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
            '/orders/'.$order->no_order
        );

        return $refund->refresh();
    }

    /**
     * Split box (PRD 49.11): refund full OTOMATIS saat kloter ditutup tidak terpenuhi —
     * langsung completed tanpa fase requested, cukup 1 notif "dana sudah dikembalikan".
     */
    public function autoFull(Order $order, string $reason, User $admin): Refund
    {
        // ATOMIC (uang): koin/voucher + record refund + status order + notif — satu transaksi.
        return DB::transaction(function () use ($order, $reason, $admin) {
            $this->returnDiscounts($order);

            $refund = Refund::create([
                'order_id' => $order->id,
                'type' => Refund::TYPE_FULL,
                'amount' => (float) $order->tagihan_web,
                'reason' => $reason,
                'status' => Refund::STATUS_COMPLETED,
                'requested_by' => $admin->id,
                'handled_by' => $admin->id,
                'completed_at' => now(),
            ]);

            app(OrderStatusService::class)->changeStatus(
                $order,
                OrderStatus::DanaDikembalikan->value,
                'admin',
                $reason
            );

            $this->notifications->notify(
                $order->user,
                'refund_completed',
                $this->completedMessage($order),
                '/orders/'.$order->no_order
            );

            return $refund;
        });
    }

    private function request(Order $order, string $type, float $amount, string $reason, User $admin): Refund
    {
        return DB::transaction(function () use ($order, $type, $amount, $reason, $admin): Refund {
            $this->assertWithinPaidCap($order, $amount);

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
                '/orders/'.$order->no_order
            );

            return $refund;
        });
    }

    /**
     * Cap refundable: total refund (requested + completed) tidak boleh melebihi
     * total pembayaran terverifikasi. Cek dijalankan SETELAH row lock order —
     * dua refund serentak terserialisasi, yang kedua melihat angka yang sudah
     * terisi. Order tanpa pembayaran terverifikasi (mis. refund kloter sebelum
     * bukti diverifikasi) dilewati: tidak ada uang yang bisa berlebih.
     */
    private function assertWithinPaidCap(Order $order, float $amount, ?int $exceptRefundId = null): void
    {
        Order::query()->whereKey($order->id)->lockForUpdate()->first();

        $paid = (float) $order->payments()
            ->where('status', Payment::STATUS_VERIFIED)
            ->where('type', '!=', Payment::TYPE_REFUND)
            ->sum('amount');

        if ($paid <= 0) {
            return;
        }

        $alreadyRefunded = (float) $order->refunds()
            ->whereIn('status', [Refund::STATUS_REQUESTED, Refund::STATUS_COMPLETED])
            ->when($exceptRefundId !== null, fn ($q) => $q->where('id', '!=', $exceptRefundId))
            ->sum('amount');

        if ($amount > max(0, $paid - $alreadyRefunded)) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal refund melebihi sisa pembayaran terverifikasi (Rp '.number_format(max(0, $paid - $alreadyRefunded), 0, ',', '.').').',
            ]);
        }
    }

    /**
     * Keputusan refund: koin (debit checkout) & voucher DIPAKAI KEMBALI — bukan salah user.
     * Idempotent: koin hanya dikredit sekali per order; voucher hanya yang masih used_at_checkout.
     */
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
