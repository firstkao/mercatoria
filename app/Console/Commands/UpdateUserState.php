<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\OrderStatusLog;
use App\Services\User\UserNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class UpdateUserState extends Command
{
    protected $signature = 'user:update-state';

    protected $description = 'Transisi state Customer MVP → Ex → ONS → Blocked + notif H-7 (PRD 7.8/7.9)';

    private const KEPUTUS = ['selesai', 'pembayaran_gagal', 'dana_dikembalikan', 'hangus', 'hangus_permanen'];

    public function handle(UserNotificationService $notifications): int
    {
        $changed = 0;
        $exDays = (int) setting('state_threshold_ex_days', 30);
        $onsDays = (int) setting('state_threshold_ons_days', 60);
        $notifyH7 = (bool) setting('state_notify_h7_enabled', true);

        Customer::query()
            ->whereIn('current_state', ['MVP', 'Ex', 'ONS'])
            ->with('user')
            ->each(function (Customer $customer) use ($notifications, &$changed, $exDays, $onsDays, $notifyH7): void {
                // Sócio (semua status non-none) tidak ikut mesin state buyer —
                // akun mereka tidak didorong beli; MVP→Ex→Blocked akan mengunci
                // katalog Sócio yang gak “membeli” (maklumat salah sasaran).
                if (in_array($customer->reseller_status, ['pending', 'aktif', 'ditangguhkan'], true)) {
                    return;
                }

                $user = $customer->user;

                if (! $user || ! $user->orders()->exists()) {
                    return;
                }

                if ($user->orders()->whereNotIn('status', self::KEPUTUS)->exists()) {
                    $target = 'MVP';
                    $days = 0;
                } else {
                    $lastKeputus = OrderStatusLog::query()
                        ->whereIn('order_id', $user->orders()->select('id'))
                        ->whereIn('status', self::KEPUTUS)
                        ->max('created_at');

                    if (! $lastKeputus) {
                        return;
                    }

                    $days = (int) Carbon::parse($lastKeputus)->diffInDays(now());
                    $target = $days > $onsDays ? 'Blocked' : ($days > $exDays ? 'ONS' : 'Ex');
                }

                if ($customer->current_state !== $target) {
                    $customer->update(['current_state' => $target, 'state_updated_at' => now()]);
                    $changed++;
                }

                // PRD 7.8: notif H-7 — Ex → ONS di hari ke-(exDays-7), ONS → Blocked di hari ke-(onsDays-7).
                if ($notifyH7 && $target === 'Ex' && $days === $exDays - 7) {
                    $notifications->notify($user, 'state_warning', 'Kamu sudah '.($exDays - 7).' hari tidak order. Yuk order sebelum jadi ONS.', '/dashboard');
                }

                if ($notifyH7 && $target === 'ONS' && $days === $onsDays - 7) {
                    $notifications->notify($user, 'state_warning', 'Kamu sudah '.($onsDays - 7).' hari tidak order. Yuk order sebelum akun ke-lock!', '/dashboard');
                }
            });

        $this->info("{$changed} state user diperbarui.");

        return self::SUCCESS;
    }
}
