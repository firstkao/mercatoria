<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use App\Services\Admin\AdminNotificationService;
use App\Services\Seo\Ga4EventService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            'resellerStatus' => $customer?->reseller_status ?? ($user ? 'none' : null),
            'resellerTier' => $customer?->reseller_tier,
        ]);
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
            return back()->with('flash_error', 'Ajukan kamu sudah ada di sistem — tunggu keputusan admin.');
        }

        if ($user->role === User::ROLE_CRUSH && ! $user->email_verified_at) {
            return back()->with('flash_error', 'Verifikasi email kamu dulu sebelum mengajukan menjadi Sócio.');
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

        return redirect()->route('reseller.show')->with('flash_success', 'Ajuan diterima — tunggu ACC admin.');
    }
}
