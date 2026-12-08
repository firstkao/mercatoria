<?php

namespace App\Console\Commands;

use App\Models\Coin;
use App\Models\CoinTransaction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireCoins extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'coin:expire';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Koin expired 1 tahun sejak didapat dihapus dari saldo (PRD 9.3 — termasuk koin refund & hadiah admin)';

    public function handle(): int
    {
        $types = [
            CoinTransaction::TYPE_EARNED_ORDER,
            CoinTransaction::TYPE_EARNED_REFERRAL_REFERRER,
            CoinTransaction::TYPE_EARNED_REFERRAL_REFEREE,
            CoinTransaction::TYPE_EARNED_SHARE,
            CoinTransaction::TYPE_EARNED_BIRTHDAY,
            CoinTransaction::TYPE_EARNED_CHECKIN,
            CoinTransaction::TYPE_EARNED_CHECKIN_BONUS,
            // PRD 9.3: koin hasil refund & hadiah admin ikut kedaluwarsa.
            CoinTransaction::TYPE_REFUND_RETURNED,
            CoinTransaction::TYPE_ADMIN_GIFT,
        ];

        $lots = CoinTransaction::query()
            ->whereIn('type', $types)
            ->where('amount', '>', 0)
            ->where('expired_at', '<=', now())
            ->get();

        $count = 0;

        foreach ($lots as $lot) {
            // Cek idempoten + saldo dalam satu transaksi dengan row lock; lot dengan note "lot:{id}" sudah diproses = lewati.
            // Deduksi = min(nominal lot, balance): wallet ini satu-saldo dan koin fungsional
            // — asumsi pengeluaran FIFO (lot lama dipakai dulu), jadi kalau balance < nominal
            // lot, sisanya memang sudah terpakai dan lot boleh ditutup tanpa ledger per-lot.
            // Jangan "perbaiki" jadi nominal penuh tanpa ledger: itu bisa menarik balance
            // jadi negatif/menambah tuntas koin lot yang masih aktif.
            $processed = DB::transaction(function () use ($lot): bool {
                $coin = Coin::where('user_id', $lot->user_id)->lockForUpdate()->first();

                if (CoinTransaction::where('type', CoinTransaction::TYPE_EXPIRED)->where('note', 'lot:'.$lot->id)->exists()) {
                    return false;
                }

                if ($coin) {
                    $deduct = min($lot->amount, $coin->balance);
                    $coin->decrement('balance', $deduct);

                    CoinTransaction::create([
                        'user_id' => $lot->user_id,
                        'order_id' => $lot->order_id,
                        'type' => CoinTransaction::TYPE_EXPIRED,
                        'amount' => -$deduct,
                        'balance_after' => $coin->fresh()->balance,
                        'note' => 'lot:'.$lot->id,
                    ]);
                }

                return true;
            });

            if (! $processed) {
                continue;
            }

            $count++;
        }

        $this->info("{$count} lot koin expired diproses.");

        return self::SUCCESS;
    }
}
