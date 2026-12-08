<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\User;
use App\Models\UserVoucher;
use App\Models\Voucher;
use App\Services\User\UserNotificationService;
use Illuminate\Console\Command;

class GrantAnniversaryRewards extends Command
{
    protected $signature = 'reward:anniversary';

    protected $description = 'Voucher ulang tahun MERCATORIA (14 Oktober) khusus Gold & Platinum state MVP, wajib berkadaluwarsa (PRD 50.1 AMANDEMEN v4.19)';

    public function handle(UserNotificationService $notifications): int
    {
        $year = now()->format('Y');
        $granted = 0;

        // Sócio tidak menerima kado (PRD §52.3 / v4.21 — tanpa koin/voucher):
        // eks-buyer yang naik jadi Sócio menyimpan tier/state MVP milik masa
        // buyer-nya, jadi guardnya di query, bukan di state.
        $customers = Customer::query()
            ->whereIn('tier', ['gold', 'platinum'])
            ->where('current_state', 'MVP')
            ->where('reseller_status', 'none')
            ->whereHas('user')
            ->with('user')
            ->get();

        foreach ($customers as $customer) {
            $user = $customer->user;

            if (! $user) {
                continue;
            }

            $isPlatinum = $customer->tier === 'platinum';
            $nominal = (float) setting($isPlatinum ? 'reward_anniversary_platinum' : 'reward_anniversary_gold', $isPlatinum ? 50000 : 25000);

            if ($nominal <= 0) { // 0 = reward nonaktif via setting
                continue;
            }

            $voucher = Voucher::firstOrCreate(
                ['code' => ($isPlatinum ? 'ANIV-P-' : 'ANIV-G-').$year.'-'.$user->id],
                [
                    'name' => 'Ulang Tahun Mercatoria '.ucfirst($customer->tier),
                    'type' => 'nominal',
                    'nominal' => $nominal,
                    'min_belanja' => (float) setting($isPlatinum ? 'reward_min_belanja_platinum' : 'reward_min_belanja_gold', $isPlatinum ? 300000 : 200000),
                    'is_active' => true,
                    'is_public' => false,
                ]
            );

            $expires = now()->addDays(max(1, (int) setting('reward_expiry_days', 60)));

            $userVoucher = UserVoucher::firstOrCreate(
                ['user_id' => $user->id, 'voucher_id' => $voucher->id],
                ['status' => UserVoucher::STATUS_ACTIVE, 'expires_at' => $expires]
            );

            if ($userVoucher->wasRecentlyCreated) {
                $notifications->notify(
                    $user,
                    'voucher',
                    'Kado ulang tahun Mercatoria diterima',
                    '/profile/wallet',
                    'Mercatoria berulang tahun — voucher Rp'.number_format((float) $voucher->nominal, 0, ',', '.').' sebagai terima kasih buat pelanggan '.ucfirst($customer->tier).', berlaku hingga '.$expires->translatedFormat('d M Y').'.'
                );

                $granted++;
            }
        }

        $this->info($granted.' voucher ulang tahun Mercatoria diterbitkan.');

        return self::SUCCESS;
    }
}
