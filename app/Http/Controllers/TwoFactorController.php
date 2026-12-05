<?php

namespace App\Http\Controllers;

use App\Models\AuthLog;
use App\Models\User;
use App\Notifications\AdminOtpNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('admin_2fa_id')) {
            return redirect()->route('login')->withErrors(['email' => 'Sesi habis, silakan login ulang.']);
        }

        return view('two-factor.verify', [
            'otpExpiresAt' => Cache::get('admin_otp_expires_at:'.(int) $request->session()->get('admin_2fa_id')),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $userId = (int) $request->session()->get('admin_2fa_id');
        $user = User::find($userId);
        $expected = Cache::get('admin_otp:'.$userId);

        if (! $user || ! $user->isAdmin()) {
            return redirect()->route('login')->withErrors(['email' => 'Sesi habis, silakan login ulang.']);
        }

        if ($expected === null) {
            return back()->withErrors(['code' => 'Kode OTP sudah kedaluwarsa, silakan minta kode baru.']);
        }

        if (! hash_equals((string) $expected, (string) $request->input('code'))) {
            // Batasi tebakan per OTP: 5 salah = OTP dihanguskan, admin harus login ulang.
            $attemptsKey = 'admin_otp_attempts:'.$userId;
            Cache::add($attemptsKey, 0, 300);
            $attempts = (int) Cache::increment($attemptsKey);

            // Umpan pemilik 4 Des: tebakan OTP gagal harus kelihatan di Log Sistem
            // (/office/auth-logs) — tanpa ini brute force OTP admin tak terlihat.
            AuthLog::record(
                AuthLog::ACTION_LOGIN_FAILED,
                (string) $user->email,
                $user->id,
                $attempts >= 5 ? 'kode OTP dihanguskan' : 'kode OTP salah',
            );

            if ($attempts >= 5) {
                Cache::forget('admin_otp:'.$userId);
                Cache::forget($attemptsKey);
                Cache::forget('admin_otp_expires_at:'.$userId);

                return back()->withErrors(['code' => 'Terlalu banyak kode salah. Silakan minta kode OTP baru.']);
            }

            return back()->withErrors(['code' => 'Kode OTP salah.']);
        }

        Cache::forget('admin_otp:'.$userId);
        Cache::forget('admin_otp_expires_at:'.$userId);
        $request->session()->forget('admin_2fa_id');

        Auth::login($user);
        $request->session()->regenerate();

        $user->forceFill(['last_login' => now()])->save();
        AuthLog::record(AuthLog::ACTION_LOGIN_SUCCESS, $user->email, $user->id, '2FA OTP terverifikasi');

        return redirect('/office');
    }

    /**
     * Kirim ulang OTP selama sesi 2FA masih sah — manual, tidak auto-send,
     * supaya refresh halaman tidak membanjiri email admin.
     */
    public function resend(Request $request): RedirectResponse
    {
        $userId = (int) $request->session()->get('admin_2fa_id');
        $user = User::find($userId);

        if (! $user || ! $user->isAdmin()) {
            return redirect()->route('login')->withErrors(['email' => 'Sesi habis, silakan login ulang.']);
        }

        self::issue($user, force: true);

        return redirect()->route('2fa.verify')->with('status', 'Kode OTP baru telah dikirim ke email Anda.');
    }

    /**
     * Kirim OTP 6 digit, berlaku 5 menit (PRD 8.3).
     *
     * Umpan pemilik 3 Des 2026: kode OTP terkirim 2x — tombol Masuk tereksekusi 2x
     * (double-click) dan rate limiter hanya menghitung percobaan GAGAL. Debounce 10
     * detik: POST /login kedua memakai kode yang masih hangat, tanpa email kedua.
     * Kode kedua yang menimpa kode pertama juga membuat email pertama mati — bahaya.
     * Resend manual pakai force:true (throttle 5/menit di route tetap menjaga).
     */
    public static function issue(User $user, bool $force = false): string
    {
        // Debounce ATOMIK (Cache::add): dua POST yang datang persis bersamaan
        // tidak bisa lolos berduaan seperti pada Cache::has-then-put.
        if (! $force && ! Cache::add('admin_otp_cooldown:'.$user->id, now()->timestamp, 10)) {
            $recent = Cache::get('admin_otp:'.$user->id);

            if (is_string($recent) && $recent !== '') {
                return $recent;
            }
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Cache::put('admin_otp:'.$user->id, $code, 300);

        if ($force) {
            // Resend TIDAK mereset penghitung tebakan (temuan audit run-1
            // auth.2fa.otp-attempt-cap-reset-by-resend): budget tebakan menempel
            // ke sesi 2FA, bukan ke kode — resend berulang tidak menambah budget
            // brute force. Counter ikut di-refresh TTL-nya bersama kode baru.
            $attempts = (int) Cache::get('admin_otp_attempts:'.$user->id, 0);
            Cache::put('admin_otp_attempts:'.$user->id, $attempts, 300);
        } else {
            Cache::forget('admin_otp_attempts:'.$user->id);
        }

        Cache::put('admin_otp_expires_at:'.$user->id, now()->addSeconds(300)->toIso8601String(), 300);
        $user->notify(new AdminOtpNotification($code));

        return $code;
    }
}
