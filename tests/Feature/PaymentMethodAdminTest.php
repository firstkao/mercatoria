<?php

use App\Models\PaymentMethod;
use App\Models\User;
use Database\Seeders\PaymentMethodSeeder;

test('admin dapat kelola metode bayar', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/office/payment-methods', [
        'code' => 'dana',
        'name' => 'DANA',
        'type' => 'bank_transfer',
        'fee' => 1500,
        'is_active' => 1,
    ])->assertRedirect();

    $method = PaymentMethod::where('code', 'dana')->firstOrFail();

    expect($method->name)->toBe('DANA')
        ->and($method->type)->toBe('bank_transfer')
        ->and((float) $method->fee)->toBe(1500.0)
        ->and($method->is_active)->toBeTrue();

    $this->actingAs($admin)->put("/office/payment-methods/{$method->id}", [
        'code' => 'dana',
        'name' => 'DANA Indonesia',
        'type' => 'bank_transfer',
        'fee' => 2500,
        'is_active' => 0,
    ])->assertOk()->assertJson(['message' => 'Metode bayar diperbarui.']);

    expect($method->fresh()->name)->toBe('DANA Indonesia')
        ->and($method->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)->delete("/office/payment-methods/{$method->id}")
        ->assertOk()
        ->assertJson(['message' => 'Metode bayar dihapus.']);

    expect(PaymentMethod::whereKey($method->id)->exists())->toBeFalse();
});

test('metode bayar bertipe ewallet ditolak', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/office/payment-methods', [
        'code' => 'dana',
        'name' => 'DANA',
        'type' => 'ewallet',
        'fee' => 1500,
        'is_active' => 1,
    ])->assertSessionHasErrors('type');

    expect(PaymentMethod::where('code', 'dana')->exists())->toBeFalse();
});

test('non-admin ditolak 403 kelola metode bayar', function () {
    $customer = User::factory()->create();
    $method = PaymentMethod::factory()->create();

    $this->actingAs($customer)->post('/office/payment-methods', ['code' => 'x', 'name' => 'X'])->assertForbidden();
    $this->actingAs($customer)->put("/office/payment-methods/{$method->id}", ['code' => $method->code, 'name' => 'Y'])->assertForbidden();
    $this->actingAs($customer)->delete("/office/payment-methods/{$method->id}")->assertForbidden();

    expect(PaymentMethod::whereKey($method->id)->exists())->toBeTrue();
});

test('seeder menetapkan tipe metode bayar sesuai aturan', function () {
    $this->seed(PaymentMethodSeeder::class);

    expect(PaymentMethod::where('code', 'bca')->value('type'))->toBe('bank_transfer')
        // QRIS & ShopeePay = METODE; tipe keduanya qr_code. QRIS bukan tipe.
        ->and(PaymentMethod::where('code', 'qris')->value('type'))->toBe('qr_code')
        ->and(PaymentMethod::where('code', 'shopeepay')->value('type'))->toBe('qr_code')
        ->and(PaymentMethod::where('type', 'e_wallet')->count())->toBe(0)
        ->and(PaymentMethod::where('type', 'qris')->count())->toBe(0)
        ->and(PaymentMethod::where('type', 'e_wallet')->count())->toBe(0)
        ->and((float) PaymentMethod::where('code', 'shopeepay')->value('fee'))->toBe(0.0)
        // Metode QRIS wajib fee 0,03%.
        ->and((float) PaymentMethod::where('code', 'qris')->value('fee'))->toBe(0.03);
});

test('metode ber-nama QRIS wajib fee 0,03% — input admin dipaksa', function () {
    $admin = User::factory()->admin()->create();

    // Admin nyoba pasang fee 5.000 untuk metode bernama "QRIS BNI" — dipaksa 0,03.
    $this->actingAs($admin)->post('/office/payment-methods', [
        'code' => 'qrisbni',
        'name' => 'QRIS BNI',
        'type' => 'qr_code',
        'fee' => 5000,
        'is_active' => 1,
    ])->assertRedirect();

    expect((float) PaymentMethod::where('code', 'qrisbni')->value('fee'))->toBe(0.03);
});

test('admin tidak bisa menyimpan tipe di luar bank_transfer & qr_code', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/office/payment-methods', [
        'code' => 'gopay',
        'name' => 'GoPay',
        'type' => 'e_wallet',
        'is_active' => 1,
    ])->assertSessionHasErrors('type');

    expect(PaymentMethod::where('code', 'gopay')->exists())->toBeFalse();
});
