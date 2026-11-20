<?php

use App\Models\User;

test('respon membawa header x-protected-image', function () {
    $this->get('/')->assertOk()->assertHeader('X-Protected-Image', '1');
});

test('aset shield benar-benar dibangun dan diserve, bukan hanya ada di sumber', function () {
    $manifest = json_decode((string) file_get_contents(public_path('build/manifest.json')), true);

    expect($manifest)->toHaveKey('resources/js/image-protection.js');

    $entry = $manifest['resources/js/image-protection.js'];
    $built = public_path('build/'.$entry['file']);

    expect(file_exists($built))->toBeTrue();

    $js = (string) file_get_contents($built);

    expect($js)->toContain('contextmenu')
        ->toContain('draggable')
        ->toContain('dragstart');
});

test('halaman produk memuat aset shield hasil build', function () {
    $product = productFinal255();

    $manifest = json_decode((string) file_get_contents(public_path('build/manifest.json')), true);
    $builtName = basename($manifest['resources/js/image-protection.js']['file']);

    $this->actingAs(User::factory()->create())
        ->get("/{$product->game->slug}/{$product->slug}")
        ->assertOk()
        ->assertSee($builtName, false);
});
