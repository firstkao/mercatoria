<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductVariant;
use App\Models\Tag;
use App\Services\Image\ImageWatermarkService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export & import katalog produk — pasangan tombol dari `merch:import` (CLI)
 * yang selama ini cuma jalur terminal.
 *
 * Header CSV sengaja SAMA dengan template sederhana yang dikenali MerchImport
 * (alias 'tipe','nama','sku',…), jadi berputar tanpa konversi:
 *
 *   export -> edit di Excel -> import ulang
 *
 * Harga memakai price_rmb (modal yuan) supaya tidak kehilangan presisi lewat
 * balik-hitungan kurs seperti export berbasis IDR. Satu baris = satu SKU:
 * produk variable diikuti baris variannya (tipe 'variation', kolom induk =
 * SKU induk) — pola export WooCommerce, penautan induk langsung jalan.
 */
class ProductCatalogController extends Controller
{
    /** Header CSV — harus klop dengan alias MerchImport::readCsv(). */
    private const HEADER = [
        'tipe', 'nama', 'sku', 'induk', 'price_rmb', 'berat_gram', 'ketersediaan',
        'status', 'kategori_merch', 'toko', 'tags', 'gambar', 'deskripsi_gambar',
        'atribut1_nama', 'atribut1_nilai', 'atribut2_nama', 'atribut2_nilai', 'atribut3_nama', 'atribut3_nilai',
    ];

    /**
     * Pasangan kolom atribut PRODUK (baris induk), ala WooCommerce
     * "Attribute N name" / "Attribute N value(s)".
     *
     * Dipisah dari atribut1..3 karena 3 kolom tidak cukup: produk nyata punya
     * 4+ atribut (Karakter, Ukuran, Warna, Bahan) dan dulu kelebihannya
     * dibuang diam-diam saat ekspor. Diimpor DI BELAKANG kolom apa pun
     * (`atribut{n}_nama_produk` boleh tak terbatas) sehingga berkas lama
     * tetap terbaca.
     */
    private const PRODUK_ATTR_NAMA = 'atribut%d_nama_produk';

    private const PRODUK_ATTR_NILAI = 'atribut%d_nilai_produk';

    /** Ekspor katalog sesuai filter yang sedang aktif di halaman produk. */
    public function export(Request $request): StreamedResponse
    {
        $ids = $this->filteredQuery($request)->pluck('id');

        // Header harus memuat pasangan atribut produk sebanyak yang BENAR-BENAR
        // dibutuhkan (bukan dipotong 3) — kalau kurang, importer membuang
        // atribut yang tidak punya kolom dan produk balik tanpa matriks.
        $this->atributKedalaman = ProductAttribute::query()
            ->join('product_attribute_values', 'product_attribute_values.product_attribute_id', '=', 'product_attributes.id')
            ->whereIn('product_attributes.product_id', $ids)
            ->selectRaw('product_attributes.product_id, COUNT(DISTINCT product_attributes.id) as jumlah')
            ->groupBy('product_attributes.product_id')
            ->pluck('jumlah')
            ->max() ?? 0;

        $header = $this->headerRow();

        return response()->streamDownload(function () use ($ids, $header): void {
            $out = fopen('php://output', 'w');

            // BOM UTF-8: tanpa ini Excel Windows merusak huruf beraksen/diacritic.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header);

            Product::query()
                ->with(['tags', 'game', 'store', 'variants', 'attributes.values'])
                ->whereIn('id', $ids)
                ->chunk(200, function ($products) use ($out): void {
                    foreach ($products as $product) {
                        fputcsv($out, $this->productRow($product));

                        foreach ($product->variants->sortBy('id') as $variant) {
                            fputcsv($out, $this->variantRow($product, $variant));
                        }
                    }
                });

            fclose($out);
        }, 'produk-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Impor CSV (multipart). Setiap baris selalu jadi entri BARU — impornya
     * ala injeksi: katalog 5 produk diimpor 10 jadi 15. SKU yang bentrok
     * dibuatkan SKU unik (suffix -2, -3, …), varian ditautkan lewat kolom
     * `induk`. Berkas tidak disimpan.
     *
     * Impor tidak pernah mengubah/menghapus produk yang sudah ada, apa pun isi
     * CSV (keputusan desain: katalog buatan pemilik yang sudah diedit lewat
     * web aman dari file CSV).
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:8192'],
        ]);

        $rows = $this->readCsv($request->file('file')->getRealPath());
        if ($rows === []) {
            return back()->with('error', 'CSV kosong atau header tidak dikenali.');
        }

        $stats = ['produk' => 0, 'varian' => 0, 'dilewati' => 0];
        $parentIds = [];
        $gagal = [];

