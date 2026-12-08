<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Spammer;
use Illuminate\Console\Command;

class RecheckUnblockGrace extends Command
{
    protected $signature = 'spammer:recheck-grace';

    protected $description = 'Re-block Customer yang lewat grace period 7 hari unblock tanpa bayar (PRD 7.8)';

    public function handle(): int
    {
        $count = 0;

        Customer::query()
            ->where('current_state', 'Grace')
            ->whereNotNull('unblock_grace_until')
            ->where('unblock_grace_until', '<=', now())
            ->with('user')
            ->each(function (Customer $customer) use (&$count): void {
                // CO (Buat Pesanan) dalam masa Grace → lanjut MVP (verifikasi pembayaran manual oleh admin).
                $hasOrder = $customer->user?->orders()
                    ->where('created_at', '>=', $customer->unblock_grace_until->copy()->subDays((int) setting('unblock_grace_days', 7)))
                    ->exists();

                if ($hasOrder) {
                    $customer->update(['current_state' => 'MVP', 'unblock_grace_until' => null, 'state_updated_at' => now()]);

                    return;
                }

                $customer->update([
                    'current_state' => 'Blocked',
                    'unblock_grace_until' => null,
                    'unblock_count' => $customer->unblock_count + 1,
                    'state_updated_at' => now(),
                ]);

                // PRD 10.4: kunci identitas aktif lagi saat grace gagal. Setelah
                // unblock_count mencapai MAX_UNBLOCK, status ini menjadi permanen
                // dan admin tidak bisa membukanya lagi.
                $spammer = Spammer::query()
                    ->where(function ($query) use ($customer): void {
                        $query->where('email', $customer->email);

                        if ($customer->no_hp) {
                            $query->orWhere('no_hp', $customer->no_hp);
                        }
                    })
                    ->first();

                $spammer?->update(['status' => Spammer::STATUS_BLOCKED, 'banned_at' => now()]);

                $count++;
            });

        $this->info("{$count} akun diblokir kembali.");

        return self::SUCCESS;
    }
}
