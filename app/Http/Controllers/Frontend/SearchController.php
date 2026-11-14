<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Developer;
use App\Models\Game;
use App\Models\MerchCategory;
use App\Models\Product;
use App\Models\Tag;
use App\Services\Order\ShippingCalculatorService;
use App\Services\Product\ProductSearchService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __construct(
        private ProductSearchService $search,
        private ShippingCalculatorService $shipping,
    ) {}

    public function index(Request $request): View
    {
        $q = (string) $request->query('q', '');
        $filters = [
            'game_id' => $request->query('game_id'),
            'developer_id' => $request->query('developer_id'),
            'merch_category_id' => $request->query('merch_category_id'),
            'tag' => $request->query('tag'),
        ];

        $activeFilters = array_filter($filters);
        $perPage = (int) setting('catalog_per_page', 30);

        // Tanpa keyword & tanpa filter: jangan tampilkan semua produk.
        $hasCriteria = trim($q) !== '' || $activeFilters !== [];

        $results = $hasCriteria
            ? $this->search->search($q, $activeFilters, $perPage, $request)
            : new LengthAwarePaginator([], 0, $perPage, 1, ['path' => $request->url()]);

        $matchedVariants = collect($results->items())
            ->mapWithKeys(function (Product $product) use ($q) {
                if ($q === '') {
                    return [$product->id => null];
                }

                $variant = $product->variants
                    ->first(fn ($v) => str_contains(mb_strtolower($v->name), mb_strtolower($q))
                        || str_contains(mb_strtolower($v->sku), mb_strtolower($q)));

                return [$product->id => $variant];
            });

        return view('frontend.search.index', [
            'q' => $q,
            'hasCriteria' => $hasCriteria,
            'results' => $results,
            'matchedVariants' => $matchedVariants,
            'games' => Game::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'developers' => Developer::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'categories' => MerchCategory::navList(),
            'tags' => Tag::whereHas('products')->orderBy('name')->get(),
            'filters' => $filters,
            'shipping' => $this->shipping,
        ]);
    }
}
