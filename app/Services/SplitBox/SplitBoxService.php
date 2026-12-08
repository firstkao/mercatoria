<?php

namespace App\Services\SplitBox;

use App\Models\AdminNotification;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemSplitAllocation;
use App\Models\OrderStatus;
use App\Models\Payment;
use App\Models\Product;
use App\Models\SplitBox;
use App\Models\SplitBoxBatch;
use App\Models\SplitBoxBatchSlot;
use App\Models\SplitBoxSlot;
use App\Models\User;
use App\Services\Admin\AdminNotificationService;
use App\Services\Order\OrderStatusService;
use App\Services\Payment\RefundService;
use App\Services\User\UserNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SplitBoxService
{
    public const CART_PURGED_MESSAGE = 'Maaf, slot karakter di keranjangmu telah terjual ke pembeli lain.';

    /**
     * Validasi modifier: jumlah karakter normal harus cukup untuk memenuhi semua modifier.
     *
     * @param  array<int, array{slot: SplitBoxSlot, qty: int}>  $lines
     */
    public function validatePair(array $lines): bool
    {
        $modifierNeeded = 0;
        $normalCount = 0;

        foreach ($lines as $line) {
            $qty = (int) $line['qty'];
            $modifier = $this->getModifier($line['slot']);

            if ($modifier > 0) {
                $modifierNeeded += $modifier * $qty;
            } else {
                $normalCount += $qty;
            }
        }

        return $normalCount >= $modifierNeeded;
    }

    /**
     * Ambil modifier dari attribute value yang terkait dengan variant slot ini.
     */
    private function getModifier(SplitBoxSlot $slot): int
    {
        $variant = $slot->variant;
        if (! $variant) {
            return 0;
        }

        return (int) $variant->attributeValues()
            ->where('modifier', '>', 0)
            ->max('modifier');
    }

    public function assertOrderPairsValid(Order $order): void
    {
        $items = $order->items()->whereNotNull('split_box_slot_id')->with('splitBoxSlot.variant.attributeValues')->get();

        foreach ($items->groupBy('bundle_group_id') as $bundleItems) {
            $lines = $bundleItems->map(fn (OrderItem $item) => ['slot' => $item->splitBoxSlot, 'qty' => $item->qty])->all();

            if (! $this->validatePair($lines)) {
                throw ValidationException::withMessages([
                    'proof' => 'Syarat Split Box belum terpenuhi (karakter + butuh pasangan normal).',
                ]);
            }
        }
    }

    public function validateUniformPricing(Product $product): bool
    {
        $variants = $product->variants()->get();

        if ($variants->count() <= 1) {
            return true;
        }

        $prices = $variants->pluck('price_rmb')->map(fn ($p) => (string) ($p ?? ''))->unique();
        $weights = $variants->pluck('weight_gram')->map(fn ($w) => (string) ($w ?? ''))->unique();

        return $prices->count() === 1 && $weights->count() === 1;
    }

    public function lockSlotsForOrder(Order $order): bool
    {
        return DB::transaction(function () use ($order) {
            $items = $order->items()
                ->whereNotNull('split_box_slot_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                return true;
            }

            $allocations = [];
            $reserved = [];

            foreach ($items as $item) {
                $allocation = $this->allocateFifo($item->split_box_slot_id, $item->qty, $reserved);

                if ($allocation === null) {
                    return false;
                }

                foreach ($allocation as [$batchSlot, $usedQty]) {
                    $reserved[$batchSlot->id] = ($reserved[$batchSlot->id] ?? 0) + $usedQty;
                }
                $allocations[] = [$item, $allocation];
            }

            foreach ($allocations as [$item, $allocation]) {
                // PRD 49.10 FIFO lintas kloter: satu item boleh terisi gabungan
                // beberapa kloter. Slot/batch pertama jadi "utama" di kolom
                // order_items.split_box_batch_slot_id (kompatibel tampilan lama).
                $primary = $allocation[0];
                $seenSlots = [];

                foreach ($allocation as [$batchSlot, $usedQty]) {
                    $batchSlot->increment('qty_taken', $usedQty);
                    OrderItemSplitAllocation::create([
                        'order_item_id' => $item->id,
                        'split_box_batch_slot_id' => $batchSlot->id,
                        'qty' => $usedQty,
                    ]);
                    $this->markBatchFullIfSoldOut($batchSlot->batch);

                    $seenSlots[] = $batchSlot->slot;
                }

                $item->update(['split_box_batch_slot_id' => $primary[0]->id]);
                $item->snapshot?->update([
                    'split_batch_no' => $primary[0]->batch->batch_no,
                ]);

                foreach (array_unique($seenSlots, SORT_REGULAR) as $slot) {
                    $this->cancelUnsatisfiablePendingOrders($slot, $order);
                    $this->purgeUnfulfillableCarts($slot, $order->user_id);
                }
            }

            // PRD 49.10: setiap slot terkunci, cek deadlock / stok habis dan
            // buka Kloter N+1 otomatis bila masih dalam batas max_auto_batches.
            $firstSlot = $items->first()->splitBoxSlot;
            if ($firstSlot?->split_box_id) {
                $this->maybeAutoOpenBatch(SplitBox::findOrFail($firstSlot->split_box_id));
            }

            return true;
        });
    }

    public function releaseSlotsForOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $items = $order->items()
                ->whereNotNull('split_box_batch_slot_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($items as $item) {
                // PRD 49.10: item bisa terisi lintas beberapa kloter — lepas
                // sesuai baris alokasi di tabel jembatan.
                $allocations = OrderItemSplitAllocation::query()
                    ->where('order_item_id', $item->id)
                    ->with('batchSlot.batch')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($allocations as $allocation) {
                    $batchSlot = $allocation->batchSlot;

                    if ($batchSlot && $batchSlot->qty_taken > 0) {
                        $batchSlot->decrement('qty_taken', min($allocation->qty, $batchSlot->qty_taken));

                        if ($batchSlot->batch?->status === SplitBoxBatch::STATUS_FULL) {
                            $batchSlot->batch->update(['status' => SplitBoxBatch::STATUS_OPEN]);
                        }
                    }
                }

                OrderItemSplitAllocation::where('order_item_id', $item->id)->delete();
                $item->update(['split_box_batch_slot_id' => null]);
                $item->snapshot?->update(['split_batch_no' => null]);
            }
        });
    }

    /**
     * Tutup kloter (PRD 49.11). Return = jumlah order terdampak: pembayaran
     * terverifikasi → PERMINTAAN refund (transfer manual); tanpa verifikasi →
     * dibatalkan ala slot_sold (koin/voucher dikembalikan); status denda/hangus
     * → dibiarkan untuk keputusan admin (bell, tanpa perubahan status).
     */
    public function closeBatchAndRefund(SplitBoxBatch $batch, User $admin): int
    {
        return DB::transaction(function () use ($batch, $admin) {
            // Re-cek status dengan baris batch TERKUNCI — dua admin yang menutup
            // kloter yang sama serentak tidak boleh membuat refund ganda
            // (temuan audit run-1 splitbox-service.closeBatchAndRefund.
            // no-batch-lock.duplicate-refund-race; disiplin complete()).
            $batch = SplitBoxBatch::query()->whereKey($batch->id)->lockForUpdate()->first() ?? $batch;

            if (! in_array($batch->status, [SplitBoxBatch::STATUS_OPEN, SplitBoxBatch::STATUS_FULL], true)) {
                return 0;
            }

            $batchSlotIds = SplitBoxBatchSlot::where('batch_id', $batch->id)->pluck('id');

            // PRD 49.10: item bisa terisi lintas kloter — order terdampak = yang
            // slot utamanya di kloter ini ATAU punya alokasi parsial di sini.
            $orderIds = OrderItem::whereIn('split_box_batch_slot_id', $batchSlotIds)
                ->pluck('order_id')
                ->merge(
                    OrderItemSplitAllocation::whereIn('split_box_batch_slot_id', $batchSlotIds)
                        ->pluck('order_item_id')
                        ->pipe(fn ($ids) => OrderItem::whereIn('id', $ids)->pluck('order_id'))
                )
                ->unique();

            $batch->update([
                'status' => $orderIds->isEmpty() ? SplitBoxBatch::STATUS_CLOSED : SplitBoxBatch::STATUS_CANCELLED,
            ]);

            $orders = Order::whereIn('id', $orderIds)->orderBy('id')->lockForUpdate()->get();

            $refunds = app(RefundService::class);
            $refunded = 0;
            $cancelled = 0;
            $needAdmin = 0;

            foreach ($orders as $order) {
                // Order TANPA pembayaran terverifikasi (mis. bukti baru diunggah, belum
                // diverifikasi) tidak punya dasar refund — cap RefundService akan menolak,
                // dan dulu hal itu membuat SEKALI tutup kloter gagal total (rollback
                // seluruh transaksi), sembari verifikasi bukti order itu terblokir oleh
                // refund request-nya sendiri. Perlakukan ala slot_sold (PRD 49.6):
                // koin/voucher dikembalikan, order PembayaranGagal, slotnya ikut
                // dilepas — bukan uang direfund.
                $hasVerifiedPayment = $order->payments()
                    ->where('status', Payment::STATUS_VERIFIED)
                    ->where('type', '!=', Payment::TYPE_REFUND)
                    ->exists();

                if (! $hasVerifiedPayment) {
                    // Pembatalan ala slot_sold hanya sah dari jalur pembayaran
                    // (MenungguPembayaran/Ditahan → PembayaranGagal). Status jalur
                    // khusus (mis. MenungguDenda dengan bukti denda masih pending,
                    // atau Hangus) TIDAK punya transisi ke PembayaranGagal — paksaan
                    // akan melempar InvalidOrderTransitionException dan merollback
                    // seluruh tutup kloter lagi. Untuk itu: tandai lewat bell, biarkan
                    // admin memutuskan lewat jalurnya masing-masing.
                    $canCancel = OrderStatus::tryFrom($order->status)?->canTransitionTo(OrderStatus::PembayaranGagal->value) ?? false;

                    if ($canCancel) {
                        $order->update(['cancel_reason' => Order::CANCEL_SLOT_SOLD]);

                        app(OrderStatusService::class)->changeStatus(
                            $order,
                            OrderStatus::PembayaranGagal->value,
                            'admin',
                            'Kloter ditutup tidak terpenuhi'
                        );

                        $cancelled++;
                    } else {
                        $needAdmin++;
                    }

                    continue;
                }

                // Order yang SUDAH punya refund pending (mis. customer mengajukan
                // duluan) tidak boleh di-request lagi — guard baru di request() akan
                // melempar dan merollback seluruh tutup kloter. Lewati: refund-nya
                // sudah antre di jalur masing-masing.
                if ($order->refunds()->where('status', \App\Models\Refund::STATUS_REQUESTED)->exists()) {
                    $needAdmin++;

                    continue;
                }

                // Order yang sudah Dana Dikembalikan tidak punya apa-apa lagi untuk
                // direfund — lewati senyap.
                if ($order->status === \App\Models\OrderStatus::DanaDikembalikan->value) {
                    continue;
                }

                try {
                    $refunds->requestFull($order, 'Slot split box tidak terpenuhi', $admin);
                } catch (\Illuminate\Validation\ValidationException) {
                    // Audit ronde 15: order yang pernah direfund parsial punya sisa
                    // refundable < tagihan penuh — cap menolak. Jangan biarkan satu
                    // order merollback seluruh tutup kloter; serahkan ke admin.
                    $needAdmin++;

                    continue;
                }

                app(UserNotificationService::class)->notify(
                    $order->user,
                    'split_batch_cancelled',
                    'Kloter Split Box dibatalkan, refund sedang diproses Admin.',
                    '/profile/orders/'.$order->no_order
                );
                $refunded++;
            }

            if ($cancelled > 0 || $needAdmin > 0) {
                app(AdminNotificationService::class)->notify(
                    'split_batch_cancelled',
                    'Tutup kloter #'.$batch->batch_no.' SplitBox #'.$batch->split_box_id.': '.
                        ($cancelled > 0 ? $cancelled.' order tanpa pembayaran terverifikasi dibatalkan (koin/voucher dikembalikan). ' : '').
                        ($needAdmin > 0 ? $needAdmin.' order di status denda/hangus — proses manual di detail pesanan.' : ''),
                    '/office/split-boxes/'.$batch->split_box_id.'/batches'
                );
            }

            return $refunded + $cancelled + $needAdmin;
        });
    }

    /**
     * PRD 49.10 FIFO lintas kloter: ambil stok dari kloter paling awal dulu,
     * sisa kebutuhan lanjut ke kloter berikutnya. Return list
     * [SplitBoxBatchSlot, qtyTerisi] sesuai urutan batch_no, atau null bila
     * total stok lintas semua kloter terbuka kurang.
     *
     * @return list<array{0: SplitBoxBatchSlot, 1: int}>|null
     */
    private function allocateFifo(int $slotId, int $qty, array $reserved = []): ?array
    {
        $candidates = SplitBoxBatchSlot::query()
            ->where('slot_id', $slotId)
            ->whereHas('batch', fn ($q) => $q->where('status', SplitBoxBatch::STATUS_OPEN))
            ->with('batch')
            // P1 #4: urutan akuisisi lock harus deterministik (orderBy id)
            // supaya dua upload bersamaan tidak saling tunggu — pola yang sama
            // dengan tiga query ber-lock lain di file ini (21 Nov 2026).
            // Pengurutan FIFO per batch_no tetap dilakukan setelah fetch.
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->sortBy(fn (SplitBoxBatchSlot $batchSlot) => $batchSlot->batch->batch_no);

        $plan = [];
        $remaining = $qty;

        foreach ($candidates as $batchSlot) {
            if ($remaining <= 0) {
                break;
            }

            $available = $batchSlot->availableQty() - ($reserved[$batchSlot->id] ?? 0);

            if ($available <= 0) {
                continue;
            }

            $used = min($remaining, $available);
            $plan[] = [$batchSlot, $used];
            $remaining -= $used;
        }

        if ($remaining > 0) {
            return null;
        }

        return $plan;
    }

    private function markBatchFullIfSoldOut(?SplitBoxBatch $batch): void
    {
        if (! $batch || $batch->status !== SplitBoxBatch::STATUS_OPEN) {
            return;
        }

        $hasStock = SplitBoxBatchSlot::where('batch_id', $batch->id)->whereColumn('qty_taken', '<', 'qty_total')->exists();

        if (! $hasStock) {
            $batch->update(['status' => SplitBoxBatch::STATUS_FULL]);
        }
    }

    private function cancelUnsatisfiablePendingOrders(SplitBoxSlot $slot, Order $trigger): void
    {
        $remaining = $this->remainingStock($slot->id);

        $candidateItems = OrderItem::query()
            ->where('split_box_slot_id', $slot->id)
            ->whereHas('order', fn ($q) => $q->where('status', OrderStatus::MenungguPembayaran->value))
            ->where('order_id', '!=', $trigger->id)
            ->with('order')
            ->orderBy('created_at')
            ->get();

        $statuses = app(OrderStatusService::class);

        foreach ($candidateItems as $item) {
            if ($remaining >= $item->qty) {
                $remaining -= $item->qty;

                continue;
            }

            $order = $item->order;
            $order->update(['cancel_reason' => Order::CANCEL_SLOT_SOLD]);

            $statuses->changeStatus(
                $order,
                OrderStatus::PembayaranGagal->value,
                'system',
                'slot_sold'
            );
        }
    }

    private function purgeUnfulfillableCarts(SplitBoxSlot $slot, int $exceptUserId): void
    {
        $remaining = $this->remainingStock($slot->id);

        $bundles = Cart::where('variant_id', $slot->variant_id)
            ->where('user_id', '!=', $exceptUserId)
            ->whereNotNull('bundle_group_id')
            ->distinct()
            ->pluck('bundle_group_id');

        foreach ($bundles as $bundleId) {
            $carts = Cart::where('bundle_group_id', $bundleId)->get();

            $needed = $carts->sum(fn ($c) => $c->variant_id === $slot->variant_id ? $c->qty : 0);

            if ($needed > $remaining) {
                $user = $carts->first()->user;
                Cart::where('bundle_group_id', $bundleId)->delete();

                app(UserNotificationService::class)->notify(
                    $user,
                    'split_cart_purged',
                    self::CART_PURGED_MESSAGE,
                    '/cart'
                );
            }
        }
    }

    private function remainingStock(int $slotId): int
    {
        return SplitBoxBatchSlot::query()
            ->where('slot_id', $slotId)
            ->whereHas('batch', fn ($q) => $q->where('status', SplitBoxBatch::STATUS_OPEN))
            ->get()
            ->sum(fn ($s) => $s->availableQty());
    }

    /**
     * PRD 49.10: saat slot terkunci, bila stok Normal tersisa < kebutuhan pair
     * minimum seluruh karakter Hot yang tersisa (deadlock), atau seluruh slot
     * habis, buka Kloter N+1 otomatis — dibatasi max_auto_batches. Setiap
     * kloter hasil auto-open mengirim notifikasi Admin (berarti perlu beli
     * box baru). Lewat batas, Admin yang memutuskan (notif 1x/hari).
     *
     * Wajib dipanggil di DALAM transaksi lockSlotsForOrder (row lock kloter).
     */
    private function maybeAutoOpenBatch(SplitBox $splitBox): void
    {
        $slots = $splitBox->slots()->with('variant.attributeValues')->get();

        if ($slots->isEmpty()) {
            return;
        }

        $openSlots = SplitBoxBatchSlot::query()
            ->whereIn('slot_id', $slots->pluck('id'))
            ->whereHas('batch', fn ($q) => $q->where('split_box_id', $splitBox->id)->where('status', SplitBoxBatch::STATUS_OPEN))
            ->get()
            ->groupBy('slot_id');

        $normalRemaining = 0;
        $hotRemaining = 0;
        $allEmpty = true;

        foreach ($slots as $slot) {
            $available = $openSlots->get($slot->id, collect())->sum(fn ($s) => $s->availableQty());

            if ($available > 0) {
                $allEmpty = false;
            }

            $modifier = $this->getModifier($slot);

            if ($modifier > 0) {
                $hotRemaining += $available * $modifier;
            } else {
                $normalRemaining += $available;
            }
        }

        $deadlock = $normalRemaining < $hotRemaining;

        if (! $deadlock && ! $allEmpty) {
            return;
        }

        $max = (int) ($splitBox->max_auto_batches ?? 3);
        $opened = (int) ($splitBox->auto_open_batch ?? 0);

        if ($opened < $max) {
            $batch = SplitBoxBatch::create([
                'split_box_id' => $splitBox->id,
                'batch_no' => ($splitBox->batches()->max('batch_no') ?? 0) + 1,
                'status' => SplitBoxBatch::STATUS_OPEN,
                'is_auto_opened' => true,
            ]);

            foreach ($slots as $slot) {
                SplitBoxBatchSlot::create([
                    'batch_id' => $batch->id,
                    'slot_id' => $slot->id,
                    'qty_total' => $slot->qty_per_box,
                    'qty_taken' => 0,
                ]);
            }

            $splitBox->increment('auto_open_batch');

            app(AdminNotificationService::class)->notify(
                'splitbox_auto_open',
                'Kloter #'.$batch->batch_no.' SplitBox #'.$splitBox->id.' dibuka otomatis ('.
                    ($deadlock ? 'stok normal tidak cukup untuk pasangan karakter hot' : 'seluruh slot habis').
                    ') — perlu membeli box baru.',
                '/office/split-boxes'
            );

            return;
        }

        // Lewat batas: Admin yang memutuskan. Notifikasi 1x per hari per box
        // supaya tidak spam tiap slot terkunci.
        $title = 'SplitBox #'.$splitBox->id.' deadlock/stok habis, batas auto-open ('.$max.' kloter) tercapai — butuh keputusan Admin';

        $alreadyNotified = AdminNotification::query()
            ->where('type', 'splitbox_auto_open_limit')
            ->where('title', $title)
            ->whereDate('created_at', today())
            ->exists();

        if (! $alreadyNotified) {
            app(AdminNotificationService::class)->notify(
                'splitbox_auto_open_limit',
                $title,
                '/office/split-boxes'
            );
        }
    }
}
