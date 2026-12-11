<?php

/**
 * MerchImport: CSV bergaya export WooCommerce (kompatibel juga template sederhana).
 * Fokus: pemetaan kolom, back-calc harga IDR → RMB, game/kategori, varian, idempoten.
 * Foto tidak diuji (butuh jaringan) — dijalankan dengan --skip-images.
 */
function merch_wc_csv(): string
{
    return <<<'CSV'
type,SKU,Name,Published,Categories,Tags,Images,Parent,Attribute 1 Name,Attribute 1 Value(s),Regular price,Sale price,Weight (kg),Stock,In stock?
variable,MER-A-001,Standee Chibi Genshin Deluxe,1,Genshin Impact > Standee,,http://old.example/img/a1.jpg,,,,,,,1
variation,MER-A-001-V1,Standee Chibi Genshin Deluxe,1,Genshin Impact > Standee,,http://old.example/img/a1a.jpg,MER-A-001,Ukuran,5 cm,50000,,,
variation,MER-A-001-V2,Standee Chibi Genshin Deluxe,1,Genshin Impact > Standee,,http://old.example/img/a1b.jpg,MER-A-001,Ukuran,10 cm,90000,,,
simple,MER-B-001,Plush Honkai Star Rail Firefly,1,Honkai: Star Rail > Plush,"firefly, hot",http://old.example/img/b1.jpg,,,,,,0.25,1
simple,MER-C-001,Shikishi Limited Yor Forger (Last Stock),1,Spy x Family > Shikishi,,http://old.example/img/c1.jpg,,,,,,0.08,0
CSV;
}

it('import CSV gaya WooCommerce: produk, varian, game, harga back-calc, idempoten', function () {
    // Persiapan: game sudah ter-seed, toko ada (StoreSeeder tidak dipanggil → buat manual).
    (new Database\Seeders\GameSeeder)->run();
    (new Database\Seeders\MerchCategorySeeder)->run();
    App\Models\Store::factory()->create(['name' => 'Toko Uji']);

    $path = storage_path('app/merch-import-test.csv');
    file_put_contents($path, merch_wc_csv());

    $this->artisan('merch:import', ['file' => $path, '--skip-images' => true])->assertExitCode(0);

    // Produk induk variable + 2 produk simple (varian bukan produk).
    expect(App\Models\Product::count())->toBe(3);

    $parent = App\Models\Product::where('sku', 'MER-A-001')->first();
    expect($parent)->not->toBeNull()
        ->and($parent->type)->toBe(App\Models\Product::TYPE_VARIABLE)
        ->and($parent->status)->toBe(App\Models\Product::STATUS_DRAFT)
        ->and($parent->slug)->not->toBeEmpty()
        // game match dari kolom Categories (bukan game baru).
        ->and($parent->game->name)->toBe('Genshin Impact')
        // kategori merch match keyword "standee".
        ->and($parent->merch_category_id)->not->toBeNull()
        // induk variable tanpa harga → price_rmb 0 (harga di varian, PRD 47.11).
        ->and((float) $parent->price_rmb)->toBe(0.0)
        // weight dari keyword "standee" (80g).
        ->and($parent->weight_gram)->toBe(80);

    // Varian: back-calc IDR → RMB memakai rumus ShippingCalculator terbalik.
    $v1 = App\Models\ProductVariant::where('sku', 'MER-A-001-V1')->first();
    $v2 = App\Models\ProductVariant::where('sku', 'MER-A-001-V2')->first();
    expect($v1)->not->toBeNull()
        ->and($v2)->not->toBeNull()
        ->and($v1->name)->toContain('5 cm')
        ->and((float) $v1->price_rmb)->toBeGreaterThan(0.0)
        ->and((float) $v2->price_rmb)->toBeGreaterThan((float) $v1->price_rmb);

    // Verifikasi angka back-calc: rate 3000, profit 11%, ongkir berat 80g.
    $ongkir = (80 / 1000) * 25000 + (80 / 1000) * 60000 * 0.5; // 4400
    $expected = round((50000 / 1.11 - $ongkir) / 3000, 2);
    expect((float) $v1->price_rmb)->toBe($expected);

    // Produk simple: berat dari kolom kg (0.25 → 250g); baris fixture tanpa harga → price_rmb 0.
    $simple = App\Models\Product::where('sku', 'MER-B-001')->first();
    expect($simple->type)->toBe(App\Models\Product::TYPE_SINGLE)
        ->and($simple->weight_gram)->toBe(250)
        ->and($simple->availability)->toBe(App\Models\Product::AVAIL_TERSEDIA);

    // Barang last stock (In stock? = 0) → availability kosong + status hidden (pola WC lama).
    $lastStock = App\Models\Product::where('sku', 'MER-C-001')->first();
    expect($lastStock)->not->toBeNull()
        ->and($lastStock->availability)->toBe(App\Models\Product::AVAIL_KOSONG)
        ->and($lastStock->status)->toBe(App\Models\Product::STATUS_HIDDEN);

    // Idempoten: jalankan ulang, tidak ada duplikat.
    $this->artisan('merch:import', ['file' => $path, '--skip-images' => true])->assertExitCode(0);
    expect(App\Models\Product::count())->toBe(3)
        ->and(App\Models\ProductVariant::count())->toBe(2)
        // Slug tetap satu per produk.
        ->and(App\Models\Product::where('sku', 'MER-A-001')->value('slug'))->toBe($parent->slug);

    unlink($path);
});

it('dry-run tidak menulis apa pun', function () {
    (new Database\Seeders\GameSeeder)->run();
    $path = storage_path('app/merch-import-dry.csv');
    file_put_contents($path, merch_wc_csv());

    $this->artisan('merch:import', ['file' => $path, '--skip-images' => true, '--dry-run' => true])->assertExitCode(0);

    expect(App\Models\Product::count())->toBe(0)
        ->and(App\Models\ProductVariant::count())->toBe(0);

    unlink($path);
});