        DB::transaction(function () use ($rows, &$stats, &$parentIds, &$gagal): void {
            // Dua tahap agar penautan induk kaku & tidak tergantung urutan
            // baris: (1) semua baris produk dibuat dulu, (2) baru semua baris
            // varian ditautkan ke induknya — varian produk A selalu punya induk
            // A yang sama, bukan tercecer ke produk lain karena urutan CSV.

            // Tahap 1 — baris produk. SKU yang muncul dua kali di berkas tetap
            // jadi dua produk (impor selalu nambah), tapi pemilik "SKU itu" di
            // tahap 2 adalah yang PERTAMA — biar konsisten satu induk.
            foreach ($rows as $baris => $row) {
                if (str_starts_with(mb_strtolower(trim((string) ($row['tipe'] ?? 'single'))), 'variation')) {
                    continue;
                }

                $sku = trim((string) ($row['sku'] ?? ''));
                $name = trim((string) ($row['nama'] ?? ''));

                if ($sku === '' && $name === '') {
                    $stats['dilewati']++;

                    continue;
                }

                $product = $this->tambahProdukBaru($row, $sku, $name);
                if ($product === null) {
                    $stats['dilewati']++;
                    $gagal[] = 'baris '.($baris + 2).': produk tidak bisa dibuat ('.$sku.')';

                    continue;
                }

                // Kunci = SKU dari CSV (bukan hasil pembuatan unik) — kolom
                // `induk` di baris varian merujuk SKU CSV.
                $parentIds[$sku] ??= $product->id;
                $stats['produk']++;
            }

            // Tahap 2 — baris varian, ikut induk dari SKU CSV.
            foreach ($rows as $baris => $row) {
                if (! str_starts_with(mb_strtolower(trim((string) ($row['tipe'] ?? 'single'))), 'variation')) {
                    continue;
                }

                $sku = trim((string) ($row['sku'] ?? ''));
                $name = trim((string) ($row['nama'] ?? ''));

                // Induk dicari dari produk yang baru diimpor di berkas ini
                // lebih dulu; kalau tidak ada, produk lama dengan SKU itu
                // dipakai — varian barunya tetap ditambah ke situ.
                $parentKey = trim((string) ($row['induk'] ?? ''));
                $parentId = $parentKey !== ''
                    ? ($parentIds[$parentKey] ?? Product::query()->where('sku', $parentKey)->value('id'))
                    : null;

                if (! $parentId || ($sku === '' && $name === '')) {
                    $stats['dilewati']++;
                    $gagal[] = 'baris '.($baris + 2).': varian tanpa induk dikenal';

                    continue;
                }

                $this->tambahVarianBaru((int) $parentId, $row, $sku, $name, $stats);
            }
        });

        $pesan = "Impor selesai — produk ditambah: {$stats['produk']}, varian ditambah: {$stats['varian']}, dilewati: {$stats['dilewati']}.";

        if ($gagal !== []) {
            return redirect()->route('office.products.index')
                ->with('status', $pesan)
                ->with('error', implode(' · ', array_slice($gagal, 0, 10)).(count($gagal) > 10 ? ' · …' : ''));
        }

