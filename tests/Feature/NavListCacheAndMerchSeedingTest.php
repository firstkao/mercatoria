<?php

use App\Models\MerchCategory;
use App\Models\Product;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

test('MerchCategory::navList di-cache dan di-flush saat saved/deleted', function () {
    $category = MerchCategory::factory()->create(['name' => 'Alpha', 'slug' => 'alpha', 'priority' => 1]);

    expect(MerchCategory::navList()->pluck('name')->all())->toBe(['Alpha'])
        ->and(Cache::has(MerchCategory::NAV_CACHE_KEY))->toBeTrue();

    MerchCategory::factory()->create(['name' => 'Beta', 'slug' => 'beta', 'priority' => 2]);
    expect(MerchCategory::navList()->pluck('name')->all())->toBe(['Alpha', 'Beta']);

    $category->delete();
    expect(MerchCategory::navList()->pluck('name')->all())->toBe(['Beta']);
});

test('Tag::navList di-cache dan di-flush saat saved/deleted', function () {
    $tag = Tag::create(['name' => 'Zed', 'slug' => 'zed']);
    expect(Tag::navList()->pluck('name')->all())->toBe(['Zed']);

    Tag::create(['name' => 'Abe', 'slug' => 'abe']);
    expect(Tag::navList()->pluck('name')->all())->toBe(['Abe', 'Zed']);

    $tag->delete();
    expect(Tag::navList()->pluck('name')->all())->toBe(['Abe']);
});

test('GET /office/merch-categories tidak menulis ke database', function () {
    $admin = User::factory()->admin()->create();
    Product::factory()->create(['name' => 'Gelang Cantik', 'is_active' => true]);

    $this->actingAs($admin)->get('/office/merch-categories')->assertOk();

    expect(MerchCategory::count())->toBe(0);
});

test('auto-generate kategori lewat POST dan command', function () {
    // Umpan pemilik 13 Des: fase kata-bersama OPT-IN. Tombol sinkron admin &
    // command default TIDAK menciptakan kategori baru — hanya match keyword +
    // sisanya Other. Kategori baru hanya lewat --discover (perintah manual).
    $admin = User::factory()->admin()->create();
    Product::factory()->times(5)->sequence(
        ['name' => 'Gelang Cantik 1'], ['name' => 'Gelang Cantik 2'], ['name' => 'Gelang Cantik 3'],
        ['name' => 'Gelang Cantik 4'], ['name' => 'Gelang Cantik 5'],
    )->create(['is_active' => true]);

    $this->actingAs($admin)->post('/office/merch-categories/auto-generate')->assertRedirect(route('office.merch-categories.index'));
    expect(MerchCategory::where('name', 'Gelang')->exists())->toBeFalse()
        ->and(MerchCategory::where('name', 'Other')->exists())->toBeTrue();

    Product::factory()->times(5)->sequence(
        ['name' => 'Kalung Indah 1'], ['name' => 'Kalung Indah 2'], ['name' => 'Kalung Indah 3'],
        ['name' => 'Kalung Indah 4'], ['name' => 'Kalung Indah 5'],
    )->create(['is_active' => true]);
    // Produk berkategori (Other) tidak disentuh mesin — reset agar --discover
    // menghitung ulang dan menciptakan kategori baru dari kata bersama.
    Product::query()->update(['merch_category_id' => null]);
    $this->artisan('merch:auto-categories', ['--discover' => true])->assertSuccessful();
    expect(MerchCategory::where('name', 'Gelang')->exists())->toBeTrue()
        ->and(MerchCategory::where('name', 'Kalung')->exists())->toBeTrue();
});

test('settings menolak key yang tidak ada di whitelist', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/office/settings', ['settings' => ['key_ngawur' => 'x']])
        ->assertSessionHasErrors('settings.key_ngawur');
});
