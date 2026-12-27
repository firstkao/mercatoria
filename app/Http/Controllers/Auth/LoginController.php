<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\TwoFactorController;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\ActivityLog;
use App\Models\AuthLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(Request $request): View
    {
        remember_redirect_target($request);

        return view('auth.login');
    }

    /** Login Sócio (PRD §52.1): form sama, konteks beda — CTA daftar mengarah ke form Sócio. */
    public function createSocio(Request $request): View
    {
        // Tab bar mobile mengirim tamu ke /login?redirect=<path> supaya setelah masuk
        // mereka kembali ke halaman yang tadi mereka tuju, bukan mendarat di dashboard.
        remember_redirect_target($request);

        return view('auth.login', ['socio' => true]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $user = $request->user();

        // PRD 8.3: 2FA Admin wajib — OTP 6 digit via email, berlaku 5 menit.
        if ($user->isAdmin()) {
            Auth::logout();
            $request->session()->forget('password_hash_web');
            // Cegah session fixation: ID sesi pra-login tidak boleh dipakai lanjut setelah 2FA.
            $request->session()->regenerate();
            TwoFactorController::issue($user);
            $request->session()->put('admin_2fa_id', $user->id);

            return redirect('/2fa/verify');
        }

        $request->session()->regenerate();

        $user->forceFill(['last_login' => now()])->save();

        AuthLog::record(
            AuthLog::ACTION_LOGIN_SUCCESS,
            (string) $request->input('email'),
            $user->id,
        );

        ActivityLog::record('login', 'Login berhasil');

        // Akun arsip hasil inject (is_migrated) yang profilnya belum lengkap
        // diarahkan ke halaman profil, bukan dashboard — gerbangnya sudah
        // menahan request lain, jadi jangan bikin user mendarat di tempat yang
        // langsung memantul.
        if ($user->needsProfileUpdate()) {
            return redirect()->route('profile.edit');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        AuthLog::record(
            AuthLog::ACTION_LOGOUT,
            (string) ($user->email ?? ''),
            $user?->id,
        );

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Halaman Sócio (PRD §52.1): buyer yang diminta keluar untuk daftar Sócio
        // langsung dibawa ke form Sócio — bukan ditinggal di /login mencari-cari lagi.
        if ($request->boolean('to_socio')) {
            return redirect()->route('reseller.daftar');
        }

        return redirect('/login');
    }
}
