<?php

use App\Models\Game;
use App\Models\MerchCategory;
use App\Models\Product;
use App\Services\Product\MerchCategoryService;
use Database\Seeders\MerchCategorySeeder;

test('merch category seeder mengisi 21 kategori hasil rancangan data 2.937 produk', function () {
    $this->seed(MerchCategorySeeder::class);

    expect(MerchCategory::orderBy('priority')->pluck('slug')->all())->toBe([
        'shikishi', 'stand', 'figure', 'quicksand', 'magnet', 'badge',
        'keychain', 'card', 'ticket', 'poster', 'pendant', 'plush', 'light',
        'apparel', 'bag', 'mousepad', 'stationery', 'drinkware', 'sticker',
        'tape', 'other',
    ]);
});

test('matching keyword pakai batas kata — ring tidak nyangkut di Spring, cap tidak di Keycaps', function () {
    $this->seed(MerchCategorySeeder::class);
    $service = app(MerchCategoryService::class);

    expect($service->resolveSlug('Vibrant Harriers Aloft in Spring Breeze Series'))->toBe('other')
        ->and($service->resolveSlug('Fingertip Keycap Vol.1'))->toBe('other')
        ->and($service->resolveSlug('Clockwork Penguin'))->toBe('other')
        ->and($service->resolveSlug('Blade Theme Ring Set'))->toBe('pendant')
        ->and($service->resolveSlug('Silver Wolf Theme Baseball Cap'))->toBe('apparel');
});

test('auto group mengikuti prioritas keyword prd 14', function () {
    $this->seed(MerchCategorySeeder::class);
    $service = app(MerchCategoryService::class);

    expect($service->resolveSlug('Genshin Impact Shikishi Art Board'))->toBe('shikishi')
        ->and($service->resolveSlug('Acrylic Stand Tartaglia'))->toBe('stand')
        ->and($service->resolveSlug('Akrilik Standee Alhaitham'))->toBe('stand')
        ->and($service->resolveSlug('Acrylic Pendant Klee'))->toBe('pendant')
        ->and($service->resolveSlug('Plushie Boneka Paimon'))->toBe('plush')
        ->and($service->resolveSlug('Nuigurumi Doll Xiao'))->toBe('plush')
        ->and($service->resolveSlug('Keychain Gantungan Kunci'))->toBe('keychain')
        ->and($service->resolveSlug('Acrylic Charm Venti'))->toBe('keychain')
        ->and($service->resolveSlug('Can Badge Set'))->toBe('badge')
        ->and($service->resolveSlug('T-Shirt Kaos Hoodie'))->toBe('apparel')
        ->and($service->resolveSlug('Mug Keramik Cantik'))->toBe('drinkware');
});

test('prioritas keyword didahulukan dari atas ke bawah', function () {
    $this->seed(MerchCategorySeeder::class);
    $service = app(MerchCategoryService::class);

    // "stand" ada di Standee (prioritas 2); nama tidak memicu prioritas lain
    expect($service->resolveSlug('Standee Shikishi'))->toBe('shikishi');
});

test('keyword tidak match jatuh ke other', function () {
    $this->seed(MerchCategorySeeder::class);
    $service = app(MerchCategoryService::class);

    expect($service->resolveSlug('Produk Aneh Tanpa Keyword'))->toBe('other');
});

test('auto-generate: tag game [..] & nama game tidak jadi kategori — kata harus dipakai >= 5 produk', function () {
    $this->seed(MerchCategorySeeder::class);

    $game = Game::factory()->create(['name' => 'Nikke', 'slug' => 'nikke']);

    // 5 produk dengan tag game [NIKKE] + kata bersama "photocard" -> kategori photocard sah
    for ($i = 1; $i <= 5; $i++) {
        Product::factory()->create(['name' => "[NIKKE] Widget Series Vol {$i}", 'game_id' => $game->id]);
    }
    // Kata lain hanya di 1 produk -> tidak boleh jadi kategori (tanpa pasangan)
    Product::factory()->create(['name' => '[NIKKE] Scrabook Perca']);
    // Nama game muncul di banyak produk -> tetap tidak boleh jadi kategori
    for ($i = 1; $i <= 5; $i++) {
        Product::factory()->create(['name' => "[NIKKE] Item Spesial {$i}"]);
    }

    $result = app(MerchCategoryService::class)->autoGenerateFromProducts(discover: true);

    expect($result['created'])->toBe(1)
        ->and(MerchCategory::where('name', 'Widget')->exists())->toBeTrue()
        // tidak ada kategori berisi bracket/kolon/nama game
        ->and(MerchCategory::where('name', 'like', '%[%')->exists())->toBeFalse()
        ->and(MerchCategory::where('name', 'Nikke')->exists())->toBeFalse()
        ->and(MerchCategory::where('name', 'Spesial')->exists())->toBeFalse()
        ->and(MerchCategory::where('name', 'Scrabook')->exists())->toBeFalse();

    // Keyword kategori baru = kata bersama itu saja
    $keywords = MerchCategory::where('name', 'Widget')->first()?->keywords ?? [];
    expect($keywords)->toBe(['widget']);
});

