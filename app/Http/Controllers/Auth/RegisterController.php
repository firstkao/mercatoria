<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\ActivityLog;
use App\Models\AuthLog;
use App\Models\User;
use App\Services\Seo\Ga4EventService;
use App\Services\User\UserNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(Request $request): View
    {
        // Tautan "Buat akun" di sheet akun mobile membawa ?redirect= halaman asal.
        // Disimpan sekarang karena form daftar berakhir di verification.notice,
        // bukan langsung ke halaman tujuan.
        remember_redirect_target($request);

        return view('auth.register', [
            'referralCode' => $request->query('ref'),
        ]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $data = $request->userData();

        $referrer = null;
        if ($request->filled('referral_code')) {
            $referrer = User::where('referral_code', $request->input('referral_code'))->first();
        } else {
            // PRD 12: atribusi cookie 30 hari dari klik link referral/share.
            $payload = json_decode((string) $request->cookie('referral_attribution'), true);
            $setAt = is_array($payload) ? ($payload['set_at'] ?? null) : null;

            if (! empty($payload['code']) && $setAt
                && Carbon::parse($setAt)->addDays(30)->isFuture()) {
                $referrer = User::where('referral_code', $payload['code'])->first();
            }
        }

        // Self-referral guard juga berlaku untuk atribusi cookie.
        if ($referrer && normalize_phone((string) $referrer->no_hp) === normalize_phone((string) ($data['no_hp'] ?? ''))) {
            $referrer = null;
        }

        // PRD 7.1/7.8: user baru = Crush; naik ke Customer (MVP) setelah order pertama terverifikasi.
        // role sengaja di luar $fillable — wajib forceFill, bukan mass-assign.
        $user = User::create($data + [
            'referred_by' => $referrer?->id,
        ]);

        $user->forceFill(['role' => User::ROLE_CRUSH])->save();

        // PRD 9.2/43.21: referrer dapat bell info saat referee mendaftar (tanpa koin).
        if ($referrer) {
            app(UserNotificationService::class)->notify(
                $referrer,
                'referral_joined',
                $user->name.' menggunakan kode undanganmu',
                '/profile/undang'
            );
        }

        $user->sendEmailVerificationNotification();

        Auth::login($user);

        // url.intended yang disimpan RegisterController::create() sengaja dibiarkan:
        // pendaftar dari tab mobile masih lewat verifikasi email, dan
        // VerifyEmailController yang memakainya agar tidak mendarat di dashboard.

        ActivityLog::record('register', 'Registrasi akun baru');

        AuthLog::record(AuthLog::ACTION_REGISTER, $user->email, $user->id);

        // PRD 38: referral_signup bila daftar lewat kode referral (input/cookie).
        if ($referrer) {
            app(Ga4EventService::class)->track('referral_signup', [
                'ref_code' => $referrer->referral_code,
            ]);
        }

        return redirect()->route('verification.notice');
    }
}
