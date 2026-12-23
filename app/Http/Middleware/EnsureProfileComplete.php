<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileComplete
{
    /**
     * PRD 48.5: setiap user yang mau berbelanja wajib melengkapi profil (nomor
     * HP, alamat lengkap, tanggal lahir) sebelum bisa menjelajah katalog dan
     * membuat pesanan. Keputusan pemilik 24 Des 2026: syaratnya berlaku untuk
     * SEMUA user, bukan cuma akun arsip hasil inject.
     *
     * Cakupan sengaja dibatasi ke area jualan — katalog, detail produk, dan
     * alur keranjang/checkout (lihat routes/web.php) — bukan seluruh area login.
     * Dashboard & halaman profil tetap terbuka supaya user punya jalan keluar
     * dari gerbang; rute yang dibutuhkan untuk keluar gerbang (edit profil,
     * isi tanggal lahir, verifikasi email, logout) selalu dibolehkan lewat.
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
    public const REASON = 'Lengkapi profil dulu — nomor HP, alamat, dan tanggal lahir wajib terisi sebelum bisa melihat katalog & membuat pesanan.';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // isAdmin() tetap dijaga eksplisit: profileGaps() sendiri sudah
        // mengembalikan [] untuk admin, tapi cek ini menjaga middleware tetap
        // benar walau kelak profileGaps() dipakai untuk hal lain.
        if (! $user instanceof User || $user->isAdmin() || ! $user->needsProfileUpdate()) {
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
