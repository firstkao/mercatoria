<?php

use App\Models\Game;
use App\Models\Product;
use App\Models\Setting;

test('homepage guest tampil dengan navbar footer dan tanpa menu konfirmasi pembayaran', function () {
    $game = Game::factory()->create(['name' => 'Zenless Zone Zero', 'slug' => 'zenless-zone-zero', 'is_active' => true]);
    Product::factory()->create(['game_id' => $game->id, 'name' => 'Chibi Acrylic Keychain', 'slug' => 'chibi-keychain', 'is_active' => true]);

    $response = $this->get('/')->assertOk();

    $response->assertSee('Login')
        ->assertSee('Daftar')
        ->assertSee('Jelajahi Game Favoritmu')
        ->assertSee('Merch Baru')
        ->assertSee('id="footer"', false)
        ->assertSee('Produk Terpopuler')
        ->assertDontSee('Konfirmasi Pembayaran');
});

test('homepage guest tidak menampilkan data user', function () {
    // Tab bar mobile tetap menampilkan label "Keranjang" untuk tamu, tapi
    // tautannya diarahkan ke login — bukan ke halaman keranjang. Yang harus
    // tidak ada adalah tujuan keranjang dan angka isinya.
    $response = $this->get('/')->assertOk();

    $response->assertDontSee(route('cart.index'))
        ->assertDontSee('class="mtb-badge"', false);
});

test('homepage bot ringan tetap memuat konten utama untuk seo', function () {
    $game = Game::factory()->create(['name' => 'Genshin Impact', 'slug' => 'genshin-impact', 'is_active' => true]);
    Product::factory()->create(['game_id' => $game->id, 'name' => 'Acrylic Keychain', 'slug' => 'acrylic-keychain', 'is_active' => true]);

    $response = $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)'])
        ->get('/')
        ->assertOk();

    $response->assertSee('Jelajahi Game Favoritmu')
        ->assertSee('Merch Baru')
        ->assertSee('Acrylic Keychain')
        ->assertSee('id="footer"', false)
        ->assertDontSee('hero-carousel');
});

test('navbar footer identik dipakai halaman auth', function () {
    $html = $this->get('/login')->assertOk()->getContent();

    expect($html)->toContain('Jelajahi')
        ->toContain('Produk Terpopuler')
        ->toContain('Login');
});

test('ikon WA navbar & footer memakai wa_admin dan hilang saat kosong', function () {
    // Ikon sosmed dulu memakai `url_whatsapp` (default "#") → tautan mati.
    // Sekarang satu sumber: `wa_link()` dari `wa_admin`.
    $this->get('/')->assertOk()->assertDontSee('aria-label="WhatsApp"', false);

    Setting::updateOrCreate(['key' => 'wa_admin'], ['value' => '0812-3456-7890', 'type' => 'string', 'group' => 'social']);

    $html = $this->get('/')->assertOk()->getContent();

    // Ikon di navbar + footer, plus tombol mengapung = minimal 3 tautan.
    expect(substr_count($html, 'aria-label="WhatsApp"'))->toBeGreaterThanOrEqual(2)
        ->and(substr_count($html, 'https://wa.me/6281234567890'))->toBeGreaterThanOrEqual(3);
});

test('ikon sosmed & marketplace hilang saat setting masih default dan muncul saat diisi', function () {
    // Default semua key sosmed adalah "#" → dulu tetap dirender sebagai tautan
    // mati (klik = lompat ke atas halaman). Kini hanya dirender bila berisi URL.
    $this->get('/')->assertOk()
        ->assertDontSee('aria-label="Instagram"', false)
        ->assertDontSee('>TOCO', false)
        ->assertDontSee('>SHOPEE', false);

    Setting::updateOrCreate(['key' => 'url_instagram'], ['value' => 'https://instagram.com/mercatoria', 'type' => 'string', 'group' => 'social']);
    Setting::updateOrCreate(['key' => 'url_shopee'], ['value' => 'https://shopee.co.id/mercatoria', 'type' => 'string', 'group' => 'social']);

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('href="https://instagram.com/mercatoria"')
        ->toContain('href="https://shopee.co.id/mercatoria"')
        // Facebook/X/Threads tetap kosong → tidak ada tautan mati "#".
        ->not->toContain('aria-label="Facebook"')
        ->not->toContain('>TOCO');
});

test('tombol WhatsApp mengapung tampil di beranda saat wa_admin diisi, hilang saat kosong', function () {
    $game = Game::factory()->create(['name' => 'Zenless Zone Zero', 'slug' => 'zzz', 'is_active' => true]);

    // Belum diisi: tidak ada tombol.
    $this->get('/')->assertOk()->assertDontSee('wa-float');

    // Diisi nomor lokal 08xx → dinormalkan ke 62.
    Setting::updateOrCreate(['key' => 'wa_admin'], ['value' => '0812-3456-7890', 'type' => 'string', 'group' => 'social']);

    $html = $this->get('/')->assertOk()->getContent();

    expect(str_contains($html, 'wa-float'))->toBeTrue()
        ->and(str_contains($html, 'https://wa.me/6281234567890'))->toBeTrue()
        ->and(str_contains($html, 'Chat Admin'))->toBeTrue();
});
