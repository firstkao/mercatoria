<?php

namespace App\Console\Commands;

use App\Models\Game;
use App\Models\MerchCategory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\Tag;
use App\Services\Image\ImageWatermarkService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Import massal katalog dari CSV — sumber utama: export WooCommerce (Produk → Export),
 * kompatibel juga dengan template sederhana doc/merch-import-template.csv.
 *
 * Prinsip:
 *  - Idempoten: updateOrCreate per SKU — aman dijalankan ulang.
 *  - Harga: kolom price_rmb (modal yuan) diprioritaskan; kalau kosong, harga IDR
 *    (harga_bersih_idr / kolom harga WC) dihitung BALIK ke RMB memakai rumus
 *    ShippingCalculatorService terbalik (kurs, profit, ongkir berat, pembulatan).
 *  - Foto: URL di kolom images diunduh → di-watermark + webp via ImageWatermarkService
 *    (jalur yang sama dengan upload admin). --skip-images untuk uji cepat.
 *  - Status: DRAFT semua (kecuali --publish) — review dulu, baru tayang.
 *  - game_id wajib: match dari kategori/judul → kalau tak ketemu, game baru dibuat
 *    dari segment kategori pertama.
 *  - Kategori merch & tag: kategori diserahkan ke `merch:auto-categories` (keyword
 *    matcher kategori (kata utuh)) yang dijalankan SETELAH import; tag langsung disink.
 */
class MerchImport extends Command
{
    protected $signature = 'merch:import
        {file : Path CSV (relatif project atau absolut)}
        {--store= : ID toko default untuk produk tanpa kolom store}
        {--limit=0 : Batasi jumlah baris (uji coba)}
        {--skip-images : Jangan unduh gambar (uji cepat / import ulang tanpa foto)}
        {--dry-run : Baca & laporkan saja, tanpa menulis DB}';

    protected $description = 'Import massal produk + varian dari CSV (WooCommerce export / template merch)';

    /** Berat default per keyword kategori (gram) — dipakai kalau CSV tidak punya berat. */
    private const DEFAULT_WEIGHT = [
        'shikishi' => 80, 'standee' => 80, 'stand' => 80, 'pendant' => 40,
        'plush' => 250, 'keychain' => 40, 'badge' => 30, 'apparel' => 250, 'other' => 100,
    ];

    private bool $dryRun = false;

    private bool $skipImages = false;

    private int $imageOk = 0;

    private int $imageFail = 0;

