<?php

namespace App\Console\Commands;

use App\Models\EmailLog;
use App\Models\OrderStatus;
use App\Models\User;
use App\Notifications\WinbackNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CrmWinback extends Command
{
    /**
     * CRM win-back: email "kembali belanja" otomatis ke pelanggan pasif.
     *
     * Definisi pasif (aturan via settings, tanpa deploy):
     *  - winback_days (default 90) — hari sejak order terakhir (semua status
     *    KECUALI pembayaran_gagal: order gagal bukan interaksi belanja).
     *  - winback_repeat_days (default 60) — jangan kirim ulang lebih cepat dari
     *    ini; cek lewat email_logs (template_code=winback) supaya gak jadi spam.
     *
     * Terkirim = email_logs terisi otomatis oleh LogSentNotification — admin
     * bisa audit siapa yang sudah diemail kapan. Hanya customer terverifikasi;
     * admin/super_admin dan akun belum verifikasi tidak diemail.
     *
     * @var string
     */
    protected $signature = 'crm:winback {--dry-run : Hitung kandidat saja, tidak mengirim}';

    protected $description = 'CRM: kirim email win-back ke pelanggan yang lama tidak berbelanja (batas via settings winback_days & winback_repeat_days)';

    public function handle(): int
    {
        $days = max(30, (int) setting('winback_days', 90));
        $repeat = max(14, (int) setting('winback_repeat_days', 60));
        $cutoff = now()->subDays($days);

        // Terakhir diemail win-back dalam jendela repeat → skip (anti-spam).
        $recentlySent = EmailLog::query()
            ->where('template_code', 'winback')
            ->where('created_at', '>=', now()->subDays($repeat))
            ->pluck('recipient_email')
            ->map(fn ($e) => mb_strtolower(trim((string) $e)))
            ->flip();

        // Pelanggan pasif: punya riwayat order, terakhirnya lebih tua dari cutoff.
        $passive = User::query()
            ->join('orders', 'orders.user_id', '=', 'users.id')
            ->where('users.role', 'customer')
            ->whereNotNull('users.email_verified_at')
            ->whereNotIn('orders.status', [OrderStatus::PembayaranGagal->value])
            ->groupBy('users.id', 'users.name', 'users.email')
            ->select('users.id', 'users.name', 'users.email', DB::raw('MAX(orders.created_at) as last_order_at'))
            ->having('last_order_at', '<=', $cutoff)
            ->get()
            ->filter(fn ($row) => ! $recentlySent->has(mb_strtolower(trim((string) $row->email))));

        if ($this->option('dry-run')) {
            $this->info("DRY-RUN — pasif (>{$days} hari): {$passive->count()} kandidat dikirim, {$recentlySent->count()} skip karena baru diemail <{$repeat} hari.");

            foreach ($passive->take(10) as $row) {
                $this->line("  {$row->email} — terakhir order: {$row->last_order_at}");
            }

            return self::SUCCESS;
        }

        $sent = 0;
        foreach ($passive as $row) {
            $user = User::find($row->id);
            if (! $user) {
                continue;
            }
            $user->notify(new WinbackNotification);
            $sent++;
        }

        $this->info("Selesai — email win-back terkirim: {$sent} dari {$passive->count()} pelanggan pasif (batas {$days} hari, anti-spam {$repeat} hari).");

        return self::SUCCESS;
    }
}
