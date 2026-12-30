<?php

namespace App\Services\Order;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Ongkir otomatis via RajaOngkir v1 (Komerce).
 *
 * Aturan penting: service ini TIDAK PERNAH melempar exception ke pemanggil.
 * Checkout harus tetap bisa jalan walau API mati, kuota habis, atau key salah —
 * kegagalan di sini berarti "tarif tidak diketahui", bukan "order ditolak".
 * Pemanggil membedakan keduanya lewat isConfigured() dan hasil kosong.
 */
class RajaOngkirService
{
    /**
     * Layanan yang boleh muncul ke pembeli, per kurir.
     *
     * Kenapa harus whitelist dan bukan ambang harga: respons API memuat
     * JTR<130 / JTR>130 / JTR>200 yang harganya TETAP Rp 4,5–5,6 juta di
     * semua berat (sewa truk borongan, bukan tarif kiriman). Membiarkannya
     * tampil berarti satu klik salah = tagihan jutaan untuk paket 1 kg.
     *
     * JTR biasa (per-kg) tetap dipakai: 20 kg = Rp 560.000, 130 kg = Rp 3,64
     * juta — selalu lebih murah daripada varian charter di berat yang sama.
     *
     * JNE sengaja hanya memakai kode luar kota (REG/YES/SPS). API mengirim kode
     * berbeda per rute: dalam kota CTC/CTCYES/CTCSPS, luar kota REG/YES/SPS.
     * Toko ini hanya mau yang luar kota, jadi kiriman dalam satu kota memang
     * tidak dilayani JNE — itu pilihan, bukan kelalaian.
     */
    private const DEFAULT_ALLOWED = 'jne:CTC,jne:CTCYES,jne:CTCSPS,jne:REG,jne:YES,jne:SPS,jne:JTR,jnt:EZ,lion:REGPACK,lion:BIGPACK';

    /**
     * Kurir yang dipakai toko ini. Tiga kurir saja — JNE, J&T, Lion Parcel —
     * karena hanya ketiganya yang punya agen di rute gudang → pembeli.
     */
    private const DEFAULT_COURIERS = 'jne,jnt,lion';

    /**
     * Kode pos gudang asal kirim (Grogol Petamburan, Jakarta Barat).
     *
     * Angka `destination_id`-nya (17499) sengaja TIDAK ditanam di kode: ID itu
     * milik RajaOngkir dan bisa berubah. Yang stabil adalah kode pos, jadi ID
     * dicari dari sini lalu di-cache 7 hari. Kalau admin mengisi setting
     * `rajaongkir_origin_id`, nilai itu yang menang. Lihat originId().
     */
    private const DEFAULT_ORIGIN_POSTAL_CODE = '11480';

    /**
     * Layanan curah yang hanya masuk akal untuk kiriman besar. Minimum JTR
     * memang 10 kg, jadi menawarkannya untuk paket 1 kg cuma membingungkan.
     */
    private const TRUCKING_SERVICES = ['JTR', 'BIGPACK'];

    /** Nama pendek kurir untuk label grup (API mengirim nama panjang). */
    private const COURIER_NAMES = [
        'jne' => 'JNE',
        'jnt' => 'J&T',
        'sicepat' => 'SiCepat',
        'anteraja' => 'AnterAja',
        'ninja' => 'Ninja Xpress',
        'pos' => 'POS Indonesia',
        'tiki' => 'TIKI',
        'lion' => 'Lion Parcel',
    ];

    /**
     * Premi asuransi per kurir (% dari nilai barang setelah diskon).
     * JNE 0.2%, J&T 0.2%, Lion Parcel 0.4%.
     */
    private const INSURANCE_RATES = [
        'jne' => 0.2,
        'jnt' => 0.2,
        'lion' => 0.4,
    ];

    public static function insurancePercentFor(string $courier): float
    {
        $code = strtolower(trim($courier));
        return (float) (self::INSURANCE_RATES[$code] ?? 0.2);
    }

    /** @return array<string, float> */
    public static function insuranceRates(): array
    {
        return self::INSURANCE_RATES;
    }

