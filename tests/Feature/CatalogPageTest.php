<?php

use App\Contracts\HostResolver;
use App\Models\Developer;
use App\Models\Game;
use App\Models\MerchCategory;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\Tag;
use App\Models\User;

const GOOGLEBOT_UA = 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)';

test('guest manusia diarahkan ke login saat membuka katalog', function () {
    Game::factory()->create(['slug' => 'genshin-impact', 'is_active' => true]);

    $this->get('/genshin-impact')->assertRedirect('/login');
});

test('guest manusia diarahkan ke login saat membuka detail produk', function () {
    $game = Game::factory()->create(['slug' => 'genshin-impact', 'is_active' => true]);
    Product::factory()->create([
        'game_id' => $game->id,
        'name' => 'Acrylic Stand Series',
        'slug' => 'acrylic-stand-series',
        'price_rmb' => 35,
        'weight_gram' => 200,
    ]);

    $this->get('/genshin-impact/acrylic-stand-series')->assertRedirect('/login');
});

test('crawler pencarian terverifikasi DNS dapat membuka katalog dan daftar produk', function () {
    // PRD 8.8: UA Googlebot saja tidak cukup — butuh reverse + forward DNS cocok.
    $this->app->instance(HostResolver::class, fakeHosts([
        '203.0.113.9' => ['crawl-203-0-113-9.googlebot.com'],
        'crawl-203-0-113-9.googlebot.com' => ['203.0.113.9'],
    ]));

    Game::factory()->create(['slug' => 'genshin-impact', 'is_active' => true]);

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
        ->withHeader('User-Agent', GOOGLEBOT_UA)
        ->get('/genshin-impact')->assertOk();
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
        ->withHeader('User-Agent', GOOGLEBOT_UA)
        ->get('/semua-produk')->assertOk();
});

test('Googlebot palsu tanpa verifikasi DNS masuk dinding login katalog', function () {
    Game::factory()->create(['slug' => 'genshin-impact', 'is_active' => true]);

    $this->withHeader('User-Agent', GOOGLEBOT_UA)->get('/genshin-impact')->assertRedirect('/login');
});

test('crawler pencarian terverifikasi DNS dapat membuka detail produk', function () {
    $this->app->instance(HostResolver::class, fakeHosts([
        '203.0.113.9' => ['crawl-203-0-113-9.googlebot.com'],
        'crawl-203-0-113-9.googlebot.com' => ['203.0.113.9'],
    ]));

    $game = Game::factory()->create(['slug' => 'genshin-impact', 'is_active' => true]);
    Product::factory()->create([
        'game_id' => $game->id,
        'name' => 'Acrylic Stand Series',
        'slug' => 'acrylic-stand-series',
        'price_rmb' => 35,
        'weight_gram' => 200,
    ]);

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
        ->withHeader('User-Agent', GOOGLEBOT_UA)
        ->get('/genshin-impact/acrylic-stand-series')
        ->assertOk();
});

test('guest yang menambah ke keranjang diarahkan ke login', function () {
    $this->post('/cart', ['product_id' => 1, 'qty' => 1])->assertRedirect('/login');

    $this->assertGuest();
});

test('user dapat melihat katalog game', function () {
    $user = User::factory()->create();
    $game = Game::factory()->create(['slug' => 'genshin-impact', 'name' => 'Genshin Impact', 'is_active' => true]);
    $product = Product::factory()->create([
        'game_id' => $game->id,
        'name' => 'Cosmic Fragrance',
        'slug' => 'cosmic-fragrance',
        'price_rmb' => 100,
        'weight_gram' => 0,
    ]);

    $this->actingAs($user)
        ->get('/genshin-impact')
        ->assertOk()
        ->assertSee('Genshin Impact')
        ->assertSee('Cosmic Fragrance');
});

test('katalog menampilkan harga bersih hasil kalkulasi', function () {
    $user = User::factory()->create();
    $game = Game::factory()->create(['slug' => 'genshin-impact', 'is_active' => true]);
    // 58 RMB · store min 100 ongkir 7 · 50g → harga bersih Rp 210.000 (faktor btm-jkt 0,5)
    $store = Store::factory()->create(['min_belanja_rmb' => 100, 'ongkir_rmb' => 7]);
    Product::factory()->create([
        'game_id' => $game->id,
        'store_id' => $store->id,
        'name' => 'Cosmic Fragrance',
        'slug' => 'cosmic-fragrance',
        'price_rmb' => 58,
        'weight_gram' => 50,
    ]);

    $this->actingAs($user)
        ->get('/genshin-impact')
        ->assertOk()
        ->assertSee('Rp 210.000');
});

