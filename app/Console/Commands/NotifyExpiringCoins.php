<?php

namespace App\Console\Commands;

use App\Models\CoinTransaction;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\UserVoucher;
use App\Notifications\VoucherExpiringNotification;
use App\Services\User\UserNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class NotifyExpiringCoins extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'coin:expiry-notify';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Notifikasi H-30, H-7, H-1 koin & voucher akan expired (PRD 9.3)';

    public function handle(UserNotificationService $notifications): int
    {
        $types = [
            CoinTransaction::TYPE_EARNED_ORDER,
            CoinTransaction::TYPE_EARNED_REFERRAL_REFERRER,
            CoinTransaction::TYPE_EARNED_REFERRAL_REFEREE,
            CoinTransaction::TYPE_EARNED_SHARE,
            CoinTransaction::TYPE_EARNED_BIRTHDAY,
            CoinTransaction::TYPE_EARNED_CHECKIN,
            CoinTransaction::TYPE_EARNED_CHECKIN_BONUS,
            // PRD 9.3: koin hasil refund & hadiah admin ikut diingatkan.
            CoinTransaction::TYPE_REFUND_RETURNED,
            CoinTransaction::TYPE_ADMIN_GIFT,
        ];

        $notifiedUsers = 0;

        // PRD 9.3: pengingat di H-30, H-7, dan H-1 — bukan tiap hari.
        foreach ([30, 7, 1] as $days) {
            $expiring = CoinTransaction::query()
                ->whereIn('type', $types)
                ->where('amount', '>', 0)
                ->whereDate('expired_at', today()->addDays($days))
                ->get()
                ->groupBy('user_id');

            foreach ($expiring as $userId => $lots) {
                $title = 'Koin sejumlah '.$lots->sum('amount').' akan kedaluwarsa dalam '.$days.' hari';

                $alreadyNotified = UserNotification::where('user_id', $userId)
                    ->where('type', 'coin_expiring')
                    ->where('title', $title)
                    ->whereDate('created_at', today())
                    ->exists();

                if ($alreadyNotified) {
                    continue;
                }

                $notifications->notify(
                    User::findOrFail($userId),
                    'coin_expiring',
                    $title,
                    '/profile/koin'
                );

                $notifiedUsers++;
            }
        }

        $voucherCount = $this->notifyExpiringVouchers($notifications);

        $this->info($notifiedUsers.' user diperingatkan H-30/H-7/H-1 expiry koin, '.$voucherCount.' voucher diperingatkan.');

        return self::SUCCESS;
    }

    /**
     * PRD 9.3: voucher aktif yang akan expired (H-30) -> bell + email.
     */
    private function notifyExpiringVouchers(UserNotificationService $notifications): int
    {
        $expiringVouchers = UserVoucher::query()
            ->where('status', UserVoucher::STATUS_ACTIVE)
            ->whereNotNull('expires_at')
            ->whereBetween('expires_at', [now(), now()->addDays(30)])
            ->get()
            ->groupBy('user_id');

        $count = 0;

        foreach ($expiringVouchers as $userId => $vouchers) {
            $alreadyNotified = UserNotification::where('user_id', $userId)
                ->where('type', 'voucher_expiring')
                ->whereDate('created_at', today())
                ->exists();

            if ($alreadyNotified) {
                continue;
            }

            $user = User::findOrFail($userId);
            $tanggal = $vouchers->min('expires_at')->format('d/m/Y');

            $notifications->notify(
                $user,
                'voucher_expiring',
                'Voucher kamu akan expired pada '.$tanggal,
                '/profile/wallet'
            );
            Notification::send($user, new VoucherExpiringNotification($tanggal));
            $count++;
        }

        return $count;
    }
}
