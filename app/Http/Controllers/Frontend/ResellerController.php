<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\ActivityLog;
use App\Models\AuthLog;
use App\Models\Customer;
use App\Models\User;
use App\Services\Admin\AdminNotificationService;
use App\Services\Seo\Ga4EventService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Program Reseller / Sócio (PRD §52 v4.20).
 * Halaman publik = penjelasan program + CTA ajukan (status-aware).
 */
class ResellerController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $customer = $user ? Customer::firstWhere('user_id', $user->id) : null;

        return view('frontend.reseller.show', [
            'resellerStatus' => $customer !== null ? $customer->reseller_status : ($user ? 'none' : null),
            'resellerTier' => $customer?->reseller_tier,
        ]);
    }

    /** PRD §52.1: form pendaftaran Sócio — alur sendiri, engine register dipakai ulang. */
    public function daftar(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('reseller.show');
        }

        return view('auth.register', ['socio' => true]);
    }

    /**
     * Simpan pendaftaran Sócio: akun dibuat (state Crush) + row Customer LANGSUNG
     * berstatus pending, sehingga ALUR-nya sendiri — beda dari buyer yang row
     * Customer-nya baru muncul saat order pertama. Honeypot/turnstile/throttle +
     * buyer protection + grant spam tetap jalan (RegisterRequest), tanpa atribusi
     * referral karena jalurnya bukan tautan undangan.
     */
    public function storeDaftar(RegisterRequest $request): RedirectResponse
    {
        $data = $request->userData();

        $user = User::create($data);
        $user->forceFill(['role' => User::ROLE_CRUSH])->save();

        Customer::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'no_hp' => $user->no_hp,
            'current_state' => 'crush',
            'tier' => 'classic',
            'total_belanja' => 0,
            'reseller_status' => 'pending', // langsung masuk antrian ACC admin
            'state_updated_at' => now(),
        ]);

        $user->sendEmailVerificationNotification();

        Auth::login($user);

        ActivityLog::record('register', 'Registrasi via program Sócio');
        AuthLog::record(AuthLog::ACTION_REGISTER, $user->email, $user->id);

        // PRD §52.1: ACC manual admin — masukkan antrian, kabari admin sekali.
        app(AdminNotificationService::class)->notify(
            'reseller_daftar',
            $user->name.' daftar jadi reseller (form Sócio)',
            '/office/reseller'
        );

        app(Ga4EventService::class)->track('reseller_apply', ['user_id' => $user->id, 'via' => 'form']);

        return redirect()->route('reseller.show')->with(
            'status',
            'Akun dibuat & ajuan Sócio masuk antrian ACC admin. Verifikasi email dulu ya — links dikirim ke inbox kamu.'
        );
    }

    /**
     * Ajukan jadi Sócio: user yang sudah punya akun cukup satu klik.
     * Pengunjung baru diarahkan daftar akun dulu (alur register biasa).
     */
    public function apply(Request $request): RedirectResponse
    {
        $user = $request->user();
        $customer = Customer::firstOrNew(['user_id' => $user->id]);

        if (! $customer->exists) {
            $customer->fill([
                'email' => $user->email,
                'no_hp' => $user->no_hp,
                'current_state' => 'crush', // PRD 7.1: state user baru; naik MVP lewat order pertama.
                'tier' => 'classic',
                'total_belanja' => 0,
                'state_updated_at' => now(),
            ]);
        }

        if ($customer->reseller_status !== null && $customer->reseller_status !== 'none') {
            return back()->with('error', 'Ajukan kamu sudah ada di sistem — tunggu keputusan admin.');
        }

        if ($user->role === User::ROLE_CRUSH && ! $user->email_verified_at) {
            return back()->with('error', 'Verifikasi email kamu dulu sebelum mengajukan menjadi Sócio.');
        }

        $customer->reseller_status = 'pending';
        $customer->save();

        // PRD §52.1: ACC manual admin — masukkan antrian, kabari admin sekali.
        app(AdminNotificationService::class)->notify(
            'reseller_daftar',
            $user->name.' mengajukan jadi reseller',
            '/office/reseller'
        );

        app(Ga4EventService::class)->track('reseller_apply', ['user_id' => $user->id]);

        return redirect()->route('reseller.show')->with('status', 'Ajuan diterima — tunggu ACC admin.');
    }
}
