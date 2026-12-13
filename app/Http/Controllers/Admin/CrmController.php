<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\EmailLog;
use App\Models\OrderStatus;
use App\Models\User;
use App\Notifications\WinbackNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CrmController extends Controller
{
    /**
     * CRM Pelanggan Pasif (umpan pemilik 14 Des 2026): "cust A sudah sekian
     * bulan gak balik, sudah diemail buat balik" — daftar + status emailnya.
     *
     * Definisi pasif & anti-spam dibaca dari settings (winback_days /
     * winback_repeat_days) — diubah di menu Pengaturan, tanpa deploy.
     * Pengiriman otomatis harian lewat `crm:winback` (routes/console.php);
     * halaman ini juga menyediakan kirim manual per pelanggan.
     */
    public function index(): View
    {
        $days = max(30, (int) setting('winback_days', 90));
        $cutoff = now()->subDays($days);

        // Terakhir diemail win-back per pelanggan (dari email_logs — sumber
        // yang sama dipakai pengirim otomatis untuk anti-spam).
        $lastWinback = EmailLog::query()
            ->where('template_code', 'winback')
            ->groupBy('recipient_email')
            ->select('recipient_email', DB::raw('MAX(created_at) as sent_at'))
            ->pluck('sent_at', 'recipient_email');

        $passive = User::query()
            ->join('orders', 'orders.user_id', '=', 'users.id')
            ->leftJoin('customers', 'customers.user_id', '=', 'users.id')
            ->where('users.role', 'customer')
            ->whereNotNull('users.email_verified_at')
            ->whereNotIn('orders.status', [OrderStatus::PembayaranGagal->value])
            ->groupBy('users.id', 'users.name', 'users.email', 'customers.tier', 'customers.total_belanja')
            ->select(
                'users.id', 'users.name', 'users.email',
                'customers.tier', 'customers.total_belanja',
                DB::raw('MAX(orders.created_at) as last_order_at'),
                DB::raw('COUNT(DISTINCT orders.id) as orders_count'),
            )
            ->having('last_order_at', '<=', $cutoff)
            ->orderBy('last_order_at')
            ->get()
            ->map(function ($row) use ($lastWinback) {
                $row->last_winback_at = $lastWinback[mb_strtolower(trim((string) $row->email))] ?? null;

                return $row;
            });

        return view('admin.crm.index', [
            'passive' => $passive,
            'days' => $days,
            'belum' => $passive->filter(fn ($r) => $r->last_winback_at === null)->count(),
        ]);
    }

    public function send(User $user): RedirectResponse
    {
        if ($user->role !== 'customer' || $user->email_verified_at === null) {
            return back()->with('error', 'Hanya customer terverifikasi yang bisa dikirim email win-back.');
        }

        $user->notify(new WinbackNotification);
        AdminLog::record(auth()->user(), 'create', 'User', $user->id, null, ['email' => $user->email], 'CRM: kirim win-back manual');

        return back()->with('status', 'Email win-back terkirim ke '.$user->email.'.');
    }
}
