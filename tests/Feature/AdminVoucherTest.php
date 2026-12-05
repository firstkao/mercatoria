<?php

use App\Models\Order;
use App\Models\User;
use App\Models\UserVoucher;
use App\Models\Voucher;
use App\Services\Cart\CartService;

test('admin buat voucher, issue ke user, dipakai di checkout', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    // Create via admin
    $this->actingAs($admin)->post('/office/vouchers', [
        'code' => 'MERCH25',
        'name' => 'Diskon Merch 25rb',
        'type' => 'nominal',
        'nominal' => 25000,
        'min_belanja' => 100000,
        'valid_days' => 30,
        'distribusi' => 'publik',
        'is_active' => 1,
    ])->assertRedirect();

    $voucher = Voucher::where('code', 'MERCH25')->firstOrFail();
    expect($voucher->nominal)->toEqual('25000.00')
        ->and($voucher->min_belanja)->toEqual('100000.00')
        ->and($voucher->valid_days)->toBe(30)
        ->and($voucher->is_active)->toBeTrue();

    // Halaman list menampilkan voucher
    $this->flushSession();
    $this->actingAs($admin)->get('/office/vouchers')->assertOk()->assertSee('MERCH25');

    // Issue ke user
    $this->flushSession();
    $this->actingAs($admin)->post("/office/vouchers/{$voucher->id}/issue", ['email' => $user->email])->assertRedirect();

    $userVoucher = UserVoucher::where('user_id', $user->id)->where('voucher_id', $voucher->id)->firstOrFail();
    expect($userVoucher->status)->toBe(UserVoucher::STATUS_ACTIVE)
        ->and($userVoucher->expires_at)->not->toBeNull()
        ->and($userVoucher->expires_at->isFuture())->toBeTrue();

    // Checkout memakai voucher — diskon nominal terpotong
    $item = app(CartService::class)->add($user, productFinal255(), null, 1);

    $this->flushSession();
    $this->actingAs($user)->post('/checkout', checkoutPayload([
        'cart_item_ids' => [$item->id],
        'discount_type' => 'voucher',
        'user_voucher_id' => $userVoucher->id,
    ]))->assertRedirect();

    $order = Order::where('user_id', $user->id)->firstOrFail();
    expect((float) $order->discount_amount)->toEqual(25000.0)
        ->and((float) $order->total)->toEqual(230000.0)
        ->and($order->discount_type)->toBe('voucher')
        ->and($order->user_voucher_id)->toBe($userVoucher->id);

    // Voucher berstatus terpakai
    expect($userVoucher->fresh()->status)->toBe(UserVoucher::STATUS_USED_AT_CHECKOUT);
});

test('admin edit voucher dan nonaktifkan', function () {
    $admin = User::factory()->admin()->create();
    $voucher = Voucher::factory()->create(['code' => 'OLD-CODE', 'nominal' => 10000]);

    $this->actingAs($admin)->put("/office/vouchers/{$voucher->id}", [
        'code' => 'NEW-CODE',
        'name' => $voucher->name,
        'type' => 'nominal',
        'nominal' => 15000,
        'min_belanja' => 0,
        'valid_days' => null,
        'is_active' => 0,
    ])->assertRedirect();

    $voucher->refresh();
    expect($voucher->code)->toBe('NEW-CODE')
        ->and($voucher->nominal)->toEqual('15000.00')
        ->and($voucher->is_active)->toBeFalse();
});

test('admin hapus voucher', function () {
    $admin = User::factory()->admin()->create();
    $voucher = Voucher::factory()->create();

    $this->actingAs($admin)->delete("/office/vouchers/{$voucher->id}")->assertRedirect();

    expect(Voucher::where('id', $voucher->id)->exists())->toBeFalse();
});
