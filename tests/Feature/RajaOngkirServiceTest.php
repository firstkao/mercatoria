<?php

use App\Models\Setting;
use App\Services\Order\RajaOngkirService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
    config(['services.rajaongkir.key' => 'test-key-32-characters-panjangnya']);
    // Gudang kirim ada di Jakarta (Grogol Petamburan), bukan Batam: jalur CN →
    // Batam → Jakarta sudah selesai sebelum paket dikirim ke pembeli.
    Setting::create(['key' => 'rajaongkir_origin_id', 'value' => '17473', 'type' => 'int', 'group' => 'pricing', 'description' => 'test']);
    Setting::create(['key' => 'rajaongkir_default_courier', 'value' => 'jne', 'type' => 'string', 'group' => 'pricing', 'description' => 'test']);
    Setting::create(['key' => 'rajaongkir_rounding_gram', 'value' => '1000', 'type' => 'int', 'group' => 'pricing', 'description' => 'test']);
    // Berkas ini menguji perilaku API (pembulatan, whitelist, grup), jadi faktor
    // berat btm→jkt dinetralkan ke 1. Konversi beratnya punya tes sendiri:
    // RajaOngkirWeightFactorTest.
    Setting::create(['key' => 'rajaongkir_weight_factor', 'value' => '1', 'type' => 'string', 'group' => 'pricing', 'description' => 'test']);
    // Query builder (`update`) tidak memicu event `saved`, jadi cache settings
    // harus dibuang manual supaya service membaca nilai baru.
    Cache::forget('app_settings_all');
});

/**
 * Respons asli dari API RajaOngkir (Jakarta Grogol 17473 → Bandung 4816, 1 kg).
 * Angka dan urutannya persis seperti yang dikembalikan server sungguhan,
 * termasuk JTR<130 / JTR>130 / JTR>200 yang berharga tetap ratusan ribu di
 * semua berat — itu sewa truk utuh, bukan tarif kiriman.
 */
function costPayload(): array
{
    return [
        'meta' => ['message' => 'Success Calculate Domestic Shipping cost', 'code' => 200, 'status' => 'success'],
        'data' => [
            ['name' => 'Jalur Nugraha Ekakurir (JNE)', 'code' => 'jne', 'service' => 'JTR', 'description' => 'JNE Trucking', 'cost' => 45000, 'etd' => '3 day'],
            ['name' => 'Jalur Nugraha Ekakurir (JNE)', 'code' => 'jne', 'service' => 'JTR<130', 'description' => 'JNE Trucking', 'cost' => 450000, 'etd' => '3 day'],
            ['name' => 'Jalur Nugraha Ekakurir (JNE)', 'code' => 'jne', 'service' => 'JTR>130', 'description' => 'JNE Trucking', 'cost' => 750000, 'etd' => '3 day'],
            ['name' => 'Jalur Nugraha Ekakurir (JNE)', 'code' => 'jne', 'service' => 'JTR>200', 'description' => 'JNE Trucking', 'cost' => 800000, 'etd' => '3 day'],
            ['name' => 'Jalur Nugraha Ekakurir (JNE)', 'code' => 'jne', 'service' => 'REG', 'description' => 'Layanan Reguler', 'cost' => 12000, 'etd' => '1 day'],
            ['name' => 'Jalur Nugraha Ekakurir (JNE)', 'code' => 'jne', 'service' => 'SPS', 'description' => 'Super Speed', 'cost' => 403000, 'etd' => '0 day'],
            ['name' => 'Jalur Nugraha Ekakurir (JNE)', 'code' => 'jne', 'service' => 'YES', 'description' => 'Yakin Esok Sampai', 'cost' => 24000, 'etd' => '1 day'],
        ],
    ];
}

it('membuang varian JTR curah yang harganya jutaan', function () {
    Http::fake(['*calculate/domestic-cost*' => Http::response(costPayload())]);

    // Berat 10 kg: JTR per-kg boleh muncul, tapi charter tetap dibuang.
    $options = app(RajaOngkirService::class)->shippingOptions(17540, 10000);

    $services = array_column($options, 'service');

    expect($services)->not->toContain('JTR<130')
        ->and($services)->not->toContain('JTR>130')
        ->and($services)->not->toContain('JTR>200');

    // Tidak ada satu pun tarif yang mendekati harga charter.
    expect(max(array_column($options, 'cost')))->toBeLessThan(1000000);
});

it('menyembunyikan JTR untuk paket di bawah 10 kg', function () {
    Http::fake(['*calculate/domestic-cost*' => Http::response(costPayload())]);

    $ringan = array_column(app(RajaOngkirService::class)->shippingOptions(17540, 1000), 'service');

    // Paket 1 kg: JTR (minimum 10 kg) tidak masuk akal ditawarkan.
    expect($ringan)->not->toContain('JTR')
        ->and($ringan)->toContain('REG');
});