test('ribbon tag presale tampil di kartu produk', function () {
    $user = User::factory()->create();
    $game = Game::factory()->create(['slug' => 'honkai-star-rail', 'is_active' => true]);
    $tag = Tag::factory()->create(['name' => 'PRESALE', 'slug' => 'presale']);
    $product = Product::factory()->create([
        'game_id' => $game->id,
        'name' => 'Fluffy Keychain',
        'slug' => 'fluffy-keychain',
    ]);
    $product->tags()->attach($tag->id);

    $this->actingAs($user)
        ->get('/honkai-star-rail')
        ->assertOk()
        ->assertSee('PRESALE');
});

test('user dapat melihat detail produk dengan varian', function () {
    $user = User::factory()->create();
    $game = Game::factory()->create(['slug' => 'genshin-impact', 'is_active' => true]);
    $product = Product::factory()->create([
        'game_id' => $game->id,
        'name' => 'Acrylic Stand Series',
        'slug' => 'acrylic-stand-series',
        'type' => Product::TYPE_VARIABLE,
        'price_rmb' => 35,
        'weight_gram' => 200,
    ]);

    $attribute = ProductAttribute::create([
        'product_id' => $product->id,
        'name' => 'Karakter',
        'position' => 1,
    ]);
    $tartaglia = ProductAttributeValue::create([
        'product_attribute_id' => $attribute->id,
        'value' => 'Tartaglia',
        'position' => 1,
    ]);
    $alhaitham = ProductAttributeValue::create([
        'product_attribute_id' => $attribute->id,
        'value' => 'Alhaitham',
        'position' => 2,
    ]);

    foreach ([['AS-TART-001', $tartaglia], ['AS-ALH-001', $alhaitham]] as [$sku, $value]) {
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => $value->value,
            'sku' => $sku,
        ]);
        $variant->attributeValues()->attach([$value->id]);
    }

    $this->actingAs($user)
        ->get('/genshin-impact/acrylic-stand-series')
        ->assertOk()
        ->assertSee('Acrylic Stand Series')
        ->assertSee('Tartaglia')
        ->assertSee('Alhaitham')
        ->assertDontSee('?variant=', false);
});

test('detail produk merespon parameter variant', function () {
    $user = User::factory()->create();
    $game = Game::factory()->create(['slug' => 'genshin-impact', 'is_active' => true]);
    $product = Product::factory()->create([
        'game_id' => $game->id,
        'name' => 'Acrylic Stand Series',
        'slug' => 'acrylic-stand-series',
        'type' => Product::TYPE_VARIABLE,
        'price_rmb' => 35,
        'weight_gram' => 200,
    ]);

    $attribute = ProductAttribute::create([
        'product_id' => $product->id,
        'name' => 'Karakter',
        'position' => 1,
    ]);
    $karakter = ProductAttributeValue::create([
        'product_attribute_id' => $attribute->id,
        'value' => 'Tartaglia',
        'position' => 1,
    ]);
    ProductAttributeValue::create([
        'product_attribute_id' => $attribute->id,
        'value' => 'Alhaitham',
        'position' => 2,
    ]);

    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'name' => 'Tartaglia',
        'sku' => 'AS-TART-001',
        'price_rmb' => 58,
    ]);
    $variant->attributeValues()->attach([$karakter->id]);

    $this->actingAs($user)
        ->get("/genshin-impact/acrylic-stand-series?variant={$variant->id}")
        ->assertOk()
        ->assertSee('pp-chip is-on', false)
        ->assertSee('value="'.$variant->id.'"', false);
});

test('katalog per kategori merch tampil', function () {
    $user = User::factory()->create();
    $game = Game::factory()->create(['slug' => 'genshin-impact', 'is_active' => true]);
    $category = MerchCategory::factory()->create(['name' => 'Plush', 'slug' => 'plush']);
    Product::factory()->create([
        'game_id' => $game->id,
        'merch_category_id' => $category->id,
        'name' => 'Paimon Plushie',
        'slug' => 'paimon-plushie',
    ]);

    $this->actingAs($user)
        ->get('/genshin-impact/kategori/plush')
        ->assertOk()
        ->assertSee('Paimon Plushie');
});

