<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\User\ResellerService;

class ShippingCalculatorService
{
    /**
     * Harga display untuk card (beranda/katalog/footer) — PRD 47.11 customer cuma
     * lihat harga final. Produk variable: pakai harga varian termurah, karena
     * kolom price_rmb induk dipaksa 0 oleh admin (harga ada di varian).
     */
    public function displayPriceIdr(Product $product): float
    {
        if ($product->isVariable() && $product->variants->isNotEmpty()) {
            return (float) $product->variants
                ->map(fn (ProductVariant $v) => $this->calculateItemShipping($product, $v)['final_price_bersih'])
                ->min();
        }

        return (float) $this->calculateItemShipping($product)['final_price_bersih'];
    }

    /**
     * Ongkir lokal CN (Rp) per varian/produk (PRD 47.5).
     *
     * Tiga mode toko:
     *  - ongkir_rmb = 0                    → free shipping (selalu 0).
     *  - min_belanja_rmb = 0, ongkir > 0   → tanpa syarat gratis-ongkir → ongkir
     *    penuh kena per item (keputusan pemilik 11 Des — sebelumnya bug: mati total).
     *  - min_belanja_rmb > 0               → proporsional gaya Taobao: harga ≥ min
     *    = gratis; harga < min = (harga × ongkir) ÷ min.
     */
    public function calculateLocalCn(
        Product $product,
        ?ProductVariant $variant = null
    ): float {
        $store = $product->effectiveStore();

        if (! $store) {
            return 0.0;
        }

        if ($store->isFreeShipping()) {
            return 0.0;
        }

        $minBelanja = (float) $store->min_belanja_rmb;
        $ongkirRmb = (float) $store->ongkir_rmb;

        // Toko tanpa syarat minimum (min = 0) → tidak ada gratis-ongkir; ongkir
        // kena PENUH di tiap item (ongkir itu biaya per pengiriman toko).
        if ($minBelanja <= 0.0) {
            return round($ongkirRmb * rmb_rate(), 2);
        }

        $hargaRmb = $variant
            ? $variant->effectivePriceRmb()
            : (float) $product->price_rmb;

        if ($hargaRmb >= $minBelanja) {
            return 0.0;
        }

        $ongkirLokalRmb = ($hargaRmb * $ongkirRmb) / $minBelanja;
        $rate = rmb_rate();

        return round($ongkirLokalRmb * $rate, 2);
    }

    /**
     * Ongkir CN → Batam (Rp) dari berat (PRD 47.6).
     */
    public function calculateCnBtm(int $weightGram): float
    {
        $rate = (float) setting('ongkir_cn_btm_per_kg', 25000);

        return ($weightGram / 1000) * $rate;
    }

    /**
     * Ongkir Batam → Jakarta (Rp) dari berat.
     * Keputusan pemilik 3 Des: tarif setting dikali faktor pengali
     * (setting ongkir_btm_jkt_factor, default 0,5 = setengah tarif —
     * ubah ke 1 di admin untuk tarif penuh; tidak di-hardcode).
     */
    public function calculateBtmJkt(int $weightGram): float
    {
        $rate = (float) setting('ongkir_btm_jkt_per_kg', 60000);
        $factor = (float) setting('ongkir_btm_jkt_factor', 0.5);

        return (($weightGram / 1000) * $rate) * $factor;
    }

