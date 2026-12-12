<?php

namespace App\Services\Order;

use App\Events\OrderStatusChanged;
use App\Exceptions\InvalidOrderTransitionException;
use App\Models\AdminLog;
use App\Models\CoinTransaction;
use App\Models\Crush;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Notifications\OrderStatusChangedNotification;
use App\Models\Refund;
use App\Models\User;
use App\Services\Product\SoldCountService;
use App\Services\Seo\Ga4EventService;
use App\Services\SplitBox\SplitBoxService;
use App\Services\User\CoinWalletService;
use App\Services\User\DiscountForfeitureService;
use App\Services\User\UserNotificationService;
use App\Services\User\UserTierService;
use Illuminate\Support\Facades\DB;

class OrderStatusService
{
    public function __construct(
        private DiscountForfeitureService $forfeiture,
        private CoinWalletService $coins,
    ) {}

    /**
     * Umpan pemilik 5 Des (menu Progress Item): hitung ulang status global dari status
     * item-nya (PRD 18: global = status item terendah). Aturan yang disepakati pemilik:
     * item boleh mundur, status global TIDAK — recompute hanya maju. Item tanpa status
     * dianggap mengikuti status global saat ini.
     *
     * Naik bertahap lewat changeStatus (satu pintu) supaya timeline, bell buyer, dan
     * side-effect tiap tahap lewat mekanisme yang sama dengan perubahan manual admin.
     * Loncatan >1 tahap (item langsung diset jauh ke depan) berjalan beberapa langkah
     * sah — masing-masing dapat baris timeline, sesuai pemetaan transisi PRD 18.
     */
    public function syncGlobalFromItems(Order $order, bool $notifyCustomer = false): ?OrderStatus
    {
        // $notifyCustomer = false di sini secara default: gerakan ITEM mengirim email
        // konteks-item (foto + nama barang) dari ProgressItemController — email level
        // pesanan akan dobel kalau ikut terkirim dari jalur sinkron ini.
        $order->loadMissing('items');

        $statuses = $order->items
            ->map(fn ($item) => $item->status ?? $order->status)
            ->all();

        $target = OrderStatus::from(OrderStatus::lowestOf($statuses));
        $current = OrderStatus::tryFrom($order->status);

        // Sama, mundur, atau status tidak dikenal → global tidak berubah.
        if ($current === null || $target->rank() <= $current->rank()) {
            return null;
        }

        $guard = 0;
        while ($guard++ < count(OrderStatus::LIFECYCLE)) {
            $order->refresh();
            $from = OrderStatus::tryFrom($order->status);

            if ($from === null || $from === $target) {
                break;
            }

            $next = $from->canTransitionTo($target->value)
                ? $target
                : $this->nextStepToward($from, $target);

            if ($next === null) {
                break; // tidak ada jalur sah — berhenti, jangan paksa
            }

            $this->changeStatus($order, $next, OrderStatusLog::ACTOR_ADMIN, notifyCustomer: $notifyCustomer);
        }

        return $target;
    }

