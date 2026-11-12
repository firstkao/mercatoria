<?php

namespace App\Services\Payment;

use App\Models\CoinTransaction;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Models\UserVoucher;
use App\Services\Admin\AdminNotificationService;
use App\Services\Order\OrderStatusService;
use App\Services\User\CoinWalletService;
use App\Services\User\UserNotificationService;
use Illuminate\Support\Facades\DB;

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
     * Refund langsung (WooCommerce-style): nominal + metode → status completed dalam satu langkah.
     */
    public function directRefund(Order $order, float $amount, string $method, string $reason, User $admin): Refund
    {
        return DB::transaction(function () use ($order, $amount, $method, $reason, $admin) {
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
                $this->coins->credit(
                    $order->user,
                    (int) $order->coin_spent,
                    $order,
                    CoinTransaction::TYPE_REFUND_RETURNED,
                    'Pengembalian koin dari refund order '.$order->no_order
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