    /**
     * Breakdown ongkir + Harga Bersih 1 item/varian (PRD 47.7A).
     * Profit 11% + CEILING kelipatan 5.000 — dibulatkan SEKALI di sini.
     *
     * @return array{
     *     price_rmb: float,
     *     harga_produk_idr: float,
     *     weight_gram: int,
     *     store_name: ?string,
     *     ongkir_lokal_cn_idr: float,
     *     ongkir_cn_btm_idr: float,
     *     ongkir_btm_jkt_idr: float,
     *     ongkir_total_idr: float,
     *     profit_idr: float,
     *     base_price_bersih: float,
     *     discount_amount: float,
     *     final_price_bersih: float
     * }
     */
    public function calculateItemShipping(
        Product $product,
        ?ProductVariant $variant = null
    ): array {
        $weightGram = $variant
            ? $variant->effectiveWeight()
            : $product->effectiveWeight();
        $hargaRmb = $variant
            ? $variant->effectivePriceRmb()
            : (float) $product->price_rmb;
        $rate = rmb_rate();
        $profitPct = ((float) setting('profit_percent', 11)) / 100;
        $rounding = (int) setting('price_rounding', 5000);

        $hargaProdukIdr = $hargaRmb * $rate;
        $lokalCn = $this->calculateLocalCn($product, $variant);
        $cnBtm = $this->calculateCnBtm($weightGram);
        $btmJkt = $this->calculateBtmJkt($weightGram);
        $ongkirTotal = $lokalCn + $cnBtm + $btmJkt;

        $modalItem = $hargaProdukIdr + $ongkirTotal;
        $profitIdr = $modalItem * $profitPct;
        $rawTotal = $modalItem + $profitIdr;

        $basePriceBersih = (float) (ceil($rawTotal / $rounding) * $rounding);

        // Diskon nominal dalam RMB → konversi dulu sebelum dipotong dari harga rupiah.
        // Diskon varian menimpa diskon produk; produk dipakai kalau varian tidak punya diskon aktif.
        $discountRmb = $variant && $variant->hasActiveDiscount()
            ? $variant->activeDiscountAmount()
            : $product->activeDiscountAmount();

        $discountAmount = $discountRmb * $rate;
        $finalPriceBersih = max(0, $basePriceBersih - $discountAmount);

        // PRD §52 v4.20: potongan tier reseller dihitung pada nilai barang IDR
        // setelah diskon RMB. Sumber harga TUNGGAL = metode ini, jadi katalog,
        // kartu produk, cart, checkout, dan snapshot otomatis konsisten untuk
        // reseller yang aktif login (guest/buyer melihat harga normal).
        if ($diskonReseller = app(ResellerService::class)->currentDiskonPersen()) {
            $potonganReseller = round($finalPriceBersih * $diskonReseller / 100);
            $discountAmount += $potonganReseller;
            $finalPriceBersih = max(0, $finalPriceBersih - $potonganReseller);
        }

        return [
            'price_rmb' => round($hargaRmb, 2),
            'harga_produk_idr' => round($hargaProdukIdr, 2),
            'weight_gram' => $weightGram,
            'store_name' => $product->effectiveStore()?->name,
            'ongkir_lokal_cn_idr' => round($lokalCn, 2),
            'ongkir_cn_btm_idr' => round($cnBtm, 2),
            'ongkir_btm_jkt_idr' => round($btmJkt, 2),
            'ongkir_total_idr' => round($ongkirTotal, 2),
            'profit_idr' => round($profitIdr, 2),
            'base_price_bersih' => $basePriceBersih,
            'discount_amount' => $discountAmount,
            'final_price_bersih' => $finalPriceBersih,
        ];
    }

    /**
     * Total berat kiriman (gram) — berat efektif per item × qty.
     *
     * Berat dipakai API tarif kurir (RajaOngkir): pembulatan ke atas per kg
     * dilakukan kurir, jadi di sini cukup jumlah apa adanya. Berat 0 tetap
     * dikembalikan sebagai 0 supaya pemanggil bisa memutuskan fallback
     * (`default_weight_gram`) sendiri, bukan diam-diam menebak.
     *
     * @param  array<int, array{weight_gram?: int|float|null, qty: int}>  $items
     */
    public function totalWeightGram(array $items): int
    {
        return (int) collect($items)->sum(function ($item): int {
            $berat = (int) ($item['weight_gram'] ?? 0);
            $qty = max(0, (int) ($item['qty'] ?? 0));

            return $berat * $qty;
        });
    }

    /**
     * Total order di checkout (PRD 20.6) — TANPA CEILING lagi.
     * Harga item sudah fix (dibulatkan sekali di calculateItemShipping).
     *
     * Semua key SELALU return (0 kalau tidak berlaku) supaya frontend tidak undefined.
     *
     * Ongkir opsional: `$shippingCost` hanya diisi oleh server (hasil tarif
     * kurir yang sudah dibekukan), TIDAK PERNAH dari input form — kalau user
     * bisa mengirim angkanya sendiri, ongkir jadi gratis. Default 0 menjaga
     * seluruh pemanggil lama (katalog, admin, tes) berperilaku persis seperti
     * sebelum fitur ongkir ada.
     *
     * Premi asuransi (`$insuranceCost`) mengikuti aturan yang sama: hanya dari
     * server, ditagih sebagai baris terpisah dari ongkir, dan ikut masuk
     * `total_barang` supaya DP, fee QRIS, dan sisa pelunasan semuanya konsisten.
     *
     * @param  array<int, array{final_price_bersih: float|int, qty: int}>  $items
     * @return array{
     *     subtotal: float,
     *     discount: float,
     *     total_barang: float,
     *     shipping_cost: float,
     *     insurance_cost: float,
     *     fee_qris: float,
     *     tagihan_web: float,
     *     estimasi_co_marketplace: float,
     *     fee_co_marketplace: float
     * }
     */
    /**
     * Metode qris-ish: kode ATAU nama metode bayar mengandung "qris"
     * (case-insensitive) — fee 0,03% wajib berlaku untuk semuanya.
     */
    private function isQrisMethod(string $methodCode): bool
    {
        // Gunakan method code dari database untuk menghindari spoofing string
        $method = PaymentMethod::query()->where('code', $methodCode)->first();
        if (!is_null($method)) {
            return str_contains(mb_strtolower($method->name), 'qris');
        }
        // Fallback: cek pada kode mentah jika record tidak ditemukan
        return str_contains(mb_strtolower($methodCode), 'qris')
            || str_contains(mb_strtolower(
                (string) PaymentMethod::query()->where('code', $methodCode)->value('name')
            ), 'qris');
    }

