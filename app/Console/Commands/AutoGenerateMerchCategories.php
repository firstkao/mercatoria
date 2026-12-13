<?php

namespace App\Console\Commands;

use App\Services\Product\MerchCategoryService;
use Illuminate\Console\Command;

class AutoGenerateMerchCategories extends Command
{
    protected $signature = 'merch:auto-categories {--discover : Juga buat kategori baru dari kata bersama (nama karakter/series ikut — review hasilnya di admin setelahnya)}';

    protected $description = 'Sinkronisasi kategori merch: match keyword kategori (kata utuh), sisanya masuk Other; kategori baru hanya dengan --discover';

    public function handle(MerchCategoryService $service): int
    {
        $result = $service->autoGenerateFromProducts((bool) $this->option('discover'));

        $this->info("{$result['matched']} produk dikategorikan ke kategori lama, {$result['created']} kategori baru, {$result['othered']} produk masuk Other.");

        return self::SUCCESS;
    }
}
