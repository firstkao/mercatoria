<?php

namespace App\Console\Commands;

use App\Models\UserVoucher;
use Illuminate\Console\Command;

/**
 * Kedaluwarsa voucher (audit run-2): tidak ada jalur apa pun yang menandai
 * user_voucher ACTIVE → EXPIRED ketika expires_at lewat — checkout memang sudah
 * disaring isUsable(), tapi admin card "voucher kedaluwarsa" selalu 0, dan
 * voucher kadaluarsa masih nongol di daftar milik user.
 *
 * Cron harian menandai semua voucher ACTIVE yang lewat expires_at → EXPIRED.
 */
class ExpireVouchers extends Command
{
    protected $signature = 'vouchers:expire';

    protected $description = 'Tandai voucher user yang lewat expires_at sebagai kedaluwarsa (status EXPIRED)';

    public function handle(): int
    {
        $count = UserVoucher::query()
            ->where('status', UserVoucher::STATUS_ACTIVE)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->update(['status' => UserVoucher::STATUS_EXPIRED]);

        $this->info("{$count} voucher kedaluwarsa ditandai.");

        return self::SUCCESS;
    }
}
