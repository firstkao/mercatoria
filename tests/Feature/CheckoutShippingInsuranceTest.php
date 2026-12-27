<?php

use App\Models\Cart;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

/**
 * Ongkir otomatis + premi asuransi di jalur checkout.
 *
 * Angka tarif di sini mengikuti respons RajaOngkir sungguhan supaya tes tidak
 * mengunci asumsi buatan sendiri. Kode layanan mengikuti API Komerce yang
 * dipakai sekarang: toko ini hanya memakai kode luar kota JNE (REG/YES/SPS),
 * bukan kode City Courier (CTC/CTCYES/CTCSPS).
 */
beforeEach(function () {
    Cache::flush();
    config(['services.rajaongkir.key' => 'test-key-32-characters-panjangnya']);

    foreach ([
        // Gudang asal kirim: Grogol Petamburan, Jakarta Barat (kode pos 11480).
        ['rajaongkir_origin_id', '17499'],
        ['rajaongkir_default_courier', 'jne'],
        ['rajaongkir_rounding_gram', '1000'],
        // 0,2% — nilai sah di bawah 1%, jadi tidak boleh jatuh ke validasi integer.
        ['insurance_percent', '0.2'],
        ['insurance_min_cost', '0'],
    ] as [$key, $value]) {
        Setting::create(['key' => $key, 'value' => $value, 'type' => 'string', 'group' => 'pricing', 'description' => 'test']);
    }

    Cache::forget('app_settings_all');

    Http::fake([
        '*destination/domestic-destination*' => Http::response([
            'meta' => ['code' => 200],
            'data' => [['id' => 17540, 'label' => 'MELAWAI, KEBAYORAN BARU', 'zip_code' => '12160']],
        ]),
        '*calculate/domestic-cost*' => Http::response(costPayloadForCheckout()),
    ]);
});

function costPayloadForCheckout(): array
{
    return [
        'meta' => ['message' => 'Success Calculate Domestic Shipping cost', 'code' => 200, 'status' => 'success'],
        'data' => [
            ['name' => 'Jalur Nugraha Ekakurir (JNE)', 'code' => 'jne', 'service' => 'JTR', 'description' => 'JNE Trucking', 'cost' => 280000, 'etd' => '18 day'],
            ['name' => 'Jalur Nugraha Ekakurir (JNE)', 'code' => 'jne', 'service' => 'JTR<130', 'description' => 'JNE Trucking', 'cost' => 4500000, 'etd' => '18 day'],
            ['name' => 'Jalur Nugraha Ekakurir (JNE)', 'code' => 'jne', 'service' => 'JTR>130', 'description' => 'JNE Trucking', 'cost' => 5600000, 'etd' => '14 day'],
            ['name' => 'Jalur Nugraha Ekakurir (JNE)', 'code' => 'jne', 'service' => 'JTR>200', 'description' => 'JNE Trucking', 'cost' => 5600000, 'etd' => '14 day'],
            ['name' => 'Jalur Nugraha Ekakurir (JNE)', 'code' => 'jne', 'service' => 'REG', 'description' => 'Layanan Reguler', 'cost' => 45000, 'etd' => '2 day'],
            ['name' => 'Jalur Nugraha Ekakurir (JNE)', 'code' => 'jne', 'service' => 'SPS', 'description' => 'Super Speed', 'cost' => 286000, 'etd' => '0 day'],
            ['name' => 'Jalur Nugraha Ekakurir (JNE)', 'code' => 'jne', 'service' => 'YES', 'description' => 'Yakin Esok Sampai', 'cost' => 51000, 'etd' => '1 day'],
        ],
    ];
}

/** Pembeli dengan alamat tetap: kode pos dipakai untuk resolusi tujuan. */
function buyerWithCart(int $qty = 1): array
{
    $user = User::factory()->create([
        'kode_pos' => '12160',
        'kecamatan' => 'Kebayoran Baru',
        'kota' => 'Jakarta Selatan',
    ]);

    $cart = Cart::factory()->create([
        'user_id' => $user->id,
        'product_id' => productFinal255()->id, // 500 g per item
        'qty' => $qty,
    ]);

    return [$user, $cart];
}

/** Payload checkout kurir yang lengkap. */
function manualCheckoutPayload(Cart $cart, array $extra = []): array
{
    return array_merge([
        'cart_item_ids' => [$cart->id],
        'platform' => 'manual',
        'courier' => 'jne',
        'shipping_service' => 'jne:REG',
        'scheme' => 'fp',
        'payment_method' => 'bca',
        'discount_type' => 'none',
    ], $extra);
}

// ── Halaman checkout ───────────────────────────────────────────────────────

