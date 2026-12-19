<?php

namespace App\Services\User;

use App\Models\Product;
use App\Models\ProductView;
use App\Models\User;

/**
 * State user (PRD 7.1/7.9) + kuota view (PRD 7.19) + countdown (PRD 7.10)
 * untuk blok dashboard Crush/Ex/ONS (Design Spec 10.1).
 *
 * Keputusan pemilik 19 Des 2026 (revisi kebijakan kuota view):
 *  1. Setiap kunjungan detail produk = 1 hitungan, termasuk produk yang sama
 *     dibuka berulang ("produk yang pernah dilihat juga tetap menghitung").
 *     Kunjungan berikutnya ketika kuota sudah habis TIDAK dicatat.
 *  2. Reset kuota hanya 1x per bulan kalender, dilakukan admin. Karena itu
 *     tombol WA "minta reset view" dihapus dari dashboard (kuota tak bisa
 *     ditambah sesuka hati lewat chat).
 *  3. MVP/Sócio tidak dibatasi.
 */
class UserStateService
{
    /** State dengan kuota view terbatas (PRD 7.9: Crush/Ex/ONS/Grace = 10x view produk). */
    private const VIEW_LIMITED = ['crush', 'ex', 'ons', 'grace'];

    /**
     * Nama state user (lowercase, untuk logic).
     */
    public function stateName(User $user): string
    {
        if ($user->isAdmin()) {
            return 'admin';
        }

        if ($user->role === User::ROLE_CRUSH) {
            return 'crush';
        }

        return strtolower((string) (optional($user->customer)->current_state ?? 'mvp'));
    }

    /**
     * [FIX #1] Label untuk tampilan di blade — proper casing.
     */
    public function stateLabel(User $user): string
    {
        return strtoupper($this->stateName($user));
    }

    public function isViewLimited(User $user): bool
    {
        // Sócio tidak punya kuota view produk — fitur buyer itu; reseller bebas
        // menelusuri katalog apa adanya (keputusan pemilik 8 Des 2026).
        $customer = $user->customer;

        if ($customer !== null && ! in_array($customer->reseller_status, [null, 'none'], true)) {
            return false;
        }

        return in_array($this->stateName($user), self::VIEW_LIMITED, true);
    }

    /**
     * Periode kuota berjalan, format "YYYY-MM" (kalender WIB).
     * Dipakai sebagai penanda "bulan ini kuotanya sudah direset".
     */
    public function currentPeriod(): string
    {
        return now('Asia/Jakarta')->format('Y-m');
    }

    /**
     * Apakah kuota user masih boleh dipakai untuk membuka detail produk.
     * Sisa kuota > 0 = boleh. User tanpa kuota (MVP/Sócio) selalu boleh.
     */
    public function mayViewProduct(User $user): bool
    {
        if (! $this->isViewLimited($user)) {
            return true;
        }

        return $this->remainingViews($user) > 0;
    }

    /**
     * Record 1 view = 1 hitungan (PRD 7.19).
     *
     * Keputusan pemilik 19 Des 2026: SETIAP kunjungan dihitung, termasuk produk
     * yang sudah pernah dilihat. Pemanggil wajib memeriksa mayViewProduct()
     * lebih dulu — kunjungan tanpa sisa kuota tidak boleh dicatat.
     */
    public function recordView(User $user, Product $product): void
    {
        if (! $this->isViewLimited($user)) {
            return;
        }

        ProductView::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'viewed_at' => now(),
        ]);
    }

    /**
     * @return array{used: int, total: int}
     */
    public function viewUsage(User $user): array
    {
        return [
            'used' => ProductView::where('user_id', $user->id)->count(),
            'total' => (int) setting('view_limit', 10),
        ];
    }

    /**
     * Sisa view tersisa.
     */
    public function remainingViews(User $user): int
    {
        return max(0, (int) setting('view_limit', 10) - $this->viewUsage($user)['used']);
    }

    /**
     * Kuota habis (badge/tombol minta reset).
     */
    public function isQuotaExhausted(User $user): bool
    {
        return $this->isViewLimited($user) && $this->remainingViews($user) <= 0;
    }

    /**
     * Masih boleh minta reset kuota bulan ini? Keputusan pemilik 19 Des 2026:
     * reset hanya 1x per bulan kalender, jadi permintaan kedua di bulan yang
     * sama tidak dilayani — tombol/permintaannya disembunyikan.
     */
    public function canRequestReset(User $user): bool
    {
        if (! $this->isViewLimited($user)) {
            return false;
        }

        // Dibaca ulang dari DB: model yang sudah ter-cache bisa menyimpan
        // periode lama setelah admin baru saja mereset kuota.
        $period = User::query()->whereKey($user->id)->value('view_quota_period');

        return (string) $period !== $this->currentPeriod();
    }

    /**
     * Admin membuka kembali kuota view user: hapus seluruh hitungan dan tandai
     * periode bulan ini sudah dipakai. Hanya 1x per bulan kalender.
     *
     * @return bool false bila bulan ini sudah pernah direset.
     */
    public function resetQuota(User $user): bool
    {
        // Penanda bulan disimpan di baris `users`, bukan `customers`: akun Crush
        // belum punya baris customers (baru dibuat saat naik ke MVP), sehingga
        // penjaga bulanan di customers tidak pernah berlaku untuk mereka —
        // admin bisa mereset berkali-kali di bulan yang sama (temuan audit 19 Des).
        $period = User::query()->whereKey($user->id)->value('view_quota_period');

        if ((string) $period === $this->currentPeriod()) {
            return false;
        }

        ProductView::where('user_id', $user->id)->delete();

        User::query()->whereKey($user->id)->update([
            'view_quota_period' => $this->currentPeriod(),
            'view_quota_reset_at' => now(),
        ]);

        return true;
    }

    /**
     * Sisa waktu sebelum auto-delete Crush (PRD 7.10: 30 hari SETELAH VERIFIKASI)
     * — "Sisa waktu: 24 Hari 6 Jam".
     */
    public function countdownLabel(User $user): string
    {
        if ($user->email_verified_at === null) {
            return 'Belum verifikasi';
        }

        $days = (int) setting('auto_delete_crush_days', 30);
        $deadline = $user->email_verified_at->copy()->addDays($days);
        $remaining = (int) max(0, now()->diffInSeconds($deadline, false));

        $hari = intdiv($remaining, 86400);
        $jam = intdiv($remaining % 86400, 3600);

        return "Sisa waktu: {$hari} Hari {$jam} Jam";
    }
}