        return redirect()->route('office.products.index')->with('status', $pesan);
    }

    /**
     * Panduan format CSV impor (halaman admin). Isinya diambil dari data hidup:
     * kolom wajib, aturan kolom `induk`, dan cara atribut dibentuk — tiga hal
     * yang paling sering bikin impor "berhasil" tapi produknya kosong.
     */
    public function importGuide(): View
    {
        $contoh = Product::query()
            ->with(['attributes.values', 'variants.attributeValues.attribute'])
            ->where('type', Product::TYPE_VARIABLE)
            ->whereHas('attributes.values')
            ->latest('id')
            ->first();

        return view('admin.products.import-guide', [
            'contoh' => $contoh,
            'adaVarianTanpaAtribut' => Product::query()
                ->where('type', Product::TYPE_VARIABLE)
                ->whereHas('variants')
                ->whereDoesntHave('attributes')
                ->exists(),
        ]);
    }

    /**
     * Unduh berkas contoh siap isi. Diisi contoh NYATA dari katalog (produk
     * variable pertama yang punya atribut) supaya pemilik melihat bentuk baris
     * induk + baris varian yang benar, bukan placeholder abstrak.
     */
    public function importTemplate(): StreamedResponse
    {
        $produk = Product::query()
            ->with(['attributes.values', 'variants.attributeValues.attribute', 'game', 'store', 'tags'])
            ->where('type', Product::TYPE_VARIABLE)
            ->whereHas('attributes.values')
            ->latest('id')
            ->first();

        $baris = [];
        $kedalaman = max(3, $produk ? $produk->attributes->count() : 3);

        $header = array_slice(self::HEADER, 0, 13);
        for ($i = 1; $i <= $kedalaman; $i++) {
            $header[] = sprintf(self::PRODUK_ATTR_NAMA, $i);
            $header[] = sprintf(self::PRODUK_ATTR_NILAI, $i);
        }

        if ($produk !== null) {
            $this->atributKedalaman = $kedalaman;
            $baris[] = $this->productRow($produk);
            foreach ($produk->variants->sortBy('id') as $variant) {
                $baris[] = $this->variantRow($variant);
            }
        }

        // Baris tambahan bertanda CONTOH: bentuk yang paling sering ditanyakan
        // (produk variable baru + 2 variannya) — gampang dihapus pengguna.
        // Bentuk sel HARUS sama dengan productRow/variantRow:
        //   13 kolom inti + 6 sel atribut (atribut1..3 = pasangan milik baris
        //   varian; di baris produk selalu kosong) + pasangan atribut produk.
        $enamKosong = ['', '', '', '', '', ''];

        $baris[] = array_merge(
            ['variable', 'CONTOH — Produk Variable', 'CONTOH-VAR-1', '', '100', '300', 'tersedia', 'draft', '', '', '', '', ''],
            $enamKosong,
            ['Karakter', 'Karakter A|Karakter B'],
        );
        $baris[] = array_merge(
            ['variation', 'Karakter A', 'CONTOH-VAR-1-A', 'CONTOH-VAR-1', '110', '300', 'tersedia', '', '', '', '', '', ''],
            ['Karakter', 'Karakter A', '', '', '', ''],
        );
        $baris[] = array_merge(
            ['variation', 'Karakter B', 'CONTOH-VAR-1-B', 'CONTOH-VAR-1', '120', '320', 'kosong', '', '', '', '', '', ''],
            ['Karakter', 'Karakter B', '', '', '', ''],
        );
        $baris[] = array_merge(
            ['simple', 'CONTOH — Produk Simple', 'CONTOH-SIMPLE-1', '', '50', '150', 'tersedia', 'draft', '', '', '', '', ''],
            $enamKosong,
            [''],
        );

        return response()->streamDownload(function () use ($header, $baris): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM: Excel Windows aman untuk huruf China/aksen
            fputcsv($out, $header);
            foreach ($baris as $row) {
                fputcsv($out, array_slice(array_pad($row, count($header), ''), 0, count($header)));
            }
            fclose($out);
        }, 'template-impor-produk.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ────────────────────────────── Query & baris

    /** Filter yang sama dengan ProductController::index() — export = yang tampil. */
    private function filteredQuery(Request $request): Builder
    {
        $query = Product::query();

        if ($request->filled('game_id')) {
            $query->where('game_id', $request->input('game_id'));
        }
        if ($request->filled('developer_id')) {
            $query->where('developer_id', $request->input('developer_id'));
        }
        if (in_array($request->input('status'), [Product::STATUS_PUBLISHED, Product::STATUS_DRAFT, Product::STATUS_HIDDEN], true)) {
            $query->where('status', $request->input('status'));
        }
        if (in_array($request->input('type'), [Product::TYPE_SINGLE, Product::TYPE_VARIABLE], true)) {
            $query->where('type', $request->input('type'));
        }
        if ($request->filled('tag') && is_numeric($request->input('tag'))) {
            $query->whereHas('tags', fn ($t) => $t->where('tags.id', (int) $request->input('tag')));
        }
        if ($request->input('availability') === Product::AVAIL_TERSEDIA) {
            $query->where(fn ($w) => $w
                ->where(fn ($s) => $s->where('type', Product::TYPE_SINGLE)->where('availability', Product::AVAIL_TERSEDIA))
                ->orWhere(fn ($v) => $v->where('type', Product::TYPE_VARIABLE)
                    ->whereHas('variants', fn ($q) => $q->where('availability', Product::AVAIL_TERSEDIA))));
        } elseif ($request->input('availability') === Product::AVAIL_KOSONG) {
            $query->where(fn ($w) => $w
                ->where(fn ($s) => $s->where('type', Product::TYPE_SINGLE)->where('availability', Product::AVAIL_KOSONG))
                ->orWhere(fn ($v) => $v->where('type', Product::TYPE_VARIABLE)
                    ->whereDoesntHave('variants', fn ($q) => $q->where('availability', Product::AVAIL_TERSEDIA))));
        }
        if ($request->filled('q')) {
            $q = (string) $request->input('q');
            $query->where(fn ($s) => $s->where('name', 'like', "%{$q}%")->orWhere('sku', 'like', "%{$q}%"));
        }

        match ($request->input('sort')) {
            'terlama' => $query->orderBy('id'),
            'nama_asc' => $query->orderBy('name'),
            'nama_desc' => $query->orderByDesc('name'),
            'harga_asc' => $query->orderBy('price_rmb'),
            'harga_desc' => $query->orderByDesc('price_rmb'),
            default => $query->orderByDesc('id'),
        };

        return $query;
    }

    /**
     * Baris produk (induk). Atribut produk ditulis sebagai pasangan
     * `<n>_nama_produk` / `<n>_nilai_produk` — TIDAK dibatasi 3, karena
     * atribut yang terpotong saat ekspor = atribut yang hilang saat impor.
     * Nama kolom ini tidak bentrok dengan atribut1..3 (milik baris varian),
     * jadi importer versi lama pun tetap aman.
     *
     * @return array<int, string>
     */
    private function productRow(Product $product): array
    {
        $atribut = [];
        foreach ($product->attributes->sortBy('position') as $attr) {
            if ($attr->values->isEmpty()) {
                continue;
            }
            $atribut[] = (string) $attr->name;
            $atribut[] = $attr->values->sortBy('position')->pluck('value')->implode('|');
        }

        return [
            $product->type === Product::TYPE_VARIABLE ? 'variable' : 'simple',
            (string) $product->name,
            (string) $product->sku,
            '',
            $product->price_rmb === null ? '' : (string) $product->price_rmb,
            $product->weight_gram === null ? '' : (string) $product->weight_gram,
            (string) $product->availability,
            (string) $product->status,
            // Kolom ini menyimpan NAMA game saat impor (lihat resolveGameId), supaya
            // produk baru punya induk game yang benar — bukan kategori merch.
            (string) ($product->game?->name ?? ''),
            (string) ($product->store?->name ?? ''),
            $product->tags->pluck('slug')->implode(', '),
            (string) ($product->image_path ?? ''),
            (string) ($product->description_image_path ?? ''),
            // Kolom atribut1..3 milik baris varian — di baris produk selalu kosong.
            '', '', '', '', '', '',
            ...$atribut,
        ];
    }

    /** @return array<int, string> */
    private function variantRow(Product $parent, ProductVariant $variant): array
    {
        return [
            'variation',
            (string) $variant->name,
            (string) ($variant->sku ?? ''),
            (string) $parent->sku,
            $variant->price_rmb === null ? '' : (string) $variant->price_rmb,
            $variant->weight_gram === null ? '' : (string) $variant->weight_gram,
            (string) $variant->availability,
            // Varian tak punya status sendiri — kosong, jangan menebak status induk.
            '',
            '',
            '',
            '',
            (string) ($variant->image_path ?? ''),
            '',
            ...$this->atributVarianColumns($variant),
        ];
    }

    /**
     * Kolom atribut utk baris varian: tiap pasangan (nama atribut, nilai
     * milik varian ini) — ala WooCommerce (Attribute N Name/Value(s)).
     *
     * Varian tanpa tautan pivot tidak ditinggal kosong: nilai diturunkan dari
     * nama varian ("Karakter: Phainon • Ukuran: M"). Tanpa ini, baris varian
     * hasil ekspor impor balik sebagai varian yatim.
     *
     * @return array<int, string>
     */
    private function atributVarianColumns(ProductVariant $variant): array
    {
        $out = ['', '', '', '', '', ''];

        $pasangan = [];

        foreach ($variant->attributeValues->sortBy(fn ($v) => $v->attribute?->position ?? PHP_INT_MAX) as $value) {
            $pasangan[] = [(string) $value->attribute?->name, (string) $value->value];
        }

        if ($pasangan === []) {
            foreach (preg_split('/\s*[•|]\s*/u', (string) $variant->name) ?: [] as $potong) {
                if (preg_match('/^(.+?):\s*(.+)$/u', trim($potong), $m) && trim($m[1]) !== '' && trim($m[2]) !== '') {
                    $pasangan[] = [trim($m[1]), trim($m[2])];
                }
            }
        }

        foreach (array_slice($pasangan, 0, 3) as $i => [$nama, $nilai]) {
            $out[$i * 2] = $nama;
            $out[($i * 2) + 1] = $nilai;
        }

        return $out;
    }

    /** Header baris produk: 13 kolom inti + pasangan atribut produk sebanyak atribut terbanyak. */
    private function headerRow(): array
    {
        $max = max(1, $this->atributKedalaman);

        $header = array_slice(self::HEADER, 0, 13);
        for ($i = 1; $i <= $max; $i++) {
            $header[] = sprintf(self::PRODUK_ATTR_NAMA, $i);
            $header[] = sprintf(self::PRODUK_ATTR_NILAI, $i);
        }

        return $header;
    }

    /** Jumlah maksimum atribut produk di rentang yang diekspor (minimal 3). */
    private int $atributKedalaman = 3;

    // ────────────────────────────── Impor

    /**
     * @param  array<string, string>  $row
     */
    private function tambahProdukBaru(array $row, string $sku, string $name): ?Product
    {
        $attributes = [
            'name' => mb_substr($name !== '' ? $name : $sku, 0, 150),
            'availability' => $this->availability($row),
            'type' => mb_strtolower(trim((string) ($row['tipe'] ?? 'single'))) === 'variable'
                ? Product::TYPE_VARIABLE
                : Product::TYPE_SINGLE,
        ];

        $this->fillNumbers($attributes, $row);

        $status = trim((string) ($row['status'] ?? ''));
        if (in_array($status, [Product::STATUS_PUBLISHED, Product::STATUS_DRAFT, Product::STATUS_HIDDEN], true)) {
            $attributes['status'] = $status;
            $attributes['is_active'] = $status !== Product::STATUS_HIDDEN;
        }

        $product = new Product;
        $product->fill($attributes);
        // Kolom sku wajib terisi (NOT NULL + unique): pakai SKU CSV, kalau kosong
        // buatkan otomatis; SKU yang sudah terpakai dibuatkan unik (suffix -2,
        // -3, …) supaya setiap baris tetap jadi produk baru.
        $product->sku = $sku !== '' ? $this->skuUnikProduk($sku) : $this->skuImporOtomatis();

        // Produk baru wajib punya game. Kolom kategori_merch berisi NAMA game
        // saat ekspor; kalau kosong/tak dikenal, pakai game pertama supaya
        // impor tetap menghasilkan produk yang bisa dikelola.
        $product->game_id = $this->resolveGameId(trim((string) ($row['kategori_merch'] ?? '')))
            ?? Game::query()->orderBy('id')->value('id');
        if ($product->game_id === null) {
            return null; // belum ada game sama sekali — produk mustahil dibuat
        }
        $product->slug = $this->uniqueSlug((string) $attributes['name']);
        $product->status = $attributes['status'] ?? Product::STATUS_DRAFT;
        $product->is_active = $attributes['is_active'] ?? true;

        $product->save();

        $this->syncTags($product, (string) ($row['tags'] ?? ''));
        $this->syncImage($product, (string) ($row['gambar'] ?? ''), 'image_path');
        $this->syncImage($product, (string) ($row['deskripsi_gambar'] ?? ''), 'description_image_path');

        // Baris produk variable bawa daftar nilai atributnya (Nama: A|B) —
        // Generate Varian nanti menurunkan varian dari sini.
        if ($product->type === Product::TYPE_VARIABLE) {
            $this->sinkronAtributProduk($product, $row);
        }
        return $product->refresh();
    }

    /**
     * Cuci pasangan atribut dari CSV. Penjaga data bersih: sel gabungan
     * "Karakter=Phainon" (di kolom nama maupun nilai) dipisah jadi nama
     * "Karakter" + nilai "Phainon" — nilai atribut di DB tidak pernah
     * memuat "Nama=" di dalamnya.
     *
     * Sumber pasangan:
     *  - `$prefix` = 'atribut'  → kolom atribut1..3 (milik baris VARIAN);
     *  - `$prefix` = 'atribut%d_nama_produk' → pasangan milik baris PRODUK,
     *    jumlahnya mengikuti header (boleh tanpa batas). Kalau header produk
     *    tidak membawa apa pun, atribut1..3 dibaca sebagai cadangan supaya
     *    berkas produksi lama / format lama tetap terbaca.
     *
     * @return array<int, array{name: string, values: list<string>}>
     */
    private function pasanganAtribut(array $row, ?string $prefix = null): array
    {
        $pasangan = [];

        if ($prefix === null) {
            for ($i = 1; $i <= 3; $i++) {
                $pasangan[] = [$row['atribut'.$i.'_nama'] ?? '', $row['atribut'.$i.'_nilai'] ?? ''];
            }
        } else {
            for ($i = 1; $i <= 100; $i++) {
                if (! isset($row['atribut'.$i.'_nama_produk']) && ! isset($row['atribut'.$i.'_nilai_produk'])) {
                    break;
                }
                $pasangan[] = [$row['atribut'.$i.'_nama_produk'] ?? '', $row['atribut'.$i.'_nilai_produk'] ?? ''];
            }

            if ($this->adaIsi($pasangan) === false) {
                return $this->pasanganAtribut($row, null);
            }
        }

        $hasil = [];

        foreach ($pasangan as [$nama, $nilai]) {
            $nama = trim((string) $nama);
            $nilai = trim((string) $nilai);

            if ($nama === '' && $nilai === '') {
                continue;
            }

            // Sel gabungan "Nama=nilai" — di kolom nilai (tanpa nama) atau di
            // kolom nama (nilai kosong).
            if ($nama !== '' && str_starts_with($nilai, $nama.'=')) {
                $nilai = trim(substr($nilai, strlen($nama) + 1));
            } elseif ($nama !== '' && $nilai === '' && str_contains($nama, '=')) {
                [$nama, $nilai] = array_pad(explode('=', $nama, 2), 2, '');
                $nama = trim($nama);
                $nilai = trim($nilai);
            } elseif ($nama === '' && str_contains($nilai, '=')) {
                [$nama, $nilai] = array_pad(explode('=', $nilai, 2), 2, '');
                $nama = trim($nama);
                $nilai = trim($nilai);
            }

            if ($nama === '' || $nilai === '') {
                continue;
            }

            $values = array_values(array_filter(
                array_map('trim', explode('|', $nilai)),
                fn ($v) => $v !== '',
            ));
            if ($values === []) {
                continue;
            }

            $hasil[] = ['name' => $nama, 'values' => $values];
        }

        return $hasil;
    }

    /**
     * @param  list<array{0: mixed, 1: mixed}>  $pasangan
     */
    private function adaIsi(array $pasangan): bool
    {
        foreach ($pasangan as [$nama, $nilai]) {
            if (trim((string) $nama) !== '' || trim((string) $nilai) !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * Buat/perbarui atribut produk dari CSV: atribut dicocokkan per NAMA
     * (huruf besar/kecil & spasi diabaikan), nilainya dicocokkan per teks.
     *
     * `$row` boleh berisi 'pasangan' (hasil olahan, mis. bangun dari nama
     * varian) sebagai pengganti kolom CSV.
     */
    private function sinkronAtributProduk(Product $product, array $row): void
    {
        $pasangan = isset($row['pasangan'])
            ? array_values((array) $row['pasangan'])
            : $this->pasanganAtribut($row, 'atribut%d_nama_produk');

        foreach ($pasangan as ['name' => $nama, 'values' => $values]) {
            $attr = $product->attributes()
                ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($nama))])
                ->first();
            if ($attr === null) {
                $attr = $product->attributes()->create([
                    'name' => $nama,
                    'position' => $product->attributes()->count(),
                ]);
            }

            foreach ($values as $value) {
                if ($attr->values()->where('value', $value)->exists()) {
                    continue;
                }
                $attr->values()->create([
                    'value' => $value,
                    'modifier' => 0,
                    'position' => $attr->values()->count(),
                ]);
            }
        }
    }

    /**
     * Tautkan varian ke nilai atribut dari CSV (ala WooCommerce: baris variation
     * membawa pasangan atributnya sendiri). Nilai baru pada induk ikut dibuat.
     *
     * @param  array<string, string>  $row
     * @return bool  false = baris tidak membawa atribut (pemanggil bangun dari nama)
     */
    private function tautkanAtributVarian(Product $parent, ProductVariant $variant, array $row): bool
    {
        $pasangan = $this->pasanganAtribut($row);

        if ($pasangan === []) {
            return false;
        }

        foreach ($pasangan as ['name' => $nama, 'values' => $values]) {
            $attr = $parent->attributes()
                ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($nama))])
                ->first();
            if ($attr === null) {
                $attr = $parent->attributes()->create([
                    'name' => $nama,
                    'position' => $parent->attributes()->count(),
                ]);
            }

            $ids = [];
            foreach ($values as $value) {
                $val = $attr->values()->where('value', $value)->first()
                    ?? $attr->values()->create([
                        'value' => $value,
                        'modifier' => 0,
                        'position' => $attr->values()->count(),
                    ]);
                $ids[] = $val->id;
            }

            $variant->attributeValues()->syncWithoutDetaching($ids);
        }

        return true;
    }

    /** SKU acak untuk baris CSV tanpa kolom sku — dijamin belum terpakai. */
    private function skuImporOtomatis(): string
    {
        do {
            $sku = 'CSV-'.strtoupper(bin2hex(random_bytes(4)));
        } while (Product::query()->where('sku', $sku)->exists());

        return $sku;
    }

    /** SKU yang bentrok dibuatkan unik: REOG-2 → REOG-2-2, -3, dst. */
    private function skuUnikProduk(string $sku): string
    {
        $hasil = $sku;
        for ($n = 2; Product::query()->where('sku', $hasil)->exists(); $n++) {
            $hasil = $sku.'-'.$n;
        }

        return $hasil;
    }

    /**
     * Tambah varian baru dari baris CSV. Ala WooCommerce: SKU varian boleh
     * sama antar produk — ikut CSV apa adanya; yang unik cukup SKU induk.
     *
     * @param  array<string, string>  $row
     * @param  array<string, int>  $stats
     */
    private function tambahVarianBaru(int $productId, array $row, string $sku, string $name, array &$stats): void
    {
        $attributes = [
            'product_id' => $productId,
            'name' => mb_substr($name !== '' ? $name : $sku, 0, 150),
            'availability' => $this->availability($row),
        ];

        $this->fillNumbers($attributes, $row);

        $variant = ProductVariant::create($attributes + ['sku' => $sku !== '' ? $sku : null]);
        $stats['varian']++;

        $this->syncImage($variant, (string) ($row['gambar'] ?? ''), 'image_path');

        // Tautkan atribut baris varian (ala WooCommerce) — supaya Generate
        // Varian mengenali varian ini bagian dari matriks atribut.
        $parent = Product::query()->find($productId);
        if ($parent !== null && ! $this->tautkanAtributVarian($parent, $variant, $row)) {
            // Baris varian tanpa atribut (CSV format lama / ekspor yang tidak
            // membawa pasangan atribut): bangun dari nama varian supaya TIDAK
            // pernah ada varian yatim — dulu inilah yang membuat produk hasil
            // impor punya varian tapi tab Atribut kosong sama sekali.
            $this->atributDariNama($parent, $variant);
        }
    }

    /**
     * Bangun atribut induk untuk baris varian yang TIDAK membawa pasangan
     * atribut. Tiga sumber, berurutan:
     *
     *  1. Nama varian berlabel — "Karakter: Phainon • Ukuran: M".
     *  2. Varian ber-SKU yang nilainya ada di kunci induk — berkas imigrasi
     *     WooCommerce lama (dan produk.csv pemilik) menulis baris
     *     `variation,Saileach,琴柳,签名板-梦源之地系列 琴柳/莱恩哈特/初雪,…`:
     *     nama China di kolom sku ADALAH nilai atributnya, dan kunci induk
     *     memuat daftar nilai yang sama dipisah "/". Nama atributnya tidak ada
     *     di berkas, jadi dipakai "Karakter" (label yang sama dengan judul
     *     ekspor produk karakter) — bukan dikarang per varian.
     *  3. Tanpa pola: atribut netral "Varian" berisi nama varian itu sendiri.
     *
     * Tujuannya satu: produk variable hasil impor SELALU punya matriks atribut,
     * tidak pernah "varian ada, atribut kosong" yang membuat halaman error.
     */
    private function atributDariNama(Product $parent, ProductVariant $variant): void
    {
        $nama = trim((string) $variant->name);
        $pasangan = [];

        foreach (preg_split('/\s*[•|]\s*/u', $nama) ?: [] as $potong) {
            if (preg_match('/^(.+?):\s*(.+)$/u', trim($potong), $m)) {
                $pasangan[] = ['name' => trim($m[1]), 'values' => [trim($m[2])]];
            }
        }

        if ($pasangan === []) {
            $nilai = $this->nilaiDariKunciInduk($parent, (string) $variant->sku);

            $pasangan = $nilai !== null
                ? [['name' => 'Karakter', 'values' => [$nilai]]]
                // Tanpa pola: minimal satu atribut berisi nama varian itu sendiri.
                : [['name' => 'Varian', 'values' => [$nama !== '' ? $nama : (string) $variant->sku]]];
        }

        $row = self::rowDariPasangan($pasangan);

        $this->sinkronAtributProduk($parent, ['pasangan' => $pasangan]);
        $this->tautkanAtributVarian($parent, $variant, $row);
    }

    /**
     * Nilai atribut varian dari daftar nilai di SKU induk: SKU induk
     * "签名板-梦源之地系列 琴柳/莱恩哈特/初雪" dengan SKU varian "琴柳" → "琴柳".
     * Null kalau SKU varian tidak ada di daftar (atau induk tak berpola).
     */
    private function nilaiDariKunciInduk(Product $parent, string $skuVarian): ?string
    {
        $skuVarian = trim($skuVarian);
        if ($skuVarian === '') {
            return null;
        }

        foreach ($this->nilaiDariSkuInduk((string) $parent->sku) as $nilai) {
            if (mb_strtolower($nilai) === mb_strtolower($skuVarian)) {
                return $nilai;
            }
        }

        return null;
    }

    /**
     * Pecah daftar nilai di SKU induk: hanya bagian yang dipisah "/" yang
     * dianggap daftar (Sku induk tanpa "/" → satu nilai saja), karena SKU
     * biasa memakai "-" sebagai bagian namanya.
     *
     * @return list<string>
     */
    private function nilaiDariSkuInduk(string $skuInduk): array
    {
        if (! str_contains($skuInduk, '/')) {
            return [];
        }

        $nilai = array_values(array_filter(
            array_map('trim', explode('/', $skuInduk)),
            fn (string $v) => $v !== '',
        ));

        return count($nilai) > 1 ? $nilai : [];
    }

    /** Bungkus pasangan atribut jadi "baris CSV" supaya jalur tautkan yang sama dipakai. */
    private static function rowDariPasangan(array $pasangan): array
    {
        $row = [];
        foreach (array_slice($pasangan, 0, 3) as $i => $p) {
            $row['atribut'.($i + 1).'_nama'] = $p['name'];
            $row['atribut'.($i + 1).'_nilai'] = implode('|', $p['values']);
        }

        return $row;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, string>  $row
     */
    private function fillNumbers(array &$attributes, array $row): void
    {
        $price = trim((string) ($row['price_rmb'] ?? ''));
        if ($price !== '' && is_numeric($price)) {
            $attributes['price_rmb'] = (float) $price;
        }

        $weight = trim((string) ($row['berat_gram'] ?? ''));
        if ($weight !== '' && is_numeric($weight)) {
            $attributes['weight_gram'] = max(0, (int) $weight);
        }
    }

    private function availability(array $row): string
    {
        $raw = mb_strtolower(trim((string) ($row['ketersediaan'] ?? '')));

        if (in_array($raw, ['kosong', 'habis', 'out of stock'], true)) {
            return Product::AVAIL_KOSONG;
        }

        // 'po' bukan konstanta model, tapi nilai sah di kolom availability.
        return $raw === 'po' ? 'po' : Product::AVAIL_TERSEDIA;
    }

    private function syncTags(Product $product, string $raw): void
    {
        $names = array_filter(array_map('trim', explode(',', $raw)));
        if ($names === []) {
            return;
        }

        $ids = [];
        foreach ($names as $tagName) {
            $slug = Str::slug($tagName);
            if ($slug === '') {
                continue;
            }
            $ids[] = Tag::query()->firstOrCreate(['slug' => $slug], ['name' => $tagName, 'slug' => $slug])->id;
        }

        if ($ids !== []) {
            $product->tags()->sync($ids);
        }
    }

    /**
     * Kolom gambar berisi path internal hasil ekspor ('products/xxx.webp') atau
     * URL. URL diunduh lewat pipeline watermark yang sama dengan upload admin;
     * path internal dipakai apa adanya (round-trip ekspor ke impor eksak).
     */
    private function syncImage(Product|ProductVariant $model, string $raw, string $column): void
    {
        $raw = trim($raw);
        if ($raw === '' || $raw === (string) ($model->{$column} ?? '')) {
            return;
        }

        if (Str::startsWith($raw, 'http://') || Str::startsWith($raw, 'https://')) {
            try {
                $response = Http::timeout(30)->get($raw);
                if (! $response->successful()) {
                    return;
                }

                $tmp = tempnam(sys_get_temp_dir(), 'catalog');
                file_put_contents($tmp, $response->body());

                try {
                    $target = app(ImageWatermarkService::class)->watermark(
                        $tmp,
                        'products/catalog-'.Str::slug((string) ($model->sku ?? $model->getKey()))
                    );
                } finally {
                    @unlink($tmp);
                }
            } catch (\Throwable) {
                return;
            }
        } elseif (Str::startsWith($raw, 'products/')) {
            $target = $raw;
        } else {
            // Path asing (mis. '/storage/...' absolut) jangan disimpan mentah,
            // ujungnya gambar 404 di frontend.
            return;
        }

        $model->forceFill([$column => $target])->save();
    }

    /** Nama game dari kolom kategori_merch (impor CSV baris produk). */
    private function resolveGameId(string $name): ?int
    {
        if ($name === '') {
            return null;
        }

        return Game::query()->where('name', $name)->value('id')
            ?? Game::query()->where('slug', Str::slug($name))->value('id');
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'produk';
        $i = 1;
        $candidate = $base;

        while (Product::query()->where('slug', $candidate)->exists()) {
            $candidate = $base.'-'.(++$i);
        }

        return $candidate;
    }

    /**
     * Baca CSV menjadi map baris (header huruf kecil), sama seperti MerchImport.
     *
     * @return array<int, array<string, string>>
     */
    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return [];
        }

        // BOM UTF-8 (hasil ekspor Excel) dibuang sebelum header dibaca.
        if (fread($handle, 3) !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);

            return [];
        }

        $header = array_map(fn ($h) => mb_strtolower(trim((string) $h)), $header);

        $rows = [];
        while (($data = fgetcsv($handle)) !== false) {
            if (count(array_filter($data, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $rows[] = array_combine($header, array_pad(array_slice($data, 0, count($header)), count($header), ''));
        }
        fclose($handle);

        return $rows;
    }
}
