<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\User\UserStateService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * PRD 7.9: pelanggan berstatus Blocked hanya boleh melihat dashboard.
 * Blokir berlaku untuk katalog, keranjang, checkout, dan riwayat pesanan.
 *
 * Admin dan state lain (MVP, Ex, ONS, crush, grace) tetap lewat. Guest tidak
 * disentuh di sini — middleware auth di depannya yang menangani.
 */
class EnforceCustomerState
{
    public function __construct(private UserStateService $states) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || $user->isAdmin()) {
            return $next($request);
        }

        if ($this->states->stateName($user) !== 'blocked') {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, 'Akun kamu diblokir sehingga tidak bisa berbelanja. Hubungi CS Mercatoria.');
        }

        return redirect()
            ->route('dashboard')
            ->with('error', 'Akun kamu diblokir sehingga tidak bisa berbelanja. Hubungi CS Mercatoria untuk membuka blokir.');
    }
}
