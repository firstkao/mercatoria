<?php

namespace App\Console\Commands;

use App\Services\Product\SoldCountService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncSoldCount extends Command
{
    protected $signature = 'soldcount:sync';

    protected $description = 'Hitung ulang sold_count semua produk (pembayaran terverifikasi − refund)';

    public function handle(SoldCountService $service): int
    {
        $ids = DB::table('order_items')->whereNotNull('product_id')->distinct()->pluck('product_id');

        foreach ($ids as $id) {
            $service->syncProduct((int) $id);
        }

        $this->info('sold_count disinkronkan untuk '.$ids->count().' produk.');

        return self::SUCCESS;
    }
}