    public function calculateCheckoutTotal(
        array $items,
        float $discount = 0,
        string $scheme = 'fp',
        string $platform = 'toco',
        string $method = 'bca',
        float $shippingCost = 0,
        float $insuranceCost = 0
    ): array {
        $subtotal = (float) collect($items)->sum(fn ($i) => $i['final_price_bersih'] * $i['qty']);

        // Ongkir masuk SEBELUM diskon skema: DP dihitung dari barang + ongkir,
        // karena kurir tetap harus dibayar penuh walau barang didiskon. Premi
        // asuransi diperlakukan sama — ia biaya pengiriman, bukan barang.
        $shippingCost = max(0, round($shippingCost, 2));
        $insuranceCost = max(0, round($insuranceCost, 2));
        $totalBarang = max(0, $subtotal - $discount) + $shippingCost + $insuranceCost;

        // ═══ QRIS fee: hanya jika method=qris DAN tagihan ≥ threshold ═══
        $qrisThreshold = min(max((float) setting('qris_threshold', 500000), 0), 10000000);
        $qrisRate = min(max((float) setting('fee_qris_percent', 0.03), 0.0001), 1.0) / 100;
        $dpPercent = ((float) setting('dp_minimum_percent', 50)) / 100;

        // Nominal yang benar-benar dibayar di web (FP=100%, DP=50%)
        $nominalTagihanWeb = $scheme === 'dp'
            ? $totalBarang * $dpPercent
            : $totalBarang;

        // Fee QRIS hanya jika metodenya qris-ish (kode ATAU nama mengandung
        // "qris" — mis. "QRIS BNI") DAN nominal ≥ threshold. Aturan pemilik:
        // metode QRIS wajib kena fee 0,03%. Dibulatkan ke rupiah penuh supaya
        // nominal di layar checkout (JS) dan tagihan_web tersimpan tidak bisa
        // berbeda beberapa sen.
        $feeQris = ($this->isQrisMethod($method) && $nominalTagihanWeb >= $qrisThreshold)
            ? round($nominalTagihanWeb * $qrisRate)
            : 0.0;

        // Kurir manual (JNE) bukan marketplace: tidak ada CO marketplace sama
        // sekali. Tanpa cabang ini, ternary di bawah diam-diam memberi angka
        // fee Toco ke order kurir.
        $isManual = $platform === 'manual';

        // ═══ Skema FP (Full Payment) ═══
        if ($scheme !== 'dp') {
            $feeCo = $isManual ? 0.0 : (float) ($platform === 'shopee'
                ? setting('fee_shopee_fp', 2000)
                : setting('fee_toco_fp', 1));

            return [
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total_barang' => $totalBarang,
                'shipping_cost' => $shippingCost,
                'insurance_cost' => $insuranceCost,
                'fee_qris' => $feeQris,
                'tagihan_web' => round($totalBarang + $feeQris, 2),
                'estimasi_co_marketplace' => 0.0,
                'fee_co_marketplace' => $feeCo,
            ];
        }

        // ═══ Skema DP (Down Payment) ═══
        $dp = $totalBarang * $dpPercent;
        $sisa = $totalBarang - $dp;

        $estimasiCo = $isManual
            ? 0.0
            : ($platform === 'shopee'
                ? round($sisa * (1 + ((float) setting('fee_shopee_dp', 25)) / 100), 2)
                : round($sisa + (float) setting('fee_toco_dp', 0), 2));

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total_barang' => $totalBarang,
            'shipping_cost' => $shippingCost,
            'insurance_cost' => $insuranceCost,
            'fee_qris' => $feeQris,
            'tagihan_web' => round($dp + $feeQris, 2),
            'estimasi_co_marketplace' => $estimasiCo,
            'fee_co_marketplace' => 0.0,
        ];
    }

    /**
     * Premi asuransi pengiriman: persen dari nilai barang SETELAH diskon.
     *
     * Dasar pengenaan sengaja nilai barang, bukan total tagihan: premi adalah
     * ganti rugi atas isi paket, jadi tidak boleh ikut membesar karena ongkir
     * atau karena pembeli memilih QRIS. Diskon mengurangi nilai yang
     * dipertanggungkan, sama seperti harga yang benar-benar dibayar.
     *
     * Mengembalikan 0 untuk order marketplace: barang dikirim penjual
     * marketplace dan sudah ditanggung platformnya, jadi menghitung premi di
     * sini berarti menagih jasa yang tidak kita berikan.
     */
    public function insuranceCost(float $subtotal, float $discount, string $platform, ?string $courier = null): float
    {
        if ($platform !== Order::PLATFORM_MANUAL) {
            return 0.0;
        }

        $percent = $courier !== null
            ? \App\Services\Order\RajaOngkirService::insurancePercentFor($courier)
            : (float) setting('insurance_percent', 0.2);

        if ($percent <= 0) {
            return 0.0;
        }

        $nilaiBarang = max(0, $subtotal - $discount);
        $minimum = (float) setting('insurance_min_cost', 0);

        return max($minimum, round($nilaiBarang * ($percent / 100), 2));
    }

    /**
     * Maksimal diskon koin = persen dari subtotal (PRD 9.3 / 20.6), dibulatkan ke bawah.
     */
    public function maxCoinDiscount(float $subtotal): float
    {
        $percent = (float) setting('coin_max_discount_percent', 5);

        return floor($subtotal * ($percent / 100));
    }
}
