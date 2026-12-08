<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Customer;
use App\Models\User;
use App\Services\User\ResellerService;
use App\Services\User\UserNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Manajemen reseller (PRD §52.1/52.2 v4.21).
 *
 * Tidak ada ACC/tolak: status aktif diberikan otomatis setelah verifikasi email.
 * Admin hanya menangguhkan / mengaktifkan kembali reseller yang bermasalah.
 */
class ResellerController extends Controller
{
    public function __construct(private ResellerService $resellers, private UserNotificationService $notifications) {}

    public function index(): View
    {
        $aktif = Customer::query()
            ->with('user:id,name,email')
            ->where('reseller_status', 'aktif')
            ->orderBy('email')
            ->get();

        $tiers = [];
        foreach ($aktif as $customer) {
            $tiers[$customer->user_id] = [
                'tier' => $customer->reseller_tier,
                'window' => $this->resellers->windowSum($customer),
            ];
        }

        return view('admin.reseller.index', [
            'aktif' => $aktif,
            'tiers' => $tiers,
            'ditangguhkan' => Customer::query()
                ->with('user:id,name,email')
                ->where('reseller_status', 'ditangguhkan')
                ->orderBy('email')
                ->get(),
            'purgeDays' => (int) setting('reseller_purge_days', 30),
        ]);
    }

    /** Tangguhkan: benefit mati (harga khusus, tier), tapi akun & riwayat tetap. */
    public function suspend(Request $request, User $user): RedirectResponse
    {
        $customer = $this->customerOf($user);
        if ($customer->reseller_status !== 'aktif') {
            return back()->with('error', 'Hanya reseller aktif yang bisa ditangguhkan.');
        }

        $customer->update(['reseller_status' => 'ditangguhkan']);

        $this->notifications->notify($user, 'reseller_status', 'Status Sócio-mu ditangguhkan. Hubungi admin untuk info lebih lanjut.', '/reseller');
        AdminLog::record($request->user(), 'reseller_suspend', 'User', $user->id, null, null, 'Tangguhkan reseller '.$user->email);

        return back()->with('status', $user->name.' ditangguhkan.');
    }

    /** Aktifkan lagi dari ditangguhkan — jatah purge dimulai ulang (keputusan manual admin). */
    public function aktifkan(Request $request, User $user): RedirectResponse
    {
        $customer = $this->customerOf($user);
        if ($customer->reseller_status !== 'ditangguhkan') {
            return back()->with('error', 'Hanya reseller ditangguhkan yang bisa diaktifkan.');
        }

        $customer->update(['reseller_status' => 'aktif', 'reseller_acc_at' => now()]);

        $this->resellers->applyResellerTier($user);
        $this->notifications->notify($user, 'reseller_status', 'Status Sócio-mu diaktifkan lagi!', '/dashboard');
        AdminLog::record($request->user(), 'reseller_aktifkan', 'User', $user->id, null, null, 'Aktifkan reseller '.$user->email);

        return back()->with('status', $user->name.' diaktifkan lagi.');
    }

    private function customerOf(User $user): Customer
    {
        $customer = Customer::firstWhere('user_id', $user->id);
        abort_if(! $customer, 404);

        return $customer;
    }
}
