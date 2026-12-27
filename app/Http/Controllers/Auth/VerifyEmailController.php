<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuthLog;
use App\Models\Crush;
use App\Models\Customer;
use App\Models\User;
use App\Services\User\ResellerService;
use App\Services\User\UserNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerifyEmailController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect('/');
        }

        return view('auth.verify-email');
    }

    public function verify(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = User::findOrFail($id);

        if ($hash !== sha1($user->getEmailForVerification())) {
            abort(403);
        }

        if ($user->hasVerifiedEmail()) {
            return redirect('/');
        }

        // Revisi v4.21: Sócio tidak lagi lewat ACC admin — verifikasi email adalah
        // gerbang aktivasi. Cek status SEBELUM update agar pesan hanya muncul sekali.
        $wasPendingReseller = Customer::query()
            ->where('user_id', $user->id)
            ->where('reseller_status', 'pending')
            ->exists();

        // Sócio bukan Crush (beda alur, keputusan pemilik 8 Des 2026): pending
        // Sócio yang masih ber-rol crush (sisa sebelum aturan ini) dinaikkan ke
        // customer saat verifikasi — mesin state buyer tidak berlaku untuk mereka.
        if ($wasPendingReseller && $user->role !== User::ROLE_CUSTOMER) {
            $user->forceFill(['role' => User::ROLE_CUSTOMER])->save();
        }

        // PRD 7.4: "Setelah verifikasi -> role = Crush" (naik ke Customer hanya lewat order terverifikasi).
        // Role yang sudah lebih tinggi (customer yang verifikasi ulang setelah ganti email) tidak diturunkan.
        $user->forceFill([
            'email_verified_at' => now(),
            'role' => $user->role ?: User::ROLE_CRUSH,
        ])->save();

        if ($user->role === User::ROLE_CRUSH) {
            Crush::firstOrCreate(['user_id' => $user->id]);
        }

        app(ResellerService::class)->activateOnVerifiedEmail($user);

        if ($wasPendingReseller) {
            app(UserNotificationService::class)->notify(
                $user,
                'reseller_status',
                'Akun Sócio kamu aktif!',
                '/reseller',
                'Email terverifikasi — harga khusus Sócio sudah otomatis berlaku. Capai min. belanja tier untuk dapat potongan lebih besar.'
            );
        }

        // Keputusan desain: verifikasi email tercatat di Log Sistem.
        AuthLog::record(AuthLog::ACTION_EMAIL_VERIFIED, $user->email, $user->id);

        // intended(): pendaftar yang datang dari tab mobile sudah punya url.intended
        // (halaman asal yang tadi dituju) sejak form daftar dibuka. Tanpa target,
        // intended() jatuh ke dashboard seperti sebelumnya.
        $redirect = $request->user()
            ? redirect()->intended(route('dashboard'))
            : redirect('/login');

        return $wasPendingReseller
            ? $redirect->with('status', 'Email terverifikasi. Akun Sócio kamu otomatis aktif — harga khusus sudah berlaku.')
            : $redirect;
    }

    public function resend(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect('/');
        }

        $request->user()->sendEmailVerificationNotification();

        return redirect('/email/verify')->with('status', 'Link verifikasi baru telah dikirim ke email Anda.');
    }
}