    public function handle(): int
    {
        $path = $this->argument('file');
        $csvPath = is_file($path) ? $path : base_path($path);

        if (! is_file($csvPath)) {
            $this->error("File CSV tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        $this->dryRun = (bool) $this->option('dry-run');
        $this->skipImages = (bool) $this->option('skip-images');
        $limit = (int) $this->option('limit');
        $defaultStoreId = $this->option('store') ? (int) $this->option('store') : null;

        $rows = $this->readCsv($csvPath);
        if ($limit > 0) {
            $rows = array_slice($rows, 0, $limit);
        }

        if ($rows === []) {
            $this->error('CSV kosong / tidak terbaca. Pastikan UTF-8 dan ada baris data.');

            return self::FAILURE;
        }

        $games = Game::all(['id', 'name', 'slug']);
        $stores = Store::pluck('id', 'name');
        $categories = MerchCategory::all(['id', 'name', 'slug', 'keywords', 'priority']);

        $stats = ['produk' => 0, 'varian' => 0, 'dilewati' => 0];
        $parentSkus = [];   // sku induk => id produk (real, pasca-upsert)
        $parentOrder = 0;   // urutan baris induk — buat tie-break induk nama-kembar
        $parentNames = [];  // nama induk => list {id, ord} (id 0 saat dry-run) — untuk tautan varian tanpa kolom Parent/SKU

        foreach ($rows as $row) {
            // WC bisa menulis "variation", "variation, downloadable", dst. — semua
            // yang berawalan variation adalah varian.
            $type = strtolower(trim((string) $this->pick($row, ['type', 'Type'], 'simple')));
            $sku = trim((string) $this->pick($row, ['sku', 'SKU'], ''));

            if (str_starts_with($type, 'variation')) {
                $name = trim((string) $this->pick($row, ['name', 'Name'], ''));
                $parentKey = trim((string) $this->pick($row, ['parent', 'Parent'], ''));

                if ($sku === '' && $name === '') {
                    $stats['dilewati']++;

                    continue;
                }

                // Induk: kolom Parent (export WC kolom penuh), atau — kalau export
                // dibatasi kolomnya sehingga varian tidak bawa SKU/Parent (kasus
                // produk.csv 12 Des) — tautkan dari pola nama WC:
                // nama varian = nama induk + " - " + nilai atribut.
                $parentId = $parentKey !== ''
                    ? ($parentSkus[$parentKey] ?? Product::where('sku', $parentKey)->value('id'))
                    : null;
                if (! $parentId && $name !== '') {
                    $parentId = $this->matchParentByName($name, $parentNames);
                }

                if ($parentId === null) {
                    $stats['dilewati']++;
                    $this->warn('Varian '.($sku !== '' ? $sku : $name).' dilewati — induk tidak dikenal.');

                    continue;
                }

                if ($parentId === 0) {
                    // Dry-run: induk hanya tercatat sebagai nama (id 0) — cukup dihitung.
                    $stats['varian']++;
                    $this->line("  [dry] varian: {$name}");

                    continue;
                }

                if ($this->upsertVariant($row, $parentId, $categories)) {
                    $stats['varian']++;
                } else {
                    $stats['dilewati']++;
                }

                continue;
            }

            $name = trim((string) $this->pick($row, ['name', 'Name'], ''));
            if ($sku === '' && $name === '') {
                $stats['dilewati']++;

                continue;
            }

            $product = $this->upsertProduct($row, $games, $categories, $stores, $defaultStoreId);
            if ($this->dryRun) {
                // Dry-run tidak menulis DB — tapi induk tetap dicatat (id 0) agar
                // penautan varian lewat nama tetap bisa dilaporkan.
                if ($name !== '' || $sku !== '') {
                    $stats['produk']++;
                    if ($name !== '') {
                        $parentNames[$name][] = ['id' => 0, 'ord' => ++$parentOrder];
                    }
                } else {
                    $stats['dilewati']++;
                }

                continue;
            }
            if ($product) {
                $parentSkus[$product->sku] = $product->id;
                $parentNames[mb_substr($product->name, 0, 150)][] = ['id' => $product->id, 'ord' => ++$parentOrder];
                $stats['produk']++;
            } else {
                $stats['dilewati']++;
                $this->warn('Produk '.($name !== '' ? $name : '(tanpa nama)').' dilewati — gagal disimpan.');
            }
        }

        $this->line('');
        $this->info("Selesai — produk: {$stats['produk']}, varian: {$stats['varian']}, dilewati: {$stats['dilewati']}, foto ok: {$this->imageOk}, foto gagal: {$this->imageFail}");

        if (! $this->dryRun && $stats['produk'] > 0) {
            $this->comment('Langkah lanjutan: php8.5 artisan merch:auto-categories  (sisanya masuk Other; kategori baru hanya dengan --discover)');
        }

        return self::SUCCESS;
    }

    // ---------------------------------------------------------------- CSV I/O

    /**
     * Baca CSV UTF-8 → array map. Header dipetakan lewat alias, jadi export WC
     * dan template sederhana masuk lewat pintu yang sama.
     *
     * @return array<int, array<string, string>>
     */
    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return [];
        }

        // BOM UTF-8 dari export Excel/WC dibuang.
        $first = fread($handle, 3);
        if ($first !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);

            return [];
        }

        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $header);

        // Export WooCommerce berbahasa Indonesia memakai header terjemahan
        // ("Tipe", "Nama", "Nilai Atribut 1", dst.) — terjemahkan ke kunci
        // kanonik yang dipakai seluruh kode di bawah. Yang sudah Inggris lolos.
        $aliases = [
            'tipe' => 'type',
            'nama' => 'name',
            'induk' => 'parent',
            'gambar' => 'images',
            'harga reguler' => 'regular price',
            'harga obral' => 'sale price',
            'stok' => 'stock',
            'apakah stok?' => 'in stock?',
            'berat (kg)' => 'weight (kg)',
            'nama atribut 1' => 'attribute 1 name',
            'nilai atribut 1' => 'attribute 1 value(s)',
            'terlihat atribut 1' => 'attribute 1 visible',
            'global atribut 1' => 'attribute 1 global',
            'nama atribut 2' => 'attribute 2 name',
            'nilai atribut 2' => 'attribute 2 value(s)',
            'terlihat atribut 2' => 'attribute 2 visible',
            'global atribut 2' => 'attribute 2 global',
            'nama atribut 3' => 'attribute 3 name',
            'nilai atribut 3' => 'attribute 3 value(s)',
            'terlihat atribut 3' => 'attribute 3 visible',
            'global atribut 3' => 'attribute 3 global',
        ];
        $header = array_map(fn ($k) => $aliases[$k] ?? $k, $header);

        $rows = [];
        while (($data = fgetcsv($handle)) !== false) {
            if (count($data) === 1 && trim((string) $data[0]) === '') {
                continue;
            }

            $row = [];
            foreach ($header as $i => $key) {
                $row[$key] = isset($data[$i]) ? trim((string) $data[$i]) : '';
            }
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }

    /**
     * @param  array<int, string>  $names
     */
    private function pick(array $row, array $names, string $default = ''): mixed
    {
        foreach ($names as $name) {
            $key = strtolower(trim($name));
            if (array_key_exists($key, $row) && $row[$key] !== '') {
                return $row[$key];
            }
        }

        return $default;
    }

    // ------------------------------------------------------------- Harga RMB

    /**
     * RMB modal untuk satu baris: kolom price_rmb menang; kalau kosong, hitung
     * balik dari harga IDR (harga_bersih_idr, atau kolom harga WC — sale price
     * menang kalau ada karena itu harga jual efektif).
     *
     * Harga IDR lama (WC) sudah full bersih: termasuk ongkir lokal CN. Maka
     * back-calc ikut mode ongkir toko (lihat calculateLocalCn):
     *  - toko free-shipping / tanpa ongkir → denom = rate (sama seperti dulu).
     *  - min = 0, ongkir > 0               → ongkir penuh per item: potong
     *    ongkir×rate dari IDR efektif, denom tetap rate.
     *  - min > 0 (proporsional)            → lokal = rmb×ongkir/min×rate,
     *    sehingga: rmb = (idr/(1+p) − ongkir_berat) ÷ (rate × (1 + ongkir/min)).
     */
    private function resolvePriceRmb(array $row, int $weightGram, ?Store $store = null): ?float
    {
        $rmb = $this->pick($row, ['price_rmb', 'harga_rmb']);
        if ($rmb !== '' && is_numeric($rmb)) {
            return round((float) $rmb, 2);
        }

        $idr = $this->pick($row, ['harga_bersih_idr', 'harga_idr']);
        if ($idr === '' || ! is_numeric($idr)) {
            $sale = $this->pick($row, ['sale price', 'sale_price']);
            $regular = $this->pick($row, ['regular price', 'regular_price', 'harga']);
            $idr = $sale !== '' && is_numeric($sale) ? $sale : $regular;
        }

        if ($idr === '' || ! is_numeric($idr) || (float) $idr <= 0) {
            return null;
        }

        $rate = rmb_rate();
        if ($rate <= 0) {
            return null;
        }

        $profitPct = ((float) setting('profit_percent', 11)) / 100;
        $ongkirBerat = (($weightGram / 1000) * (float) setting('ongkir_cn_btm_per_kg', 25000))
            + ((($weightGram / 1000) * (float) setting('ongkir_btm_jkt_per_kg', 60000)) * (float) setting('ongkir_btm_jkt_factor', 0.5));

        $idrEfektif = ((float) $idr / (1 + $profitPct)) - $ongkirBerat;
        $denominator = $rate;

        $ongkirStore = $store ? (float) $store->ongkir_rmb : 0.0;
        if ($ongkirStore > 0) {
            $minBelanja = $store ? (float) $store->min_belanja_rmb : 0.0;
            if ($minBelanja <= 0.0) {
                // Ongkir penuh per item sudah terbayar di harga IDR lama.
                $idrEfektif -= $ongkirStore * $rate;
            } else {
                // Proporsional: ongkir lokal skala dengan rmb → masuk penyebut.
                $denominator = $rate * (1 + $ongkirStore / $minBelanja);
            }
        }

        return round(max(0.01, $idrEfektif / $denominator), 2);
    }

    private function resolveWeight(array $row): int
    {
        $w = $this->pick($row, ['weight_gram', 'berat_gram']);
        if ($w !== '' && is_numeric($w)) {
            return max(1, (int) $w);
        }

        // WC export beratnya kilogram.
        $kg = $this->pick($row, ['weight (kg)', 'weight_kg']);
        if ($kg !== '' && is_numeric($kg) && (float) $kg > 0) {
            return max(1, (int) round(((float) $kg) * 1000));
        }

        $haystack = mb_strtolower($this->pick($row, ['categories', 'name', 'Name'], ''));
        foreach (self::DEFAULT_WEIGHT as $needle => $gram) {
            if ($needle !== 'other' && str_contains($haystack, $needle)) {
                return $gram;
            }
        }

        return self::DEFAULT_WEIGHT['other'];
    }

    // --------------------------------------------------------------- Produk

    /**
     * @param  Collection<int, Game>  $games
     * @param  Collection<int, MerchCategory>  $categories
     * @param  Collection<string, int>  $stores
     */
    private function upsertProduct(
        array $row,
        $games,
        $categories,
        $stores,
        ?int $defaultStoreId
    ): ?Product {
        $name = trim((string) $this->pick($row, ['name', 'Name'], ''));
        if ($name === '') {
            return null;
        }

        $sku = trim((string) $this->pick($row, ['sku', 'SKU'], ''));
        if ($sku === '') {
            $sku = $this->generateSku($name);
        }

        $type = strtolower(trim((string) $this->pick($row, ['type', 'Type'], 'simple'))) === 'variable'
            ? Product::TYPE_VARIABLE
            : Product::TYPE_SINGLE;
        $weight = $this->resolveWeight($row);
        $categoriesText = (string) $this->pick($row, ['categories', 'kategori'], '');
        $storeId = $this->resolveStoreId($row, $stores, $defaultStoreId);
        $priceRmb = $this->resolvePriceRmb($row, $weight, $storeId ? Store::find($storeId) : null);
        $gameId = $this->resolveGameId($games, $categoriesText, $name);

        $attributes = [
            'name' => mb_substr($name, 0, 150),
            'type' => $type,
            'price_rmb' => $priceRmb ?? 0,
            'weight_gram' => $weight,
            'availability' => $this->resolveAvailability($row),
            // Stok habis (In stock? = 0 / availability = kosong) → langsung hidden:
            // barang mati tidak merepotkan katalog, tetapi record + statistik tetap hidup
            // (pola last-stock WC — keputusan pemilik 11 Des).
            'status' => $this->resolveAvailability($row) === Product::AVAIL_KOSONG
                ? Product::STATUS_HIDDEN
                : Product::STATUS_DRAFT,
            'game_id' => $gameId,
            'store_id' => $storeId,
            'merch_category_id' => $this->resolveCategoryId($categories, $categoriesText.' '.$name),
        ];

        if ($this->dryRun) {
            $this->line("  [dry] produk: {$name} ({$sku}) — game ".($gameId ?? '?').', rmb '.($priceRmb ?? 'n/a'));

            return null;
        }

        $product = Product::updateOrCreate(['sku' => $sku], $attributes);

        if (! $product->slug) {
            $product->forceFill(['slug' => $this->uniqueSlug($product)])->save();
        }

        $this->attachImage($row, $product, 'product');
        $this->attachTags($row, $product);

        return $product->refresh();
    }

    private function upsertVariant(array $row, int $productId, $categories): bool
    {
        $sku = trim((string) $this->pick($row, ['sku', 'SKU'], ''));
        $attrValues = $this->variantName($row);
        if ($sku === '' && $attrValues === '') {
            return false;
        }

        if ($sku === '') {
            $parentSku = (string) Product::whereKey($productId)->value('sku');
            $sku = $parentSku.'-'.Str::slug($attrValues ?: 'v');
            if (mb_strlen($sku) > 64) {
                // Kolom sku hanya 64 karakter — SKU induk Mandarin + slug atribut
                // bisa 80+ (SQLSTATE 22001, kasus produk.csv 13 Des). Potong
                // deterministik: 30 karakter pertama SKU induk + sidik jari 12 hex
                // dari induk+atribut — re-import menghasilkan SKU yang sama.
                $sku = mb_substr($parentSku, 0, 30).'-'.substr(md5($parentSku.'|'.$attrValues), 0, 12);
            }
        }

        $weight = $this->resolveWeight($row);
        $parentStore = Product::whereKey($productId)->first()?->effectiveStore();
        $priceRmb = $this->resolvePriceRmb($row, $weight, $parentStore);

        $attributes = [
            'product_id' => $productId,
            'name' => mb_substr($attrValues !== '' ? $attrValues : $sku, 0, 150),
            'price_rmb' => $priceRmb ?? 0,
            'weight_gram' => $weight,
            'availability' => $this->resolveAvailability($row),
        ];

        if ($this->dryRun) {
            $this->line("  [dry] varian: {$attributes['name']} ({$sku}) — rmb ".($priceRmb ?? 'n/a'));

            return true;
        }

        $variant = ProductVariant::updateOrCreate(['sku' => $sku], $attributes);
        $this->attachImage($row, $variant, 'variant');

        return true;
    }

    /**
     * Nama varian dari kolom atribut WC ("Attribute 1 Name"+"Value(s)") atau
     * kolom template variant_name.
     */
    private function variantName(array $row): string
    {
        $explicit = (string) $this->pick($row, ['variant_name', 'nama_varian'], '');
        if ($explicit !== '') {
            return $explicit;
        }

        $parts = [];
        for ($i = 1; $i <= 3; $i++) {
            $attrName = (string) $this->pick($row, ["attribute {$i} name"], '');
            $attrValue = (string) $this->pick($row, ["attribute {$i} value(s)", "attribute {$i} value"], '');
            if ($attrValue !== '') {
                $parts[] = $attrName !== '' && ! str_contains($attrValue, $attrName)
                    ? $attrName.': '.$attrValue
                    : $attrValue;
            }
        }

        return implode(' | ', $parts);
    }

    /**
     * Tautkan varian yang tidak membawa kolom Parent/SKU (export WC dibatasi
     * kolom) ke induknya lewat pola nama WooCommerce: "nama induk" + " - " +
     * atribut. Match terpanjang menang — induk dengan nama terpanjang yang
     * menjadi awalan nama varian dipilih, bukan yang pertama ketemu. Kalau ada
     * induk dengan nama GANDA (nama Inggris sama, SKU berbeda — 10 kasus di
     * produk.csv 13 Des), pilih yang terdekat DI ATAS varian: WooCommerce
     * selalu menaruh varian tepat setelah induknya.
     *
     * @param  array<string, list<array{id: int, ord: int}>>  $parentNames
     */
    private function matchParentByName(string $name, array $parentNames): ?int
    {
        if ($parentNames === []) {
            return null;
        }

        // Prefilter murah: varian & induknya selalu berawalan tag game yang sama
        // ("[AZUR LANE] ...") — bandingkan hanya dengan induk satu tag.
        $tag = '';
        if (str_starts_with($name, '[')) {
            $close = mb_strpos($name, ']');
            if ($close !== false) {
                $tag = mb_substr($name, 0, $close + 1);
            }
        }

        $bestId = null;
        $bestLen = 0;
        $bestOrd = -1;
        foreach ($parentNames as $parentName => $candidates) {
            if ($tag !== '' && ! str_starts_with($parentName, $tag)) {
                continue;
            }

            $len = mb_strlen($parentName);
            if ($len < $bestLen) {
                continue;
            }

            if ($parentName !== $name) {
                if ($len >= mb_strlen($name) || mb_strpos($name, $parentName.' - ') !== 0) {
                    continue;
                }
            }

            // Nama kembar: pilih kandidat terbaru (terdekat di atas varian).
            $chosen = null;
            foreach ($candidates as $candidate) {
                if ($chosen === null || $candidate['ord'] > $chosen['ord']) {
                    $chosen = $candidate;
                }
            }
            if ($chosen === null) {
                continue;
            }

            if ($len > $bestLen || ($len === $bestLen && $chosen['ord'] > $bestOrd)) {
                $bestId = $chosen['id'];
                $bestLen = $len;
                $bestOrd = $chosen['ord'];
            }
        }

        return $bestId;
    }

    private function resolveAvailability(array $row): string
    {
        $raw = mb_strtolower((string) $this->pick($row, ['availability', 'ketersediaan'], ''));
        if (in_array($raw, ['po', 'pre-order', 'pre order', 'preorder'], true)) {
            return 'po';
        }
        if (in_array($raw, ['kosong', 'habis', 'outofstock', 'out of stock', 'outofstock'], true)) {
            return Product::AVAIL_KOSONG;
        }

        $inStock = (string) $this->pick($row, ['in stock?', 'in_stock', 'stock', 'stok'], '1');
        if (in_array(mb_strtolower($inStock), ['0', 'false', 'no', 'habis'], true)) {
            return Product::AVAIL_KOSONG;
        }
        // Kolom Stock WC = jumlah stok (bisa numerik): 0 = habis.
        if (is_numeric($inStock) && (float) $inStock <= 0) {
            return Product::AVAIL_KOSONG;
        }

        return Product::AVAIL_TERSEDIA;
    }

    /**
     * @param  Collection<int, Game>  $games
     */
    private function resolveGameId($games, string $categoriesText, string $name): int
    {
        $match = $this->matchGame($games, $categoriesText) ?? $this->matchGame($games, $name);
        if ($match) {
            return $match->id;
        }

        // Fallback: game baru dari segment kategori pertama (WC "Game > Kategori").
        $segment = trim(explode('>', $categoriesText)[0] ?? '');
        $segment = $segment !== '' ? $segment : 'Lainnya';
        if ($this->dryRun) {
            return 0;
        }

        return Game::updateOrCreate(
            ['slug' => Str::slug($segment)],
            ['name' => $segment, 'slug' => Str::slug($segment), 'is_active' => true]
        )->id;
    }

    /**
     * @param  Collection<int, Game>  $games
     */
    private function matchGame($games, string $haystack): ?Game
    {
        $needle = $this->normalize($haystack);
        if ($needle === '') {
            return null;
        }

        $best = null;
        $bestLen = 0;
        foreach ($games as $game) {
            $candidate = $this->normalize($game->name);
            if (mb_strlen($candidate) > 2 && str_contains($needle, $candidate) && mb_strlen($candidate) > $bestLen) {
                $best = $game;
                $bestLen = mb_strlen($candidate);
            }
        }

        return $best;
    }

    private function normalize(string $text): string
    {
        return (string) preg_replace('/[^a-z0-9]+/i', '', mb_strtolower($text));
    }

    /**
     * @param  Collection<int, MerchCategory>  $categories
     */
    private function resolveCategoryId($categories, string $haystack): ?int
    {
        // Kata kunci WAJIB cocok sebagai KATA UTUH (\p{L}\p{N} sebagai batas) —
        // substring membuat 'ring' nyangkut di "Spring Breeze", 'cap' di
        // "Keycaps", 'pen' di "Penguin" (kasus nyata 13 Des: Pendant 185 → 69).
        $best = null;
        $bestPriority = PHP_INT_MAX;
        foreach ($categories as $category) {
            foreach ((array) $category->keywords as $keyword) {
                $keyword = trim((string) $keyword);
                if ($keyword === '') {
                    continue;
                }
                $pattern = '/(?<![\\p{L}\\p{N}])'.preg_quote(mb_strtolower($keyword), '/').'(?![\\p{L}\\p{N}])/iu';
                if (preg_match($pattern, mb_strtolower($haystack)) === 1 && $category->priority < $bestPriority) {
                    $best = $category;
                    $bestPriority = $category->priority;

                    break;
                }
            }
        }

        return $best?->id;
    }

    /**
     * @param  Collection<string, int>  $stores
     */
    private function resolveStoreId(array $row, $stores, ?int $defaultStoreId): ?int
    {
        $storeName = trim((string) $this->pick($row, ['store', 'toko', 'store name'], ''));
        if ($storeName !== '' && isset($stores[$storeName])) {
            return $stores[$storeName];
        }

        return $defaultStoreId;
    }

    private function generateSku(string $name): string
    {
        return 'MER-'.strtoupper(Str::slug($name, '') !== '' ? substr(Str::slug($name, ''), 0, 10) : Str::random(8)).'-'.substr(strtoupper(md5($name)), 0, 4);
    }

    private function uniqueSlug(Product $product): string
    {
        $base = Str::slug($product->name) ?: Str::slug($product->sku);
        $slug = $base;
        $i = 1;
        while (Product::where('slug', $slug)->whereKeyNot($product->id)->exists()) {
            $slug = $base.'-'.(++$i);
        }

        return $slug;
    }

    private function attachTags(array $row, Product $product): void
    {
        $tagsText = (string) $this->pick($row, ['tags', 'tag'], '');
        if ($tagsText === '') {
            return;
        }

        $ids = [];
        foreach (array_filter(array_map('trim', explode(',', $tagsText))) as $tagName) {
            $ids[] = Tag::updateOrCreate(
                ['slug' => Str::slug($tagName)],
                ['name' => $tagName, 'slug' => Str::slug($tagName)]
            )->id;
        }

        if ($ids !== []) {
            $product->tags()->syncWithoutDetaching($ids);
        }
    }

    // ------------------------------------------------------------------ Foto

    /**
     * Unduh gambar pertama (utama) dari kolom images → watermark + webp via
     * ImageWatermarkService (jalur sama dengan upload admin). Varian pakai
     * gambar spesifiknya kalau ada.
     */
    private function attachImage(array $row, Product|ProductVariant $model, string $prefix): void
    {
        if ($this->skipImages) {
            return;
        }

        $imagesText = (string) $this->pick($row, ['images', 'image', 'foto', 'gambar'], '');
        if ($imagesText === '') {
            return;
        }

        foreach (preg_split('/[,]\s*/', $imagesText) ?: [] as $url) {
            $url = trim($url);
            if ($url === '' || ! Str::startsWith($url, ['http://', 'https://', '/'])) {
                continue;
            }

            if (! Str::startsWith($url, ['http://', 'https://'])) {
                continue;
            }

            if ($this->downloadAndStore($url, $prefix, $model)) {
                return;
            }
        }
    }

    private function downloadAndStore(string $url, string $prefix, Product|ProductVariant $model): bool
    {
        $skuSlug = Str::slug($model->sku ?? (string) $model->getKey()) ?: Str::random(8);
        $target = 'products/import-'.$prefix.'-'.$skuSlug.'.jpg';

        try {
            $response = Http::timeout(30)->retry(2, 500)->get($url);
            if (! $response->successful() || mb_strlen($response->body()) < 1024) {
                $this->imageFail++;

                return false;
            }

            $tmp = tempnam(sys_get_temp_dir(), 'merch');
            file_put_contents($tmp, $response->body());

            $stored = app(ImageWatermarkService::class)->watermark($tmp, $target);
            @unlink($tmp);

            $model->forceFill(['image_path' => $stored])->save();
            $this->imageOk++;

            return true;
        } catch (\Throwable $e) {
            $this->imageFail++;
            $this->warn("  foto gagal ({$url}): ".$e->getMessage());

            return false;
        }
    }
}
