<?php

use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;

test('debug5 store', function () {
    Storage::fake('local');
    $admin = User::factory()->admin()->create();

    $res = $this->actingAs($admin)->post('/office/products', [
        'name' => 'Produk IRL Debug',
        'game_id' => \App\Models\Game::factory()->create()->id,
        'developer_id' => \App\Models\Developer::factory()->create()->id,
        'store_id' => \App\Models\Store::factory()->create()->id,
        'sku' => 'IRL-DBG-1',
        'price_rmb' => 50,
        'availability' => 'tersedia',
        'type' => 'single',
        'specs' => "Material: Akrilik",
        'real_photos' => [
            UploadedFile::fake()->image('irl-1.png', 400, 400),
        ],
    ]);
    fwrite(STDERR, "\nSTATUS=".$res->status()."\n");
    $errs = session('errors');
    fwrite(STDERR, 'ERRS='.json_encode(is_object($errs) ? $errs->all() : (array) $errs, JSON_UNESCAPED_SLASHES)."\n");
    $p = Product::where('name','Produk IRL Debug')->first();
    fwrite(STDERR, 'SPECS='.var_export($p?->specs, true).' REAL='.json_encode($p?->real_photos, JSON_UNESCAPED_SLASHES)."\n");
    expect(true)->toBeTrue();
});
