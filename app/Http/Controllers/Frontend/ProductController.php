<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Product;
use App\Models\ProductView;
use App\Models\ProductVariant;
use App\Services\Image\ImageOptimizerService;
use App\Services\Order\ShippingCalculatorService;
use App\Services\Seo\SeoMetaService;
use App\Services\Share\ShareReferralService;
use App\Services\User\UserStateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private ShippingCalculatorService $shipping,
        private UserStateService $userState,
    ) {}

    public function show(Request $request, Game $game, Product $product): View|RedirectResponse
    {
        abort_unless($product->game_id === $game->id && $product->is_active, 404);

        // PRD 9.5: pengunjung membuka link referral ?ref={kode} — koin ke
        // pemilik kode (IP unik per link, Indonesia saja).
        app(ShareReferralService::class)->track($request, $product);

        $user = $request->user();
        if ($user) {
            // PRD 7.9: Crush/Ex/ONS/Grace = 10x view produk. Kuota habis →
            // tidak boleh membuka produk baru (produk yang sudah pernah
            // dilihat tetap boleh dibuka ulang — tidak menambah hitungan).
            if ($this->userState->isViewLimited($user)) {
                $alreadyViewed = ProductView::query()
                    ->where('user_id', $user->id)
                    ->where('product_id', $product->id)
                    ->exists();

                if (! $alreadyViewed && $this->userState->remainingViews($user) <= 0) {
                    $total = (int) setting('view_limit', 10);

                    return redirect()
                        ->route('dashboard')
                        ->with('error', 'Kuota view produk kamu ('.$total.' produk) sudah habis. Melakukan pembelian akan mengembalikan state dan kuota view kamu.');
                }
            }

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

        $seo = app(SeoMetaService::class)->forProduct($product);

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
            // P1 #24: meta og/twitter + JSON-LD Product/Offers/BreadcrumbList.
            'seo' => $seo['seo'],
            'jsonLd' => $seo['jsonLd'],
        ]);
    }
}
