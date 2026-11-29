<?php

use App\Models\Order;
use App\Models\User;
use App\Models\UserVoucher;
use App\Models\Voucher;
use App\Services\Cart\CartService;

test('user klaim voucher publik lalu pakai di checkout', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $this->actingAs($admin)->post('/office/vouchers', [
        'code' => 'HEMAT10K',
        'name' => 'Hemat 10rb',
        'type' => 'nominal',
        'nominal' => 10000,
        'min_belanja' => 50000,
        'valid_days' => 7,
        'is_active' => 1,
        'is_public' => 1,
    ])->assertRedirect();

    $voucher = Voucher::where('code', 'HEMAT10K')->firstOrFail();
    expect($voucher->is_public)->toBeTrue();

    // User lihat voucher di "Klaim Voucher"
    $this->flushSession();
    $this->actingAs($user)->get('/profile/wallet')->assertOk()
        ->assertSee('HEMAT10K')
        ->assertSee('Klaim');

    // Klaim
    $this->flushSession();
    $this->actingAs($user)->post("/profile/vouchers/{$voucher->id}/claim")->assertRedirect();

    $userVoucher = UserVoucher::where('user_id', $user->id)->where('voucher_id', $voucher->id)->firstOrFail();
    expect($userVoucher->status)->toBe(UserVoucher::STATUS_ACTIVE)
        ->and($userVoucher->expires_at->isFuture())->toBeTrue();

    // Sudah diklaim → tombol Klaim hilang
    $this->flushSession();
    $this->actingAs($user)->get('/profile/wallet')->assertSee('Sudah Diklaim');

    // Checkout pakai voucher hasil klaim
    $item = app(CartService::class)->add($user, productFinal255(), null, 1);

    $this->flushSession();
    $this->actingAs($user)->post('/checkout', checkoutPayload([
        'cart_item_ids' => [$item->id],
        'discount_type' => 'voucher',
        'user_voucher_id' => $userVoucher->id,
    ]))->assertRedirect();

    $order = Order::where('user_id', $user->id)->firstOrFail();
    expect((float) $order->discount_amount)->toEqual(10000.0)
        ->and($order->discount_type)->toBe('voucher');
});

test('double claim ditolak — hanya satu user_voucher', function () {
    $user = User::factory()->create();
    $voucher = Voucher::factory()->create(['is_public' => true, 'is_active' => true]);
    UserVoucher::factory()->create(['user_id' => $user->id, 'voucher_id' => $voucher->id, 'status' => 'active']);

    $this->actingAs($user)->post("/profile/vouchers/{$voucher->id}/claim")
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(UserVoucher::where('user_id', $user->id)->where('voucher_id', $voucher->id)->count())->toBe(1);
});

test('voucher yang belum dipakai bisa dicabut admin — user kehilangan akses', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $voucher = Voucher::factory()->create();
    $uv = UserVoucher::factory()->create(['user_id' => $user->id, 'voucher_id' => $voucher->id, 'status' => 'active', 'order_id' => null]);

    $this->actingAs($admin)->delete("/office/user-vouchers/{$uv->id}")
        ->assertRedirect()
        ->assertSessionHas('status');

    expect(UserVoucher::where('id', $uv->id)->exists())->toBeFalse();
});

test('voucher yang sudah dipakai di order tidak bisa dicabut — baris tetap ada untuk refund', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $voucher = Voucher::factory()->create();
    $uv = UserVoucher::factory()->create(['user_id' => $user->id, 'voucher_id' => $voucher->id, 'status' => 'used_at_checkout', 'order_id' => Order::factory()->create(['user_id' => $user->id])->id]);

    $this->actingAs($admin)->delete("/office/user-vouchers/{$uv->id}")
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(UserVoucher::where('id', $uv->id)->exists())->toBeTrue();
});

test('voucher private dan nonaktif tidak bisa diklaim dan tidak muncul', function () {
    $user = User::factory()->create();
    $private = Voucher::factory()->create(['code' => 'PRIV-1', 'is_public' => false, 'is_active' => true]);
    $inactive = Voucher::factory()->create(['code' => 'NONAKTIF-1', 'is_public' => true, 'is_active' => false]);

    $this->actingAs($user)->post("/profile/vouchers/{$private->id}/claim")
        ->assertRedirect()->assertSessionHas('error');
    $this->flushSession();
    $this->actingAs($user)->post("/profile/vouchers/{$inactive->id}/claim")
        ->assertRedirect()->assertSessionHas('error');

    expect(UserVoucher::where('user_id', $user->id)->count())->toBe(0);

    $this->flushSession();
    $this->actingAs($user)->get('/profile/wallet')
        ->assertDontSee('PRIV-1')
        ->assertDontSee('NONAKTIF-1');
});
