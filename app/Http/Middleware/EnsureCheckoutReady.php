<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCheckoutReady
{
    /**
     * PRD 48.4: sebelum Buat Pesanan / Konfirmasi Pembayaran —
     * email wajib terverifikasi.
     *
     * Kelengkapan profil TIDAK diperiksa di sini lagi. Sejak keputusan pemilik
     * 24 Des 2026, EnsureProfileComplete sudah menempel di grup route
     * keranjang/checkout/pesanan dan menahan SEMUA user (termasuk Sócio) yang
     * profilnya belum lengkap — lihat User::profileGaps(). Pemeriksaan tanggal
     * lahir di sini jadi logika mati: request tak pernah sampai ke middleware
     * ini kalau profilnya bolong.
     *
     * Sisa tugasnya satu: email terverifikasi. Pesanan tidak boleh dibuat dari
     * alamat email yang belum terbukti milik pendaftar.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')
                ->with('status', 'Verifikasi email dulu biar bisa order.');
        }

        return $next($request);
    }
}
