<?php

use App\Models\Game;
use App\Models\Page;
use App\Models\PreorderPage;
use App\Models\Product;
use App\Models\User;

test('landing memuat meta og dan twitter card', function () {
    $html = $this->get('/')->getContent();

    expect($html)->toContain('og:title')
        ->toContain('og:description')
        ->toContain('og:image')
        ->toContain('og:url')
        ->toContain('twitter:card');
});

test('landing memuat json ld organization dan product', function () {
    $game = Game::factory()->create(['slug' => 'genshin-impact', 'name' => 'Genshin Impact', 'is_active' => true]);
    Product::factory()->create(['game_id' => $game->id, 'name' => 'Cosmic Fragrance', 'slug' => 'cosmic-fragrance', 'is_active' => true]);

    $html = $this->get('/')->getContent();

    expect($html)->toContain('application/ld+json')
        ->toContain('Organization')
        ->toContain('Product');
});

test('sitemap xml dapat diakses berisi url game', function () {
    Game::factory()->create(['slug' => 'genshin-impact', 'is_active' => true]);
    Page::factory()->create(['slug' => 'reseller', 'status' => 'publish']);
    PreorderPage::create([
        'title' => 'Preorder',
        'slug' => 'preorder-baru',
        'content' => '<p>Detail preorder.</p>',
        'status' => 'publish',
    ]);

    $response = $this->get('/sitemap.xml');

    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toContain('xml')
        ->and($response->getContent())->toContain('/genshin-impact')
        ->toContain('/reseller')
        ->toContain('/preorder-baru');
});

test('robots txt melarang path sensitif + auth + search', function () {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee('Disallow: /office')
        ->assertSee('Disallow: /cart')
        ->assertSee('Disallow: /checkout')
        ->assertSee('Disallow: /profile')
        ->assertSee('Disallow: /profile/orders')
        ->assertSee('Disallow: /search')
        ->assertSee('Disallow: /login')
        ->assertSee('Disallow: /register')
        ->assertSee('Disallow: /2fa');
});

test('robots txt menyertakan baris tambahan dari setting seo_robots_extra', function () {
    \App\Models\Setting::create(['key' => 'seo_robots_extra', 'value' => "Disallow: /rahasia\n\nbaris-salah", 'type' => 'text', 'group' => 'seo']);

    $content = $this->get('/robots.txt')->getContent();

    expect($content)->toContain('Disallow: /rahasia')
        ->not->toContain('baris-salah');
});

test('beranda memakai judul & deskripsi dari setting seo_home_*', function () {
    \App\Models\Setting::create(['key' => 'seo_home_title', 'value' => 'Judul Kustom', 'type' => 'string', 'group' => 'seo']);
    \App\Models\Setting::create(['key' => 'seo_home_description', 'value' => 'Deskripsi kustom toko merchandise.', 'type' => 'string', 'group' => 'seo']);

    $html = $this->get('/')->getContent();

    expect($html)->toContain('<title>Judul Kustom</title>')
        ->and($html)->toContain('content="Deskripsi kustom toko merchandise."');
});

test('sitemap memuat lastmod, halaman kategori dan developer yang berisi produk', function () {
    $game = Game::factory()->create(['slug' => 'genshin-impact', 'is_active' => true]);
    $category = \App\Models\MerchCategory::factory()->create(['slug' => 'action-figure']);
    $developer = \App\Models\Developer::factory()->create(['slug' => 'miHoYo', 'is_active' => true]);
    Product::factory()->create([
        'game_id' => $game->id, 'slug' => 'cosmic-fragrance', 'is_active' => true,
        'merch_category_id' => $category->id, 'developer_id' => $developer->id,
    ]);

    $xml = $this->get('/sitemap.xml')->getContent();

    expect($xml)->toContain('/genshin-impact/cosmic-fragrance')
        ->and($xml)->toContain('<lastmod>')
        ->and($xml)->toContain('/genshin-impact/kategori/action-figure')
        ->and($xml)->toContain('/developer/miHoYo');
});

test('sitemap tidak memuat kategori/developer tanpa produk visible', function () {
    $game = Game::factory()->create(['slug' => 'genshin-impact', 'is_active' => true]);
    \App\Models\MerchCategory::factory()->create(['slug' => 'action-figure']);
    \App\Models\Developer::factory()->create(['slug' => 'tanpa-produk', 'is_active' => true]);

    $xml = $this->get('/sitemap.xml')->getContent();

    expect($xml)->not->toContain('/kategori/action-figure')
        ->and($xml)->not->toContain('/developer/tanpa-produk');
});

test('halaman cms memiliki meta description', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('name="description"', false);
});

test('command sitemap:generate menulis public sitemap xml', function () {
    $game = Game::factory()->create(['slug' => 'genshin-impact', 'is_active' => true]);
    Product::factory()->create(['game_id' => $game->id, 'slug' => 'cosmic-fragrance', 'is_active' => true]);

    $this->artisan('sitemap:generate')->assertSuccessful();

    $path = public_path('sitemap.xml');
    expect(file_exists($path))->toBeTrue();

    $content = (string) file_get_contents($path);
    expect($content)->toContain('<urlset')
        ->toContain('/genshin-impact/cosmic-fragrance');

    @unlink($path);
});

test('halaman detail produk memuat meta og spesifik dan json-ld product + breadcrumb', function () {
    $game = Game::factory()->create(['slug' => 'genshin-impact', 'name' => 'Genshin Impact', 'is_active' => true]);
    $product = Product::factory()->create([
        'game_id' => $game->id,
        'name' => 'Figma Raiden Shogun',
        'slug' => 'figma-raiden-shogun',
        'is_active' => true,
    ]);

    $html = $this->actingAs(User::factory()->create())
        ->get("/{$game->slug}/{$product->slug}")
        ->assertOk()
        ->getContent();

    expect($html)->toContain('<title>Figma Raiden Shogun — MERCATORIA</title>')
        ->and($html)->toContain('og:title" content="Figma Raiden Shogun"')
        ->and($html)->toContain('og:type" content="product"')
        ->and($html)->toContain('application/ld+json')
        ->and($html)->toContain('BreadcrumbList')
        ->and($html)->toContain('"@type":"Offer"')
        ->and($html)->toContain('priceCurrency":"IDR"');
});

test('halaman katalog game memuat meta og spesifik', function () {
    $game = Game::factory()->create(['slug' => 'genshin-impact', 'name' => 'Genshin Impact', 'is_active' => true]);

    $html = $this->actingAs(User::factory()->create())
        ->get('/'.$game->slug)
        ->assertOk()
        ->getContent();

    expect($html)->toContain('<title>Genshin Impact — MERCATORIA</title>')
        ->and($html)->toContain('og:title" content="Genshin Impact — MERCATORIA"')
        ->and($html)->toContain('Katalog merchandise Genshin Impact');
});
