<?php

use App\Models\MerchCategory;
use App\Models\Product;
use App\Models\User;

test('keyword kategori tersimpan sebagai array', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/office/merch-categories', [
        'name' => 'Standee',
        'priority' => 2,
        'keywords' => 'standee, acrylic stand, akrilik',
    ])->assertRedirect();

    $category = MerchCategory::where('slug', 'standee')->firstOrFail();
    expect($category->keywords)->toBe(['standee', 'acrylic stand', 'akrilik']);
});

test('produk otomatis ter-group by keyword sesuai prioritas dan bisa di-override manual', function () {
    $admin = User::factory()->admin()->create();

    MerchCategory::factory()->create(['name' => 'Shikishi', 'slug' => 'shikishi', 'priority' => 1, 'keywords' => ['shikishi', 'standee']]);
    MerchCategory::factory()->create(['name' => 'Standee', 'slug' => 'standee', 'priority' => 2, 'keywords' => ['standee', 'akrilik']]);

    // 'standee' cocok di dua kategori -> prioritas 1 (Shikishi) menang
    $this->actingAs($admin)->post('/office/products', productUploadPayload([
        'name' => 'Acrylic Standee Limited',
    ]))->assertRedirect();

    $auto = Product::where('name', 'Acrylic Standee Limited')->firstOrFail();
    expect($auto->merch_category_id)->toBe(MerchCategory::where('slug', 'shikishi')->firstOrFail()->id);

    // Override manual di level produk tetap menang
    $manualId = MerchCategory::where('slug', 'standee')->firstOrFail()->id;
    $this->actingAs($admin)->post('/office/products', productUploadPayload([
        'name' => 'Acrylic Standee Manual',
        'merch_category_id' => $manualId,
    ]))->assertRedirect();

    $manual = Product::where('name', 'Acrylic Standee Manual')->firstOrFail();
    expect($manual->merch_category_id)->toBe($manualId);
});

test('auto-categories default TIDAK menciptakan kategori dari kata bersama — nama karakter/series bukan kategori', function () {
    // Umpan pemilik 13 Des: dengan 2.947 produk, fase kata-bersama menciptakan
    // 263 kategori sampah (nama karakter & judul series ikut). Kategori itu
    // kerjaan kurasi manual — default hanya match keyword lama + sisanya Other.
    MerchCategory::factory()->create(['name' => 'Badge', 'slug' => 'badge', 'keywords' => ['badge']]);

    for ($i = 1; $i <= 6; $i++) {
        Product::factory()->create(['name' => '[GAME TEST] Kazuha Swimsuit Special Vol.'.$i]);
    }

    $this->artisan('merch:auto-categories');

    expect(MerchCategory::where('name', 'Kazuha')->exists())->toBeFalse()
        ->and(Product::whereNull('merch_category_id')->count())->toBe(0);
});

test('flag --discover tetap membuka pembuatan kategori dari kata bersama', function () {
    MerchCategory::factory()->create(['name' => 'Badge', 'slug' => 'badge', 'keywords' => ['badge']]);

    for ($i = 1; $i <= 6; $i++) {
        Product::factory()->create(['name' => '[GAME TEST] Kazuha Swimsuit Special Vol.'.$i]);
    }

    $this->artisan('merch:auto-categories', ['--discover' => true]);

    expect(MerchCategory::where('name', 'Kazuha')->exists())->toBeTrue();
});
