<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileComplete
{
    /**
     * PRD 48.5: akun arsip hasil inject (is_migrated) wajib memperbarui datanya
     * di halaman profil sebelum bisa muter-muter — dulu flag is_migrated hanya
     * nempel di database tanpa gerbang, jadi user arsip langsung bisa jelajah
     * tanpa membuka profil. Rute yang dibolehkan lewat = yang dibutuhkan untuk
     * keluar dari gerbang ini (lihat/edit profil, ganti password, keluar).
     */
    private const ALLOWED_ROUTES = [
        'profile.edit',
        'profile.update',
        'profile.password',
        'profile.complete',
        'profile.complete.store',
        'verification.notice',
        'logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || $user->isAdmin() || ! $user->isMigrated()) {
            return $next($request);
        }

        if (! $user->needsProfileUpdate()) {
            return $next($request);
        }

        if (in_array($request->route()?->getName(), self::ALLOWED_ROUTES, true)) {
            return $next($request);
        }

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Akunmu diimpor dari sistem lama. Perbarui dulu data profilmu (nomor HP & alamat) untuk melanjutkan.');
    }
}
