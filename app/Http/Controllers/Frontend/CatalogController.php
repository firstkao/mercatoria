<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Developer;
use App\Models\Game;
use App\Models\MerchCategory;
use App\Models\Product;
use App\Models\Tag;
use App\Services\Order\ShippingCalculatorService;
use App\Services\Product\CatalogFilterService;
use App\Services\Seo\SeoMetaService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function __construct(private ShippingCalculatorService $shipping) {}

    public function game(Request $request, Game $game): View
    {
        abort_unless($game->is_active, 404);

        return $this->renderCatalog($request, $game, null);
    }

    public function category(Request $request, Game $game, MerchCategory $category): View
    {
        abort_unless($game->is_active, 404);

        return $this->renderCatalog($request, $game, $category);
    }

    public function developer(Request $request, Developer $developer): View
    {
        abort_unless($developer->is_active, 404);

        // Produk milik developer ini, atau produk dari game yang dikerjakan developer ini (pivot game↔developer).
        $products = Product::query()
            ->visible()
            ->where(fn ($q) => $q->where('developer_id', $developer->id)
                ->orWhereHas('game.developers', fn ($gq) => $gq->where('developers.id', $developer->id)))
            ->with(['game.defaultStore', 'developer', 'tags', 'variants', 'store'])
            ->orderByDesc('products.id')
            ->tap(fn ($q) => app(CatalogFilterService::class)->apply($q, $request))
            ->paginate((int) setting('catalog_per_page', 30))
            ->withQueryString();
        $this->attachPriceIdr($products);

        return $this->catalogView($developer->name, $products, null, null, $developer);
    }

    public function allProducts(Request $request): View
    {
        $products = Product::query()
            ->visible()
            ->with(['game.defaultStore', 'developer', 'tags', 'variants', 'store'])
            ->orderByDesc('products.id')
            ->tap(fn ($q) => app(CatalogFilterService::class)->apply($q, $request))
            ->paginate((int) setting('catalog_per_page', 30))
            ->withQueryString();
        $this->attachPriceIdr($products);

        return $this->catalogView('Semua Produk', $products);
    }

    /**
     * @param  LengthAwarePaginator  $products
     */
    private function renderCatalog(Request $request, Game $game, ?MerchCategory $category): View
    {
        $products = Product::query()
            ->visible()
            ->where('game_id', $game->id)
            ->when($category, fn ($q) => $q->where('merch_category_id', $category->id))
            ->with(['game.defaultStore', 'developer', 'tags', 'variants', 'store'])
            ->orderByDesc('products.id')
            ->tap(fn ($q) => app(CatalogFilterService::class)->apply($q, $request))
            ->paginate((int) setting('catalog_per_page', 30))
            ->withQueryString();
        $this->attachPriceIdr($products);

        return $this->catalogView($game->name, $products, $game, $category);
    }

    /**
     * PRD 47.11 — customer cuma lihat harga final; dipasang di controller, bukan view.
     */
    private function attachPriceIdr($products): void
    {
        foreach ($products->getCollection() as $product) {
            $product->setAttribute('price_idr', $this->shipping->calculateItemShipping($product)['final_price_bersih']);
        }
    }

    private function catalogView(
        string $title,
        $products,
        ?Game $game = null,
        ?MerchCategory $activeCategory = null,
        ?Developer $developer = null
    ): View {
        // P1 #24: katalog punya meta sendiri, bukan fallback "MERCATORIA" kosong.
        $subject = $game?->name
            ? 'katalog merchandise '.$game->name.($activeCategory ? ' — '.$activeCategory->name : '')
            : ($developer?->name ? 'katalog merchandise dari '.$developer->name : 'katalog merchandise IP Tiongkok');

        $seo = app(SeoMetaService::class)->forCatalog(
            $title.' — MERCATORIA',
            ucfirst($subject).' resmi dalam Rupiah, dibeli dari toko Tiongkok dan dikirim ke Indonesia oleh MERCATORIA.'
        );

        return view('frontend.catalog.game', [
            'title' => $title,
            'products' => $products,
            'game' => $game,
            'developer' => $developer,
            'activeCategory' => $activeCategory,
            'games' => Game::where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug']),
            'categories' => MerchCategory::navList(),
            'bestOffers' => Product::query()->visible()
                ->whereNotNull('discount_amount')
                ->orderByDesc('discount_amount')
                ->limit((int) setting('best_offers_count', 5))
                ->with(['game.defaultStore', 'store', 'tags'])
                ->get(),
            // Hanya tag yang dipakai minimal 1 produk; tag kosong bikin filter terasa rusak.
            'tags' => Tag::whereHas('products')->orderBy('name')->get(),
            'shipping' => $this->shipping,
            'seo' => $seo,
        ]);
    }
}
