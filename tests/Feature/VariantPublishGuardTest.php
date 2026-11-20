<?php

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\URL;

test('tautan verifikasi email masih sah setelah 23 jam', function () {
    $user = User::factory()->create(['email_verified_at' => null]);

    $url = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes((int) config('auth.verification.expire')),
        ['id' => $user->id, 'hash' => sha1((string) $user->email)]
    );

    $this->travel(23)->hours();

    $this->get($url)->assertRedirect();

    expect($user->fresh()->email_verified_at)->not->toBeNull();
});

test('tautan verifikasi email ditolak setelah lewat 24 jam', function () {
    $user = User::factory()->create(['email_verified_at' => null]);

    $url = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes((int) config('auth.verification.expire')),
        ['id' => $user->id, 'hash' => sha1((string) $user->email)]
    );

    $this->travel(25)->hours();

    $this->get($url)->assertRedirect();

    expect($user->fresh()->email_verified_at)->toBeNull();
});

test('varian terakhir yang dihapus menyembunyikan produk dari katalog', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $product = Product::factory()->create([
        'type' => Product::TYPE_VARIABLE,
        'is_active' => true,
        'status' => Product::STATUS_PUBLISHED,
    ]);
    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'price_rmb' => 58,
        'weight_gram' => 50,
    ]);

    $this->actingAs($admin)
        ->delete(route('office.products.variants.destroy', [$product, $variant]))
        ->assertSessionHas('status');

    // Dijaga ProductVariant::booted(): produk variable tanpa varian bersetok
    // otomatis disembunyikan, jadi tidak ada halaman detail yang rusak.
    expect($product->fresh()->status)->toBe(Product::STATUS_HIDDEN)
        ->and($product->fresh()->is_active)->toBeFalse();
});

test('berat varian wajib diisi supaya ongkir tidak jatuh ke nol', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $product = Product::factory()->create([
        'type' => Product::TYPE_VARIABLE,
        'is_active' => true,
        'status' => Product::STATUS_PUBLISHED,
    ]);

    $this->actingAs($admin)
        ->post(route('office.products.variants.store', $product), [
            'name' => 'Varian Tanpa Berat',
            'price_rmb' => 58,
            'availability' => 'tersedia',
        ])
        ->assertSessionHasErrors('weight_gram');

    expect($product->variants()->count())->toBe(0);
});
