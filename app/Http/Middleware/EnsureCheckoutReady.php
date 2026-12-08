<?php

namespace App\Http\Middleware;

use App\Models\Customer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCheckoutReady
{
    /**
     * PRD 48.4: sebelum Buat Pesanan / Konfirmasi Pembayaran —
     * email wajib terverifikasi + tgl lahir wajib terisi.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')
                ->with('status', 'Verifikasi email dulu biar bisa order.');
        }

        // Sócio tidak mengisi tanggal lahir saat daftar — verifikasi email sudah
        // cukup sebagai gerbang order (revisi v4.21).
        $isReseller = Customer::query()
            ->where('user_id', $user->id)
            ->where('reseller_status', 'aktif')
            ->exists();

        if (! $isReseller && ! $user->hasCompletedProfile()) {
            return redirect()->route('profile.complete')
                ->with('status', 'Lengkapi tanggal lahir dulu sebelum membuat pesanan.');
        }

        return $next($request);
    }
}