it('menampilkan JTR lagi begitu paket mencapai 10 kg', function () {
    Http::fake(['*calculate/domestic-cost*' => Http::response(costPayload())]);

    $berat = array_column(app(RajaOngkirService::class)->shippingOptions(17540, 10000), 'service');

    expect($berat)->toContain('JTR');
});

it('memisahkan reguler dan trucking ke grup sendiri', function () {
    Http::fake(['*calculate/domestic-cost*' => Http::response(costPayload())]);

    $service = app(RajaOngkirService::class);
    $groups = $service->groupOptions($service->shippingOptions(17540, 10000));

    $labels = array_column($groups, 'label');

    expect($labels)->toContain('JNE Reguler')
        ->and($labels)->toContain('JNE Trucking')
        ->and($groups)->toHaveCount(2);
});

it('mengurutkan tarif dari termurah', function () {
    Http::fake(['*calculate/domestic-cost*' => Http::response(costPayload())]);

    $options = app(RajaOngkirService::class)->shippingOptions(17540, 1000);

    $costs = array_column($options, 'cost');
    $sorted = $costs;
    sort($sorted);

    // Rute Jakarta → Bandung: REG 12.000, YES 24.000, SPS 403.000.
    expect($costs)->toBe($sorted)
        ->and($costs[0])->toEqual(12000.0)
        ->and(array_column($options, 'service'))->toBe(['REG', 'YES', 'SPS']);
});

it('menerjemahkan ETD ke bahasa Indonesia dan tidak menebak yang kosong', function () {
    $service = app(RajaOngkirService::class);

    expect($service->humanEtd('2 day'))->toBe('2 hari')
        ->and($service->humanEtd('5-7 day'))->toBe('5-7 hari')
        ->and($service->humanEtd('0 day'))->toBe('Hari ini')
        ->and($service->humanEtd(''))->toBeNull()
        ->and($service->humanEtd(null))->toBeNull();
});

it('membulatkan berat ke atas per kilogram', function () {
    Http::fake(['*calculate/domestic-cost*' => Http::response(costPayload())]);

    app(RajaOngkirService::class)->shippingOptions(17540, 1001);

    Http::assertSent(function ($request) {
        return (int) ($request['weight'] ?? 0) === 2000;
    });
});

it('mengembalikan kosong (bukan error) saat API membalas gagal', function () {
    Http::fake(['*calculate/domestic-cost*' => Http::response(['meta' => ['code' => 400]], 400)]);

    expect(app(RajaOngkirService::class)->shippingOptions(17540, 1000))->toBe([]);
});

it('mengembalikan kosong saat API tidak bisa dihubungi', function () {
    Http::fake(['*calculate/domestic-cost*' => fn () => throw new \Illuminate\Http\Client\ConnectionException('timeout')]);

    expect(app(RajaOngkirService::class)->shippingOptions(17540, 1000))->toBe([]);
});

it('tidak menembak API sama sekali kalau belum dikonfigurasi', function () {
    Setting::where('key', 'rajaongkir_origin_id')->update(['value' => '']);
    Cache::forget('app_settings_all');
    Http::fake();

    $service = app(RajaOngkirService::class);

    expect($service->isConfigured())->toBeFalse()
        ->and($service->shippingOptions(17540, 1000))->toBe([]);

    Http::assertNothingSent();
});

it('memakai cache sehingga summary berulang tidak menghabiskan kuota', function () {
    Http::fake(['*calculate/domestic-cost*' => Http::response(costPayload())]);

    $service = app(RajaOngkirService::class);
    $first = $service->shippingOptions(17540, 1000);
    $second = $service->shippingOptions(17540, 1000);

    expect($second)->toBe($first);

    // Dua pemanggilan, satu request.
    Http::assertSentCount(1);
});

it('mencari tujuan lewat kode pos dan mencocokkan zip persis', function () {
    Http::fake([
        '*destination/domestic-destination*' => Http::response([
            'meta' => ['code' => 200],
            'data' => [
                ['id' => 1, 'label' => 'LAIN', 'zip_code' => '12161'],
                ['id' => 17540, 'label' => 'MELAWAI, KEBAYORAN BARU', 'zip_code' => '12160'],
            ],
        ]),
    ]);

    expect(app(RajaOngkirService::class)->resolveDestinationId('12160'))->toBe(17540);
});

it('jatuh ke pencarian nama kalau kode pos kosong', function () {
    Http::fake([
        '*destination/domestic-destination*' => Http::response([
            'meta' => ['code' => 200],
            'data' => [['id' => 17540, 'label' => 'MELAWAI, KEBAYORAN BARU', 'zip_code' => '12160']],
        ]),
    ]);

    expect(app(RajaOngkirService::class)->resolveDestinationId(null, 'Kebayoran Baru'))->toBe(17540);
});