test('sinkron: produk match keyword di-assign ke kategori lama', function () {
    $this->seed(MerchCategorySeeder::class);

    $product = Product::factory()->create(['name' => 'Cool Shikishi Board']);

    $result = app(MerchCategoryService::class)->autoGenerateFromProducts();

    expect($result['matched'])->toBe(1)
        ->and($product->refresh()->merch_category_id)->toBe(MerchCategory::where('slug', 'shikishi')->value('id'));
});

test('sinkron: sisa produk tanpa pasangan masuk Other — tidak ada yang menghilang', function () {
    $this->seed(MerchCategorySeeder::class);

    $others = [
        Product::factory()->create(['name' => 'Scrabook Perca']),
        Product::factory()->create(['name' => 'Frame Kayu Mistik']),
    ];

    $result = app(MerchCategoryService::class)->autoGenerateFromProducts();

    $otherId = MerchCategory::where('slug', 'other')->value('id');
    expect($result['othered'])->toBe(2)
        ->and($others[0]->refresh()->merch_category_id)->toBe($otherId)
        ->and($others[1]->refresh()->merch_category_id)->toBe($otherId);
});

test('sinkron: produk yang sudah punya kategori tidak disentuh', function () {
    $this->seed(MerchCategorySeeder::class);

    $otherId = MerchCategory::where('slug', 'other')->value('id');
    $product = Product::factory()->create(['name' => 'Cool Shikishi Board', 'merch_category_id' => $otherId]);

    app(MerchCategoryService::class)->autoGenerateFromProducts();

    expect($product->refresh()->merch_category_id)->toBe($otherId);
});

test('sinkron: kategori baru dari kata bersama langsung berisi produknya', function () {
    $this->seed(MerchCategorySeeder::class);

    // Umpan pemilik 13 Des: fase kata-bersama OPT-IN — default TIDAK menciptakan
    // kategori baru (dengan 2.947 produk menciptakan 263 sampah). Kategori baru
    // hanya lewat --discover.
    $cards = [];
    for ($i = 1; $i <= 5; $i++) {
        $cards[] = Product::factory()->create(['name' => "[NIKKE] Widget Series Vol {$i}"]);
    }

    $result = app(MerchCategoryService::class)->autoGenerateFromProducts();

    expect($result['created'])->toBe(0)
        ->and(MerchCategory::where('name', 'Widget')->exists())->toBeFalse();

    // Panggilan pertama menaruh 5 produk di Other; produk berkategori tidak
    // disentuh mesin — reset agar --discover menghitung ulang dari nol.
    Product::query()->update(['merch_category_id' => null]);

    $result = app(MerchCategoryService::class)->autoGenerateFromProducts(discover: true);

    $catId = MerchCategory::where('name', 'Widget')->value('id');
    expect($result['created'])->toBe(1)
        ->and($result['created_categories'])->toBe(['Widget'])
        ->and($cards[0]->refresh()->merch_category_id)->toBe($catId)
        ->and($cards[1]->refresh()->merch_category_id)->toBe($catId)
        ->and($cards[2]->refresh()->merch_category_id)->toBe($catId)
        ->and($cards[4]->refresh()->merch_category_id)->toBe($catId);
});

test('umpan pemilik 5 Des: ambang kategori baru = 5 produk dengan nama mirip', function () {
    $this->seed(MerchCategorySeeder::class);

    $game = Game::factory()->create(['name' => 'Nikke', 'slug' => 'nikke']);
    // 4 produk mirip (di bawah ambang) -> tidak boleh bikin kategori, masuk Other.
    $bawah = [];
    for ($i = 1; $i <= 4; $i++) {
        $bawah[] = Product::factory()->create(['name' => "[NIKKE] Widget Series Vol {$i}", 'game_id' => $game->id]);
    }

    app(MerchCategoryService::class)->autoGenerateFromProducts(discover: true);
    $otherId = MerchCategory::where('slug', 'other')->value('id');
    expect(MerchCategory::where('name', 'Widget')->exists())->toBeFalse()
        ->and(collect($bawah)->map(fn ($p) => $p->refresh()->merch_category_id)->every(fn ($id) => $id === $otherId))->toBeTrue();

    // Produk ke-5 masuk -> kategori Widget terbentuk, semua 5 pindah dari Other.
    $kelima = Product::factory()->create(['name' => '[NIKKE] Widget Series Vol 5', 'game_id' => $game->id]);

    // Produk tadi sudah tercatat Other (sudah punya kategori) — reset agar dihitung ulang.
    Product::query()->where('merch_category_id', $otherId)->update(['merch_category_id' => null]);

    $result = app(MerchCategoryService::class)->autoGenerateFromProducts(discover: true);

    $catId = MerchCategory::where('name', 'Widget')->value('id');
    expect($result['created'])->toBe(1)
        ->and($catId)->not->toBeNull()
        ->and($kelima->refresh()->merch_category_id)->toBe($catId);
});
