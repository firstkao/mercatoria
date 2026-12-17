<?php

use App\Models\Product;
use Illuminate\Support\Facades\File;

/**
 * Pembersih foto yatim: file tak dirujuk dilaporkan/dihapus, file yang
 * dirujuk produk dan yang dilindungi snapshot order tetap selamat.
 */
test('products:prune-orphans menghapus hanya file tanpa rujukan', function () {
    $dir = storage_path('app/private/products');

    if (! is_dir($dir)) {
        File::makeDirectory($dir, 0777, true);
    }

    // File rujukan produk — harus selamat.
    file_put_contents($dir.'/img-alive.jpg', 'alive');
    Product::factory()->create(['image_path' => 'products/img-alive.jpg']);

    // File dilindungi snapshot order — harus selamat.
    file_put_contents($dir.'/var-order.jpg', 'order');
    [$user, $order] = placeTestOrder();
    $order->items->first()->snapshot->forceFill([
        'variant_image_path' => 'products/var-order.jpg',
    ])->save();

    // File yatim — harus dihapus.
    file_put_contents($dir.'/img-ghost.jpg', 'ghost');

    $exit = $this->artisan('products:prune-orphans', ['--force' => true])->execute();

    $this->assertSame(0, $exit);

    expect(is_file($dir.'/img-ghost.jpg'))->toBeFalse()
        ->and(is_file($dir.'/img-alive.jpg'))->toBeTrue()
        ->and(is_file($dir.'/var-order.jpg'))->toBeTrue();

    @unlink($dir.'/img-alive.jpg');
    @unlink($dir.'/var-order.jpg');
});
