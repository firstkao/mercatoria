<?php

namespace App\Services\User;

use App\Models\Customer;
use App\Models\Order;
use App\Models\User;

/**
 * Tier & benefit program Reseller / Sócio (PRD §52, v4.21).
 *
 * Mirip idiom tier MVP (window bergulir — lihat UserTierService), tetapi beda pipa:
 * - kolom pembandingnya TERPISAH: orders.reseller_counted_at/reseller_counted_amount;
 * - order reseller tidak pernah masuk tier MVP (dikecualikan di countOrder/uncount);
 * - tangga tier Sócio (keputusan pemilik 8 Des 2026): Classic = IDENTITAS semua
 *   Sócio sejak daftar (0% — tanpa diskon; tujuannya memaksa belanja pertama),
 *   Silver otomatis begitu window mencapai 500 rb (order pertama masuk "Sedang
 *   Diproses" sudah cukup — gak nunggu ambang Silver lama) → Gold → Platinum;
 *   tanpa benefit buyer (check-in/koin/voucher);
 * - semua ambang & potongan lewat setting (default aman, di bawah profit_percent);
 * - potongan tier wajib < profit_percent (validasi settings + kerah pengaman).
 */
class ResellerService
{
    /** Tangga tier Sócio dari bawah ke atas (PRD §52 v4.21). */
    public const TIER_LADDER = ['classic', 'silver', 'gold', 'platinum'];

    private const TIER_DISKON = [
        'classic' => ['reseller_classic_diskon', 0],
        'silver' => ['reseller_silver_diskon', 2],
        'gold' => ['reseller_gold_diskon', 3],
        'platinum' => ['reseller_platinum_diskon', 5],
    ];

    private const TIER_THRESHOLD_DEFAULT = [
        'classic' => 0, 'silver' => 500000, 'gold' => 2000000, 'platinum' => 5000000,
    ];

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

        // Kurangi amount tercatat; kalau lunas (0) order berhenti dihitung dari window.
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
     * Evaluasi tier reseller dari window: ambang tertinggi yang tercapai menang
     * (inclusive — persis di ambang sudah dapat). Classic adalah dasar otomatis
     * (ambang 0), jadi Sócio aktif TANPA belanja pun ber-tier Classic — tier DAPAT
     * TURUN sampai ke Classic kalau window menyusut (refund dsb). Page view
     * pending/ditangguhkan tidak dievaluasi di sini (mereka memang belum aktif).
     */
    public function applyResellerTier(User $user): ?string
    {
        $customer = Customer::firstWhere('user_id', $user->id);

        if (! $customer || ! $customer->isResellerAktif()) {
            return null;
        }

        $basis = $this->windowSum($customer);

        $tier = 'classic';

        foreach (self::TIER_LADDER as $key) {
            if ($basis >= $this->threshold($key)) {
                $tier = $key;
            }
        }

        $customer->update(['reseller_tier' => $tier]);

        return $tier;
    }

    /**
     * Aktifkan Sócio otomatis setelah email terverifikasi (revisi v4.21 —
     * tanpa antrian ACC manual). Status ditangguhkan tidak ikut diaktifkan.
     */
    public function activateOnVerifiedEmail(User $user): ?Customer
    {
        $customer = Customer::firstWhere('user_id', $user->id);

        if (! $customer || ! in_array($customer->reseller_status, ['pending', 'aktif'], true)) {
            return null;
        }

        $customer->update([
            'reseller_status' => 'aktif',
            'reseller_acc_at' => $customer->reseller_acc_at ?? now(),
        ]);

        $this->applyResellerTier($user);

        return $customer;
    }

