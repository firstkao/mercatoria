<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\User;
use App\Services\User\UserNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * PRD §52.4 (v4.20): reseller AKTIF yang belum pernah punya order sama sekali
 * dalam `reseller_purge_days` (default 90) hari sejak ACC dihapus PERMANEN
 * (akun + customer + data pendaftaran; koin hangus) — tidak dapat di-undo.
 * Reseller yang sudah pernah order tidak pernah kena purge (decay lewat window).
 */
class PurgeInactiveResellers extends Command
{
    protected $signature = 'reseller:purge-inactive';

    protected $description = 'Purge reseller aktif tanpa order selama reseller_purge_days sejak ACC (PRD 52.4)';

    public function handle(UserNotificationService $notifications): int
    {
        $days = (int) setting('reseller_purge_days', 90);

        if ($days <= 0) {
            $this->info('reseller_purge_days = 0 — purge nonaktif.');

            return self::SUCCESS;
        }

        $query = User::query()
            ->whereHas('customer', fn ($q) => $q
                ->where('reseller_status', 'aktif')
                ->whereNotNull('reseller_acc_at')
                ->where('reseller_acc_at', '<=', now()->subDays($days)))
            ->whereDoesntHave('orders');

        // Kabar H-7: satu-satunya kewajiban memberi kabar sebelum hapus (dedup per tanggal).
        $warnDate = now()->subDays($days - 7)->toDateString();
        User::query()
            ->whereHas('customer', fn ($q) => $q
                ->where('reseller_status', 'aktif')
                ->whereDate('reseller_acc_at', $warnDate))
            ->whereDoesntHave('orders')
            ->each(fn (User $user) => $notifications->notify(
                $user,
                'state_warning',
                'Status reseller-mu akan dihapus permanen 7 hari lagi karena belum ada order. Daftar ulang dari nol bila berminat.',
                '/dashboard'
            ));

        $count = 0;

        // Guard transaksi + lock baris (idiom PurgeCrushAccounts — anti race dengan checkout).
        $query->each(function (User $user) use (&$count): void {
            DB::transaction(function () use ($user, &$count): void {
                $locked = User::query()
                    ->whereKey($user->id)
                    ->whereHas('customer', fn ($q) => $q
                        ->where('reseller_status', 'aktif')
                        ->where('reseller_acc_at', '<=', now()->subDays((int) setting('reseller_purge_days', 90))))
                    ->whereDoesntHave('orders')
                    ->lockForUpdate()
                    ->first();

                if (! $locked) {
                    return; // Baru saja order / status berubah — biarkan hidup.
                }

                $locked->delete(); // cascade customer + koin/reseller data (FK on delete).
                $count++;
            });
        });

        $this->info("{$count} reseller pasif dihapus.");

        return self::SUCCESS;
    }
}
