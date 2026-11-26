<?php

namespace App\Console\Commands;

use App\Models\AdminNotification;
use App\Models\UserNotification;
use Illuminate\Console\Command;

class PurgeOldNotifications extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notification:purge';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Hapus notifikasi user & admin lebih tua dari batas retensi (default 30 hari, PRD 39.7/41.1)';

    public function handle(): int
    {
        $retentionDays = (int) setting('bell_retention_days', 30);

        $count = UserNotification::where('created_at', '<', now()->subDays($retentionDays))->delete();
        $count += AdminNotification::where('created_at', '<', now()->subDays($retentionDays))->delete();

        $this->info("{$count} notifikasi dihapus (retensi {$retentionDays} hari).");

        return self::SUCCESS;
    }
}
