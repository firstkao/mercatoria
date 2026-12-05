<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\AuthLog;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ResetPasswordController extends Controller
{
    public function create(Request $request, string $token): View
    {
        // Tautan reset membawa email penerima — prefill supaya tidak mengetik ulang.
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                if (Hash::check($password, $user->getAuthPassword())) {
                    throw ValidationException::withMessages([
                        'password' => 'Password baru tidak boleh sama dengan password lama.',
                    ]);
                }

                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(10),
                ])->save();

                // Password baru: lockout login gagal (PRD 7.5) ikut di-reset.
                // Counter per-IP dibiarkan — IP yang brute-force tetap terkunci.
                LoginRequest::clearLockout($user->email);

                // Umpan pemilik 4 Des: perubahan kata sandi tercatat di Log Sistem.
                AuthLog::record(AuthLog::ACTION_PASSWORD_RESET, $user->email, $user->id);

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect('/login')->with('status', __($status));
        }

        // Kegagalan reset (token basi, email tak terdaftar, throttle) ikut tercatat.
        AuthLog::record(
            AuthLog::ACTION_PASSWORD_RESET,
            (string) $request->input('email'),
            null,
            match ($status) {
                Password::INVALID_TOKEN => 'token invalid',
                Password::INVALID_USER => 'email tidak terdaftar',
                default => 'terlalu sering meminta reset',
            },
        );

        return back()->withErrors(['email' => __($status)]);
    }
}
