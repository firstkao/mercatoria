<?php

use App\Models\Game;
use App\Models\Product;
use App\Models\Store;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `products:reset` — reset total modul produk tanpa `migrate:fresh` (data lain,
 * mis. users/orders/settings, harus tetap). Yang diuji: tabel produk memang
 * hilang, penanda migrasinya hilang, dan `migrate` membangunnya lagi utuh
 * (termasuk kolom fitur terbaru is_manual).
 */
beforeEach(function () {
    $this->migrationRows = DB::table('migrations')->count();

    $this->artisan('products:reset', ['--no-interaction' => true])->assertSuccessful();
});

test('products:reset drop tabel produk & varian beserta turunannya', function () {
    foreach ([
        'product_variant_attribute_values',
        'product_attribute_values',
        'product_attributes',
        'product_variants',
        'products',
        'product_tag',
    ] as $table) {
        expect(Schema::hasTable($table))->toBeFalse();
    }

    // Default aman: keluarga Split Box tidak ikut di-drop.
    expect(Schema::hasTable('split_boxes'))->toBeTrue()
        ->and(Schema::hasTable('split_box_slots'))->toBeTrue();
});

test('products:reset menghapus penanda migrasi pembuat tabel produk saja', function () {
    $sisa = DB::table('migrations')->pluck('migration');

    expect($sisa)->not->toContain('2026_10_28_110850_create_products_table')
        ->and($sisa)->not->toContain('2026_11_09_000000_create_product_variant_attribute_values_table')
        ->and($sisa)->toContain('2026_10_28_113105_create_split_box_slots_table')
        ->and($sisa)->toContain('2026_10_28_113538_create_order_items_table');

    expect(DB::table('migrations')->count())->toBe($this->migrationRows - 2);
});

test('products:reset lalu migrate membangun ulang tabel produk yang kosong dan lengkap', function () {
    $this->artisan('migrate', ['--no-interaction' => true])->assertSuccessful();

    foreach (['products', 'product_variants', 'product_attributes', 'product_attribute_values'] as $table) {
        expect(Schema::hasTable($table))->toBeTrue()
            ->and(DB::table($table)->count())->toBe(0);
    }

    // Kolom fitur terbaru ikut kembali — bukti migration terbaru benar-benar dijalankan.
    expect(Schema::hasColumn('product_variants', 'is_manual'))->toBeTrue()
        ->and(Schema::hasColumn('product_variants', 'sku'))->toBeTrue();

    expect(DB::table('migrations')->count())->toBe($this->migrationRows);
});

test('produk baru, varian manual, dan tag langsung jalan setelah reset + migrate', function () {
    $this->artisan('migrate', ['--no-interaction' => true])->assertSuccessful();

    $tag = Tag::create(['name' => 'Terlaris', 'slug' => 'terlaris']);

    $product = Product::create([
        'game_id' => Game::factory()->create()->id,
        'store_id' => Store::factory()->create()->id,
        'name' => 'Reog Premium',
        'sku' => 'REOG-001',
        'price_rmb' => 100,
        'type' => 'variable',
        'availability' => 'tersedia',
        'status' => 'published',
        'is_active' => true,
    ]);

    $product->variants()->create([
        'name' => 'Phainon',
        'sku' => 'REOG-001-PH',
        'price_rmb' => 100,
        'weight_gram' => 300,
        'is_manual' => true,
    ]);

    $product->tags()->sync([$tag->id]);

    expect($product->variants()->count())->toBe(1)
        ->and($product->variants()->first()->is_manual)->toBeTrue()
        ->and($product->tags()->pluck('tags.id')->all())->toBe([$tag->id]);
});

test('products:reset tidak menyentuh user, pesanan, dan setting', function () {
    User::factory()->create(['email' => 'pembeli@contoh.test']);

    $this->artisan('migrate', ['--no-interaction' => true])->assertSuccessful();

    expect(User::where('email', 'pembeli@contoh.test')->exists())->toBeTrue()
        ->and(Schema::hasTable('orders'))->toBeTrue()
        ->and(Schema::hasTable('settings'))->toBeTrue();
});
