<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\User\ResellerService;
use App\Services\User\UserNotificationService;
use App\Services\User\UserTierService;
use Illuminate\Console\Command;

class UpdateCustomerTier extends Command
{
    protected $signature = 'customer:update-tier';

    protected $description = 'Evaluasi tier Silver/Gold/Platinum dari window bergulir 12 bulan (PRD 50 AMANDEMEN v4.19 / D11) + nudge 30 hari sebelum turun tier';

    public function handle(UserTierService $tiers, ResellerService $resellers): int
    {
        $count = 0;
        $nudged = 0;

        foreach (Customer::query()->cursor() as $customer) {
            $user = $customer->user;

            if (! $user) {
                continue;
            }

            $tiers->applyTier($user);
            $count++;

            // PRD §52: tier reseller juga dievaluasi harian supaya diskon otomatis
            // turun saat order lama keluar window — bukan hanya saat order baru.
            if ($customer->isResellerAktif()) {
                $resellers->applyResellerTier($user);

                continue;
            }

            $nudged += $this->nudgeIfDropping($user, $customer, $tiers);
        }

        $this->info($count.' customer dievaluasi tier-nya ('.$nudged.' nudge turun tier terkirim).');

        return self::SUCCESS;
    }

    /**
     * AMANDEMEN v4.19: nudge 30 hari — email/notif "tier akan berakhir" untuk
     * customer Gold/Platinum yang proyeksi turun dalam 30 hari. Dedup per tanggal
     * turun (pesan memuat tanggal proyeksi); dikirim ke state MVP/Ex saja
     * (ONS/Blocked tidak relevan di-nudge).
     */
    private function nudgeIfDropping(User $user, Customer $customer, UserTierService $tiers): int
    {
        $drop = $tiers->projectedDrop($customer);

        if ($drop === null || $drop['date']->isAfter(now()->addDays(30))) {
            return 0;
        }

        if (! in_array($customer->current_state, ['MVP', 'Ex'], true)) {
            return 0;
        }

        $dropDate = $drop['date']->toDateString();

        $already = UserNotification::query()
            ->where('user_id', $user->id)
            ->where('type', 'tier_nudge')
            ->where('message', 'like', '%'.$dropDate.'%')
            ->exists();

        if ($already) {
            return 0;
        }

        $tierLabel = ucfirst($customer->tier);
        $pesan = sprintf(
            'Tier %s-mu diperkirakan berakhir pada %s. Belanja %s lagi dalam %d bulan terakhir untuk mempertahankannya. (ref: %s)',
            $tierLabel,
            $drop['date']->translatedFormat('d F Y'),
            'Rp'.number_format($drop['deficit'], 0, ',', '.'),
            max(1, (int) setting('tier_window_months', 12)),
            $dropDate
        );

        app(UserNotificationService::class)->notify(
            $user,
            'tier_nudge',
            'Tier '.$tierLabel.'-mu akan berakhir',
            '/dashboard',
            $pesan
        );

        return 1;
    }
}
