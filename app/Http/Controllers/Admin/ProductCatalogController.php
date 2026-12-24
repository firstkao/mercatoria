<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\OrphanVariantImportException;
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
    /**
     * Kolom CSV. Dua prinsip yang dipakai:
     *
     *  1. SATU FAKTA, SATU KOLOM. `price_rmb`, `berat_gram`, dan `ketersediaan`
     *     tidak punya kembaran `_varian` — cara bacanya ikut `tipe` baris:
     *     baris `simple`/`variable` = milik produk, baris `variation` = milik
     *     varian itu.
     *  2. NAMA VARIAN TIDAK DITULIS. Nama varian = nilai atributnya
     *     ("Phainon" atau "Phainon / M"), jadi tidak ada kolom `nama_varian`
     *     yang harus diisi ulang. Baris induk menulis NAMA atribut di
     *     `atribut{n}_nama`; baris varian menulis NILAI sesuai urutan itu.
     *
     * `kategori_merch`, `gambar`, `deskripsi_gambar` tidak ikut (gambar
     * diunggah lewat form produk); `toko` diabaikan saat impor.
     */
    private const HEADER = [
        'tipe',
        // Produk
        'nama_produk', 'sku_produk', 'status', 'ketersediaan', 'price_rmb', 'berat_gram', 'toko', 'tags',
        // Atribut: nama di baris produk, nilai di baris varian (bergiliran)
        'atribut1_nama', 'atribut1_nilai', 'atribut2_nama', 'atribut2_nilai', 'atribut3_nama', 'atribut3_nilai',
        // Varian: dirujuk lewat SKU produk
        'sku_varian', 'sku_induk',
    ];

    /**
     * Pasangan kolom atribut di LUAR 3 pasang bawaan (lihat HEADER).
     *
     * 3 pasang tidak cukup: produk nyata punya 4+ atribut (Karakter, Ukuran,
     * Warna, Bahan) dan dulu kelebihannya dibuang diam-diam saat ekspor.
     * Jumlah pasangannya mengikuti header, jadi boleh tak terbatas.
     */
    private const PRODUK_ATTR_NAMA = 'atribut%d_nama';

    private const PRODUK_ATTR_NILAI = 'atribut%d_nilai';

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

                        // Baris varian hanya untuk produk variable. Kalau ada
                        // data lama yang menyimpan varian di produk simple,
                        // jangan diekspor — kalau ikut, berkasnya akan impor
                        // balik sebagai varian yatim/tipe salah.
                        if ($product->type !== Product::TYPE_VARIABLE) {
                            continue;
                        }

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

        // Diperiksa lebih dulu, SEBELUM ada data yang ditulis ke katalog.
        // Impor selalu menambah, jadi kalau berkas ini baru ditolak setelah
        // sebagian baris masuk, katalog akan berisi impor setengah jadi dan
        // berkas yang sudah diperbaiki tidak bisa lagi diimpor dengan bersih.
        // Lebih baik tidak ada yang masuk sama sekali.
        try {
            $this->pastikanSemuaIndukVarianAda($rows);
        } catch (OrphanVariantImportException $e) {
            return back()->with('error', $e->getMessage().' '.implode(' · ', array_slice($e->details(), 0, 10)).(count($e->details()) > 10 ? ' · …' : ''));
        }

        $stats = ['produk' => 0, 'varian' => 0, 'dilewati' => 0];
        $parentIds = [];
        $gagal = [];

        // Nama varian per SKU induk DI BERKAS. Dipakai melengkapi daftar nilai
        // atribut induk: orang tidak perlu mengetik ulang "Phainon|Mydei" kalau
        // baris variannya sudah menyebut Phainon & Mydei.
        $this->namaVarianBerkas = [];
        $this->nilaiAtributBerkas = [];
        $this->namaAtributBerkas = [];

        // Baris produk mendaftarkan NAMA atributnya — urutan di sini yang
        // dipakai membaca nilai di baris varian.
        foreach ($rows as $row) {
            if (str_starts_with(mb_strtolower(trim((string) ($row['tipe'] ?? 'single'))), 'variation')) {
                continue;
            }
            $skuProduk = trim((string) ($row['sku_produk'] ?? '')) !== ''
                ? trim((string) $row['sku_produk'])
                : trim((string) ($row['sku'] ?? ''));
            if ($skuProduk === '') {
                continue;
            }
            foreach ($this->pasanganAtribut($row, 'atribut%d_nama_produk') as $pasangan) {
                $this->namaAtributBerkas[$skuProduk][] = $pasangan['name'];
            }
        }

        foreach ($rows as $row) {
            if (! str_starts_with(mb_strtolower(trim((string) ($row['tipe'] ?? 'single'))), 'variation')) {
                continue;
            }
            $induk = trim((string) ($row['sku_induk'] ?? '')) !== ''
                ? trim((string) $row['sku_induk'])
                : trim((string) ($row['induk'] ?? ''));
            $nama = trim((string) ($row['nama_varian'] ?? '')) !== ''
                ? trim((string) $row['nama_varian'])
                : trim((string) ($row['nama'] ?? ''));
            if ($induk === '') {
                continue;
            }
            if ($nama !== '') {
                $this->namaVarianBerkas[$induk][] = $nama;
            }

            // Nilai atribut yang ditulis eksplisit di baris varian.
            foreach ($this->pasanganAtribut($row) as $pasangan) {
                foreach ($pasangan['values'] as $nilai) {
                    $this->nilaiAtributBerkas[$induk][] = $nilai;
                }
            }
        }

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

                // Format baru: `sku_produk` / `nama_produk`; format lama: `sku` / `nama`.
                $sku = trim((string) ($row['sku_produk'] ?? '')) !== ''
                    ? trim((string) $row['sku_produk'])
                    : trim((string) ($row['sku'] ?? ''));
                $name = trim((string) ($row['nama'] ?? ''));
                $namaProduk = trim((string) ($row['nama_produk'] ?? ''));

                if ($sku === '' && $name === '' && $namaProduk === '') {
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
                // `induk` / `sku_induk` di baris varian merujuk SKU CSV.
                $parentIds[$sku] ??= $product->id;
                $stats['produk']++;
            }

            // Tahap 2 — baris varian, ikut induk dari SKU CSV.
            foreach ($rows as $baris => $row) {
                if (! str_starts_with(mb_strtolower(trim((string) ($row['tipe'] ?? 'single'))), 'variation')) {
                    continue;
                }

                $sku = trim((string) ($row['sku_varian'] ?? '')) !== ''
                    ? trim((string) $row['sku_varian'])
                    : trim((string) ($row['sku'] ?? ''));
                $name = trim((string) ($row['nama_varian'] ?? '')) !== ''
                    ? trim((string) $row['nama_varian'])
                    : trim((string) ($row['nama'] ?? ''));

                // Induk dicari dari produk yang baru diimpor di berkas ini
                // lebih dulu; kalau tidak ada, produk lama dengan SKU itu
                // dipakai — varian barunya tetap ditambah ke situ.
                $parentKey = trim((string) ($row['sku_induk'] ?? '')) !== ''
                    ? trim((string) $row['sku_induk'])
                    : trim((string) ($row['induk'] ?? ''));
                $parentId = $parentKey !== ''
                    ? ($parentIds[$parentKey] ?? Product::query()->where('sku', $parentKey)->value('id'))
                    : null;

                // Cukup salah satu terisi: impor tidak menuntut orang mengetik
                // nama & SKU varian dua-duanya.
                $adaNilai = collect($this->pasanganAtribut($row))
                    ->contains(fn ($p) => implode('', $p['values']) !== '');

                // Induk yang SKU-nya tidak dikenal maupun yang bertipe simple
                // sudah ditolak di gerbang awal, jadi yang tersisa di sini hanya
                // baris yang benar-benar tidak membawa data apa pun: tanpa SKU
                // varian, tanpa nama, dan tanpa nilai atribut.
                //
                // Batasan yang diketahui: varian LAMA yang sudah telanjur masuk
                // tanpa identitas (dibuat sebelum aturan "minimal SKU atau
                // nilai atribut" berlaku) akan jatuh ke sini saat berkasnya
                // diimpor balik — barisnya dilewati, bukan dibuat ulang.
                if (! $parentId || ($sku === '' && $name === '' && ! $adaNilai)) {
                    $stats['dilewati']++;
                    $gagal[] = 'baris '.($baris + 2).': varian tanpa SKU dan tanpa pilihan atribut '
                        .'— dilewati karena tidak bisa dibedakan dari varian lain';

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
     * Tolak berkas lebih awal bila ada baris varian yang `sku_induk`-nya tidak
     * dikenal — baik di berkas ini maupun di katalog.
     *
     * Urutan baris TIDAK menjadi syarat (varian boleh ditulis sebelum induknya),
     * jadi kumpulan SKU produk dibaca dari SELURUH berkas lebih dulu. Induk yang
     * hanya ada di database tetap sah: varian barunya menempel ke produk lama.
     *
     * @param  array<int, array<string, string|null>>  $rows
     *
     * @throws OrphanVariantImportException
     */
    private function pastikanSemuaIndukVarianAda(array $rows): void
    {
        $skuProdukBerkas = [];
        foreach ($rows as $row) {
            if (str_starts_with(mb_strtolower(trim((string) ($row['tipe'] ?? 'single'))), 'variation')) {
                continue;
            }
            $sku = trim((string) ($row['sku_produk'] ?? '')) !== ''
                ? trim((string) $row['sku_produk'])
                : trim((string) ($row['sku'] ?? ''));
            if ($sku !== '') {
                $skuProdukBerkas[$sku] = true;
            }
        }

        // Tipe induk yang ditulis DI BERKAS ini ikut dicatat: baris produk di
        // berkas yang sama bisa saja bertipe simple, dan varian tidak boleh
        // menempel ke situ.
        $tipeProdukBerkas = [];
        foreach ($rows as $row) {
            if (str_starts_with(mb_strtolower(trim((string) ($row['tipe'] ?? 'single'))), 'variation')) {
                continue;
            }
            $sku = trim((string) ($row['sku_produk'] ?? '')) !== ''
                ? trim((string) $row['sku_produk'])
                : trim((string) ($row['sku'] ?? ''));
            if ($sku !== '') {
                $tipeProdukBerkas[$sku] = mb_strtolower(trim((string) ($row['tipe'] ?? 'single')));
            }
        }

        // Kumpulkan dulu supaya cukup satu query untuk semua induk yang tidak
        // ada di berkas.
        $kandidat = [];
        $detail = [];
        foreach ($rows as $baris => $row) {
            if (! str_starts_with(mb_strtolower(trim((string) ($row['tipe'] ?? 'single'))), 'variation')) {
                continue;
            }
            $induk = trim((string) ($row['sku_induk'] ?? '')) !== ''
                ? trim((string) $row['sku_induk'])
                : trim((string) ($row['induk'] ?? ''));
            if ($induk === '') {
                continue;
            }
            $skuVarian = trim((string) ($row['sku_varian'] ?? '')) !== ''
                ? trim((string) $row['sku_varian'])
                : trim((string) ($row['sku'] ?? ''));

            // Induk ditulis di berkas ini dan tipenya simple → tolak, tanpa
            // perlu tanya database.
            if (isset($tipeProdukBerkas[$induk])) {
                if (! str_starts_with($tipeProdukBerkas[$induk], Product::TYPE_VARIABLE)) {
                    $detail[] = ['baris' => $baris + 2, 'induk' => $induk, 'varian' => $skuVarian, 'sebab' => 'simple']; // sengaja ditandai, diolah di bawah
                }

                continue;
            }

            $kandidat[$induk] = true;
            $detail[] = ['baris' => $baris + 2, 'induk' => $induk, 'varian' => $skuVarian, 'sebab' => 'cek-katalog'];
        }

        if ($detail === []) {
            return;
        }

        // Satu query: SKU → tipe produk untuk induk yang tidak ada di berkas.
        $katalog = [];
        foreach ($kandidat as $skuKandidat => $_) {
            $katalog[$skuKandidat] = null;
        }
        Product::query()
            ->whereIn('sku', array_keys($katalog))
            ->get(['sku', 'type'])
            ->each(function ($p) use (&$katalog): void {
                $katalog[$p->sku] = (string) $p->type;
            });

        $yatim = [];
        foreach ($detail as $satu) {
            if ($satu['sebab'] === 'simple') {
                $yatim[] = 'baris '.$satu['baris'].': varian '
                    .($satu['varian'] !== '' ? '"'.$satu['varian'].'"' : '(tanpa SKU)')
                    .' → induk "'.$satu['induk'].'" bertipe simple (varian hanya untuk produk variable)';

                continue;
            }

            $tipe = $katalog[$satu['induk']] ?? null;
            if ($tipe === null) {
                $yatim[] = 'baris '.$satu['baris'].': varian '
                    .($satu['varian'] !== '' ? '"'.$satu['varian'].'"' : '(tanpa SKU)')
                    .' → induk "'.$satu['induk'].'" tidak ditemukan';

                continue;
            }

            if ($tipe !== Product::TYPE_VARIABLE) {
                $yatim[] = 'baris '.$satu['baris'].': varian '
                    .($satu['varian'] !== '' ? '"'.$satu['varian'].'"' : '(tanpa SKU)')
                    .' → induk "'.$satu['induk'].'" bertipe '.$tipe.' (varian hanya untuk produk variable)';
            }
        }

        if ($yatim !== []) {
            throw new OrphanVariantImportException($yatim);
        }
    }

    /**
     * Unduh berkas contoh siap isi — bagian dari panduan impor (modal di
     * halaman produk). Isinya SELALU contoh tetap yang ringkas (2 produk):
     * satu produk dengan pilihan + satu produk biasa — mudah dibaca, mudah
     * diganti. Kolom yang dipakai hanya yang paling perlu; kolom opsional
     * lain (toko, tags) tetap diterima importer walau tidak ada di template.
     */
    public function importTemplate(): StreamedResponse
    {
        $header = [
            'tipe',
            'nama_produk',
            'sku_produk',
            'status',
            'ketersediaan',
            'price_rmb',
            'berat_gram',
            'atribut1_nama',
            'atribut1_nilai',
            'sku_varian',
            'sku_induk',
        ];

        $baris = [
            // ── Contoh 1: produk dengan pilihan (variable) ──
            // Baris pertama MEMBUAT produk + menamai pilihannya (Karakter);
            // harganya dikosongkan karena harganya ada di tiap pilihan.
            ['variable', 'Standee Karakter (CONTOH)', 'STANDEE-001', 'published', 'tersedia', '', '', 'Karakter', '', '', ''],
            // Tiap pilihan = satu baris. sku_induk menghubungkan ke produknya.
            ['variation', '', '', 'published', 'tersedia', '150000', '80', '', 'Phainon', 'STANDEE-001-PH', 'STANDEE-001'],
            ['variation', '', '', 'published', 'tersedia', '160000', '80', '', 'Mydei', 'STANDEE-001-MD', 'STANDEE-001'],

            // ── Contoh 2: produk biasa (simple) — cukup SATU baris ──
            ['simple', 'Stiker Photocard (CONTOH)', 'STIKER-001', 'published', 'tersedia', '20000', '10', '', '', '', ''],
        ];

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
    /** Jumlah pasangan kolom atribut di header (3 bawaan + tambahan). */
    private function jumlahPasanganAtribut(): int
    {
        return max(3, $this->atributKedalaman);
    }

    /** Baris CSV produk: 1 tipe + 8 kolom produk + pasangan atribut + 3 kolom varian. */
    private function productRow(Product $product): array
    {
        // Baris produk membawa NAMA atributnya saja; daftar nilainya ditulis
        // di baris varian (satu nilai per baris) — sama seperti diisi manual.
        $atribut = [];
        foreach ($product->attributes->sortBy('position') as $attr) {
            $atribut[] = (string) $attr->name;
            $atribut[] = '';
        }

        // Sel atribut WAJIB dipad sampai selebar header: produk tanpa atribut
        // (simple) yang dibiarkan pendek membuat semua kolom sesudahnya bergeser
        // dan barisnya terbaca sebagai produk rusak saat diimpor balik.
        $atribut = array_pad($atribut, $this->jumlahPasanganAtribut() * 2, '');

        // Harga & berat cuma milik produk SIMPLE: produk variable mengambil
        // harga/berat dari tiap varian, jadi kolomnya dikosongkan — bukan
        // disalin dari induk yang bisa membingungkan saat diedit.
        $punyaHargaInduk = $product->type !== Product::TYPE_VARIABLE;

        return array_merge(
            [
                $product->type === Product::TYPE_VARIABLE ? 'variable' : 'simple',
                // Produk
                (string) $product->name,
                (string) $product->sku,
                (string) $product->status,
                (string) $product->availability,
                ! $punyaHargaInduk || $product->price_rmb === null ? '' : $this->angkaCsv($product->price_rmb),
                ! $punyaHargaInduk || $product->weight_gram === null ? '' : $this->angkaCsv($product->weight_gram),
                (string) ($product->store?->name ?? ''),
                $product->tags->pluck('slug')->implode(', '),
            ],
            $atribut,
            // Kolom varian — kosong di baris produk.
            $this->isiKosong(2),
        );
    }

    /**
     * Angka CSV tanpa desimal kosong: yang diinput 100 tampil "100",
     * bukan "100.00" — 100.5 tetap "100.5".
     */
    private function angkaCsv(mixed $nilai): string
    {
        if ($nilai === null) {
            return '';
        }

        $s = (string) $nilai;

        // Hanya angka desimal yang dirapikan — bilangan bulat utuh dibiarkan.
        return str_contains($s, '.') ? rtrim(rtrim($s, '0'), '.') : $s;
    }

    /** @return array<int, string> */
    private function variantRow(Product $parent, ProductVariant $variant): array
    {
        return array_merge(
            [
                'variation',
                '',   // nama_produk
                '',   // sku_produk
                '',   // status
                // Harga/berat/stok baris varian memakai kolom yang SAMA dengan
                // baris produk — cara bacanya yang ikut `tipe`.
                (string) $variant->availability,
                $variant->price_rmb === null ? '' : $this->angkaCsv($variant->price_rmb),
                $variant->weight_gram === null ? '' : $this->angkaCsv($variant->weight_gram),
                '',   // toko
                '',   // tags
            ],
            // Nilai atribut milik varian ini — inilah nama variannya.
            $this->atributVarianColumns($variant),
            [
                (string) ($variant->sku ?? ''),
                (string) $parent->sku,
            ],
        );
    }

    /**
     * Kolom atribut utk baris varian: NILAI saja, berurutan sesuai posisi
     * atribut induk — nama atribut cukup ditulis sekali di baris induk
     * (baris varian tidak mengulang). Varian tanpa tautan pivot tidak
     * ditinggal kosong: nilai diturunkan dari nama variannya.
     *
     * @return array<int, string>
     */
    private function atributVarianColumns(ProductVariant $variant): array
    {
        $out = array_fill(0, $this->jumlahPasanganAtribut() * 2, '');

        $nilai = $variant->attributeValues
            ->sortBy(fn ($v) => $v->attribute?->position ?? PHP_INT_MAX)
            ->map(fn ($v) => (string) $v->value)
            ->all();

        if ($nilai === []) {
            foreach (preg_split('/\s*[•|]\s*/u', (string) $variant->name) ?: [] as $potong) {
                if (preg_match('/^(.+?):\s*(.+)$/u', trim($potong), $m) && trim($m[1]) !== '' && trim($m[2]) !== '') {
                    $nilai[] = trim($m[2]);
                }
            }
        }

        foreach (array_slice($nilai, 0, $this->jumlahPasanganAtribut()) as $i => $satu) {
            $out[($i * 2) + 1] = $satu; // selalu di kolom NILAI (ganjil)
        }

        return $out;
    }

    /**
     * Header CSV. Bentuknya: 1 kolom `tipe` → 8 kolom produk → pasangan
     * atribut + nilai (3 bawaan + tambahan mengikuti atribut terbanyak) →
     * 6 kolom varian. Atribut ada SEBELUM varian karena atribut yang
     * menentukan varian apa saja yang harus ada.
     */
    private function headerRow(): array
    {
        $header = array_slice(self::HEADER, 0, 15); // tipe + 8 produk + 3 pasang atribut

        for ($i = 4; $i <= $this->jumlahPasanganAtribut(); $i++) {
            $header[] = sprintf(self::PRODUK_ATTR_NAMA, $i);
            $header[] = sprintf(self::PRODUK_ATTR_NILAI, $i);
        }

        return array_merge($header, array_slice(self::HEADER, 15)); // 2 kolom varian
    }

    /** Jumlah maksimum atribut produk di rentang yang diekspor (minimal 1). */
    private int $atributKedalaman = 1;

    /** @var array<string, list<string>> Nama varian di berkas impor, per SKU induk. */
    private array $namaVarianBerkas = [];

    /** @var array<string, list<string>> Nilai atribut eksplisit di baris varian, per SKU induk. */
    private array $nilaiAtributBerkas = [];

    /** @var array<string, list<string>> Nama atribut dari baris produk induk, per SKU produk. */
    private array $namaAtributBerkas = [];

    /** @return list<string> Sel kosong sebanyak $n — pelengkap baris CSV. */
    private function isiKosong(int $n): array
    {
        return array_fill(0, max(0, $n), '');
    }

    // ────────────────────────────── Impor

    /**
     * Product baru dari baris CSV.
     *
     * Name: `nama_produk` bila ada — kolom `nama` milik baris varian, jadi
     * membacanya untuk baris produk membuat dua arti di satu kolom. Format
     * lama (tanpa `nama_produk`) tetap memakai `nama`.
     *
     * @param  array<string, string>  $row
     */
    private function tambahProdukBaru(array $row, string $sku, string $name): ?Product
    {
        $namaProduk = trim((string) ($row['nama_produk'] ?? ''));
        if ($namaProduk !== '') {
            $name = $namaProduk;
        }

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
        }

        $product = new Product;
        $product->fill($attributes);
        // Kolom sku wajib terisi (NOT NULL + unique): pakai SKU CSV, kalau kosong
        // buatkan otomatis; SKU yang sudah terpakai dibuatkan unik (suffix -2,
        // -3, …) supaya setiap baris tetap jadi produk baru.
        $product->sku = $sku !== '' ? $this->skuUnikProduk($sku) : $this->skuImporOtomatis();

        // Produk baru wajib punya game. Kolom kategori_merch (bila ada) berisi
        // NAMA game saat ekspor lama; kalau kosong/tak dikenal, pakai game
        // pertama supaya impor tetap menghasilkan produk yang bisa dikelola.
        $product->game_id = $this->resolveGameId(trim((string) ($row['kategori_merch'] ?? '')))
            ?? Game::query()->orderBy('id')->value('id');
        if ($product->game_id === null) {
            return null; // belum ada game sama sekali — produk mustahil dibuat
        }
        $product->slug = $this->uniqueSlug((string) $attributes['name']);
        // Status eksplisit menang; is_active disinkronkan model saat saving
        // (published -> true, draft/hidden -> false). Jangan set is_active di
        // sini: dua-duanya dirty membuat model baru menganggap is_active menang
        // dan menimpa draft/hidden menjadi published.
        $product->status = $attributes['status'] ?? Product::STATUS_DRAFT;

        $product->save();

        $this->syncTags($product, (string) ($row['tags'] ?? ''));
        // Kolom gambar hanya ada di berkas lama / ekspor versi sebelumnya —
        // tetap dibaca supaya berkas itu tidak kehilangan fotonya.
        $this->syncImage($product, (string) ($row['gambar'] ?? ''), 'image_path');
        $this->syncImage($product, (string) ($row['deskripsi_gambar'] ?? ''), 'description_image_path');

        // Baris produk variable bawa daftar nilai atributnya (Nama: A|B) —
        // Generate Varian nanti menurunkan varian dari sini.
        if ($product->type === Product::TYPE_VARIABLE) {
            $this->sinkronAtributProduk($product, $row);
            // Kunci pencarian tetap SKU DARI CSV: SKU produk yang bentrok bisa
            // sudah diberi akhiran (-2), sedangkan baris varian masih menunjuk
            // SKU aslinya.
            $this->lengkapiAtributDariVarian($product, $sku);
        }
        return $product->refresh();
    }

    /**
     * Lengkapi daftar nilai atribut produk dari VARIAN-nya.
     *
     * Orang tidak perlu menulis "Phainon|Mydei" di baris induk kalau baris
     * variannya sudah menyebut Phainon dan Mydei — daftar itu disimpulkan
     * sendiri, dan memang begitulah modelnya: atribut + nilai = varian.
     *
     * Nilai atribut diambil dari `atribut{n}_nilai` di baris varian — di sanalah
     * pemilik menulis "Phainon", "Mydei". Nama varian hanya cadangan untuk
     * berkas lama yang tidak punya kolom atribut sama sekali.
     *
     * Dua sumber, berurutan:
     *  1. Baris `variation` di berkas ini yang `sku_induk`-nya menunjuk produk ini.
     *  2. Kalau berkasnya tidak punya baris varian, varian produk ini yang sudah
     *     ada di DB (Generate Varian di UI).
     */
    private function lengkapiAtributDariVarian(Product $product, string $skuCsv = ''): void
    {
        $atribut = $product->attributes()->orderBy('position')->orderBy('id')->get();
        if ($atribut->isEmpty()) {
            return; // tanpa nama atribut tidak ada yang bisa ditempati nilai
        }

        $kunci = $this->kunciBerkas($product, $skuCsv);

        // 1. Nilai yang ditulis eksplisit di baris varian.
        $hasil = [];
        foreach ($this->nilaiAtributBerkas[$kunci] ?? [] as $nilai) {
            $hasil[] = ['name' => (string) $atribut[0]->name, 'values' => [$nilai]];
        }

        // 2. Berkas lama tanpa kolom atribut: turunkan dari nama varian —
        //    HANYA untuk varian yang belum tertaut (varian yang sudah punya
        //    nilai jangan digandakan nilainya, bikin matriks kombinasinya
        //    meledak dan Generate Varian menganggap semuanya salah).
        if ($hasil === []) {
            $tanpaTautan = $product->variants()
                ->whereDoesntHave('attributeValues')
                ->orderBy('id')
                ->pluck('name')
                ->all();
            $nama = $this->namaVarianBerkas[$kunci]
                ?? $tanpaTautan;

            if ($tanpaTautan === []) {
                return; // semua varian sudah tertaut — tidak ada yang dilengkapi
            }

            foreach ($nama as $satu) {
                foreach ($this->pasanganDariBarisVarian($product, (string) $satu) as $pasangan) {
                    $hasil[] = $pasangan;
                }
            }
        }

        foreach ($hasil as $pasangan) {
            $attr = $product->attributes()
                ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($pasangan['name']))])
                ->first();
            if ($attr === null) {
                continue;
            }

            foreach ($pasangan['values'] as $value) {
                if ($value === '' || $attr->values()->where('value', $value)->exists()) {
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
     * Kunci pencarian di peta berkas (nama & nilai per induk): SKU DARI CSV
     * lebih dulu, karena SKU produk yang bentrok sudah diberi akhiran (-2)
     * sedangkan baris varian masih menunjuk SKU aslinya.
     */
    private function kunciBerkas(Product $product, string $skuCsv): string
    {
        if ($skuCsv !== '' && (isset($this->namaVarianBerkas[$skuCsv]) || isset($this->nilaiAtributBerkas[$skuCsv]))) {
            return $skuCsv;
        }

        return (string) $product->sku;
    }

    /**
     * Atribut + nilai yang dituntut oleh SATU nama varian.
     *
     * Urutannya sengaja berbeda dari tebakPasanganAtribut(): di sini "nilai" =
     * "nama varian", jadi yang pertama dicoba adalah memakai nama varian APA
     * ADANYA sebagai nilai atribut pertama — bukan mencocokkannya ke daftar
     * nilai lama. Hasilnya persis seperti orang mengisi sendiri:
     *
     *   nama varian "Phainon"            → Karakter: Phainon
     *   nama varian "Phainon / M"        → Karakter: Phainon, Ukuran: M
     *   nama varian "Karakter: Phainon"  → Karakter: Phainon
     *
     * @return array<int, array{name: string, values: list<string>}>
     */
    private function pasanganDariBarisVarian(Product $product, string $namaVarian): array
    {
        return $this->tebakPasanganAtribut($product, $namaVarian, $product->attributes->pluck('name')->all(), true);
    }

    /**
     * Cuci pasangan atribut dari CSV. Penjaga data bersih: sel gabungan
     * "Karakter=Phainon" (di kolom nama maupun nilai) dipisah jadi nama
     * "Karakter" + nilai "Phainon" — nilai atribut di DB tidak pernah
     * memuat "Nama=" di dalamnya.
     *
     * `$prefix`:
     *  - null                      → atribut1..3 (nama + nilai berpasangan);
     *  - 'atribut%d_nama_produk'   → format baru lama: nama & nilai di kolom
     *    sendiri-sendiri, jumlah mengikuti header;
     *  - 'atribut%d_nama'          → format BARU: kolom atribut{n}_nama berisi
     *    nama atribut, atribut{n}_nilai daftar semua nilainya (pemisah `|`).
     *    Kalau header produk tidak membawa apa pun, atribut1..3 dibaca sebagai
     *    cadangan supaya berkas produksi lama / format lama tetap terbaca.
     *
     * @return array<int, array{name: string, values: list<string>}>
     */
    private function pasanganAtribut(array $row, ?string $prefix = null, bool $izinkanNamaTanpaNilai = false): array
    {
        $pasangan = [];

        if ($prefix === null) {
            // Baca sampai lebar header — format ekspor bisa punya >3 pasang
            // (produk dengan banyak atribut tetap utuh lewat round-trip).
            for ($i = 1; $i <= 100; $i++) {
                if (! isset($row['atribut'.$i.'_nama']) && ! isset($row['atribut'.$i.'_nilai'])) {
                    break;
                }
                $pasangan[] = [$row['atribut'.$i.'_nama'] ?? '', $row['atribut'.$i.'_nilai'] ?? ''];
            }
        } elseif ($prefix === 'atribut%d_nama') {
            for ($i = 1; $i <= 100; $i++) {
                if (! isset($row['atribut'.$i.'_nama']) && ! isset($row['atribut'.$i.'_nilai'])) {
                    break;
                }
                $pasangan[] = [$row['atribut'.$i.'_nama'] ?? '', $row['atribut'.$i.'_nilai'] ?? ''];
            }

            if ($this->adaIsi($pasangan) === false) {
                return $this->pasanganAtribut($row, null, $izinkanNamaTanpaNilai);
            }
        } else {
            for ($i = 1; $i <= 100; $i++) {
                if (! isset($row['atribut'.$i.'_nama_produk']) && ! isset($row['atribut'.$i.'_nilai_produk'])) {
                    break;
                }
                $pasangan[] = [$row['atribut'.$i.'_nama_produk'] ?? '', $row['atribut'.$i.'_nilai_produk'] ?? ''];
            }

            if ($this->adaIsi($pasangan) === false) {
                return $this->pasanganAtribut($row, 'atribut%d_nama', $izinkanNamaTanpaNilai);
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
            // kolom nama (nilai kosong). DICUCI DULU sebelum penjaga nama-tanpa-
            // nilai, biar "Karakter=Mydei" pecah jadi nama+nilai, bukan dianggap
            // nama atribut yang mengandung "=".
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

            // Nama tanpa nilai: baris induk yang cukup MENAMAI atributnya —
            // nilainya menyusul di baris varian. Buang kalau pemanggil tidak
            // menerimanya (baris varian harus berisi nilai nyata).
            if ($nilai === '') {
                if ($izinkanNamaTanpaNilai) {
                    $hasil[] = ['name' => $nama, 'values' => []];
                }

                continue;
            }

            // Nilai tanpa nama: baris varian cukup menulis NILAI bergiliran —
            // namanya dipasangkan posisi dari baris induk
            // (pasanganDenganNamaInduk). Selalu dipertahankan.
            if ($nama === '') {
                $hasil[] = ['name' => '', 'values' => [$nilai]];

                continue;
            }

            $values = $nama === ''
                ? [trim($nilai)]
                : array_values(array_filter(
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
            // Baris produk: kolom atributN_*_produk dulu (format terbaru),
            // sisanya turun sendiri ke format lama di dalam pasanganAtribut.
            // Nama tanpa nilai tetap dicatat — nilainya menyusul di baris varian.
            : $this->pasanganAtribut($row, 'atribut%d_nama_produk', true);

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
     * Pasangan atribut baris varian, dirapikan supaya tiap nilai punya NAMA
     * atribut. Baris varian hanya menulis nilai (bergiliran), jadi:
     *
     *  1. pakai nama yang sudah ada di baris itu (format lama);
     *  2. kalau kosong, urutkan nama atribut dari baris INDUK di berkas yang
     *     sama — itulah urutan yang dipakai saat orang mengisi nilainya;
     *  3. kalau induknya tidak ada di berkas, ambil atribut yang sudah
     *     tersimpan di DB;
     *  4. baru terakhir: cocokkan dengan daftar nilai lama (berkas produksi).
     *
     * Nilai yang tidak kebagian nama atribut DIBUANG, bukan dikarang — lebih
     * baik variannya kurang tertaut daripada tertaut ke atribut salah.
     *
     * @param  array<int, array{name: string, values: list<string>}>  $pasangan
     * @return array<int, array{name: string, values: list<string>}>
     */
    private function pasanganDenganNamaInduk(Product $parent, array $pasangan): array
    {
        if (collect($pasangan)->contains(fn ($p) => trim((string) $p['name']) !== '')) {
            return $pasangan;
        }

        $namaAtribut = $this->namaAtributBerkas[(string) $parent->sku]
            ?? $parent->attributes()->orderBy('position')->orderBy('id')->pluck('name')->all();

        if ($namaAtribut === []) {
            return $this->pasanganNilaiSaja($parent, $pasangan);
        }

        $hasil = [];
        foreach (array_values($pasangan) as $i => $p) {
            if (! isset($namaAtribut[$i])) {
                break;
            }
            $hasil[] = ['name' => $namaAtribut[$i], 'values' => $p['values']];
        }

        return $hasil;
    }

    /**
     * Lengkapi pasangan yang hanya berisi NILAI dengan nama atribut induk,
     * berurutan sesuai atribut produk (posisi). Contoh: induk punya
     * `Karakter` lalu baris varian berisi nilai "Karakter A" → pasangan
     * ("Karakter", ["Karakter A"]).
     *
     * Kalau baris varian tidak menyebut atribut SAMA SEKALI (orang
     * mengosongkan kolomnya karena merasa mengulang — ngapain menulis dua kali
     * di berkas yang sama), atributnya ditebak dari nama varian.
     *
     * @param  array<int, array{name: string, values: list<string>}>  $pasangan
     * @return array<int, array{name: string, values: list<string>}>
     */
    private function pasanganNilaiSaja(Product $parent, array $pasangan, string $namaVarian = ''): array
    {
        $namaAtribut = $parent->attributes()->orderBy('position')->orderBy('id')->pluck('name')->all();

        if ($pasangan === []) {
            // Berkas tanpa kolom atribut sama sekali: biarkan kosong supaya
            // pemanggil memakai jalur lama (atributDariNama → nilai dari kunci
            // induk / nama berlabel), bukan mengarang nilai dari nama varian.
            return $namaAtribut === [] ? [] : $this->tebakPasanganAtribut($parent, $namaVarian, $namaAtribut);
        }

        $hasil = [];

        foreach (array_values($pasangan) as $i => $p) {
            $nama = $namaAtribut[$i] ?? null;
            if ($nama === null) {
                // Varian membawa lebih banyak nilai daripada atribut induk:
                // sisa nilainya tidak bisa dipasangkan tanpa nama.
                break;
            }
            $hasil[] = ['name' => $nama, 'values' => $p['values']];
        }

        return $hasil;
    }

    /**
     * Tebak nilai atribut dari NAMA baris varian saat kolom atributnya kosong.
     *
     * Urutan tebakan:
     *  1. Nama berlabel "Karakter: Phainon • Ukuran: M" → langsung jelas.
     *  2. Nama varian persis salah satu nilai atribut ("Phainon") → cocok.
     *  3. Nama varian memuat salah satu nilai ("Phainon (Full)") → dipakai
     *     kalau hanya SATU nilai yang cocok; kalau ambigu, nama varian dipecah
     *     per "/" lalu tiap potongan dicocokkan sendiri (Kombinasi varian
     *     Generate Varian berbentuk "Phainon / M").
     *
     * @param  list<string>  $namaAtribut
     * @param  bool  $sebagaiNamaVarian  true = "nilai atribut" diambil APA ADANYA
     *         dari nama varian (nilai atribut = nama varian), bukan dicocokkan
     *         ke daftar nilai lama.
     * @return array<int, array{name: string, values: list<string>}>
     */
    private function tebakPasanganAtribut(Product $parent, string $namaVarian, array $namaAtribut, bool $sebagaiNamaVarian = false): array
    {
        $namaVarian = trim($namaVarian);
        if ($namaVarian === '' || $namaAtribut === []) {
            return [];
        }

        // 1. Sudah berlabel — tidak perlu ditebak.
        $berlabel = $this->pasanganBerlabel($namaVarian);
        if ($berlabel !== []) {
            return $berlabel;
        }

        // 2. Nilai atribut = nama varian, apa adanya.
        //    "Phainon" → Karakter: Phainon. "Phainon / M" → Karakter: Phainon, Ukuran: M.
        if ($sebagaiNamaVarian) {
            $potongan = array_values(array_filter(
                array_map('trim', preg_split('/\s*[\/|]\s*/u', $namaVarian) ?: []),
                fn ($p) => $p !== '',
            ));

            if (count($potongan) <= 1) {
                return [['name' => $namaAtribut[0], 'values' => [$namaVarian]]];
            }

            $hasil = [];
            foreach ($potongan as $i => $potong) {
                if (! isset($namaAtribut[$i])) {
                    break;
                }
                $hasil[] = ['name' => $namaAtribut[$i], 'values' => [$potong]];
            }

            return $hasil;
        }

        $nilaiAtribut = [];
        foreach ($parent->attributes()->orderBy('position')->orderBy('id')->get() as $attr) {
            $nilaiAtribut[$attr->name] = $attr->values()->orderBy('position')->orderBy('id')->pluck('value')->all();
        }

        $kunci = strtolower($namaVarian);

        // 3. Persis satu nilai.
        foreach ($nilaiAtribut as $attr => $values) {
            foreach ($values as $value) {
                if (strtolower(trim($value)) === $kunci) {
                    return [['name' => $attr, 'values' => [$value]]];
                }
            }
        }

        $cara = fn (string $teks): array => $this->cocokkanNilai($teks, $nilaiAtribut);

        // 3a. Nama memuat satu nilai saja dari seluruh atribut.
        $cocok = $cara($namaVarian);
        if (count($cocok) === 1) {
            return [['name' => $cocok[0][0], 'values' => [$cocok[0][1]]]];
        }

        // 3b. Pisah per "/" lalu cocokkan tiap potongan.
        $hasil = [];
        foreach (preg_split('/\s*[\/•|]\s*/u', $namaVarian) ?: [] as $potong) {
            foreach ($cara($potong) as [$attr, $value]) {
                $sudah = collect($hasil)->contains(fn ($hasilPasangan) => $hasilPasangan['name'] === $attr);
                if (! $sudah) {
                    $hasil[] = ['name' => $attr, 'values' => [$value]];
                }
            }
        }

        return $hasil;
    }

    /** Pasangan atribut dari nama varian berlabel: "Karakter: Phainon • Ukuran: M". */
    private function pasanganBerlabel(string $namaVarian): array
    {
        $hasil = [];
        foreach (preg_split('/\s*[•|]\s*/u', $namaVarian) ?: [] as $potong) {
            if (preg_match('/^(.+?):\s*(.+)$/u', trim($potong), $m)) {
                $hasil[] = ['name' => trim($m[1]), 'values' => [trim($m[2])]];
            }
        }

        return $hasil;
    }

    /**
     * Nilai atribut yang "terkandung" di teks. Yang panjang didahulukan supaya
     * "Karakter A" tidak kalah oleh nilai lain yang kebetulan ikut cocok.
     *
     * @param  array<string, list<string>>  $nilaiAtribut
     * @return list<array{0: string, 1: string}> pasangan (nama atribut, nilai)
     */
    private function cocokkanNilai(string $teks, array $nilaiAtribut): array
    {
        $teks = strtolower(trim($teks));
        if ($teks === '') {
            return [];
        }

        $kandidat = [];
        foreach ($nilaiAtribut as $attr => $values) {
            foreach ($values as $value) {
                $v = strtolower(trim($value));
                if ($v !== '' && str_contains($teks, $v)) {
                    $kandidat[] = [$attr, $value, mb_strlen($v)];
                }
            }
        }

        usort($kandidat, fn ($a, $b) => $b[2] <=> $a[2]);

        $hasil = [];
        foreach ($kandidat as [$attr, $value]) {
            if (! collect($hasil)->contains(fn ($p) => $p[0] === $attr)) {
                $hasil[] = [$attr, $value];
            }
        }

        return $hasil;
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
        // SKU varian punya kolomnya sendiri; berkas format lama memakai kolom
        // yang sama dengan baris produk.
        $sku = trim((string) ($row['sku_varian'] ?? '')) !== '' ? trim((string) $row['sku_varian']) : $sku;

        $parent = Product::query()->find($productId);

        // Jaring pengaman terakhir: varian hanya boleh menempel ke produk
        // variable. Gerbang awal sudah menolak berkas yang induknya simple,
        // tapi pemeriksaan ini menjaga kalau-kalau jalur lain memanggil method
        // ini tanpa lewat gerbang.
        if ($parent === null || $parent->type !== Product::TYPE_VARIABLE) {
            $stats['dilewati']++;

            return;
        }

        $pasangan = $this->pasanganAtribut($row);

        // Nama varian TIDAK ditulis di CSV: dibentuk dari nilai atributnya —
        // "Phainon" atau "Phainon / M" — persis yang dipakai Generate Varian.
        if ($parent !== null && $pasangan !== []) {
            $pasangan = $this->pasanganDenganNamaInduk($parent, $pasangan);
            $nilai = collect($pasangan)->flatMap(fn ($p) => $p['values'])->filter()->all();
            if ($nilai !== []) {
                $name = implode(' / ', $nilai);
            }
        }

        if ($name === '' && $sku === '') {
            $stats['dilewati']++;

            return;
        }

        $attributes = [
            'product_id' => $productId,
            // Nama & SKU sama-sama opsional di CSV: yang kosong diisi dari yang
            // ada (nama = SKU, atau SKU dibuat dari nama).
            'name' => mb_substr($name !== '' ? $name : ($sku !== '' ? $sku : 'Varian'), 0, 150),
            'availability' => $this->availability($row, true),
        ];

        $this->fillNumbers($attributes, $row, true);

        // SKU varian memang TIDAK wajib & tidak unik — yang unik cuma SKU
        // produk. Jadi kalau kosong ya dibiarkan kosong: JANGAN dikarang dari
        // nama varian ("Phainon" → "phainon") karena itu mengarang kode yang
        // tidak pernah kamu pakai. Fallback ke SKU induk sudah otomatis lewat
        // ProductVariant::effectiveSku() di seluruh aplikasi.
        $variant = ProductVariant::create($attributes + ['sku' => $sku !== '' ? $sku : null]);
        $stats['varian']++;

        $this->syncImage($variant, (string) ($row['gambar'] ?? ''), 'image_path');

        // Tautkan atribut baris varian (ala WooCommerce) — supaya Generate
        // Varian mengenali varian ini bagian dari matriks atribut.
        if ($parent === null) {
            return;
        }

        $tertaut = false;
        foreach ($pasangan as ['name' => $namaAtribut, 'values' => $values]) {
            if (trim((string) $namaAtribut) === '') {
                continue;
            }

            $attr = $parent->attributes()
                ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($namaAtribut))])
                ->first()
                ?? $parent->attributes()->create([
                    'name' => $namaAtribut,
                    'position' => $parent->attributes()->count(),
                ]);

            $ids = [];
            foreach ($values as $value) {
                if (trim((string) $value) === '') {
                    continue;
                }
                $val = $attr->values()->where('value', $value)->first()
                    ?? $attr->values()->create([
                        'value' => $value,
                        'modifier' => 0,
                        'position' => $attr->values()->count(),
                    ]);
                $ids[] = $val->id;
            }

            if ($ids !== []) {
                $variant->attributeValues()->syncWithoutDetaching($ids);
                $tertaut = true;
            }
        }

        if (! $tertaut) {
            // Baris varian tanpa atribut (berkas format lama yang tidak punya
            // kolom atribut sama sekali): bangun dari nama varian supaya TIDAK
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

        $this->sinkronAtributProduk($parent, ['pasangan' => $pasangan]);

        // Tautkan langsung: pasangan di sini sudah lengkap (nama + nilai),
        // jadi tidak lewat pasanganDenganNamaInduk lagi.
        foreach ($pasangan as ['name' => $namaAttr, 'values' => $values]) {
            $attr = $parent->attributes()
                ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($namaAttr))])
                ->first();
            if ($attr === null) {
                continue;
            }

            $ids = [];
            foreach ($values as $value) {
                $val = $attr->values()->where('value', $value)->first();
                if ($val !== null) {
                    $ids[] = $val->id;
                }
            }

            if ($ids !== []) {
                $variant->attributeValues()->syncWithoutDetaching($ids);
            }
        }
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
            $kunci = mb_strtolower($skuVarian);

            if (mb_strtolower($nilai) === $kunci) {
                return $nilai;
            }

            // Bagian PERTAMA daftar biasanya masih menempel prefiks nama
            // produk ("签名板-梦源之地系列 琴柳") — nilai kanonisnya tetap yang
            // di SKU varian ("琴柳"), bukan segmen utuh ber-prefiks.
            if (str_ends_with(mb_strtolower($nilai), $kunci)) {
                return $skuVarian;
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
     * Harga & berat. Kolomnya cuma satu: baris produk memakai kolom yang sama
     * dengan baris varian, jadi tinggal baca `price_rmb` / `berat_gram`.
     * `$varian` hanya disisakan supaya format lama (`price_rmb_varian` dari
     * ekspor versi sebelumnya) tetap terbaca.
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<string, string>  $row
     */
    private function fillNumbers(array &$attributes, array $row, bool $varian = false): void
    {
        $kunciHarga = $varian && trim((string) ($row['price_rmb_varian'] ?? '')) !== ''
            ? 'price_rmb_varian'
            : 'price_rmb';
        $harga = trim((string) ($row[$kunciHarga] ?? ''));
        if ($harga !== '' && is_numeric($harga)) {
            $attributes['price_rmb'] = (float) $harga;
        } elseif (! $varian) {
            // Kolom harga produk wajib terisi (NOT NULL) — baris variable
            // memang diekspor tanpa harga (harganya di varian), jadi induk
            // diberi 0 agar baris tetap sah.
            $attributes['price_rmb'] = 0.0;
        }

        $kunciBerat = $varian && trim((string) ($row['berat_gram_varian'] ?? '')) !== ''
            ? 'berat_gram_varian'
            : 'berat_gram';
        $berat = trim((string) ($row[$kunciBerat] ?? ''));
        if ($berat !== '' && is_numeric($berat)) {
            $attributes['weight_gram'] = max(0, (int) $berat);
        }
    }

    private function availability(array $row, bool $varian = false): string
    {
        $kunci = $varian && trim((string) ($row['ketersediaan_varian'] ?? '')) !== ''
            ? 'ketersediaan_varian'
            : 'ketersediaan';
        $raw = mb_strtolower(trim((string) ($row[$kunci] ?? '')));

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
