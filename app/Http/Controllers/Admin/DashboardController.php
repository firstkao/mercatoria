<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PreorderPage;
use App\Models\Product;
use App\Models\Refund;
use App\Models\Spammer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $today = now()->startOfDay();
        $month = now()->startOfMonth();
        $lastMonth = now()->subMonthNoOverflow()->startOfMonth();
        $week = now()->subWeek();
        $batasPreorder = now()->addDays(3);

        $monthOrders = Order::where('created_at', '>=', $month)->count();
        $lastMonthOrders = Order::whereBetween('created_at', [$lastMonth, $month])->count();
        $monthRevenue = Payment::where('status', Payment::STATUS_VERIFIED)
            ->where('type', '!=', Payment::TYPE_REFUND)
            ->whereHas('order', fn ($q) => $q->whereNotIn('status', ['pembayaran_gagal', 'hangus', 'hangus_permanen', 'dana_dikembalikan']))
            ->where('created_at', '>=', $month)
            ->sum('amount');
        $lastMonthRevenue = Payment::where('status', Payment::STATUS_VERIFIED)
            ->where('type', '!=', Payment::TYPE_REFUND)
            ->whereHas('order', fn ($q) => $q->whereNotIn('status', ['pembayaran_gagal', 'hangus', 'hangus_permanen', 'dana_dikembalikan']))
            ->whereBetween('created_at', [$lastMonth, $month])
            ->sum('amount');

        $weeklyOrders = collect(range(6, 0))->map(function (int $ago) {
            $day = now()->subDays($ago);

            return Order::whereDate('created_at', $day)->count();
        })->values();

        return view('admin.dashboard', [
            'totalOrders' => Order::count(),
            'todayOrders' => Order::where('created_at', '>=', $today)->count(),
            'monthRevenue' => $monthRevenue,
            'orderGrowthPercent' => $lastMonthOrders > 0 ? round((($monthOrders - $lastMonthOrders) / $lastMonthOrders) * 100, 1) : null,
            'revenueGrowthPercent' => $lastMonthRevenue > 0 ? round((($monthRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100, 1) : null,
            'weeklyOrders' => $weeklyOrders,
            'newUsers' => User::whereNotIn('role', [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN])
                ->where('created_at', '>=', $week)
                ->count(),
            'pendingVerifications' => Payment::where('status', Payment::STATUS_PENDING)->count(),
            'newOrders' => Order::where('status', 'menunggu_pembayaran')->count(),
            'topProducts' => Product::orderByDesc('sold_count')->limit(5)->get(['id', 'name', 'sold_count']),
            // DS 14.2: panel "Pesanan Menunggu Aksi" + "5 Notifikasi Admin Terbaru".
            'pesananMenungguAksi' => [
                'verifikasi_bukti' => Payment::where('status', Payment::STATUS_PENDING)->count(),
                'refund_pending' => Refund::where('status', Refund::STATUS_REQUESTED)->count(),
                'spammer_baru' => Spammer::where('created_at', '>=', $week)->count(),
                'order_baru' => Order::where('status', 'menunggu_pembayaran')->count(),
                // "Hampir Hangus (7h)": order menunggu pelunasan dengan batas pickup <= 7 jam lagi.
                'hampir_hangus' => Order::where('status', 'menunggu_pelunasan_pengambilan')
                    ->where('pickup_deadline_at', '>=', now())
                    ->where('pickup_deadline_at', '<=', now()->addHours(7))
                    ->count(),
                // Umpan pemilik 5 Des: banner preorder yang masa berlakunya tinggal <= 3 hari
                // — satu-satunya item yang hanya bisa diatasi pemilik (perpanjang/edit).
                'preorder_segera' => PreorderPage::query()
                    ->where('status', 'publish')
                    ->get()
                    ->filter(function (PreorderPage $page) use ($batasPreorder) {
                        foreach ($page->blocks() as $block) {
                            $end = isset($block['end']) ? Carbon::parse($block['end']) : null;
                            if ($end?->between(now(), $batasPreorder)) {
                                return true;
                            }
                        }

                        return false;
                    })
                    ->count(),
            ],
            'notifikasiTerbaru' => AdminNotification::orderByDesc('id')->limit(5)->get(),
            'recentOrders' => Order::with('user:id,name')->orderByDesc('id')->limit(7)->get(['id', 'no_order', 'user_id', 'status', 'total', 'created_at']),
            // Distribusi status order untuk donut chart dashboard.
            'orderStatusCounts' => Order::query()
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
        ]);
    }
}