    /**
     * % potongan reseller saat ini (0 kalau bukan reseller aktif / belum ber-tier).
     *
     * Benefit ikut terkunci selama email belum terverifikasi: email adalah identitas
     * akun (revisi v4.21), jadi ganti email = aktivasi Sócio tertunda sampai email
     * baru diverifikasi (VerifyEmailController mengaktifkan lagi otomatis).
     */
    public function diskonPersen(User $user): float
    {
        $customer = Customer::firstWhere('user_id', $user->id);

        if (! $customer || ! $customer->isResellerAktif() || $customer->reseller_tier === null || ! $user->hasVerifiedEmail()) {
            return 0.0;
        }

        // Nilai tier yang tak dikenal (mis. bekas r1/r2/r3 pada DB lama) → 0;
        // cron harian customer:update-tier akan menulis ulang dengan tangga baru.
        if (! isset(self::TIER_DISKON[$customer->reseller_tier])) {
            return 0.0;
        }

        [$key, $default] = self::TIER_DISKON[$customer->reseller_tier];

        return (float) setting($key, (string) $default);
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

    /**
     * Data tangga harga untuk dashboard Sócio: empat jenjang (ambang + potongan),
     * posisi sekarang, dan sisa belanja ke jenjang berikutnya.
     *
     * @return array{status: string|null, tiers: array<int, array{key: string, label: string, threshold: float, diskon: float}>, current: string|null, next: string|null, belanja: float, sisa: float|null, progress_pct: float, window_months: int, diskon_aktif: float, terkunci: bool}
     */
    public function progress(Customer $customer): array
    {
        $belanja = $this->windowSum($customer);
        $months = max(1, (int) setting('reseller_window_months', 12));

        $tiers = [];

        foreach (self::TIER_LADDER as $key) {
            [$diskonKey, $diskonDefault] = self::TIER_DISKON[$key];
            $tiers[] = [
                'key' => $key,
                'label' => 'Sócio '.ucfirst($key),
                'threshold' => $this->threshold($key),
                'diskon' => (float) setting($diskonKey, (string) $diskonDefault),
            ];
        }

        $current = null;
        $next = $tiers[0];

        foreach ($tiers as $tier) {
            if ($belanja >= $tier['threshold']) {
                $current = $tier['key'];
                $next = null;
            } elseif ($next === null) {
                $next = $tier;
            }
        }

        // Bar mengisi dari ambang jenjang sekarang ke ambang jenjang berikutnya.
        $floor = 0.0;

        foreach ($tiers as $tier) {
            if ($current !== null && $tier['key'] === $current) {
                $floor = $tier['threshold'];
            }
        }

        $progressPct = 100.0;

        if ($next !== null) {
            $span = max(1.0, $next['threshold'] - $floor);
            $progressPct = round(min(100, max(0, ($belanja - $floor) / $span * 100)), 1);
        }

        $user = $customer->user;
        $terkunci = $user !== null && ! $user->hasVerifiedEmail();

        return [
            'status' => $customer->reseller_status,
            'tiers' => $tiers,
            'current' => $current,
            'next' => $next['key'] ?? null,
            'belanja' => $belanja,
            'sisa' => $next !== null ? max(0.0, $next['threshold'] - $belanja) : null,
            'progress_pct' => $progressPct,
            'window_months' => $months,
            'diskon_aktif' => $terkunci ? 0.0 : $this->currentFor($customer, $tiers, $current),
            'terkunci' => $terkunci,
        ];
    }

    /**
     * Potongan aktif dari tangga yang sudah dihitung (tanpa query ulang).
     *
     * @param  array<int, array{key: string, label: string, threshold: float, diskon: float}>  $tiers
     */
    private function currentFor(Customer $customer, array $tiers, ?string $current): float
    {
        if (! $customer->isResellerAktif() || $current === null) {
            return 0.0;
        }

        foreach ($tiers as $tier) {
            if ($tier['key'] === $current) {
                return $tier['diskon'] >= (float) setting('profit_percent', 11) ? 0.0 : $tier['diskon'];
            }
        }

        return 0.0;
    }

    /** Ambang min belanja (window) tier Sócio — inklusif (>=). */
    public function threshold(string $tier): float
    {
        return (float) setting("reseller_{$tier}_threshold", (string) self::TIER_THRESHOLD_DEFAULT[$tier]);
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
