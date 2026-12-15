<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\OrderItemSnapshot;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Tag;
use App\Services\Image\ImageWatermarkService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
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
    /** Header CSV — harus klop dengan alias MerchImport::readCsv(). */
    private const HEADER = [
        'tipe', 'nama', 'sku', 'induk', 'price_rmb', 'berat_gram', 'ketersediaan',
        'status', 'kategori_merch', 'toko', 'tags', 'gambar', 'deskripsi_gambar',
    ];

    /** Ekspor katalog sesuai filter yang sedang aktif di halaman produk. */
    public function export(Request $request): StreamedResponse
    {
        $ids = $this->filteredQuery($request)->pluck('id');

        return response()->streamDownload(function () use ($ids): void {
            $out = fopen('php://output', 'w');

            // BOM UTF-8: tanpa ini Excel Windows merusak huruf beraksen/diacritic.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, self::HEADER);

            Product::query()
                ->with(['tags', 'game', 'store', 'variants'])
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
     * Impor CSV (multipart). SKU jadi kunci (firstOrNew → idempoten), status
     * ikut CSV, varian ditautkan lewat kolom `induk`. Berkas tidak disimpan.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:8192'],
            'mode' => ['nullable', 'in:update,sync'],
        ]);

        $rows = $this->readCsv($request->file('file')->getRealPath());
        if ($rows === []) {
            return back()->with('error', 'CSV kosong atau header tidak dikenali.');
        }

        $mode = (string) $request->input('mode', 'update');
        $stats = ['produk' => 0, 'varian' => 0, 'dilewati' => 0];
        $parentIds = [];
        $gagal = [];

        DB::transaction(function () use ($rows, &$stats, &$parentIds, &$gagal): void {
            foreach ($rows as $baris => $row) {
                $type = mb_strtolower(trim((string) ($row['tipe'] ?? 'single')));
                $sku = trim((string) ($row['sku'] ?? ''));
                $name = trim((string) ($row['nama'] ?? ''));

                if (str_starts_with($type, 'variation')) {
                    $parentKey = trim((string) ($row['induk'] ?? ''));
                    $parentId = $parentKey !== ''
                        ? ($parentIds[$parentKey] ?? Product::query()->where('sku', $parentKey)->value('id'))
                        : null;

                    if (! $parentId || ($sku === '' && $name === '')) {
                        $stats['dilewati']++;
                        $gagal[] = 'baris '.($baris + 2).': varian tanpa induk dikenal';

                        continue;
                    }

                    $this->upsertVariant((int) $parentId, $row, $sku, $name);
                    $stats['varian']++;

                    continue;
                }

                if ($sku === '' && $name === '') {
                    $stats['dilewati']++;

                    continue;
                }

                $product = $this->upsertProduct($row, $sku, $name);
                if ($product === null) {
                    $stats['dilewati']++;
                    $gagal[] = 'baris '.($baris + 2).': produk tidak bisa dibuat ('.$sku.')';

                    continue;
                }

                $parentIds[$product->sku] = $product->id;
                $stats['produk']++;
            }
        });

        $pesan = "Impor selesai — produk: {$stats['produk']}, varian: {$stats['varian']}, dilewati: {$stats['dilewati']}.";

        if ($mode === 'sync' && $parentIds !== []) {
            // Mode sinkron: produk yang TIDAK ada di CSV dihapus permanen.
            // Foto ikut dibersihkan hanya bila tidak dipakai snapshot order.
            $sisa = Product::query()->whereNotIn('id', array_values($parentIds))->get();
            foreach ($sisa as $product) {
                $this->deleteProductFiles($product);
                $product->delete();
            }

            $pesan .= " Mode sinkron: {$sisa->count()} produk di luar CSV dihapus.";
        }

        if ($gagal !== []) {
            return redirect()->route('office.products.index')
                ->with('status', $pesan)
                ->with('error', implode(' · ', array_slice($gagal, 0, 10)).(count($gagal) > 10 ? ' · …' : ''));
        }

        return redirect()->route('office.products.index')->with('status', $pesan);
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

    /** @return array<int, string> */
    private function productRow(Product $product): array
    {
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
        ];
    }

    // ────────────────────────────── Impor

    /**
     * @param  array<string, string>  $row
     */
    private function upsertProduct(array $row, string $sku, string $name): ?Product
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

        // SKU = kunci impor. Tanpa SKU, nama dipakai sebagai kunci (template
        // sederhana boleh kosong di kolom sku).
        $product = $sku !== ''
            ? Product::query()->firstOrNew(['sku' => $sku])
            : Product::query()->firstOrNew(['name' => $attributes['name']]);

        $product->fill($attributes);

        if (! $product->exists) {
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
        }

        $product->save();

        $this->syncTags($product, (string) ($row['tags'] ?? ''));
        $this->syncImage($product, (string) ($row['gambar'] ?? ''), 'image_path');
        $this->syncImage($product, (string) ($row['deskripsi_gambar'] ?? ''), 'description_image_path');

        return $product->refresh();
    }

    /**
     * @param  array<string, string>  $row
     */
    private function upsertVariant(int $productId, array $row, string $sku, string $name): void
    {
        $attributes = [
            'product_id' => $productId,
            'name' => mb_substr($name !== '' ? $name : $sku, 0, 150),
            'availability' => $this->availability($row),
        ];

        $this->fillNumbers($attributes, $row);

        $variant = $sku !== ''
            ? ProductVariant::query()->firstOrNew(['sku' => $sku])
            : ProductVariant::query()->firstOrNew(['product_id' => $productId, 'name' => $attributes['name']]);

        // Varian berpindah induk saat SKU-nya sudah ada di produk lain: ikut
        // CSV (sumber kebenaran), bukan diam-diam menempel induk lama.
        $variant->fill($attributes);
        $variant->save();

        $this->syncImage($variant, (string) ($row['gambar'] ?? ''), 'image_path');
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
        $slug = $base;
        $i = 1;
        $candidate = $slug;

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

    private function deleteProductFiles(Product $product): void
    {
        $paths = array_filter([$product->image_path, $product->description_image_path]);

        foreach ($product->variants as $variant) {
            $paths[] = $variant->image_path;
        }

        foreach (array_filter($paths) as $path) {
            if (! Str::startsWith($path, 'products/')) {
                continue;
            }

            // Foto yang dibekukan di snapshot order masih dipakai halaman riwayat
            // pesanan, jadi berkasnya jangan dihapus.
            $dipakai = OrderItemSnapshot::query()
                ->where(fn ($q) => $q->where('product_image_path', $path)->orWhere('variant_image_path', $path))
                ->exists();
            if ($dipakai) {
                continue;
            }

            foreach (['app/private/', 'app/private/originals/'] as $prefix) {
                if (File::exists(storage_path($prefix.$path))) {
                    File::delete(storage_path($prefix.$path));
                }
            }
        }
    }
}
