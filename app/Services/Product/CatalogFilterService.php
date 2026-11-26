<?php

namespace App\Services\Product;

use App\Services\Order\ShippingCalculatorService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * PRD 13.7: filter (tag, ketersediaan, rentang harga) & sort katalog/pencarian.
 */
class CatalogFilterService
{
    public const SORTS = ['termurah', 'termahal', 'terpopuler', 'terbaru', 'abjad'];

    public function __construct(private ShippingCalculatorService $shipping) {}

    public function apply(Builder $query, Request $request): Builder
    {
        if ($request->filled('tag')) {
            $query->whereHas('tags', fn (Builder $tq) => $tq->where('tags.slug', (string) $request->query('tag')));
        }

        // Katalog hanya berisi produk bersetok (Product::scopeVisible()), jadi filter "kosong"
        // memang tidak punya hasil. "tersedia" tidak perlu filter tambahan.
        if ($request->query('availability') === 'kosong') {
            $query->whereRaw('1 = 0');
        }

        $min = $this->amount($request->query('min_price'));
        $max = $this->amount($request->query('max_price'));
        if ($min !== null || $max !== null) {
            // Harga final dihitung di PHP (bobot, ongkir & diskon aktif), bukan kolom SQL.
            $ids = (clone $query)->with(['game.defaultStore', 'store', 'variants'])->get()
                ->filter(function ($product) use ($min, $max) {
                    $price = $this->shipping->calculateItemShipping($product)['final_price_bersih'];

                    return ($min === null || $price >= $min) && ($max === null || $price <= $max);
                })
                ->pluck('id');
            $query->whereIn('products.id', $ids);
        }

        return $this->sort($query, $request->query('sort'));
    }

    public function sort(Builder $query, mixed $sort): Builder
    {
        if ($sort === 'termurah' || $sort === 'termahal') {
            return $this->sortByDisplayedPrice($query, $sort === 'termurah');
        }

        return match ($sort) {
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
    private function sortByDisplayedPrice(Builder $query, bool $asc): Builder
    {
        $products = (clone $query)
            ->with(['game.defaultStore', 'store', 'variants'])
            ->get();

        $prices = $products->mapWithKeys(function ($product) {
            $price = $this->shipping->calculateItemShipping($product)['final_price_bersih'];

            if ($product->isVariable() && $product->variants->isNotEmpty()) {
                $price = $product->variants
                    ->map(fn ($v) => $this->shipping->calculateItemShipping($product, $v)['final_price_bersih'])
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
