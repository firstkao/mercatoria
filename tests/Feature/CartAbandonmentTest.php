<?php

use App\Models\Cart;
use App\Models\CartReminder;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\Cart\CartService;
use App\Services\Cart\CheckoutService;

test('cart ditinggalkan muncul di admin, follow-up dan hapus jalan', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $cart = app(CartService::class)->add($user, productFinal255(), null, 2);
    $cart->forceFill(['updated_at' => now()->subDays(2)])->save();

    $this->actingAs($admin)->get('/office/cart-abandonments')
        ->assertOk()
        ->assertSee($user->name)
        ->assertSee($user->email);

    $this->actingAs($admin)->post("/office/cart-abandonments/{$user->id}/follow-up")->assertRedirect();
    expect(CartReminder::where('user_id', $user->id)->whereNotNull('followed_up_at')->exists())->toBeTrue();

    $this->actingAs($admin)->delete("/office/cart-abandonments/{$user->id}")->assertRedirect();
    expect(Cart::where('user_id', $user->id)->count())->toBe(0);
});

test('cart yang belum melewati ambang tidak muncul', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    app(CartService::class)->add($user, productFinal255(), null, 1);

    $this->actingAs($admin)->get('/office/cart-abandonments')->assertDontSee($user->email);
});

test('cart hilang dari list setelah checkout', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $cart = app(CartService::class)->add($user, productFinal255(), null, 1);
    $cart->forceFill(['updated_at' => now()->subDays(2)])->save();

    $this->actingAs($admin)->get('/office/cart-abandonments')->assertSee($user->email);

    app(CheckoutService::class)->placeOrder($user, [$cart->id], [
        'platform' => 'toco', 'scheme' => 'fp', 'payment_method' => 'bca',
        'discount_type' => 'none', 'customer_note' => null,
    ]);

    expect(Cart::where('user_id', $user->id)->count())->toBe(0);
    $this->actingAs($admin)->get('/office/cart-abandonments')->assertDontSee($user->email);
});

test('filter periode dan search jalan', function () {
    $admin = User::factory()->admin()->create();
    $oldUser = User::factory()->create(['name' => 'Budi Lama', 'email' => 'budi@example.com']);
    $recentUser = User::factory()->create(['name' => 'Siti Baru', 'email' => 'siti@example.com']);

    $c1 = app(CartService::class)->add($oldUser, productFinal255(), null, 1);
    $c1->forceFill(['updated_at' => now()->subDays(10)])->save();
    $c2 = app(CartService::class)->add($recentUser, productFinal255(), null, 1);
    $c2->forceFill(['updated_at' => now()->subDays(2)])->save();

    $this->actingAs($admin)->get('/office/cart-abandonments')
        ->assertSee('Budi Lama')->assertSee('Siti Baru');

    $this->actingAs($admin)->get('/office/cart-abandonments?period=7')
        ->assertDontSee('Budi Lama')->assertSee('Siti Baru');

    $this->actingAs($admin)->get('/office/cart-abandonments?q=budi')
        ->assertSee('Budi Lama')->assertDontSee('Siti Baru');
});

test('reminder mengirim bell', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $cart = app(CartService::class)->add($user, productFinal255(), null, 1);
    $cart->forceFill(['updated_at' => now()->subDays(2)])->save();

    $this->actingAs($admin)->post("/office/cart-abandonments/{$user->id}/remind")->assertRedirect();

    expect(UserNotification::where('user_id', $user->id)->where('type', 'cart_reminder')->exists())->toBeTrue();
});
