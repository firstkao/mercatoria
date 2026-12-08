<?php

use App\Models\User;
use App\Models\UserVoucher;
use App\Models\Voucher;
use Illuminate\Support\Facades\Artisan;

test('voucher:expire menandai voucher ACTIVE yang lewat expires_at jadi EXPIRED, tanpa menyentuh voucher lain', function () {
    $voucher = Voucher::create([
        'code' => 'EXPIRE-TEST-1',
        'nominal' => 50000,
        'is_active' => true,
        'is_public' => false,
    ]);

    $owner = User::factory()->create();

    $kadaluarsa = UserVoucher::create([
        'user_id' => $owner->id,
        'voucher_id' => $voucher->id,
        'status' => UserVoucher::STATUS_ACTIVE,
        'expires_at' => now()->subDay(),
    ]);

    $tanpaBatas = UserVoucher::create([
        'user_id' => User::factory()->create()->id,
        'voucher_id' => $voucher->id,
        'status' => UserVoucher::STATUS_ACTIVE,
        'expires_at' => null,
    ]);

    $masihSempurna = UserVoucher::create([
        'user_id' => User::factory()->create()->id,
        'voucher_id' => $voucher->id,
        'status' => UserVoucher::STATUS_ACTIVE,
        'expires_at' => now()->addDays(7),
    ]);

    Artisan::command('vouchers:expire');

    expect($kadaluarsa->fresh()->status)->toBe(UserVoucher::STATUS_EXPIRED)
        ->and($tanpaBatas->fresh()->status)->toBe(UserVoucher::STATUS_ACTIVE)
        ->and($masihSempurna->fresh()->status)->toBe(UserVoucher::STATUS_ACTIVE);
});
