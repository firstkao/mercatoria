<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\User;
use App\Services\User\UserNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * PRD §52.4 (revisi v4.21): reseller (pending maupun aktif) yang belum pernah
 * punya order sama sekali dalam `reseller_purge_days` (default 30) hari sejak
 * DAFTAR dihapus PERMANEN — akun + customer + data pendaftaran; koin hangus.
 *
 * Tanpa ACC manual, patokan "sejak daftar" disimpan di reseller_acc_at saat
 * pendaftaran (pending), jadi akun yang telat verifikasi tetap dihitung dari
 * tanggal daftar. Reseller yang sudah pernah order tidak pernah kena purge
 * (decay hanya lewat window tier).
 */
class PurgeInactiveResellers extends Command
{
    protected $signature = 'reseller:purge-inactive';

    protected $description = 'Purge reseller pending/aktif tanpa order selama reseller_purge_days sejak daftar (PRD 52.4)';

    public function handle(UserNotificationService $notifications): int
    {
        $days = (int) setting('reseller_purge_days', 30);

        if ($days <= 0) {
            $this->info('reseller_purge_days = 0 — purge nonaktif.');

            return self::SUCCESS;
        }

        // Baris lama (sebelum v4.21) bisa punya reseller_acc_at = null untuk pending;
        // fallback ke tanggal row Customer dibuat (saat daftar).
        $clockElapsed = function ($query) use ($days): void {
            $cutoff = now()->subDays($days);

            $query->where(function ($q) use ($cutoff): void {
                $q->where('reseller_acc_at', '<=', $cutoff)
                    ->orWhere(function ($q2) use ($cutoff): void {
                        $q2->whereNull('reseller_acc_at')->where('created_at', '<=', $cutoff);
                    });
            });
        };

        // Kabar H-7: satu-satunya kewajiban memberi kabar sebelum hapus.
        $warnDate = now()->subDays($days - 7)->toDateString();

        Customer::query()
            ->with('user')
            ->whereIn('reseller_status', ['pending', 'aktif'])
            ->where(function ($q) use ($warnDate): void {
                $q->whereDate('reseller_acc_at', $warnDate)
                    ->orWhere(function ($q2) use ($warnDate): void {
                        $q2->whereNull('reseller_acc_at')->whereDate('created_at', $warnDate);
                    });
            })
            ->whereHas('user', fn ($q) => $q->whereDoesntHave('orders'))
            ->each(function (Customer $customer) use ($notifications): void {
                if ($customer->user === null) {
                    return;
                }

                $notifications->notify(
                    $customer->user,
                    'state_warning',
                    'Status Sócio-mu akan dihapus permanen 7 hari lagi karena belum ada order sejak daftar. Daftar ulang dari nol bila berminat.',
                    '/reseller'
                );
            });

        $count = 0;

        // Guard transaksi + lock baris (idiom PurgeCrushAccounts — anti race dengan checkout).
        Customer::query()
            ->whereIn('reseller_status', ['pending', 'aktif'])
            ->where($clockElapsed)
            ->whereHas('user', fn ($q) => $q->whereDoesntHave('orders'))
            ->each(function (Customer $customer) use (&$count, $clockElapsed): void {
                DB::transaction(function () use ($customer, &$count, $clockElapsed): void {
                    $locked = User::query()
                        ->whereKey($customer->user_id)
                        ->whereDoesntHave('orders')
                        ->lockForUpdate()
                        ->first();

                    if (! $locked) {
                        return; // Baru saja order — biarkan hidup.
                    }

                    // Re-cek status + clock di dalam transaksi (bisa berubah sejak SELECT).
                    $stillEligible = Customer::query()
                        ->where('user_id', $locked->id)
                        ->whereIn('reseller_status', ['pending', 'aktif'])
                        ->where($clockElapsed)
                        ->exists();

                    if (! $stillEligible) {
                        return;
                    }

                    $locked->delete(); // cascade customer + koin/reseller data (FK on delete).
                    $count++;
                });
            });

        $this->info("{$count} reseller pasif dihapus.");

        return self::SUCCESS;
    }
}
