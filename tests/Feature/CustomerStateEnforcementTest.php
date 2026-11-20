<?php

use App\Models\Cart;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;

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
