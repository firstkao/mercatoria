<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Game;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductView;
use App\Services\Image\ImageOptimizerService;
use App\Services\Order\ShippingCalculatorService;
use App\Services\Seo\Ga4EventService;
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

                    // PRD 38: kuota view habis terasa oleh user.
                    app(Ga4EventService::class)->track('view_limit_reached', [
                        'view_limit' => $total,
                        'product_slug' => $product->slug,
                    ]);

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

            // Varian tanpa harga (hasil impor yang belum diisi) tidak dijual —
            // tampilkan halaman dalam keadaan default, bukan harga Rp 0.
            if ($variant && $variant->price_rmb === null) {
                $variant = null;
            }
        }

        // Produk variable tanpa varian dipilih: harga awal = varian termurah
        // (harga level produk variable dipaksa 0 oleh admin — jangan dipakai untuk display).
        // Varian tanpa harga ikut disembunyikan dari rentang (ala WooCommerce).
        // Semua varian belum berharga → halaman tetap aman, harga menampilkan
        // "Harga menyusul" (bukan Rp 0) dan pembelian dimatikan.
        $priceRange = null;
        $tanpaHargaVarian = $product->isVariable()
            && $product->variants->isNotEmpty()
            && $product->variants->every(fn (ProductVariant $v) => $v->price_rmb === null);
        if ($tanpaHargaVarian) {
            $pricing = ['final_price_bersih' => 0, 'base_price_bersih' => 0, 'coins' => 0];
        } elseif ($product->isVariable() && ! $variant && $product->variants->isNotEmpty()) {
            $variantPricings = $product->variants
                ->filter(fn (ProductVariant $v) => $v->price_rmb !== null)
                ->map(fn (ProductVariant $v) => $this->shipping->calculateItemShipping($product, $v));
            $pricing = $variantPricings->sortBy('final_price_bersih')->first();

            // Range "Mulai dari Rp170.000 – Rp220.000" bila harga antar varian berbeda.
            $min = $variantPricings->min('final_price_bersih');
            $max = $variantPricings->max('final_price_bersih');
            if ((float) $min !== (float) $max) {
                $priceRange = [(float) $min, (float) $max];
            }
        } else {
            $pricing = $this->shipping->calculateItemShipping($product, $variant);
        }

        $variantOptions = $product->isVariable()
            ? $product->variants->filter(fn (ProductVariant $v) => $v->price_rmb !== null)->map(function (ProductVariant $v) use ($product): array {
                $p = $this->shipping->calculateItemShipping($product, $v);

                return [
                    'id' => $v->id,
                    'sku' => $v->sku,
                    'values' => $v->attributeValues->pluck('id')->map(fn ($id) => (int) $id)->all(),
                    'final_price' => format_rp($p['final_price_bersih']),
                    'base_price' => format_rp($p['base_price_bersih']),
                    // Koin ikut varian (1% harga final, sama dengan rumus saat order selesai).
                    'coins' => number_format(intdiv((int) $p['final_price_bersih'], 100), 0, ',', '.'),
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

        // PRD 13.12: 6 produk random dari game sama; bila kurang, isi dari
        // developer yang sama (lintas game) sampai 6.
        $relatedLimit = (int) setting('related_products_count', 6);
        $related = collect();

        if ($relatedLimit > 0) {
            $fromGame = Product::query()->visible()
                ->where('game_id', $game->id)
                ->where('id', '!=', $product->id)
                ->inRandomOrder()
                ->limit($relatedLimit)
                ->with(['game', 'tags'])
                ->get();

            $related = $fromGame;

            if ($related->count() < $relatedLimit && $product->developer_id) {
                $exclude = $related->pluck('id')->push($product->id);
                $fromDeveloper = Product::query()->visible()
                    ->where('developer_id', $product->developer_id)
                    ->whereNotIn('id', $exclude)
                    ->inRandomOrder()
                    ->limit($relatedLimit - $related->count())
                    ->with(['game', 'tags'])
                    ->get();

                $related = $related->concat($fromDeveloper);
            }
        }

        $seo = app(SeoMetaService::class)->forProduct($product);

        return view('frontend.product.show', [
            'game' => $game,
            'product' => $product,
            'buyable' => $buyable,
            'variant' => $variant,
            'pricing' => $pricing,
            'priceRange' => $priceRange,
            'variantOptions' => $variantOptions,
            'userState' => $userState,
            'kuotaViewUsed' => $viewUsage['used'] ?? null,
            'kuotaViewTotal' => $viewUsage['total'] ?? null,
            'related' => $related,
            'shipping' => $this->shipping,
            // PRD §52 v4.21: split box disembunyikan untuk semua Sócio (non-none).
            'isSocio' => Customer::where('user_id', auth()->id())
                ->whereNotNull('reseller_status')->where('reseller_status', '!=', 'none')->exists(),
            // P1 #24: meta og/twitter + JSON-LD Product/Offers/BreadcrumbList.
            'seo' => $seo['seo'],
            'jsonLd' => $seo['jsonLd'],
        ]);
    }
}
