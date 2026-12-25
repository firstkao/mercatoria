<?php

use App\Models\Cart;
use App\Models\Setting;
use App\Models\User;
use App\Services\Order\RajaOngkirService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

/**
 * Berat kiriman btm→jkt.
 *
 * Paket digabung dalam satu kotak dari gudang Jakarta, jadi berat produk CN
 * (yang volumetrik) tidak dipakai apa adanya: beratnya dikali faktor lalu
 * dibulatkan ke atas per kilogram. Berkas ini mengunci aturan itu supaya
 * tarif dan angka yang tercetak di order tidak pernah berbeda.
 */
beforeEach(function () {
    Cache::flush();
    config(['services.rajaongkir.key' => 'test-key-32-characters-panjangnya']);

    foreach ([
        ['rajaongkir_origin_id', '17473'],
        ['rajaongkir_default_courier', 'jne'],
        ['rajaongkir_rounding_gram', '1000'],
        ['rajaongkir_weight_factor', '0.5'],
    ] as [$key, $value]) {
        Setting::create(['key' => $key, 'value' => $value, 'type' => 'string', 'group' => 'pricing', 'description' => 'test']);
    }

    Cache::forget('app_settings_all');

    Http::fake([
        '*destination/domestic-destination*' => Http::response([
            'meta' => ['code' => 200],
            'data' => [['id' => 4816, 'label' => 'BANDUNG', 'zip_code' => '40111']],
        ]),
        '*calculate/domestic-cost*' => Http::response([
            'meta' => ['code' => 200, 'status' => 'success'],
            'data' => [
                ['name' => 'JNE', 'code' => 'jne', 'service' => 'REG', 'description' => 'Layanan Reguler', 'cost' => 12000, 'etd' => '1 day'],
                ['name' => 'JNE', 'code' => 'jne', 'service' => 'YES', 'description' => 'Yakin Esok Sampai', 'cost' => 24000, 'etd' => '1 day'],
            ],
        ]),
    ]);
});

/** Berat yang benar-benar dikirim ke API pada berat produk tertentu. */
function sentWeight(int $productGram): int
{
    Http::fake(['*calculate/domestic-cost*' => Http::response([
        'meta' => ['code' => 200],
        'data' => [['name' => 'JNE', 'code' => 'jne', 'service' => 'REG', 'cost' => 12000, 'etd' => '1 day']],
    ])]);

    app(RajaOngkirService::class)->shippingOptions(4816, $productGram);
    Cache::flush();

    $sent = 0;
    Http::assertSent(function ($request) use (&$sent) {
        $sent = (int) ($request['weight'] ?? 0);

        return true;
    });

    return $sent;
}

it('memotong berat produk CN jadi setengah sebelum dibulatkan', function () {
    $service = app(RajaOngkirService::class);

    // 1 kg produk (berat asal CN) → 500 g kiriman; tetap ditagih 1 kg karena
    // kurir tidak punya tarif di bawah 1 kg.
    expect($service->effectiveWeight(1000))->toBe(500)
        ->and($service->billableWeight(1000))->toBe(1000)
        // 2,4 kg produk → 1,2 kg kiriman → dibulatkan ke 2 kg.
        ->and($service->effectiveWeight(2400))->toBe(1200)
        ->and($service->billableWeight(2400))->toBe(2000)
        // 5 kg produk → 2,5 kg kiriman → ditagih 3 kg.
        ->and($service->billableWeight(5000))->toBe(3000)
        // 6 kg produk → 3 kg kiriman → pas 3 kg, tidak naik lagi.
        ->and($service->billableWeight(6000))->toBe(3000);
});

it('mengirim berat hasil konversi ke API, bukan berat produk', function () {
    // 2.000 g produk → 1.000 g kiriman.
    expect(sentWeight(2000))->toBe(1000);

    // 4.800 g produk → 2.400 g kiriman → 3.000 g (ceil per kg).
    expect(sentWeight(4800))->toBe(3000);
});

it('kembali ke berat apa adanya kalau faktor diset 1', function () {
    Setting::where('key', 'rajaongkir_weight_factor')->update(['value' => '1']);
    Cache::forget('app_settings_all');

    $service = app(RajaOngkirService::class);

    expect($service->effectiveWeight(5000))->toBe(5000)
        ->and($service->billableWeight(5000))->toBe(5000)
        ->and(sentWeight(2400))->toBe(3000);
});

it('tidak pernah menagih berat nol', function () {
    $service = app(RajaOngkirService::class);

    // Produk tanpa berat kirim tetap dibulatkan ke 1 kg oleh roundWeight, tapi
    // billableWeight(0) = 0 supaya pemanggil bisa membedakan "belum dihitung".
    expect($service->effectiveWeight(0))->toBe(0)
        ->and($service->billableWeight(0))->toBe(0);
});

it('menyimpan berat produk dan berat tagih terpisah di order', function () {
    // Dua item 5 kg: berat CN 10 kg, berat tagih 5 kg (setelah faktor) = 5.000 g.
    $product = productFinal255();
    $product->update(['weight_gram' => 5000]);

    $user = User::factory()->create([
        'kode_pos' => '40111',
        'kecamatan' => 'Bandung Wetan',
        'kota' => 'Bandung',
    ]);

    $cart = Cart::factory()->create([
        'user_id' => $user->id,
        'product_id' => $product->id,
        'qty' => 2,
    ]);

    $this->actingAs($user)->post('/checkout', [
        'cart_item_ids' => [$cart->id],
        'platform' => 'manual',
        'courier' => 'jne',
        'shipping_service' => 'jne:REG',
        'scheme' => 'fp',
        'payment_method' => 'bca',
        'discount_type' => 'none',
    ])->assertRedirect();

    $order = $user->orders()->latest('id')->firstOrFail();

    // weight_gram = berat produk CN apa adanya (10 kg), billable = berat kiriman.
    expect((int) $order->weight_gram)->toBe(10000)
        ->and((int) $order->billable_weight_gram)->toBe(5000)
        ->and((float) $order->shipping_cost)->toBe(12000.0);
});

it('tidak mengisi berat tagih untuk order marketplace', function () {
    $user = User::factory()->create();
    $cart = Cart::factory()->create([
        'user_id' => $user->id,
        'product_id' => productFinal255()->id,
        'qty' => 1,
    ]);

    $this->actingAs($user)->post('/checkout', [
        'cart_item_ids' => [$cart->id],
        'platform' => 'toco',
        'scheme' => 'fp',
        'payment_method' => 'bca',
        'discount_type' => 'none',
    ])->assertRedirect();

    $order = $user->orders()->latest('id')->firstOrFail();

    expect((int) $order->weight_gram)->toBe(0)
        ->and((int) $order->billable_weight_gram)->toBe(0);
});
