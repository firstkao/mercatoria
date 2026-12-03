<?php

namespace App\Services\Product;

use App\Models\Game;
use App\Models\MerchCategory;
use App\Models\Product;
use Illuminate\Support\Str;

class MerchCategoryService
{
    /**
     * Kata harus dipakai minimal N produk yang tidak match kategori manapun
     * supaya layak jadi kategori — nama unik satu produk tidak boleh jadi kategori.
     */
    private const MIN_PRODUCTS_PER_CATEGORY = 3;

    /**
     * Kata pengisi nama produk yang terlalu umum — tidak layak jadi kategori
     * walau muncul di banyak produk (umpan: hasil generate penuh kata sampah).
     */
    private const STOPWORDS = [
        'set', 'vol', 'item', 'merch', 'goods', 'official', 'original',
        'limited', 'size', 'type', 'edition', 'edisi', 'spesial', 'special',
        'series', 'ver', 'type-a', 'collection', 'box', 'bundle', 'random',
    ];

    /**
     * Resolve slug kategori berdasarkan nama produk.
     * Fallback: slug yang dikirim → 'other'.
     */
    public function resolveSlug(string $name, ?string $slug = null): string
    {
        return MerchCategory::matchFor($name, $slug ?? '')->slug
            ?? $slug
            ?? 'other';
    }

    /**
     * Scan produk aktif yang belum cocok kategori manapun dan buat kategori otomatis.
     *
     * Aturan hasil umpan pemilik 3 Des 2026 (hasil lama aneh: nama game & '[]' ikut masuk):
     *   1) Tag game `[...]` dibuang dari nama produk sebelum dipilah.
     *   2) Nama/slug game tidak boleh jadi kategori maupun keyword.
     *   3) Kata kandidat harus dipakai >= MIN_PRODUCTS_PER_CATEGORY produk —
     *      nama unik satu produk tidak jadi kategori.
     *   4) Keyword kategori baru = kata bersama itu saja (bukan semua kata nama produk).
     *
     * Menulis ke DB — hanya dipanggil dari command / aksi POST admin, bukan dari GET.
     *
     * @return int jumlah kategori baru yang dibuat
     */
    public function autoGenerateFromProducts(): int
    {
        $gameWords = $this->gameWordSet();

        $categories = MerchCategory::all();
        $products = Product::query()->where('is_active', true)->select('id', 'name')->get();

        $wordProducts = []; // kata => [product_id => true]

        foreach ($products as $product) {
            $matched = false;
            foreach ($categories as $cat) {
                foreach ($cat->keywords ?? [] as $kw) {
                    $kw = trim((string) $kw);
                    if ($kw !== '' && stripos($product->name, $kw) !== false) {
                        $matched = true;
                        break 2;
                    }
                }
            }

            if ($matched) {
                continue;
            }

            // Buang SEMUA segmen [...] (tag game di nama produk), lalu pilah kata.
            $cleanName = (string) preg_replace('/\[[^\]]*\]/u', ' ', $product->name);
            $words = preg_split('/[^\p{L}\p{N}]+/u', Str::lower($cleanName), -1, PREG_SPLIT_NO_EMPTY) ?: [];

            foreach (array_unique($words) as $word) {
                if (mb_strlen($word) < 3 || is_numeric($word)) {
                    continue;
                }
                if (isset($gameWords[$word])) {
                    continue; // nama game tidak boleh jadi kategori
                }
                if (in_array($word, self::STOPWORDS, true)) {
                    continue;
                }
                $wordProducts[$word][$product->id] = true;
            }
        }

        $autoCreated = 0;

        foreach ($wordProducts as $word => $productIds) {
            if (count($productIds) < self::MIN_PRODUCTS_PER_CATEGORY) {
                continue;
            }

            $name = ucfirst($word);

            $existing = $categories->firstWhere('name', $name);
            if ($existing) {
                $keywords = array_values(array_unique(array_merge($existing->keywords ?? [], [$word])));
                $existing->update(['keywords' => $keywords]);

                continue;
            }

            $baseSlug = Str::slug($name);
            $slug = $baseSlug;
            $i = 2;
            while (MerchCategory::where('slug', $slug)->exists()) {
                $slug = $baseSlug.'-'.$i++;
            }

            $categories->push(MerchCategory::create([
                'name' => $name,
                'slug' => $slug,
                'priority' => (MerchCategory::max('priority') ?? 0) + 1,
                'keywords' => [$word],
            ]));
            $autoCreated++;
        }

        return $autoCreated;
    }

    /**
     * Semua kata (≥2 huruf) dari nama + slug semua game — dipakai sebagai stoplist
     * supaya nama game tidak pernah jadi kategori/keyword.
     *
     * @return array<string, true>
     */
    private function gameWordSet(): array
    {
        $words = [];

        foreach (Game::query()->get(['id', 'name', 'slug']) as $game) {
            $parts = preg_split('/[^\p{L}\p{N}]+/u', Str::lower($game->name.' '.$game->slug), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            foreach ($parts as $part) {
                if (mb_strlen($part) >= 2) {
                    $words[$part] = true;
                }
            }
        }

        return $words;
    }
}
