<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Image\ImageOptimizerService;
use App\Services\Order\ShippingCalculatorService;
use App\Services\User\UserStateService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private ShippingCalculatorService $shipping,
        private UserStateService $userState,
    ) {}

    public function show(Request $request, Game $game, Product $product): View
    {
        abort_unless($product->game_id === $game->id && $product->is_active, 404);

        $user = $request->user();
        if ($user) {
            $this->userState->recordView($user, $product);
        }

        $product->load([
            'variants.attributeValues.attribute',
            'tags',
            'merchCategory',
            'game',
            'developer',
            'attributes.values',
        ]);

        // Halaman tetap 200 walau stok habis (tautan lama & SEO), tapi pembelian dimatikan.
        $buyable = $product->isVariable()
            ? $product->hasBuyableVariant()
            : $product->availability === Product::AVAIL_TERSEDIA;

        $variant = null;
        if ($request->filled('variant')) {
            $variant = $product->variants->firstWhere('id', (int) $request->query('variant'));
        }

        $pricing = $this->shipping->calculateItemShipping($product, $variant);

        $variantOptions = $product->isVariable()
            ? $product->variants->map(function (ProductVariant $v) use ($product): array {
                $p = $this->shipping->calculateItemShipping($product, $v);

                return [
                    'id' => $v->id,
                    'sku' => $v->sku,
                    'values' => $v->attributeValues->pluck('id')->map(fn ($id) => (int) $id)->all(),
                    'final_price' => format_rp($p['final_price_bersih']),
                    'base_price' => format_rp($p['base_price_bersih']),
                    'has_discount' => $v->hasActiveDiscount() || $product->hasActiveDiscount(),
                    'availability' => $v->availability,
                    'image' => $v->image_path ? ImageOptimizerService::fullUrl($v->image_path) : null,
                ];
            })->values()->all()
            : [];

        $userState = $user ? $this->userState->stateName($user) : null;
        $viewUsage = $user && $this->userState->isViewLimited($user)
            ? $this->userState->viewUsage($user)
            : null;

        $relatedLimit = (int) setting('related_products_count', 6);
        $related = $relatedLimit > 0
            ? Product::query()->visible()
                ->where('game_id', $game->id)
                ->where('id', '!=', $product->id)
                ->inRandomOrder()
                ->limit($relatedLimit)
                ->with(['game', 'tags'])
                ->get()
            : collect();

        return view('frontend.product.show', [
            'game' => $game,
            'product' => $product,
            'buyable' => $buyable,
            'variant' => $variant,
            'pricing' => $pricing,
            'variantOptions' => $variantOptions,
            'userState' => $userState,
            'kuotaViewUsed' => $viewUsage['used'] ?? null,
            'kuotaViewTotal' => $viewUsage['total'] ?? null,
            'related' => $related,
            'shipping' => $this->shipping,
        ]);
    }
}
