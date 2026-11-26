<?php

namespace App\Console\Commands;

use App\Models\SpammerIp;
use Illuminate\Console\Command;

class PurgeExpiredSpammerIps extends Command
{
    protected $signature = 'spammer:purge-ips';

    protected $description = 'Hapus baris spammer_ips yang TTL 30 harinya sudah lewat (PRD 10.5)';

    public function handle(): int
    {
        $count = SpammerIp::query()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->delete();

        $this->info("{$count} baris IP terban kedaluwarsa dihapus.");

        return self::SUCCESS;
    }
}
