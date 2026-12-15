<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileComplete
{
    /**
     * PRD 48.5: akun arsip hasil inject wajib melengkapi profil (nomor HP,
     * alamat lengkap, tanggal lahir) sebelum bisa menjelajah & bertransaksi.
     *
     * Dulu middleware ini hanya menempel di grup keranjang/katalog + checkout,
     * sehingga dashboard & halaman profil lain bebas diakses tanpa alamat/ultah
     * — gerbangnya terasa mati. Sekarang dipasang di SEMUA area login (lihat
     * routes/web.php), dan rute yang dibutuhkan untuk KELUAR dari gerbang
     * (lihat/edit profil, isi tanggal lahir, verifikasi email, logout) selalu
     * dibolehkan lewat.
     */
    private const ALLOWED_ROUTES = [
        'profile.edit',
        'profile.update',
        'profile.password',
        'profile.complete',
        'profile.complete.store',
        'verification.notice',
        'verification.resend',
        '2fa.verify',
        '2fa.verify.store',
        '2fa.resend',
        'logout',
    ];

    /** Alasan yang dikirim ke halaman profil (bukan cuma redirect tanpa pesan). */
    public const REASON = 'Lengkapi profil dulu — nomor HP, alamat, dan tanggal lahir wajib terisi sebelum bisa menjelajah & membuat pesanan.';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || $user->isAdmin() || ! $user->isMigrated() || ! $user->needsProfileUpdate()) {
            return $next($request);
        }

        if (in_array($request->route()?->getName(), self::ALLOWED_ROUTES, true)) {
            return $next($request);
        }

        // API/AJAX: jangan paksa redirect HTML — balas JSON supaya pemanggil
        // (fetch, Livewire, polling) tidak menelan halaman profil sebagai data.
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => self::REASON,
                'profile_required' => true,
                'profile_url' => route('profile.edit'),
                'gaps' => $user->profileGaps(),
            ], 409);
        }

        return redirect()
            ->route('profile.edit')
            ->with('error', self::REASON);
    }
}
