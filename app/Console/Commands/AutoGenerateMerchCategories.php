<?php

namespace App\Console\Commands;

use App\Services\Product\MerchCategoryService;
use Illuminate\Console\Command;

class AutoGenerateMerchCategories extends Command
{
    protected $signature = 'merch:auto-categories';

    protected $description = 'Sinkronisasi kategori merch: match keyword, buat kategori baru dari >= 5 produk mirip, sisanya masuk Other (PRD 14)';

    public function handle(MerchCategoryService $service): int
    {
        $result = $service->autoGenerateFromProducts();

        $this->info("{$result['matched']} produk dikategorikan ke kategori lama, {$result['created']} kategori baru, {$result['othered']} produk masuk Other.");

        return self::SUCCESS;
    }
}