    public function isConfigured(): bool
    {
        return $this->apiKey() !== '' && $this->originId() > 0;
    }

    /**
     * SSL verification: enabled by default (prod). Di environment local, CA bundle
     * PHP sering tidak memuat intermediate Google Trust Services, sehingga
     * request HTTPS ke RajaOngkir gagal. Bisa di-override via env
     * RAJAONGKIR_VERIFY_SSL=false.
     */
    protected function verifySsl(): bool
    {
        $env = (string) env('RAJAONGKIR_VERIFY_SSL', '');

        if ($env !== '') {
            return filter_var($env, FILTER_VALIDATE_BOOLEAN);
        }

        return ! app()->environment('local');
    }

    /**
     * destination_id gudang asal kirim.
     *
     * Urutan: setting `rajaongkir_origin_id` (admin menimpa manual) → hasil
     * pencarian dari kode pos gudang (setting `rajaongkir_origin_postal_code`,
     * default 11480 = Grogol Petamburan, Jakarta Barat) → 0.
     *
     * 0 berarti asal belum diketahui; pemanggil memperlakukannya sebagai
     * "ongkir otomatis belum siap", bukan menebak ID tertentu.
     */
    public function originId(): int
    {
        $configured = (int) setting('rajaongkir_origin_id', 0);

        if ($configured > 0) {
            return $configured;
        }

        if (! $this->hasApiKey()) {
            return 0;
        }

        $postalCode = trim((string) setting('rajaongkir_origin_postal_code', self::DEFAULT_ORIGIN_POSTAL_CODE));

        return $postalCode === '' ? 0 : (int) ($this->searchDestination($postalCode) ?? 0);
    }

    /**
     * Cari destination_id RajaOngkir dari kode pos pembeli.
     *
     * Kode pos dipakai lebih dulu karena terbukti akurat (12160 → Melawai,
     * Kebayoran Baru) dan tidak bergantung pada tabel wilayah internal yang
     * di lingkungan ini kosong. Nama kecamatan jadi cadangan.
     */
    public function resolveDestinationId(?string $postalCode, ?string $district = null, ?string $city = null): ?int
    {
        if (! $this->isConfigured()) {
            return null;
        }

        foreach ([$postalCode, $district, $city] as $term) {
            $term = trim((string) $term);

            if ($term === '') {
                continue;
            }

            $match = $this->searchDestination($term);

            if ($match !== null) {
                return $match;
            }
        }

        return null;
    }

