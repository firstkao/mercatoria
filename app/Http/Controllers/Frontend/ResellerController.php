<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResellerRegisterRequest;
use App\Models\ActivityLog;
use App\Models\AuthLog;
use App\Models\Customer;
use App\Models\User;
use App\Services\Seo\Ga4EventService;
use App\Services\User\ResellerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Program Reseller / Sócio (PRD §52 v4.21).
 *
 * Tidak ada ACC/tolak manual: pendaftaran langsung membuat row Customer
 * berstatus pending, lalu verifikasi email mengaktifkannya otomatis.
 */
class ResellerController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $customer = $user ? Customer::firstWhere('user_id', $user->id) : null;

        // Jaring pengaman untuk row pending yang email-nya sudah terverifikasi
        // (mis. verifikasi terjadi sebelum deploy v4.21) — aktif otomatis.
        if ($user && $customer?->reseller_status === 'pending' && $user->hasVerifiedEmail()) {
            app(ResellerService::class)->activateOnVerifiedEmail($user);
            $customer->refresh();
        }

        return view('frontend.reseller.show', [
            'resellerStatus' => $customer !== null ? $customer->reseller_status : ($user ? 'none' : null),
            'resellerTier' => $customer?->reseller_tier,
            'resellerEmailVerified' => $user?->hasVerifiedEmail() ?? false,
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
     * Simpan pendaftaran Sócio: akun dibuat + row Customer LANGSUNG berstatus
     * pending dengan tier Classic. Sócio TIDAK ber-rol Crush (beda alur —
     * keputusan pemilik 8 Des 2026): kuota view, countdown auto-delete, dan
     * mesin state buyer tidak berlaku untuk mereka, statuses apa pun.
     * Harga khusus baru aktif setelah email diverifikasi — tanpa ACC admin.
     * Honeypot/turnstile/throttle + buyer protection + auto-ban spam tetap
     * jalan lewat ResellerRegisterRequest.
     */
    public function storeDaftar(ResellerRegisterRequest $request): RedirectResponse
    {
        $data = $request->userData();

        $user = User::create($data);
        $user->forceFill(['role' => User::ROLE_CUSTOMER])->save();

        Customer::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'no_hp' => $user->no_hp,
            'current_state' => 'MVP',
            'tier' => 'classic',
            'total_belanja' => 0,
            'reseller_status' => 'pending',
            'reseller_tier' => 'classic', // Identitas tier Sócio sejak daftar (klasik otomatis, 0%).
            // Dasar purge/batas 14 hari: sejak daftar, bukan sejak ACC (tanpa ACC).
            'reseller_acc_at' => now(),
            'state_updated_at' => now(),
        ]);

        $user->sendEmailVerificationNotification();

        Auth::login($user);

        ActivityLog::record('register', 'Registrasi via program Sócio');
        AuthLog::record(AuthLog::ACTION_REGISTER, $user->email, $user->id);

        app(Ga4EventService::class)->track('reseller_apply', ['user_id' => $user->id, 'via' => 'form']);

        return redirect()->route('reseller.show')->with(
            'status',
            'Akun dibuat. Cek email untuk verifikasi — akun Sócio otomatis aktif setelah email terverifikasi (tanpa ACC admin).'
        );
    }

    /**
     * PRD §52.1 (keputusan pemilik 8 Des 2026 — revisi): Sócio wajib akun
     * TERPISAH dengan email yang BERBEDA dari akun buyer. Buyer yang sudah
     * login tidak boleh mengonversi akunnya jadi reseller — jalur "satu klik"
     * dibongkar agar tidak ada lagi akun yang bawa riwayat buyer (tier, koin,
     * state) ke program Sócio. Route dibiarkan hidup hanya untuk memberi
     * pesan yang jelas (semua tautan lama mengarah ke sini).
     */
    public function apply(Request $request): RedirectResponse
    {
        $customer = Customer::firstWhere('user_id', $request->user()->id);

        if ($customer?->reseller_status === 'aktif') {
            return redirect()->route('reseller.show')
                ->with('status', 'Kamu sudah Sócio aktif — harga khusus otomatis berlaku saat login.');
        }

        if ($customer?->reseller_status === 'ditangguhkan') {
            return redirect()->route('reseller.show')
                ->with('error', 'Status Sócio-mu ditangguhkan — hubungi admin untuk info lebih lanjut.');
        }

        return redirect()->route('reseller.show')->with(
            'error',
            'Sócio wajib memakai akun terpisah dengan email yang berbeda dari akun buyer-mu. Logout dulu lalu daftar lewat form pendaftaran Sócio.'
        );
    }
}
