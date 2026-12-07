<?php

namespace App\Services\User;

use App\Models\Customer;
use App\Models\Order;
use App\Models\User;

/**
 * Tier & benefit program Reseller (PRD §52, v4.20).
 *
 * Mirip idiom tier MVP (window bergulir — lihat UserTierService), tetapi:
 * - kolom pembandingnya TERPISAH: orders.reseller_counted_at/reseller_counted_amount;
 * - order reseller tidak pernah masuk tier MVP (dikecualikan di countOrder/uncount);
 * - tier bermayam: Reseller I/II/III dengan potongan harga, tanpa reward;
 * - potongan tier wajib < profit_percent (validasi settings).
 */
class ResellerService
{
    /**
     * Kunci hitungan order ke tier reseller — dipanggil transisi status yang sama
     * dengan tier MVP (Sedang Diproses dst), idempotent via reseller_counted_at.
     * Hanya order dari reseller AKTIF yang dihitung.
     */
    public function countOrder(Order $order): void
    {
        $customer = Customer::where('user_id', $order->user_id)->first();

        if (! $customer || ! $customer->isResellerAktif()) {
            return;
        }

        $this->applyCount($order, 'reseller_counted_at', 'reseller_counted_amount', (float) $order->total);

        $this->applyResellerTier($order->user);
    }

    /**
     * Reversal Refund/Partial/Hangus untuk order reseller.
     */
    public function uncount(Order $order, ?float $amount = null): void
    {
        if ($order->reseller_counted_at === null) {
            return;
        }

        $deduction = $amount ?? (float) ($order->reseller_counted_amount ?? 0);

        // Kurangi amount tercatat; kalai lunas (0) order berhenti dihitung dari window.
        $remaining = max(0, (float) $order->reseller_counted_amount - $deduction);
        if ($remaining <= 0) {
            $order->forceFill(['reseller_counted_at' => null, 'reseller_counted_amount' => null])->save();
        } else {
            $order->forceFill(['reseller_counted_amount' => $remaining])->save();
        }

        // Jurnal berubah — tier bisa turun (idiom sama dengan tier MVP).
        $this->applyResellerTier($order->user);
    }

    /**
     * Sum order reseller masih dalam window (PRD §52.2 — idiom windowSum).
     */
    public function windowSum(Customer $customer): float
    {
        $months = max(1, (int) setting('reseller_window_months', 12));

        return (float) Order::query()
            ->where('user_id', $customer->user_id)
            ->whereNotNull('reseller_counted_at')
            ->where('reseller_counted_at', '>', now()->subMonths($months))
            ->where('reseller_counted_amount', '>', 0)
            ->sum('reseller_counted_amount');
    }

    /**
     * Evaluasi tier reseller dari window: r1 (> t1) → r2 (> t2) → r3 (> t3),
     * atau null (belum/tidak memenuhi tier mana pun) — tier DAPAT TURUN.
     * Pending/ditangguhkan tidak dievaluasi (diperlakukan seperti buyer).
     */
    public function applyResellerTier(User $user): ?string
    {
        $customer = Customer::firstWhere('user_id', $user->id);

        if (! $customer || ! $customer->isResellerAktif()) {
            return null;
        }

        $basis = $this->windowSum($customer);

        $t1 = $this->threshold(1);
        $t2 = $this->threshold(2);
        $t3 = $this->threshold(3);

        $tier = match (true) {
            $basis > $t3 => 'r3',
            $basis > $t2 => 'r2',
            $basis > $t1 => 'r1',
            default => null,
        };

        $customer->update(['reseller_tier' => $tier]);

        return $tier;
    }

    /** % potongan reseller saat ini (0 kalau bukan reseller aktif / belum ber-tier). */
    public function diskonPersen(User $user): float
    {
        $customer = Customer::firstWhere('user_id', $user->id);

        if (! $customer || ! $customer->isResellerAktif() || $customer->reseller_tier === null) {
            return 0.0;
        }

        $map = [
            'r1' => ['reseller_t1_diskon', 3],
            'r2' => ['reseller_t2_diskon', 5],
            'r3' => ['reseller_t3_diskon', 8],
        ];

        return (float) setting($map[$customer->reseller_tier][0], (string) $map[$customer->reseller_tier][1]);
    }

    /**
     * % potongan untuk user yang SEDANG LOGIN (dipakai kalkulator harga — PRD §52:
     * satu sumber harga untuk semua permukaan). 0 kalau guest/bukan reseller aktif.
     */
    public function currentDiskonPersen(): float
    {
        $user = auth()->user();

        if (! $user) {
            return 0.0;
        }

        $diskon = $this->diskonPersen($user);

        // Potongan wajib di bawah margin (PRD §52.2) — kerah pengaman untuk
        // perubahan setting yang lolos validasi (mis. profit_percent diturunkan).
        $margin = (float) setting('profit_percent', 11);

        return $diskon >= $margin ? 0.0 : $diskon;
    }

    /** Harga barang setelah potongan reseller (IDR). */
    public function hargaReseller(User $user, float $hargaNormal): float
    {
        $diskon = $this->diskonPersen($user);

        return $diskon > 0 ? max(0, $hargaNormal * (1 - $diskon / 100)) : $hargaNormal;
    }

    /** Ambang min belanja tier-n (id 1..3). */
    public function threshold(int $n): float
    {
        $defaults = [1 => 3000000, 2 => 10000000, 3 => 25000000];

        return (float) setting("reseller_t{$n}_threshold", (string) $defaults[$n]);
    }

    /**
     * PRD §50: denda terverifikasi mengembalikan nilai order ke hitungan tier reseller
     * (pasangan dari uncount saat hangus). Pemanggilan via UserTierService::restoreForPaidPenalty.
     */
    public function restoreForPaidPenalty(Order $order): void
    {
        $this->applyCount($order, 'reseller_counted_at', 'reseller_counted_amount', (float) $order->total);
        $this->applyResellerTier($order->user);
    }

    /**
     * Idempotent counter helper — atomic conditional UPDATE (whereNull guard):
     * dua transisi serentak tidak dobel-hitung.
     */
    private function applyCount(Order $order, string $atColumn, string $amountColumn, float $amount): void
    {
        Order::query()->whereKey($order->id)
            ->whereNull($atColumn)
            ->update([$atColumn => now(), $amountColumn => $amount]);
    }
}
