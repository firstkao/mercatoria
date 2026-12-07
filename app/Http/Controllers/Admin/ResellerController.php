<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use App\Models\AdminLog;
use App\Services\User\ResellerService;
use App\Services\User\UserNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * ACC & manajemen reseller (PRD §52.1/52.2 v4.20).
 * Status: none → pending (ajukan user) → aktif (ACC admin) ⇄ ditangguhkan.
 */
class ResellerController extends Controller
{
    public function __construct(private ResellerService $resellers, private UserNotificationService $notifications)
    {
    }

    public function index(): View
    {
        $pending = Customer::query()
            ->with('user:id,name,email')
            ->where('reseller_status', 'pending')
            ->orderBy('updated_at')
            ->get();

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
            'pending' => $pending,
            'aktif' => $aktif,
            'tiers' => $tiers,
            'ditangguhkan' => Customer::query()
                ->with('user:id,name,email')
                ->where('reseller_status', 'ditangguhkan')
                ->orderBy('email')
                ->get(),
            'purgeDays' => (int) setting('reseller_purge_days', 90),
        ]);
    }

    /** Terima: status → aktif, reseller_acc_at = sekarang (dasar purge §52.4). */
    public function acc(Request $request, User $user): RedirectResponse
    {
        $customer = $this->customerOf($user);
        if ($customer->reseller_status !== 'pending') {
            return back()->with('error', 'Hanya pengajuan pending yang bisa di-ACC.');
        }

        $customer->update([
            'reseller_status' => 'aktif',
            'reseller_acc_at' => now(),
        ]);

        // Tier awal langsung dievaluasi (biasanya null — belum ada belanja reseller).
        $this->resellers->applyResellerTier($user);

        $this->notifications->notify($user, 'reseller_status', 'Ajakan Sócio diterima! Harga khusus sudah aktif di akunmu.', '/dashboard');
        AdminLog::record($request->user(), 'reseller_acc', 'User', $user->id, null, null, 'ACC reseller '.$user->email);

        return back()->with('status', $user->name.' kini reseller aktif.');
    }

    /** Tolak pengajuan (bisa mengajukan lagi). */
    public function tolak(Request $request, User $user): RedirectResponse
    {
        $customer = $this->customerOf($user);
        if ($customer->reseller_status !== 'pending') {
            return back()->with('error', 'Hanya pengajuan pending yang bisa ditolak.');
        }

        $customer->update(['reseller_status' => 'none', 'reseller_tier' => null, 'reseller_acc_at' => null]);

        $this->notifications->notify($user, 'reseller_status', 'Ajuan Sócio kamu belum diterima kali ini. Coba lagi nanti.', '/reseller');
        AdminLog::record($request->user(), 'reseller_tolak', 'User', $user->id, null, null, 'Tolak reseller '.$user->email);

        return back()->with('status', 'Ajuan ditolak.');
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

    /** Aktifkan lagi dari ditangguhkan — window dihitung ulang, purge bisa datar nol. */
    public function aktifkan(Request $request, User $user): RedirectResponse
    {
        $customer = $this->customerOf($user);
        if ($customer->reseller_status !== 'ditangguhkan') {
            return back()->with('error', 'Hanya reseller ditangguhkan yang bisa diaktifkan.');
        }

        // per-jurnal: ACC ulang = tanggal ACC baru (dasar purge dikembalikan nol — reseller
        // diberi peluang baru tanpa order selama purge_days).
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