    /** Tahap lifecycle berikutnya di arah target yang transisinya sah. */
    private function nextStepToward(OrderStatus $from, OrderStatus $target): ?OrderStatus
    {
        foreach (OrderStatus::LIFECYCLE as $value) {
            $candidate = OrderStatus::from($value);

            if ($candidate->rank() > $from->rank()
                && $candidate->rank() <= $target->rank()
                && $from->canTransitionTo($value)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Ubah status order lewat satu pintu (PRD 18) + tulis order_status_logs (PRD 18.6).
     *
     * Side-effect koin/voucher (PRD 9.2–9.3):
     * - pembayaran_gagal / hangus → forfeitUnpaidCheckoutDiscounts (hangus permanen, tanpa undo)
     * - pembayaran_diterima → +1.000 koin referee (pembayaran pertama terverifikasi)
     * - selesai → +3.000 koin referrer (order pertama referee) + 1% koin pembeli
     *
     * actor 'admin'/'user' hanya valid di HTTP context. Dari queue/cron gunakan
     * 'system', atau teruskan User secara eksplisit — jangan andalkan auth()->id().
     *
     * @param  string  $actor  user|admin|system (OrderStatusLog::ACTOR_*)
     *
     * @throws \RuntimeException bila transisi tidak sah
     */
    public function changeStatus(Order $order, OrderStatus|string $to, string $actor, ?string $note = null, bool $notifyCustomer = true): Order
    {
        $toValue = $to instanceof OrderStatus ? $to->value : $to;

        // Satu transaksi + row lock: dua admin/cron yang mengubah order bersamaan tidak lolos gate dua kali,
        // dan kegagalan side-effect membatalkan perubahan status.
        $from = DB::transaction(function () use ($order, $toValue, $actor, $note, $notifyCustomer): OrderStatus {
            // Gate membaca status terkini di DB (sumber kebenaran), bukan model yang mungkin stale.
            Order::query()->whereKey($order->id)->lockForUpdate()->first();
            $order->refresh();
            $from = OrderStatus::tryFrom($order->status);

            if (! $from) {
                throw new InvalidOrderTransitionException("Status order tidak dikenal: {$order->status}");
            }

            if (! $from->canTransitionTo($toValue)) {
                throw new InvalidOrderTransitionException("Transisi status tidak sah: {$order->status} → {$toValue}");
            }

            $order->status = $toValue;

            if ($toValue === OrderStatus::MenungguPelunasanPengambilan->value) {
                $order->pickup_deadline_at = now()->addDays((int) setting('late_penalty_pickup_days', 7));
            }

            // PRD 7.x/51: timestamp "keputus" tetap hangus_at walau order kembali ke Hangus dari Menunggu Denda.
            if ($toValue === OrderStatus::Hangus->value && $order->hangus_at === null) {
                $order->hangus_at = now();
            }

            if ($toValue === OrderStatus::MenungguPembayaran->value) {
                // Reset batas upload bukti (PRD 17.10 — setelah admin menolak).
                $order->payment_deadline_at = now()->addHours((int) setting('payment_deadline_hours', 24));
            }

            $order->save();

            // Satu-satunya tempat status + timeline ditulis: recordStatus().
            // Actor string (backend) diteruskan apa adanya supaya changed_by tetap utuh.
            $this->recordStatus($order, $toValue, null, $note, $actor);

            // PRD 43: perubahan status order → bell ke detail order.
            // Pembayaran gagal diberi alasan eksplisit: customer perlu tahu pesanannya
            // batal karena tenggat, bukan sekadar label status. Panjang tenggat dibaca
            // dari setting yang sama dengan CheckoutService supaya pesan tidak
            // berbohong ketika admin mengubah nilainya.
            $bellTitle = 'Status pesanan '.$order->no_order.' kini '.ucwords(str_replace('_', ' ', $toValue));

            if ($toValue === OrderStatus::PembayaranGagal->value) {
                $deadlineHours = (int) setting('payment_deadline_hours', 24);

                $bellTitle = 'Pesanan '.$order->no_order.' dibatalkan karena bukti bayar tidak diunggah dalam '.$deadlineHours.' jam.';

                if ((int) $order->coin_spent > 0 || $order->user_voucher_id) {
                    $bellTitle .= ' Koin/voucher yang dipakai hangus.';
                }
            }

            app(UserNotificationService::class)->notify(
                $order->user,
                'order_status',
                $bellTitle,
                '/profile/orders/'.$order->no_order
            );

            // Umpan pemilik 12 Des: email 'Status Pesanan Berubah' terkirim di setiap
            // perpindahan global yang digerakkan ADMIN/SISTEM (sebelumnya hanya bell).
            // Transisi yang dipicu pelanggan sendiri (unggah bukti → Ditahan) tidak
            // di-email — dia pelakunya, dia tahu. Jalur per-item mematikan flag ini
            // supaya tidak dobel kirim; pembeli menerima versi konteks-item
            // (foto + nama barang) dari sana.
            if ($notifyCustomer && $actor !== 'user') {
                $order->user->notify(new OrderStatusChangedNotification($order, $toValue));
            }

            $order->refresh();
            $this->applySideEffects($order, $toValue);

            return $from;
        });

        OrderStatusChanged::dispatch($order, $from->value, $toValue);

        // Umpan pemilik 5 Des: jumlah terjual produk (sold_count) ikut status —
        // order yang gagal/dana dikembalikan ditarik dari hitungan terlaris.
        app(SoldCountService::class)->syncForOrder($order);

        return $order;
    }

    /**
     * Umpan pemilik 5 Des: status "Selesai" berarti uang pelunasan sudah diterima
     * di marketplace — sistem mencatat pembayaran tipe settlement TERVERIFIKASI
     * secara otomatis (tanpa bukti; marketplace = sumber kebenaran). Nominal =
     * nilai barang (total − pembayaran terverifikasi), bukan nominal yang
     * dibayar customer termasuk fee. Idempotent: yang sudah ada settlement
     * tidak diduplikasi walau status maju-mundur.
     */
    private function recordSettlementOnCompletion(Order $order): void
    {
        $alreadySettled = Payment::query()
            ->where('order_id', $order->id)
            ->where('type', Payment::TYPE_SETTLEMENT)
            ->exists();

        // Hanya DP: pelunasan marketplace = sisa nilai barang. FP lunas penuh
        // lewat full payment — tidak ada settlement yang perlu dicatat.
        if ($alreadySettled || $order->scheme !== 'dp') {
            return;
        }

        $paidVerified = (float) $order->payments()
            ->where('status', Payment::STATUS_VERIFIED)
            ->sum('amount');
        $amount = (float) $order->total - $paidVerified;

        if ($amount < 0.01) {
            return; // tidak ada sisa (FP lunas penuh / sudah terbayar)
        }

        $admin = auth()->user();

        $payment = Payment::create([
            'order_id' => $order->id,
            'type' => Payment::TYPE_SETTLEMENT,
            'method' => $order->payment_method,
            'amount' => $amount,
            'file_path' => 'manual/settlement-'.$order->no_order,
            'status' => Payment::STATUS_VERIFIED,
            'verified_by' => $admin?->id,
            'verified_at' => now(),
            'uploaded_at' => now(),
        ]);

        if ($admin) {
            AdminLog::record($admin, 'create', 'Payment', $payment->id, null, ['amount' => $amount], 'Pelunasan otomatis (status Selesai)');
        }
    }

    /**
     * Catat pembuatan order: event "Order Dibuat" + status awal, dua baris dalam SATU transaksi.
     */
    public function recordOrderCreated(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $this->recordEvent($order, OrderStatusLog::CODE_ORDER_CREATED, null, null, OrderStatusLog::ACTOR_SYSTEM);
            $this->recordStatus($order, $order->status, null, null, OrderStatusLog::ACTOR_SYSTEM);
        });
    }

    /**
     * Tulis baris EVENT. Actor di-resolve dari auth() (atau $actorType eksplisit untuk jalur backend).
     * Idempotent: event terakhir dengan code sama → skip (cegah double-submit).
     * $oncePerOrder = true → event hanya dicatat sekali per order (skip walau ada status row di antaranya).
     * $forceNew = true → selalu buat baris baru, dedupe dilewati — untuk event yang tiap
     * kejadiannya MEMANG berbeda walau code-nya sama (pergerakan item per item, umpan
     * pemilik 6 Des: move item A lalu item B tanpa status row di antaranya tidak boleh
     * menimpa event item A dgn nama/badge item B).
     */
    public function recordEvent(Order $order, string $code, ?User $actor = null, ?string $note = null, ?string $actorType = null, bool $oncePerOrder = false, bool $forceNew = false, ?int $orderItemId = null): OrderStatusLog
    {
        // Event sekali-per-order (mis. discount_forfeited) — skip kalau sudah ada,
        // walau ada status row di antaranya (mis. hangus → hangus_permanen).
        if (! $forceNew) {
            if ($oncePerOrder) {
                $existing = OrderStatusLog::query()
                    ->where('order_id', $order->id)
                    ->where('kind', OrderStatusLog::KIND_EVENT)
                    ->where('code', $code)
                    ->latest('id')
                    ->first();

                if ($existing !== null) {
                    return $existing;
                }
            } else {
                $lastEvent = OrderStatusLog::query()
                    ->where('order_id', $order->id)
                    ->where('kind', OrderStatusLog::KIND_EVENT)
                    ->latest('id')
                    ->first();

                // Skip HANYA kalau event terakhir ini juga log terakhir keseluruhan
                // (tidak ada status row setelahnya). Kasus upload → ditolak → upload ulang:
                // ada status row setelah event pertama, jadi event kedua TETAP dicatat.
                $lastLog = OrderStatusLog::query()
                    ->where('order_id', $order->id)
                    ->latest('id')
                    ->first();

                if ($lastEvent !== null
                    && $lastEvent->code === $code
                    && $lastLog !== null
                    && $lastLog->id === $lastEvent->id) {
                    return $lastEvent;
                }
            }
        }

        [$resolvedType, $actorId] = $this->resolveActor($actor, $actorType);

        return OrderStatusLog::create([
            'order_id' => $order->id,
            'order_item_id' => $orderItemId,
            'kind' => OrderStatusLog::KIND_EVENT,
            'code' => $code,
            'label' => $this->eventLabel($code),
            'status' => null,
            'actor_type' => $resolvedType,
            'actor_id' => $actorId,
            'changed_by' => $resolvedType,
            'note' => $note,
        ]);
    }

    /**
     * Tulis baris STATUS. Actor di-resolve dari auth() (atau $actorType eksplisit untuk jalur backend).
     */
    public function recordStatus(Order $order, OrderStatus|string $status, ?User $actor = null, ?string $note = null, ?string $actorType = null): OrderStatusLog
    {
        $value = $status instanceof OrderStatus ? $status->value : $status;
        [$resolvedType, $actorId] = $this->resolveActor($actor, $actorType);

        return OrderStatusLog::create([
            'order_id' => $order->id,
            'kind' => OrderStatusLog::KIND_STATUS,
            'code' => OrderStatusLog::statusCode($value),
            'label' => $this->statusLabel($value),
            'status' => $value,
            'actor_type' => $resolvedType,
            'actor_id' => $actorId,
            'changed_by' => $resolvedType,
            'note' => $note,
        ]);
    }

    /**
     * @return array{0: string, 1: ?int}
     */
    private function resolveActor(?User $actor, ?string $actorType): array
    {
        // Jalur $actorType (string backend yang sudah tahu aktornya, mis. changeStatus):
        // - 'system' (cron/queue/auto) → actor_id NULL (system tidak punya user id).
        // - 'admin'/'user' → WAJIB HTTP context (auth tersedia) supaya actor_id terisi.
        //   Tidak pernah dipanggil dari cron/queue.
        if ($actorType !== null) {
            return [
                $actorType,
                $actorType === OrderStatusLog::ACTOR_SYSTEM ? null : auth()->id(),
            ];
        }

        $actor ??= auth()->user();

        if ($actor === null) {
            return [OrderStatusLog::ACTOR_SYSTEM, null];
        }

        return [
            $actor->isAdmin() ? OrderStatusLog::ACTOR_ADMIN : OrderStatusLog::ACTOR_USER,
            $actor->id,
        ];
    }

    private function statusLabel(string $status): string
    {
        // Label timeline "Ditahan" sengaja lebih spesifik daripada badge config.
        if ($status === OrderStatus::Ditahan->value) {
            return 'Menunggu Verifikasi Admin';
        }

        return order_status_label($status);
    }

    private function eventLabel(string $code): string
    {
        return match ($code) {
            OrderStatusLog::CODE_ORDER_CREATED => 'Order Dibuat',
            OrderStatusLog::CODE_ITEM_STATUS => 'Item Ada Pergerakan',
            OrderStatusLog::CODE_PAYMENT_PROOF_UPLOADED => 'Mengunggah Bukti Bayar',
            OrderStatusLog::CODE_DISCOUNT_FORFEITED => 'Koin/Voucher Hangus',
            OrderStatusLog::CODE_PAYMENT_OPTIONS_CHANGED => 'Ubah Opsi Pembayaran',
            OrderStatusLog::CODE_ORDER_DATE_CHANGED => 'Ubah Tanggal Order',
            OrderStatusLog::CODE_SHIPPING_PULLED => 'Tarik Alamat dari Profil',
            default => ucwords(str_replace('_', ' ', $code)),
        };
    }

    private function applySideEffects(Order $order, string $toValue): void
    {
        if ($toValue === OrderStatus::Selesai->value) {
            $this->recordSettlementOnCompletion($order);
        }

        if (in_array($toValue, [OrderStatus::PembayaranGagal->value, OrderStatus::Hangus->value, OrderStatus::HangusPermanen->value], true)) {
            $this->forfeiture->forfeitUnpaidCheckoutDiscounts($order);
        }

        if ($toValue === OrderStatus::PembayaranGagal->value && $order->cancel_reason === Order::CANCEL_SLOT_SOLD) {
            app(UserNotificationService::class)->notify(
                $order->user,
                'split_slot_sold',
                'Order '.$order->no_order.' batal otomatis karena slot sudah diambil user lain.',
                '/profile/orders/'.$order->no_order
            );
        }

        // PRD 49.6: slot dilepas saat reject / gagal / refund — TIDAK saat Hangus.
        if (in_array($toValue, [
            OrderStatus::MenungguPembayaran->value,
            OrderStatus::PembayaranGagal->value,
            OrderStatus::DanaDikembalikan->value,
        ], true)) {
            app(SplitBoxService::class)->releaseSlotsForOrder($order);
        }

        // PRD 50: hitung tier saat Sedang Diproses (atau sesudahnya — idempotent via tier_counted_at).
        if (in_array($toValue, [
            OrderStatus::SedangDiproses->value,
            OrderStatus::SampaiWhChina->value,
            OrderStatus::DikirimKeIndonesia->value,
            OrderStatus::BeaCukai->value,
            OrderStatus::SampaiWhIndonesia->value,
            OrderStatus::MenungguPelunasanPengambilan->value,
            OrderStatus::SedangDikemas->value,
            OrderStatus::SedangDikirim->value,
            OrderStatus::Selesai->value,
        ], true)) {
            app(UserTierService::class)->countOrder($order);
        }

        // PRD 50: Dana Dikembalikan — full = reversal penuh, partial = sesuai nominal refund.
        if ($toValue === OrderStatus::DanaDikembalikan->value) {
            $refund = Refund::query()
                ->where('order_id', $order->id)
                ->where('status', Refund::STATUS_COMPLETED)
                ->latest('id')
                ->first();

            app(UserTierService::class)->uncount(
                $order,
                $refund?->type === Refund::TYPE_PARTIAL ? (float) $refund->amount : null
            );
        }

        // PRD 50: Hangus / Hangus Permanen — reversal penuh.
        if (in_array($toValue, [
            OrderStatus::Hangus->value,
            OrderStatus::HangusPermanen->value,
        ], true)) {
            app(UserTierService::class)->uncount($order);
        }

        if ($toValue === OrderStatus::PembayaranDiterima->value) {
            $this->creditRefereeFirstPayment($order);
            $this->promoteCrushToCustomer($order);
        }

        if ($toValue === OrderStatus::Selesai->value) {
            $this->creditReferrerFirstOrder($order);
            $this->creditOrderCompletion($order);
        }
    }

    /**
     * PRD 7.8: "Crush —[order pertama verified]—> Customer (MVP)".
     * Trigger = pembayaran pertama terverifikasi (Pembayaran Diterima).
     */
    private function promoteCrushToCustomer(Order $order): void
    {
        $user = $order->user;

        if (! $user || $user->role !== User::ROLE_CRUSH) {
            return;
        }

        // role di luar $fillable — set eksplisit lewat forceFill.
        $user->forceFill(['role' => User::ROLE_CUSTOMER])->save();

        // PRD 38: Crush naik jadi Customer (order pertama terverifikasi).
        app(Ga4EventService::class)->track('role_upgraded_to_customer', [
            'no_order' => $order->no_order,
        ], $user);

        Customer::firstOrCreate(
            ['user_id' => $user->id],
            [
                'email' => $user->email,
                'no_hp' => $user->no_hp,
                'current_state' => 'MVP',
                'tier' => 'classic',
                'total_belanja' => 0,
                'state_updated_at' => now(),
            ]
        );

        Crush::query()->where('user_id', $user->id)->delete();
    }

    /**
     * PRD 9.2: "Referee daftar via link — 1.000 — Pembayaran pertama referee terverifikasi".
     */
    private function creditRefereeFirstPayment(Order $order): void
    {
        $referee = $order->user;

        if (! $referee?->referred_by || $this->isResellerOrder($order)) {
            return;
        }

        // Cek "sudah pernah dikredit" dijalankan SETELAH row lock user — dua pembayaran
        // bersamaan terserialisasi, yang kedua melihat transaksi yang pertama dan berhenti.
        DB::transaction(function () use ($referee, $order): void {
            User::query()->whereKey($referee->id)->lockForUpdate()->first();

            $alreadyCredited = CoinTransaction::query()
                ->where('user_id', $referee->id)
                ->where('type', CoinTransaction::TYPE_EARNED_REFERRAL_REFEREE)
                ->exists();

            if ($alreadyCredited) {
                return;
            }

            $this->coins->credit(
                $referee,
                (int) setting('coin_referral_referee', 1000),
                $order,
                CoinTransaction::TYPE_EARNED_REFERRAL_REFEREE,
                "Bonus referee — pembayaran pertama order {$order->no_order} (PRD 9.2)"
            );
        });
    }

    /**
     * PRD 9.2: "Undang teman (referral) — 3.000 — Referee selesaikan order pertama".
     */
    private function creditReferrerFirstOrder(Order $order): void
    {
        $referee = $order->user;

        if (! $referee?->referred_by || $this->isResellerOrder($order)) {
            return;
        }

        // Hanya order pertama referee yang mencapai Selesai. Hitung ulang SETELAH row
        // lock user referrer — dua order referee selesai bersamaan terserialisasi;
        // yang kedua melihat completedCount = 2 dan berhenti (tidak dobel 3.000).
        $referrer = User::find($referee->referred_by);

        // Pipa ke-4 yang ditutup audit run-4: referrer Sócio tidak boleh
        // memanen koin referral — share/koin/voucher sudah mati untuk semua
        // status non-`none`, referral termasuk benefit buyer yang senasib.
        if (! $referrer
            || $this->isSelfReferral($referrer, $referee)
            || Customer::query()->where('user_id', $referrer->id)->where('reseller_status', '!=', 'none')->exists()) {
            return;
        }

        DB::transaction(function () use ($referrer, $referee, $order): void {
            User::query()->whereKey($referrer->id)->lockForUpdate()->first();

            $completedCount = Order::query()
                ->where('user_id', $referee->id)
                ->where('status', OrderStatus::Selesai->value)
                ->count();

            if ($completedCount !== 1) {
                return;
            }

            // Cap bulanan bonus referrer (hardening temuan audit run-1
            // referral-chain.phone-only-identity-binding yang di-reject karena
            // ROI farming negatif): meski ada yang nekat bikin akun-akun palsu
            // dengan nomor HP berbeda, bonus referrer berhenti di batas bulanan.
            // 0 = tanpa cap. Pengenal referral jujur jauh di bawah batas ini.
            $monthlyCap = (int) setting('coin_referral_referrer_monthly_cap', 20);

            if ($monthlyCap > 0) {
                $grantedThisMonth = CoinTransaction::query()
                    ->where('user_id', $referrer->id)
                    ->where('type', CoinTransaction::TYPE_EARNED_REFERRAL_REFERRER)
                    ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
                    ->count();

                if ($grantedThisMonth >= $monthlyCap) {
                    return;
                }
            }

            $this->coins->credit(
                $referrer,
                (int) setting('coin_referral_referrer', 3000),
                $order,
                CoinTransaction::TYPE_EARNED_REFERRAL_REFERRER,
                "Bonus referral — referee {$referee->id} selesaikan order pertama (PRD 9.2)"
            );
        });
    }

    /**
     * PRD §52 (v4.20 → v4.21): order Sócio tidak menghasilkan koin — benefit
     * Sócio murni lewat harga khusus (keputusan pemilik). Guard empat kali:
     * (1) order dihitung pakai jurnal reseller, ATAU (2) user masih reseller
     * non-`none` (pending/aktif/ditangguhkan) saat reward dibayar — v4.21
     * menutup celah eks-Sócio yang membayar order-nya sebagai buyer biasa.
     */
    private function isResellerOrder(Order $order): bool
    {
        return $order->reseller_counted_at !== null
            || Customer::query()
                ->where('user_id', $order->user_id)
                ->whereIn('reseller_status', ['pending', 'aktif', 'ditangguhkan'])
                ->exists();
    }

    /**
     * PRD 9.2: "Order selesai — 1% × total transaksi — Pembeli — Order status Selesai".
     * Basis: orders.total (nilai penuh, konsisten PRD 50). Dibulatkan ke bawah.
     */
    private function creditOrderCompletion(Order $order): void
    {
        // Sama seperti dua guard referral di atas: lock user dulu, baru cek "sudah ada".
        DB::transaction(function () use ($order): void {
            User::query()->whereKey($order->user_id)->lockForUpdate()->first();

            if ($this->isResellerOrder($order)) {
                return;
            }

            $alreadyCredited = CoinTransaction::query()
                ->where('order_id', $order->id)
                ->where('type', CoinTransaction::TYPE_EARNED_ORDER)
                ->exists();

            if ($alreadyCredited) {
                return;
            }

            $percent = (float) setting('coin_order_percent', 1);
            $amount = (int) floor((float) $order->total * ($percent / 100));

            if ($amount <= 0) {
                return;
            }

            $this->coins->credit(
                $order->user,
                $amount,
                $order,
                CoinTransaction::TYPE_EARNED_ORDER,
                "Koin order selesai {$order->no_order} (PRD 9.2)"
            );
        });
    }

    /**
     * Pencegahan self-referral: orang yang sama (id atau no HP) tidak dapat bonus.
     */
    private function isSelfReferral(User $referrer, User $referee): bool
    {
        return $referrer->id === $referee->id
            || normalize_phone((string) $referrer->no_hp) === normalize_phone((string) $referee->no_hp);
    }
}
