<?php

namespace App\Services\User;

use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use App\Services\Seo\Ga4EventService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class UserTierService
{
    /**
     * Hitung order ke progress tier saat mencapai Sedang Diproses (PRD 50).
     * Nilai penuh orders.total (termasuk DP 50%). Idempotent via orders.tier_counted_at,
     * diperiksa SETELAH row lock order — dua transisi serentak tidak dobel-hitung.
     *
     * PRD §52 (v4.20): order dari reseller AKTIF dinilai ke TIER RESELLER
     * (orders.reseller_counted_*) dan tidak menyentuh tier MVP — terpisah (gak nyampur).
     */
    public function countOrder(Order $order): void
    {
        if (Customer::query()->where('user_id', $order->user_id)->where('reseller_status', 'aktif')->exists()) {
            app(ResellerService::class)->countOrder($order);

            return;
        }
        $amount = DB::transaction(function () use ($order): ?float {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->first();

            if (! $locked || $locked->tier_counted_at !== null) {
                return null;
            }

            $locked->update([
                'tier_counted_at' => now(),
                'tier_counted_amount' => (float) $locked->total,
            ]);

            return (float) $locked->total;
        });

        if ($amount === null) {
            return;
        }

        $customer = $this->customerFor($order->user);
        $customer->increment('total_belanja', $amount);

        $this->applyTier($order->user);
    }

    /**
     * Kurangi total belanja (refund full/partial, hangus — PRD 50).
     */
    public function uncount(Order $order, ?float $amount = null): void
    {
        // PRD §52: reversal mengikuti jurnal yang terlanjur terisi (reseller vs MVP).
        $fresh = $order->fresh() ?? $order;
        if ($fresh->reseller_counted_at !== null) {
            app(ResellerService::class)->uncount($order, $amount);

            return;
        }

        if ($order->tier_counted_at === null) {
            return;
        }

        $deduction = $amount ?? (float) ($order->tier_counted_amount ?? 0);

        $customer = Customer::where('user_id', $order->user_id)->first();

        if ($customer) {
            $customer->decrement('total_belanja', min($deduction, (float) $customer->total_belanja));
            $this->applyTier($order->user);
        }

        if ($amount === null) {
            $order->update(['tier_counted_at' => null, 'tier_counted_amount' => null]);
        } else {
            // PRD 50 (Partial Refund): nilai terhitung ikut berkurang sesuai nominal refund (konsisten untuk audit).
            $order->update([
                'tier_counted_amount' => max(0, (float) ($order->tier_counted_amount ?? 0) - $deduction),
            ]);
        }
    }

    /**
     * PRD 50: "Denda terverifikasi (tebus Hangus) — + nilai order kembali ke total belanja.
     * Pembayaran denda sendiri tidak dihitung ke progress tier."
     */
    public function restoreForPaidPenalty(Order $order): void
    {
        // PRD §52: denda terverifikasi mengembalikan nilai order ke jurnal sesuai
        // status reseller SAAT DENDA DIBAYAR (hangus menghapus hitungan lama,
        // jadi jurnal asal tidak tersimpan — status kini menentukan jalurnya).
        if (Customer::query()->where('user_id', $order->user_id)->where('reseller_status', 'aktif')->exists()) {
            app(ResellerService::class)->restoreForPaidPenalty($order);

            return;
        }

        // Sama seperti countOrder: cek idempotensi setelah row lock order.
        $amount = DB::transaction(function () use ($order): ?float {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->first();

            if (! $locked || $locked->tier_counted_at !== null) {
                return null;
            }

            $locked->update([
                'tier_counted_at' => now(),
                'tier_counted_amount' => (float) $locked->total,
            ]);

            return (float) $locked->total;
        });

        if ($amount === null) {
            return;
        }

        $customer = $this->customerFor($order->user);
        $customer->increment('total_belanja', $amount);

        $this->applyTier($order->user);
    }

    /**
     * AMANDEMEN v4.19 (D11): basis tier = window bergulir — Σ orders.tier_counted_amount
     * yang tier_counted_at-nya dalam `tier_window_months` (default 12) bulan terakhir.
     * Order keluar window otomatis berhenti dihitung; reversal Refund/Hangus
     * (tier_counted_at di-null / amount dikurangi) juga otomatis hilang dari sum.
     * `customers.total_belanja` (lifetime) tetap tercatat untuk Rank Pelanggan.
     */
    public function windowSum(Customer $customer): float
    {
        $months = max(1, (int) setting('tier_window_months', 12));

        return (float) Order::query()
            ->where('user_id', $customer->user_id)
            ->whereNotNull('tier_counted_at')
            ->where('tier_counted_at', '>', now()->subMonths($months))
            ->where('tier_counted_amount', '>', 0)
            ->sum('tier_counted_amount');
    }

    /**
     * Rekalkulasi tier dari window bergulir (PRD 50 / 9.8, AMANDEMEN v4.19).
     * Empat tangga: Classic (> 0) → Silver → Gold → Platinum. Tier DAPAT TURUN —
     * evaluasi ulang dipanggil dari event order maupun cron harian.
     */
    public function applyTier(User $user): string
    {
        $customer = $this->customerFor($user);
        $basis = $this->windowSum($customer);

        $silver = (float) setting('tier_silver_threshold', 1000000);
        $gold = (float) setting('tier_gold_threshold', 2000000);
        $platinum = (float) setting('tier_platinum_threshold', 5000000);

        $tier = match (true) {
            $basis > $platinum => 'platinum',
            $basis > $gold => 'gold',
            $basis > $silver => 'silver',
            default => 'classic',
        };

        $previous = $customer->tier;
        $customer->update(['tier' => $tier]);

        // PRD 38: perubahan tier (naik maupun turun; dari konteks web; cron dibuang otomatis).
        if ($previous !== $tier && $basis > 0) {
            app(Ga4EventService::class)->track('mvp_tier_upgraded', [
                'from_tier' => $previous,
                'to_tier' => $tier,
            ]);
        }

        return $tier;
    }

    /**
     * AMANDEMEN v4.19: perkiraan tanggal tier saat ini turun — momen pertama
     * ketika Σ window jatuh ke/di bawah ambang tier saat ini karena order tua
     * keluar dari window (sweep titik kedaluwarsa tiap order).
     *
     * @return array{date: \Carbon\Carbon, deficit: float}|null null = tidak ada proyeksi turun
     */
    public function projectedDrop(Customer $customer): ?array
    {
        $tier = $customer->tier;

        if (! in_array($tier, ['silver', 'gold', 'platinum'], true)) {
            return null;
        }

        $threshold = (float) setting(
            match ($tier) {
                'silver' => 'tier_silver_threshold',
                'gold' => 'tier_gold_threshold',
                default => 'tier_platinum_threshold',
            },
            match ($tier) {
                'silver' => 1000000,
                'gold' => 2000000,
                default => 5000000,
            }
        );

        $months = max(1, (int) setting('tier_window_months', 12));

        // Satu order keluar window tepat di tier_counted_at + window bulan.
        $rows = Order::query()
            ->where('user_id', $customer->user_id)
            ->whereNotNull('tier_counted_at')
            ->where('tier_counted_amount', '>', 0)
            ->get(['tier_counted_at', 'tier_counted_amount']);

        // Sum awal = hanya order yang masih di window (expiry > sekarang) — konsisten windowSum.
        $expiries = $rows
            ->map(fn (Order $o): array => [
                'exp' => $o->tier_counted_at->copy()->addMonths($months),
                'amt' => (float) $o->tier_counted_amount,
            ])
            ->filter(fn (array $e): bool => $e['exp']->isAfter(now()))
            ->sortBy('exp')
            ->values();

        $sum = $expiries->sum('amt');

        foreach ($expiries as $e) {
            $sum -= $e['amt'];

            if ($sum <= $threshold) {
                return ['date' => $e['exp'], 'deficit' => max(0, $threshold + 1 - $sum)];
            }
        }

        return null;
    }

    /**
     * Data rail tier dashboard (PRD 50, AMANDEMEN v4.19): basis window bergulir.
     * Badge tier baru muncul setelah ada perhitungan dalam window (windowSum > 0).
     *
     * @return array{current_tier: ?string, next_tier: ?string, progress_pct: float, belanja_sisa: ?float, belanja: float, silver: float, gold: float, platinum: float, window_months: int, drop_date: ?string, drop_deficit: ?float}
     */
    public function progress(Customer $customer): array
    {
        $total = $this->windowSum($customer);
        $silver = (float) setting('tier_silver_threshold', 1000000);
        $gold = (float) setting('tier_gold_threshold', 2000000);
        $platinum = (float) setting('tier_platinum_threshold', 5000000);
        $months = max(1, (int) setting('tier_window_months', 12));

        $base = [
            'belanja' => $total,
            'silver' => $silver,
            'gold' => $gold,
            'platinum' => $platinum,
            'window_months' => $months,
            'drop_date' => null,
            'drop_deficit' => null,
        ];

        if ($total <= 0) {
            return array_merge($base, [
                'current_tier' => null,
                'next_tier' => 'classic',
                'progress_pct' => 0.0,
                'belanja_sisa' => null,
            ]);
        }

        // Threshold "lebih besar dari" (>) — sisa = selisih + 1.
        [$current, $next, $nextThreshold, $floor] = match (true) {
            $total > $platinum => ['platinum', null, null, null],
            $total > $gold => ['gold', 'platinum', $platinum, $gold],
            $total > $silver => ['silver', 'gold', $gold, $silver],
            default => ['classic', 'silver', $silver, 0.0],
        };

        if ($next === null) {
            $drop = $this->projectedDrop($customer);

            return array_merge($base, [
                'current_tier' => $current,
                'next_tier' => null,
                'progress_pct' => 100.0,
                'belanja_sisa' => 0.0,
                'drop_date' => $drop !== null ? $drop['date']->toDateString() : null,
                'drop_deficit' => $drop['deficit'] ?? null,
            ]);
        }

        $span = $nextThreshold - $floor;
        $drop = $this->projectedDrop($customer);

        return array_merge($base, [
            'current_tier' => $current,
            'next_tier' => $next,
            'progress_pct' => round(min(100, max(0, ($total - $floor) / $span * 100)), 1),
            'belanja_sisa' => max(0, $nextThreshold - $total) + 1,
            'drop_date' => $drop !== null ? $drop['date']->toDateString() : null,
            'drop_deficit' => $drop['deficit'] ?? null,
        ]);
    }

    private function customerFor(User $user): Customer
    {
        return Customer::firstOrCreate(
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
    }
}
