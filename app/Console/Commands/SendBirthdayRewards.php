<?php

namespace App\Console\Commands;

use App\Models\CoinTransaction;
use App\Models\Customer;
use App\Models\User;
use App\Models\UserVoucher;
use App\Models\Voucher;
use App\Services\User\CoinWalletService;
use App\Services\User\UserNotificationService;
use Illuminate\Console\Command;

class SendBirthdayRewards extends Command
{
    protected $signature = 'user:birthday-bonus';

    protected $description = 'Bonus ulang tahun: 5.000 koin untuk semua user (PRD 9.2) + voucher khusus tier Gold/Platinum state MVP (PRD 50.1 AMANDEMEN v4.19)';

    public function handle(CoinWalletService $coins, UserNotificationService $notifications): int
    {
        $today = now();
        $year = $today->format('Y');

        $users = User::query()
            ->whereNotNull('tgl_lahir')
            ->whereMonth('tgl_lahir', $today->month)
            ->whereDay('tgl_lahir', $today->day)
            ->get();

        $vouchersGranted = 0;

        foreach ($users as $user) {
            // Sócio tidak menerima kado ulang tahun (PRD §52.3 / v4.21: benefit
            // buyer — koin, voucher, absen — disembunyikan; Sócio murni harga
            // khusus per tier). Berlaku untuk pending/aktif/ditangguhkan.
            $isReseller = Customer::query()
                ->where('user_id', $user->id)
                ->where('reseller_status', '!=', 'none')
                ->exists();

            if ($isReseller) {
                continue;
            }

            $alreadyRewarded = CoinTransaction::query()
                ->where('user_id', $user->id)
                ->where('type', CoinTransaction::TYPE_EARNED_BIRTHDAY)
                ->whereDate('created_at', $today->toDateString())
                ->exists();

            if ($alreadyRewarded) {
                continue;
            }

            // PRD 9.2: koin bonus ulang tahun untuk semua user — tidak berubah.
            $coins->credit(
                $user,
                (int) setting('coin_birthday_bonus', 5000),
                null,
                CoinTransaction::TYPE_EARNED_BIRTHDAY,
                'Bonus ulang tahun'
            );

            // PRD 50.1 (AMANDEMEN v4.19): voucher ulang tahun khusus tier —
            // Silver/Gold/Platinum (state MVP), nominal/min belanja dari settings.
            // Classic = baseline: kado ulang tahunnya koin saja (badge saja di tier).
            $vouchersGranted += $this->grantTierVoucher(
                $user,
                'silver',
                'BDAY-S-'.$year.'-'.$user->id,
                'Voucher Ulang Tahun Silver',
                (float) setting('reward_birthday_silver', 15000),
                (float) setting('reward_min_belanja_silver', 100000),
                $notifications
            );

            $vouchersGranted += $this->grantTierVoucher(
                $user,
                'gold',
                'BDAY-G-'.$year.'-'.$user->id,
                'Voucher Ulang Tahun Gold',
                (float) setting('reward_birthday_gold', 25000),
                (float) setting('reward_min_belanja_gold', 200000),
                $notifications
            );

            $vouchersGranted += $this->grantTierVoucher(
                $user,
                'platinum',
                'BDAY-P-'.$year.'-'.$user->id,
                'Voucher Ulang Tahun Platinum',
                (float) setting('reward_birthday_platinum', 50000),
                (float) setting('reward_min_belanja_platinum', 300000),
                $notifications
            );

            // Platinum juga dapat voucher "terima kasih" tahunan (PRD 50.1) —
            // diberikan di momen ulang tahun customer, dedup 1× per tahun.
            $vouchersGranted += $this->grantTierVoucher(
                $user,
                'platinum',
                'TERIMA-'.$year.'-'.$user->id,
                'Voucher Terima Kasih Pelanggan Platinum',
                (float) setting('reward_thanks_platinum', 75000),
                (float) setting('reward_min_belanja_platinum', 300000),
                $notifications
            );
        }

        $this->info(count($users).' user berulang tahun diproses ('.$vouchersGranted.' voucher tier diterbitkan).');

        return self::SUCCESS;
    }

    /**
     * Terbitkan voucher reward ke user bila tier & state-nya cocok.
     * Kode unik per user/tahun → dedup alami (firstOrCreate). Return 1 bila diterbitkan.
     */
    private function grantTierVoucher(User $user, string $tier, string $code, string $name, float $nominal, float $minBelanja, UserNotificationService $notifications): int
    {
        $customer = $user->customer;

        if (! $customer
            || $customer->tier !== $tier
            || $customer->current_state !== 'MVP'
            || $nominal <= 0) { // 0 = reward nonaktif via setting
            return 0;
        }

        $voucher = Voucher::firstOrCreate(
            ['code' => $code],
            [
                'name' => $name,
                'type' => 'nominal',
                'nominal' => $nominal,
                'min_belanja' => $minBelanja,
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
                'Voucher '.$name.' diterima',
                '/profile/wallet',
                'Hadiah tier '.$tier.' di hari spesialmu: voucher Rp'.number_format($nominal, 0, ',', '.').', berlaku hingga '.$expires->translatedFormat('d M Y').'.'
            );

            return 1;
        }

        return 0;
    }
}