test('katalog developer tampil', function () {
    $user = User::factory()->create();
    $developer = Developer::factory()->create(['name' => 'miHoYo', 'slug' => 'mihoyo']);
    $game = Game::factory()->create(['slug' => 'genshin-impact', 'name' => 'Genshin Impact', 'is_active' => true]);
    $game->developers()->attach($developer->id);
    Product::factory()->create([
        'game_id' => $game->id,
        'name' => 'Cosmic Fragrance',
        'slug' => 'cosmic-fragrance',
    ]);

    $this->actingAs($user)
        ->get('/developer/mihoyo')
        ->assertOk()
        ->assertSee('Cosmic Fragrance');
});

test('produk nonaktif tidak tampil di katalog', function () {
    $user = User::factory()->create();
    $game = Game::factory()->create(['slug' => 'genshin-impact', 'is_active' => true]);
    Product::factory()->create([
        'game_id' => $game->id,
        'name' => 'Produk Mati',
        'slug' => 'produk-mati',
        'is_active' => false,
    ]);

    $this->actingAs($user)
        ->get('/genshin-impact')
        ->assertOk()
        ->assertDontSee('Produk Mati');
});

test('/semua-produk menampilkan semua produk aktif', function () {
    $user = User::factory()->create();
    $game = Game::factory()->create(['is_active' => true]);
    Product::factory()->create(['game_id' => $game->id, 'name' => 'Produk Semua A', 'is_active' => true]);
    Product::factory()->create(['name' => 'Produk Semua B', 'is_active' => true]);
    Product::factory()->create(['name' => 'Produk Nonaktif', 'is_active' => false]);

    $response = $this->actingAs($user)->get('/semua-produk')->assertOk();

    $response->assertSee('Produk Semua A')
        ->assertSee('Produk Semua B')
        ->assertDontSee('Produk Nonaktif');

    expect($response->viewData('products')->perPage())->toBe(30);
});

test('katalog hanya menampilkan produk yang benar-benar ada stoknya', function () {
    $user = User::factory()->create();
    $game = Game::factory()->create(['slug' => 'genshin-impact', 'is_active' => true]);

    Product::factory()->create(['game_id' => $game->id, 'name' => 'Single Tersedia', 'availability' => 'tersedia']);
    Product::factory()->create(['game_id' => $game->id, 'name' => 'Single Kosong', 'availability' => 'kosong']);

    $variableAda = Product::factory()->create([
        'game_id' => $game->id,
        'name' => 'Variable Ada Stok',
        'type' => Product::TYPE_VARIABLE,
        'price_rmb' => 0,
        'availability' => 'tersedia',
    ]);
    ProductVariant::factory()->create([
        'product_id' => $variableAda->id,
        'price_rmb' => 10,
        'weight_gram' => 100,
        'availability' => 'kosong',
    ]);
    ProductVariant::factory()->create([
        'product_id' => $variableAda->id,
        'price_rmb' => 12,
        'weight_gram' => 100,
        'availability' => 'tersedia',
    ]);

    $variableKosong = Product::factory()->create([
        'game_id' => $game->id,
        'name' => 'Variable Semua Kosong',
        'type' => Product::TYPE_VARIABLE,
        'price_rmb' => 0,
        'availability' => 'tersedia',
    ]);
    ProductVariant::factory()->create([
        'product_id' => $variableKosong->id,
        'price_rmb' => 10,
        'weight_gram' => 100,
        'availability' => 'kosong',
    ]);

    $variableTanpaHarga = Product::factory()->create([
        'game_id' => $game->id,
        'name' => 'Variable Tanpa Harga',
        'type' => Product::TYPE_VARIABLE,
        'price_rmb' => 0,
        'availability' => 'tersedia',
    ]);
    ProductVariant::factory()->create([
        'product_id' => $variableTanpaHarga->id,
        'price_rmb' => null,
        'weight_gram' => 100,
        'availability' => 'tersedia',
    ]);

    $html = $this->actingAs($user)->get('/genshin-impact')->assertOk()->getContent();

    expect(str_contains($html, 'Single Tersedia'))->toBeTrue()
        ->and(str_contains($html, 'Variable Ada Stok'))->toBeTrue()
        ->and(str_contains($html, 'Single Kosong'))->toBeFalse()
        ->and(str_contains($html, 'Variable Semua Kosong'))->toBeFalse()
        ->and(str_contains($html, 'Variable Tanpa Harga'))->toBeFalse();
});
