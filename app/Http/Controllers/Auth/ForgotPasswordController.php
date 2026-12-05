<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuthLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        // Selalu tampilkan respons yang sama agar tidak membocorkan keberadaan email.
        Password::sendResetLink($request->only('email'));

        // Umpan pemilik 4 Des: permintaan reset password terlihat di Log Sistem.
        // Tanpa user_id — email tak terdaftar pun tercatat, respons tetap identik.
        AuthLog::record(AuthLog::ACTION_PASSWORD_RESET_REQUESTED, (string) $request->input('email'));

        return back()->with('status', __('passwords.sent'));
    }
}