    /**
     * Daftar tarif siap pakai untuk dropdown checkout, urut termurah.
     *
     * @return array<int, array{code: string, name: string, service: string, description: string, cost: float, etd: ?string}>
     */
    public function shippingOptions(int $destinationId, int $weightGram): array
    {
        if (! $this->isConfigured() || $destinationId <= 0 || $weightGram <= 0) {
            return [];
        }

        $couriers = $this->couriers();
        $weight = $this->billableWeight($weightGram);
        $key = sprintf('rajaongkir:cost:%d:%d:%d:%s', $this->originId(), $destinationId, $weight, implode(':', $couriers));
        $ttl = max(1, (int) config('services.rajaongkir.cache_minutes', 10));

        // Lock supaya 20 pembeli checkout bersamaan tidak menembak API 20 kali:
        // satu menghitung, sisanya menunggu lalu membaca cache yang sama.
        try {
            return Cache::lock($key.':lock', 10)->block(5, function () use ($key, $destinationId, $weight, $couriers, $ttl) {
                return Cache::remember($key, now()->addMinutes($ttl), function () use ($destinationId, $weight, $couriers) {
                    return $this->fetchCosts($destinationId, $weight, $couriers);
                });
            });
        } catch (Throwable $e) {
            Log::warning('RajaOngkir: gagal ambil cache/tarif', ['error' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * Normalisasi ETD dari API ("2 day", "5-7 day", "0 day", "") jadi teks
     * Indonesia. ETD kosong memang terjadi (mis. J&T EZ) — jangan ditebak.
     */
    public function humanEtd(?string $raw): ?string
    {
        $raw = trim((string) $raw);

        if ($raw === '') {
            return null;
        }

        if (preg_match('/(\d+)\s*-\s*(\d+)/', $raw, $m) === 1) {
            return $m[1].'-'.$m[2].' hari';
        }

        if (preg_match('/(\d+)/', $raw, $m) === 1) {
            $days = (int) $m[1];

            return $days === 0 ? 'Hari ini' : $days.' hari';
        }

        return null;
    }

    /**
     * Kode kurir yang dicek (kolom setting `rajaongkir_default_courier`).
     *
     * @return array<int, string>
     */
    public function couriers(): array
    {
        $raw = (string) setting('rajaongkir_default_courier', self::DEFAULT_COURIERS);
        $codes = array_filter(array_map(
            fn (string $c) => strtolower(trim($c)),
            explode(',', $raw)
        ));

        return $codes === [] ? ['jne'] : array_values(array_unique($codes));
    }

    /**
     * Panggilan API sungguhan. Hasil mentah difilter whitelist di sini supaya
     * layanan curah tidak pernah ikut tersimpan ke cache.
     *
     * @param  array<int, string>  $couriers
     * @return array<int, array{code: string, name: string, service: string, description: string, cost: float, etd: ?string}>
     */
    private function fetchCosts(int $destinationId, int $weight, array $couriers): array
    {
        try {
            $response = Http::timeout((int) config('services.rajaongkir.timeout', 8))
                ->withOptions(['verify' => $this->verifySsl()])
                ->withHeaders(['key' => $this->apiKey()])
                ->asForm()
                ->post(rtrim((string) config('services.rajaongkir.base_url'), '/').'/calculate/domestic-cost', [
                    'origin' => $this->originId(),
                    'destination' => $destinationId,
                    'weight' => $weight,
                    'courier' => implode(':', $couriers),
                ]);
        } catch (Throwable $e) {
            Log::warning('RajaOngkir: request tarif gagal', [
                'destination' => $destinationId,
                'error' => $e->getMessage(),
            ]);

            return [];
        }

        if (! $response->successful()) {
            Log::warning('RajaOngkir: respons tarif tidak sukses', [
                'status' => $response->status(),
                'destination' => $destinationId,
            ]);

            return [];
        }

        $rows = $response->json('data');

        if (! is_array($rows)) {
            return [];
        }

        $allowed = $this->allowedServices();

        $options = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $code = strtolower(trim((string) ($row['code'] ?? '')));
            $service = strtoupper(trim((string) ($row['service'] ?? '')));
            $cost = (float) ($row['cost'] ?? 0);

            // Buang layanan di luar whitelist (mis. JTR<130) dan tarif 0.
            if ($code === '' || $service === '' || $cost <= 0) {
                continue;
            }

            if (! in_array($code.':'.$service, $allowed, true)) {
                continue;
            }

            // Curah hanya ditawarkan kalau paketnya memang cukup berat.
            if (in_array($service, self::TRUCKING_SERVICES, true) && $weight < $this->truckingMinGram()) {
                continue;
            }

            $options[] = [
                'code' => $code,
                'name' => (string) ($row['name'] ?? strtoupper($code)),
                'service' => $service,
                'description' => (string) ($row['description'] ?? ''),
                'cost' => $cost,
                'etd' => $this->humanEtd($row['etd'] ?? null),
                'group_key' => $code,
                'group' => $this->courierLabel($code),
            ];
        }

        usort($options, fn (array $a, array $b) => $a['cost'] <=> $b['cost']);

        return $options;
    }

    /**
     * Cari destination_id lewat endpoint pencarian, hasil di-cache lama karena
     * data wilayah tidak berubah. Kode pos dicocokkan persis lebih dulu supaya
     * "12160" tidak tertukar dengan kode pos lain yang mengandung "1216".
     */
    private function searchDestination(string $term): ?int
    {
        $key = 'rajaongkir:dest:'.md5(strtolower($term));

        try {
            return Cache::remember($key, now()->addDays(7), function () use ($term) {
                $response = Http::timeout((int) config('services.rajaongkir.timeout', 8))
                    ->withOptions(['verify' => $this->verifySsl()])
                    ->withHeaders(['key' => $this->apiKey()])
                    ->get(rtrim((string) config('services.rajaongkir.base_url'), '/').'/destination/domestic-destination', [
                        'search' => $term,
                        'limit' => 10,
                    ]);

                if (! $response->successful()) {
                    return null;
                }

                $rows = $response->json('data');

                if (! is_array($rows) || $rows === []) {
                    return null;
                }

                $isPostal = preg_match('/^\d{5}$/', $term) === 1;

                foreach ($rows as $row) {
                    if (! is_array($row) || ! isset($row['id'])) {
                        continue;
                    }

                    if ($isPostal && (string) ($row['zip_code'] ?? '') === $term) {
                        return (int) $row['id'];
                    }
                }

                // Bukan kode pos (atau tidak ada zip yang cocok persis):
                // pakai hasil pertama, API sudah mengurutkan relevansinya.
                return (int) ($rows[0]['id'] ?? 0) ?: null;
            });
        } catch (Throwable $e) {
            Log::warning('RajaOngkir: pencarian tujuan gagal', ['term' => $term, 'error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * @return array<int, string>
     */
    private function allowedServices(): array
    {
        $raw = (string) setting('rajaongkir_allowed_services', self::DEFAULT_ALLOWED);

        $list = array_filter(array_map(function (string $pair): string {
            $parts = explode(':', trim($pair));

            if (count($parts) !== 2) {
                return '';
            }

            return strtolower(trim($parts[0])).':'.strtoupper(trim($parts[1]));
        }, explode(',', $raw)));

        return $list === [] ? explode(',', self::DEFAULT_ALLOWED) : array_values($list);
    }

    /**
     * Berat dibulatkan ke atas sesuai setting (default 1 kg): kurir menagih
     * per kg dimulai, bukan berat pecahan.
     */
    /**
     * Berat produk CN dikonversi ke berat kiriman btm→jkt.
     *
     * Paket digabung dalam satu kotak dari gudang Jakarta, jadi berat produk
     * asal CN (yang volumetrik) tidak dipakai apa adanya. Faktor default 0,5
     * (setengah berat produk).
     */
    public function effectiveWeight(int $productWeightGram): int
    {
        $factor = (float) setting('rajaongkir_weight_factor', 0.5);
        $factor = max(0.0, $factor);

        return max(0, (int) round($productWeightGram * $factor));
    }

    /**
     * Berat yang dikirim ke kurir: sudah difaktorkan lalu dibulatkan per kg.
     * Dipakai bersama oleh tarif dan kolom `billable_weight_gram` supaya
     * angka di order tidak pernah berbeda dari angka yang ditagih kurir.
     */
    public function billableWeight(int $productWeightGram): int
    {
        $effective = $this->effectiveWeight($productWeightGram);

        return $effective <= 0 ? 0 : $this->roundWeight($effective);
    }

    private function roundWeight(int $gram): int
    {
        $step = (int) setting('rajaongkir_rounding_gram', 1000);

        if ($step <= 0) {
            return max(1, $gram);
        }

        return max($step, (int) (ceil($gram / $step) * $step));
    }

    /**
     * Pilih satu tarif berdasarkan pilihan pembeli, TANPA mempercayai harganya.
     *
     * `$selected` cukup "jne:REG"; nominalnya selalu diambil ulang dari daftar
     * yang server hitung sendiri. Kalau pilihan tidak ada di daftar (tarif
     * berubah, layanan hilang, atau klien mencoba mengarang kode), hasilnya 0
     * dan pemanggil harus memperlakukan ongkir sebagai belum ditentukan —
     * bukan menebak tarif lain yang bisa jadi jauh lebih mahal.
     *
     * @return array{cost: float, option: ?array<string, mixed>, options: array<int, array<string, mixed>>, groups: array<int, array<string, mixed>>}
     */
    public function quote(?int $destinationId, int $weightGram, ?string $selected): array
    {
        $empty = ['cost' => 0.0, 'option' => null, 'options' => [], 'groups' => []];

        if ($destinationId === null || $destinationId <= 0) {
            return $empty;
        }

        $options = $this->shippingOptions($destinationId, $weightGram);

        if ($options === []) {
            return $empty;
        }

        $wanted = strtolower(trim((string) $selected));

        foreach ($options as $option) {
            if (strtolower($option['code'].':'.$option['service']) === $wanted) {
                return [
                    'cost' => (float) $option['cost'],
                    'option' => $option,
                    'options' => $options,
                    'groups' => $this->groupOptions($options),
                ];
            }
        }

        return ['cost' => 0.0, 'option' => null, 'options' => $options, 'groups' => $this->groupOptions($options)];
    }

    /**
     * Kelompokkan opsi per kurir + jenis kiriman, urutan grup mengikuti tarif
     * termurah di dalamnya. Dipakai dropdown checkout supaya pengiriman
     * reguler (2 hari) dan trucking (18 hari) tidak tercampur tanpa keterangan.
     *
     * Opsi yang sudah dikelompokkan tetap urut harga di dalam grupnya.
     *
     * @param  array<int, array<string, mixed>>  $options
     * @return array<int, array{key: string, label: string, options: array<int, array<string, mixed>>}>
     */
    public function groupOptions(array $options): array
    {
        $groups = [];

        foreach ($options as $option) {
            $key = (string) ($option['group_key'] ?? $option['code']);

            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'key' => $key,
                    'label' => (string) ($option['group'] ?? strtoupper((string) $option['code'])),
                    'options' => [],
                ];
            }

            $groups[$key]['options'][] = $option;
        }

        // Urutan grup ditentukan tarif termurah di grup itu: kalau trucking
        // lebih murah, ia memang pantas tampil lebih dulu.
        $groups = array_values($groups);

        usort($groups, fn (array $a, array $b) => min(array_column($a['options'], 'cost')) <=> min(array_column($b['options'], 'cost')));

        return $groups;
    }

    /**
     * Berat minimum sebelum layanan curah ditawarkan (default 10 kg).
     */
    public function truckingMinGram(): int
    {
        return (int) setting('rajaongkir_trucking_min_gram', 10000);
    }

    /**
     * Lacak pengiriman berdasarkan nomor resi (awb) dan kurir.
     *
     * @return array{status: string, details: array<int, array{date: string, desc: string, location: string}>}|null
     */
    public function track(string $awb, string $courier = 'jne'): ?array
    {
        if (! $this->isConfigured() || trim($awb) === '') {
            return null;
        }

        try {
            $response = Http::timeout((int) config('services.rajaongkir.timeout', 8))
                ->withOptions(['verify' => $this->verifySsl()])
                ->withHeaders(['key' => $this->apiKey()])
                ->asForm()
                ->post(rtrim((string) config('services.rajaongkir.base_url'), '/').'/track/waybill', [
                    'awb' => trim($awb),
                    'courier' => strtolower(trim($courier)),
                ]);
        } catch (Throwable $e) {
            Log::warning('RajaOngkir: tracking gagal', [
                'awb' => $awb,
                'error' => $e->getMessage(),
            ]);

            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $data = $response->json('data');

        if (! is_array($data)) {
            return null;
        }

        return $data;
    }

    private function courierLabel(string $code): string
    {
        return self::COURIER_NAMES[$code] ?? strtoupper($code);
    }

    /**
     * Kunci API RajaOngkir — HANYA dari config/env.
     *
     * Jangan pernah menaruh kunci asli sebagai fallback di kode: berkas ini ikut
     * ter-commit, jadi kunci yang mengeras di sini bocor ke repo dan riwayat git.
     * Kosong = fitur ongkir otomatis mati (isConfigured() false), yang memang
     * perilaku yang diinginkan untuk lingkungan tanpa kunci.
     */
    private function apiKey(): string
    {
        return trim((string) config('services.rajaongkir.key', ''));
    }

    private function hasApiKey(): bool
    {
        return $this->apiKey() !== '';
    }
}