it('menampilkan layanan kurir berkelompok di halaman checkout', function () {
    [$user, $cart] = buyerWithCart();

    $html = $this->actingAs($user)
        ->get('/checkout?items[]='.$cart->id)
        ->assertOk()
        ->getContent();

    // Optgroup dari tarif server, bukan taksiran browser. Label memakai kode
    // layanan apa adanya (REG), bukan deskripsi API.
    expect($html)->toContain('name="shipping_service"')
        ->and($html)->toContain('JNE REG')
        ->and($html)->toContain('jne:REG')
        ->and($html)->toContain('45000')
        // Baris ringkasan ongkir & premi harus ada supaya pembeli tahu apa
        // yang ditagih — bukan lagi teks "Dihitung admin".
        ->and($html)->toContain('id="row-ongkir"')
        ->and($html)->toContain('id="row-asuransi"')
        ->and($html)->not->toContain('Dihitung admin');
});

it('tidak menawarkan JTR untuk paket di bawah 10 kg di halaman checkout', function () {
    [$user, $cart] = buyerWithCart();

    $html = $this->actingAs($user)->get('/checkout?items[]='.$cart->id)->getContent();

    // 500 g: JTR minimum 10 kg, jadi tidak boleh muncul sebagai pilihan.
    expect($html)->toContain('JNE REG')
        ->and($html)->not->toContain('JNE Trucking');
});

// ── Penyimpanan order ──────────────────────────────────────────────────────

it('menyimpan ongkir dan premi asuransi ke order', function () {
    [$user, $cart] = buyerWithCart();

    $this->actingAs($user)
        ->post('/checkout', manualCheckoutPayload($cart))
        ->assertRedirect();

    $order = $user->orders()->latest('id')->firstOrFail();

    // REG 45.000 dari tarif server, bukan angka dari browser.
    expect((float) $order->shipping_cost)->toBe(45000.0)
        ->and($order->courier_service)->toBe('REG')
        ->and($order->courier)->toBe('jne');

    // Premi = 0,2% dari nilai barang setelah diskon.
    $expectedInsurance = round((float) $order->subtotal * 0.002, 2);

    expect((float) $order->insurance_cost)->toBe($expectedInsurance)
        ->and((float) $order->insurance_percent)->toBe(0.2);
});

it('mengabaikan nominal ongkir yang dikirim browser', function () {
    [$user, $cart] = buyerWithCart();

    // Klien mencoba memaksa ongkir Rp 1 dan premi Rp 0. Kalau angka kiriman
    // dipercaya, siapa pun bisa checkout dengan pengiriman gratis.
    $this->actingAs($user)
        ->post('/checkout', manualCheckoutPayload($cart, [
            'shipping_cost' => 1,
            'insurance_cost' => 0,
        ]))
        ->assertRedirect();

    $order = $user->orders()->latest('id')->firstOrFail();

    expect((float) $order->shipping_cost)->toBe(45000.0)
        ->and((float) $order->insurance_cost)->toBeGreaterThan(0);
});

it('menolak order kurir kalau layanan yang dipilih tidak ada di tarif', function () {
    [$user, $cart] = buyerWithCart();

    // Tarif selalu dihitung ulang: kode layanan yang tidak ada di daftar
    // berarti harga tidak bisa dipastikan, bukan alasan menagih Rp 0.
    $this->actingAs($user)
        ->post('/checkout', manualCheckoutPayload($cart, ['shipping_service' => 'jne:XYZ']))
        ->assertSessionHasErrors('shipping_service');

    expect($user->orders()->count())->toBe(0);
});

it('menolak DP untuk order kurir', function () {
    [$user, $cart] = buyerWithCart();

    // Ongkir & asuransi biaya nyata yang harus lunas di muka.
    $this->actingAs($user)
        ->post('/checkout', manualCheckoutPayload($cart, ['scheme' => 'dp']))
        ->assertSessionHasErrors('scheme');

    expect($user->orders()->count())->toBe(0);
});

it('tidak menagih ongkir maupun premi untuk order marketplace', function () {
    [$user, $cart] = buyerWithCart();

    $this->actingAs($user)
        ->post('/checkout', [
            'cart_item_ids' => [$cart->id],
            'platform' => 'toco',
            'scheme' => 'fp',
            'payment_method' => 'bca',
            'discount_type' => 'none',
        ])
        ->assertRedirect();

    $order = $user->orders()->latest('id')->firstOrFail();

    // Marketplace mengurus pengirimannya sendiri.
    expect((float) $order->shipping_cost)->toBe(0.0)
        ->and((float) $order->insurance_cost)->toBe(0.0)
        ->and($order->insurance_percent)->toBeNull();
});
