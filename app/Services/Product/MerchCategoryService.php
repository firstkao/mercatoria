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
     * supaya layak jadi kategori — produk tunggal tanpa pasangan tidak boleh jadi kategori.
     * (Umpan pemilik 5 Des: awalnya 3 → sempat 2 → akhirnya 5, karena total produk
     * ±3000 dan terus naik; kata yang cuma dipakai segelintir produk tidak layak
     * jadi kategori, terlalu granular.)
     */
    private const MIN_PRODUCTS_PER_CATEGORY = 5;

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
     * Sinkronisasi kategori untuk SEMUA produk aktif yang belum punya kategori
     * (merch_category_id null). Tiga fase:
     *
     *   1) Match keyword — kategori yang kuncinya cocok (nama + slug produk) langsung di-assign.
     *   2) Kategori baru — kata bersama yang dipakai >= MIN_PRODUCTS_PER_CATEGORY produk
     *      yang belum match dibuat jadi kategori, produknya ikut di-assign. Aturan anti-sampah
     *      (umpan pemilik 3 Des 2026 — dulu nama game & '[]' ikut masuk; nama game TETAP
     *      dilarang jadi kategori karena beda konteks, konfirmasi 5 Des):
     *        a) semua segmen `[...]` dibuang dari nama produk sebelum dipilah;
     *        b) nama/slug semua Game jadi stoplist;
     *        c) stoplist kata pengisi (set, vol, item, official, ...);
     *        d) keyword kategori baru = kata bersama itu saja.
     *   3) Sisa yang tetap tak berpasangan masuk kategori "Other" — tidak ada lagi produk
     *      yang menghilang dari semua tab kategori.
     *
     * Produk yang SUDAH punya kategori tidak disentuh (pilihan manual dihormati).
     *
     * Menulis ke DB — hanya dipanggil dari command / aksi POST admin, bukan dari GET.
     *
     * @return array{matched: int, created: int, othered: int, created_categories: array<int, string>}
     */
    public function autoGenerateFromProducts(): array
    {
        $categories = MerchCategory::all();
        $gameWords = $this->gameWordSet();

        $products = Product::query()
            // Draft IKUT: alur normal import massal = import (semua draft) →
            // kategorikan → isi harga → terbit. Filter is_active lama membuat
            // perintah ini tidak pernah melihat 2.947 produk hasil import
            // (kasus nyata 13 Des: 0/0/0). Hidden tetap ikut — kategorinya
            // arsip yang sah, hanya tidak tayang.
            ->whereNull('merch_category_id')
            ->get(['id', 'name', 'slug']);

        $result = ['matched' => 0, 'created' => 0, 'othered' => 0, 'created_categories' => []];

        if ($products->isEmpty()) {
            return $result;
        }

        $byId = $products->keyBy('id');
        $unmatched = [];

        // ── Fase 1: match keyword kategori yang sudah ada ──
        foreach ($products as $product) {
            $matched = null;
            foreach ($categories as $cat) {
                foreach ($cat->keywords ?? [] as $kw) {
                    $kw = trim((string) $kw);
                    if ($kw !== '' && (stripos($product->name, $kw) !== false || stripos((string) $product->slug, $kw) !== false)) {
                        $matched = $cat;
                        break 2;
                    }
                }
            }

            if ($matched) {
                $product->forceFill(['merch_category_id' => $matched->id])->save();
                $result['matched']++;

                continue;
            }

            $unmatched[$product->id] = $product;
        }

        // ── Fase 2: kategori baru dari kata bersama (>= 3 produk) ──
        $wordProducts = [];

        foreach ($unmatched as $product) {
            // Buang SEMUA segmen [...] (tag game di nama produk), lalu pilah kata.
            // Umpan pemilik 5 Des (ambang 3 → 2): kategori baru diambil dari NAMA
            // produk saja — slug tidak ikut, karena slug lama yang sudah beda dari
            // nama bisa menciptakan kategori sampah saat jumlah produk membesar.
            $cleanName = (string) preg_replace('/\[[^\]]*\]/u', ' ', $product->name);
            $words = preg_split('/[^\p{L}\p{N}]+/u', Str::lower($cleanName), -1, PREG_SPLIT_NO_EMPTY) ?: [];

            foreach (array_unique($words) as $word) {
                if (mb_strlen($word) < 3 || is_numeric($word)) {
                    continue;
                }
                if (isset($gameWords[$word]) || in_array($word, self::STOPWORDS, true)) {
                    continue;
                }
                $wordProducts[$word][$product->id] = true;
            }
        }

        foreach ($wordProducts as $word => $productIds) {
            if (count($productIds) < self::MIN_PRODUCTS_PER_CATEGORY) {
                continue;
            }

            $name = ucfirst($word);

            $category = $categories->firstWhere('name', $name);
            if ($category) {
                $keywords = array_values(array_unique(array_merge($category->keywords ?? [], [$word])));
                $category->update(['keywords' => $keywords]);
            } else {
                $baseSlug = Str::slug($name);
                $slug = $baseSlug;
                $i = 2;
                while (MerchCategory::where('slug', $slug)->exists()) {
                    $slug = $baseSlug.'-'.$i++;
                }

                $category = MerchCategory::create([
                    'name' => $name,
                    'slug' => $slug,
                    'priority' => (MerchCategory::max('priority') ?? 0) + 1,
                    'keywords' => [$word],
                ]);
                $categories->push($category);

                $result['created']++;
                $result['created_categories'][] = $name;
            }

            foreach (array_keys($productIds) as $productId) {
                if (isset($unmatched[$productId])) {
                    $byId[$productId]->forceFill(['merch_category_id' => $category->id])->save();
                    unset($unmatched[$productId]);
                }
            }
        }

        // ── Fase 3: sisa masuk Other ──
        if ($unmatched !== []) {
            $other = $categories->firstWhere('slug', 'other')
                ?? $categories->firstWhere('name', 'Other');

            if (! $other) {
                $other = MerchCategory::create([
                    'name' => 'Other',
                    'slug' => 'other',
                    'priority' => (MerchCategory::max('priority') ?? 0) + 1,
                    'keywords' => [],
                ]);
                $categories->push($other);
            }

            foreach (array_keys($unmatched) as $productId) {
                $byId[$productId]->forceFill(['merch_category_id' => $other->id])->save();
                $result['othered']++;
            }
        }

        return $result;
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
