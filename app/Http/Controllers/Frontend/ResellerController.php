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
     * Simpan pendaftaran Sócio: akun dibuat (state Crush) + row Customer LANGSUNG
     * berstatus pending. Harga khusus baru aktif setelah email diverifikasi —
     * tidak ada antrian ACC admin. Honeypot/turnstile/throttle + buyer protection
     * + auto-ban spam tetap jalan lewat ResellerRegisterRequest.
     */
    public function storeDaftar(ResellerRegisterRequest $request): RedirectResponse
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
            'reseller_status' => 'pending',
            // Dasar purge/batas 30 hari: sejak daftar, bukan sejak ACC (tanpa ACC).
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

        if ($customer->reseller_status === 'aktif') {
            return redirect()->route('reseller.show')
                ->with('status', 'Kamu sudah Sócio aktif — harga khusus otomatis berlaku saat login.');
        }

        if ($customer->reseller_status === 'ditangguhkan') {
            return back()->with('error', 'Status Sócio-mu ditangguhkan — hubungi admin untuk info lebih lanjut.');
        }

        $customer->fill([
            'reseller_status' => 'pending',
            'reseller_acc_at' => $customer->reseller_acc_at ?? now(),
        ]);
        $customer->save();

        $activated = $user->hasVerifiedEmail()
            ? app(ResellerService::class)->activateOnVerifiedEmail($user)
            : null;

        app(Ga4EventService::class)->track('reseller_apply', ['user_id' => $user->id]);

        return redirect()->route('reseller.show')->with(
            'status',
            $activated !== null
                ? 'Selamat! Kamu resmi jadi Sócio — harga khusus sudah berlaku. Capai min. belanja tier untuk potongan lebih besar.'
                : 'Ajuan diterima. Verifikasi email dulu — akun Sócio otomatis aktif setelah email terverifikasi (tanpa ACC admin).'
        );
    }
}
