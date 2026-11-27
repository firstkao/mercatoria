<?php

namespace App\Services\Product;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Order\ShippingCalculatorService;
use App\Services\Seo\Ga4EventService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * PRD 13.7: filter (tag, ketersediaan, rentang harga) & sort katalog/pencarian.
 */
class CatalogFilterService
{
    public const SORTS = ['relevansi', 'termurah', 'termahal', 'terpopuler', 'terbaru', 'abjad'];

    public function __construct(private ShippingCalculatorService $shipping) {}

    /**
     * @param  Builder<Product>  $query
     */
    public function apply(Builder $query, Request $request): Builder
    {
        // PRD 38: filter/sort dipakai → event terkait (queue session, ikut redirect).
        $ga4 = app(Ga4EventService::class);

        if ($request->filled('tag') || $request->filled('merch_category_id')
            || $request->filled('game_id') || $request->filled('developer_id')
            || $request->query('availability')) {
            $ga4->track('filter_applied', [
                'availability' => (string) $request->query('availability', ''),
                'tag' => (string) $request->query('tag', ''),
            ]);
        }

        if ($min = $this->amount($request->query('min_price')) ?: $this->amount($request->query('max_price'))) {
            $ga4->track('filter_price_applied', ['price' => (float) $min]);
        }

        if (in_array($request->query('sort'), self::SORTS, true)) {
            $ga4->track('sort_changed', ['sort' => (string) $request->query('sort')]);
        }

        if ($request->filled('page') && (int) $request->query('page') > 1) {
            $ga4->track('pagination_changed', ['page' => (int) $request->query('page')]);
        }

        if ($request->filled('tag')) {
            $query->whereHas('tags', fn (Builder $tq) => $tq->where('tags.slug', (string) $request->query('tag')));
        }

        // PRD 13.7: filter Ketersediaan — "Kosong" kini berfungsi: produk aktif
        // yang stoknya kosong (single kosong / variable tanpa varian tersedia).
        // Visibility (hanya bersetok) diterapkan di sini juga, karena caller
        // tidak lagi pre-apply scopeVisible untuk halaman katalog/search.
        $availability = $request->query('availability');

        if ($availability === Product::AVAIL_KOSONG) {
            $query->where('products.is_active', true)
                ->where(function (Builder $q) {
                    $q->where(function (Builder $single) {
                        $single->where('products.type', '!=', Product::TYPE_VARIABLE)
                            ->where('products.availability', Product::AVAIL_KOSONG);
                    })->orWhere(function (Builder $variable) {
                        $variable->where('products.type', Product::TYPE_VARIABLE)
                            ->whereDoesntHave('variants', fn (Builder $vq) => $vq
                                ->where('availability', Product::AVAIL_TERSEDIA)
                                ->where('price_rmb', '>', 0));
                    });
                });
        } else {
            $query->visible();
        }

        $min = $this->amount($request->query('min_price'));
        $max = $this->amount($request->query('max_price'));
        if ($min !== null || $max !== null) {
            // Harga final dihitung di PHP (bobot, ongkir & diskon aktif), bukan kolom SQL.
            $ids = (clone $query)->with(['game.defaultStore', 'store', 'variants'])->get()
                ->filter(function (Product $product) use ($min, $max) {
                    $price = $this->shipping->calculateItemShipping($product)['final_price_bersih'];

                    return ($min === null || $price >= $min) && ($max === null || $price <= $max);
                })
                ->pluck('id');
            $query->whereIn('products.id', $ids);
        }

        return $this->sort($query, $request->query('sort'));
    }

    /**
     * @param  Builder<Product>  $query
     */
    public function sort(Builder $query, mixed $sort): Builder
    {
        if ($sort === 'termurah' || $sort === 'termahal') {
            return $this->sortByDisplayedPrice($query, $sort === 'termurah');
        }

        return match ($sort) {
            // P1 audit (§13.7): "Relevansi" = urutan standar pencarian (match nama,
            // lalu id terbaru) — eksplisit di dropdown.
            'relevansi' => $query,
            'terpopuler' => $query->reorder('products.sold_count', 'desc')->orderByDesc('products.id'),
            'terbaru' => $query->reorder('products.id', 'desc'),
            'abjad' => $query->reorder('products.name')->orderBy('products.id'),
            default => $query,
        };
    }

    /**
     * P1 audit (§13.7): "Termurah/Termahal" harus mengurutkan HARGA TAYANG
     * (final_price_bersih varian termurah, termasuk ongkir & diskon aktif),
     * bukan kolom price_rmb induk yang bernilai 0 untuk produk variable.
     * Pola sama dengan filter rentang harga: hitung final di PHP lalu urutkan
     * dengan FIELD().
     */
    /**
     * @param  Builder<Product>  $query
     */
    private function sortByDisplayedPrice(Builder $query, bool $asc): Builder
    {
        $products = (clone $query)
            ->with(['game.defaultStore', 'store', 'variants'])
            ->get();

        $prices = $products->mapWithKeys(function (Product $product) {
            $price = $this->shipping->calculateItemShipping($product)['final_price_bersih'];

            if ($product->isVariable() && $product->variants->isNotEmpty()) {
                $price = $product->variants
                    ->map(fn (ProductVariant $v) => $this->shipping->calculateItemShipping($product, $v)['final_price_bersih'])
                    ->min();
            }

            return [$product->id => $price];
        });

        $ordered = $asc ? $prices->sort() : $prices->sortDesc();
        $ids = $ordered->keys()->all();

        if ($ids === []) {
            return $query;
        }

        // CASE lebih portable daripada MySQL FIELD() (test pakai sqlite).
        $cases = '';
        $bindings = [];
        foreach (array_values($ids) as $i => $id) {
            $cases .= 'WHEN ? THEN ? ';
            $bindings[] = (int) $id;
            $bindings[] = $i;
        }
        $bindings[] = count($ids);

        return $query->reorder()->orderByRaw(
            'CASE products.id '.$cases.' ELSE ? END',
            $bindings
        );
    }

    private function amount(mixed $value): ?float
    {
        return is_numeric($value) && (float) $value >= 0 ? (float) $value : null;
    }
}
