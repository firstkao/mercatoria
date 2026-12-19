<?php

use App\Models\Cart;
use App\Models\Customer;
use App\Models\Game;
use App\Models\Product;
use App\Models\ProductView;
use App\Models\User;
use App\Services\User\UserStateService;

/**
 * PRD 7.9: pelanggan berstatus Blocked hanya boleh melihat dashboard.
 * Katalog, keranjang, checkout, dan riwayat pesanan harus tertutup.
 */
function customerWithState(string $state): User
{
    $user = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
    Customer::factory()->create(['user_id' => $user->id, 'current_state' => $state]);

    return $user;
}

test('pelanggan Blocked tidak bisa membuka katalog', function () {
    $this->actingAs(customerWithState('Blocked'))
        ->get(route('catalog.all'))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('error');
});

test('pelanggan Blocked tidak bisa membuka keranjang maupun checkout', function () {
    $user = customerWithState('Blocked');

    $this->actingAs($user)->get(route('cart.index'))->assertRedirect(route('dashboard'));
    $this->actingAs($user)->flushSession();
    $this->actingAs($user)->get(route('checkout.show'))->assertRedirect(route('dashboard'));
    $this->actingAs($user)->flushSession();
    $this->actingAs($user)->get(route('orders.index'))->assertRedirect(route('dashboard'));
});

test('pelanggan Blocked tidak bisa menambah barang ke keranjang', function () {
    $product = Product::factory()->create(['availability' => 'tersedia']);

    $this->actingAs(customerWithState('Blocked'))
        ->post(route('cart.store'), ['product_id' => $product->id, 'qty' => 1])
        ->assertRedirect(route('dashboard'));

    expect(Cart::where('product_id', $product->id)->exists())->toBeFalse();
});

test('pelanggan Blocked tetap bisa membuka dashboard', function () {
    $this->actingAs(customerWithState('Blocked'))
        ->get(route('dashboard'))
        ->assertOk();
});

test('pelanggan MVP tetap bisa berbelanja', function () {
    $user = customerWithState('MVP');

    $this->actingAs($user)->get(route('catalog.all'))->assertOk();
    $this->actingAs($user)->flushSession();
    $this->actingAs($user)->get(route('cart.index'))->assertOk();
});

test('admin tidak terkena pembatasan state', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $this->actingAs($admin)->get(route('catalog.all'))->assertOk();
});

test('guest tetap diarahkan ke login, bukan ke dashboard', function () {
    $this->get(route('catalog.all'))->assertRedirect(route('login'));
});

/* PRD 7.9: kuota 10 view produk (Crush/Ex/ONS/Grace) ditegakkan di detail produk (P0 #4 sisa). */

test('kuota view habis menutup detail produk baru', function () {
    $game = Game::factory()->create(['slug' => 'genshin-impact', 'is_active' => true]);
    $seen = Product::factory()->count(10)->create(['game_id' => $game->id, 'price_rmb' => 35, 'weight_gram' => 200]);
    $fresh = Product::factory()->create(['game_id' => $game->id, 'slug' => 'produk-baru', 'name' => 'Produk Baru', 'price_rmb' => 35, 'weight_gram' => 200]);

    $user = customerWithState('Crush');
    foreach ($seen as $product) {
        ProductView::create(['user_id' => $user->id, 'product_id' => $product->id, 'viewed_at' => now()]);
    }

    // Produk baru → kuota habis → ditahan di dashboard.
    $this->actingAs($user)
        ->get(route('product.show', [$game, $fresh]))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('error');

    // Tidak ada view baru yang tercatat.
    expect(ProductView::where('user_id', $user->id)->count())->toBe(10);
});

/* Keputusan pemilik 19 Des 2026: "produk yang pernah dilihat juga tetap
   menghitung view" — bukan lagi 1 produk = 1 hitungan seumur akun. */
test('membuka produk yang sama dua kali menghabiskan dua kuota', function () {
    $game = Game::factory()->create(['slug' => 'genshin-impact', 'is_active' => true]);
    $product = Product::factory()->create(['game_id' => $game->id, 'price_rmb' => 35, 'weight_gram' => 200]);

    $user = customerWithState('Crush');

    $this->actingAs($user)->get(route('product.show', [$game, $product]))->assertOk();
    $this->flushSession();
    $this->actingAs($user)->get(route('product.show', [$game, $product]))->assertOk();

    expect(ProductView::where('user_id', $user->id)->count())->toBe(2)
        ->and(app(UserStateService::class)->remainingViews($user))->toBe(8);
});

test('produk yang sudah pernah dilihat ikut ditutup setelah kuota habis', function () {
    $game = Game::factory()->create(['slug' => 'genshin-impact', 'is_active' => true]);
    $seen = Product::factory()->count(10)->create(['game_id' => $game->id, 'price_rmb' => 35, 'weight_gram' => 200]);

    $user = customerWithState('Grace');
    foreach ($seen as $product) {
        ProductView::create(['user_id' => $user->id, 'product_id' => $product->id, 'viewed_at' => now()]);
    }

    // Kebijakan baru: kuota habis = detail produk tertutup semua, termasuk yang
    // sudah pernah dibuka (dulu masih boleh dibuka ulang tanpa menambah hitungan).
    $this->actingAs($user)
        ->get(route('product.show', [$game, $seen->first()]))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('error');

    expect(ProductView::where('user_id', $user->id)->count())->toBe(10);
});

test('state tanpa kuota (MVP) tidak dibatasi view', function () {
    $game = Game::factory()->create(['slug' => 'genshin-impact', 'is_active' => true]);
    $seen = Product::factory()->count(12)->create(['game_id' => $game->id, 'price_rmb' => 35, 'weight_gram' => 200]);

    $user = customerWithState('MVP');
    foreach ($seen as $product) {
        ProductView::create(['user_id' => $user->id, 'product_id' => $product->id, 'viewed_at' => now()]);
    }

    $fresh = Product::factory()->create(['game_id' => $game->id, 'slug' => 'produk-lain', 'name' => 'Produk Lain', 'price_rmb' => 35, 'weight_gram' => 200]);

    $this->actingAs($user)->get(route('product.show', [$game, $fresh]))->assertOk();
});
