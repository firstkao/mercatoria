<?php

namespace App\Services\Seo;

use App\Models\Developer;
use App\Models\Game;
use App\Models\Page;
use App\Models\PreorderPage;
use App\Models\Product;
use App\Services\Image\ImageOptimizerService;
use App\Services\Order\ShippingCalculatorService;
use Illuminate\Support\Facades\DB;

class SeoMetaService
{
    public function __construct(private ShippingCalculatorService $shipping) {}

    /**
     * Meta lengkap untuk halaman detail produk (P1 #24): override $seo global
     * + JSON-LD Product dengan offers. Dipakai Frontend\ProductController::show.
     *
     * @return array{seo: array<string, mixed>, jsonLd: array<string, mixed>}
     */
    public function forProduct(Product $product): array
    {
        $url = '/'.$product->game->slug.'/'.$product->slug;
        $image = ImageOptimizerService::url($product->image_path, 'compressed');

        $keywords = collect([
            $product->name,
            $product->game?->name,
            $product->developer?->name,
            $product->merchCategory?->name,
        ])->filter()->implode(', ');

        return [
            'seo' => [
                'title' => $product->name,
                'description' => $this->productDescription($product),
                'image' => $image ? url($image) : url('/logo.png'),
                'url' => url($url),
                'canonical' => url($url),
                'robots' => 'index, follow',
                'type' => 'product',
                'site_name' => config('app.name', 'MERCATORIA'),
                'locale' => 'id_ID',
                'keywords' => $keywords,
            ],
            'jsonLd' => $this->jsonLd($product),
        ];
    }

    /**
     * Meta untuk halaman katalog (game / kategori / developer / semua produk).
     * Tanpa JSON-LD Product — daftar produk cukup meta + breadcrumb.
     *
     * @return array<string, mixed>
     */
    public function forCatalog(string $title, string $description): array
    {
        return [
            'title' => $title,
            'description' => $description,
            'image' => url('/logo.png'),
            'url' => url()->current(),
            'canonical' => url()->current(),
            'robots' => 'index, follow',
            'type' => 'website',
            'site_name' => config('app.name', 'MERCATORIA'),
            'locale' => 'id_ID',
            'keywords' => '',
        ];
    }

    private function productDescription(Product $product): string
    {
        $subject = $product->game?->name
            ? 'merchandise '.$product->game->name
            : 'merchandise IP Tiongkok';

        return trim('Produk resmi '.$subject.': '.$product->name
            .'. Harga final dalam Rupiah, dibeli dari toko Tiongkok atas nama pembeli'
            .' lalu dikirim ke Indonesia oleh MERCATORIA.');
    }

    private function productPrice(Product $product): ?float
    {
        try {
            return (float) number_format($this->shipping->calculateItemShipping($product)['final_price_bersih'], 0, '', '');
        } catch (\Throwable) {
            return null;
        }
    }

    private function productAvailability(Product $product): string
    {
        $buyable = $product->isVariable()
            ? $product->hasBuyableVariant()
            : $product->availability === Product::AVAIL_TERSEDIA;

        return $buyable
            ? 'https://schema.org/InStock'
            : 'https://schema.org/OutOfStock';
    }

    /**
     * Meta tags dinamis + Open Graph + Twitter Card + JSON-LD (PRD 29).
     *
     * @return array<string, mixed>
     */
    public function meta(string $title, ?string $description = null, ?string $image = null): array
    {
        $description ??= 'MERCATORIA.';
        $image ??= url('/logo.png');
        $url = url()->current();

        return [
            'title' => $title,
            'description' => $description,
            'image' => $image,
            'url' => $url,
        ];
    }

    /**
     * JSON-LD: Organization + (opsional) Product (PRD 29).
     */
    public function jsonLd(?Product $product = null): array
    {
        $graph = [
            [
                '@type' => 'Organization',
                'name' => 'Mercatoria',
                'url' => url('/'),
                'logo' => url('/logo.png'),
            ],
        ];

        if ($product) {
            $url = '/'.$product->game->slug.'/'.$product->slug;
            $image = ImageOptimizerService::url($product->image_path, 'compressed');

            $productNode = [
                '@type' => 'Product',
                'name' => $product->name,
                'sku' => $product->sku,
                'url' => url($url),
            ];

            if ($image) {
                $productNode['image'] = url($image);
            }

            $price = $this->productPrice($product);

            if ($price !== null && $price > 0) {
                $productNode['offers'] = [
                    '@type' => 'Offer',
                    'price' => $price,
                    'priceCurrency' => 'IDR',
                    'availability' => $this->productAvailability($product),
                    'url' => url($url),
                ];
            }

            $graph[] = $productNode;

            $graph[] = [
                '@type' => 'BreadcrumbList',
                'itemListElement' => array_values(array_filter([
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => url('/')],
                    $product->game
                        ? ['@type' => 'ListItem', 'position' => 2, 'name' => $product->game->name, 'item' => url('/'.$product->game->slug)]
                        : null,
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $product->name],
                ])),
            ];
        } else {
            foreach (Product::query()->visible()->limit(5)->with('game')->get() as $p) {
                $graph[] = [
                    '@type' => 'Product',
                    'name' => $p->name,
                    'sku' => $p->sku,
                    'url' => url('/'.$p->game->slug.'/'.$p->slug),
                ];
            }
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    /**
     * Sitemap URL list (PRD 29: beranda + game + produk + halaman statis).
     * Tiap entri membawa lastmod (tanggal updated_at) supaya Google tahu
     * kapan halaman terakhir berubah dan memprioritaskan re-crawl.
     * Halaman kategori & developer hanya masuk jika memuat produk visible
     * (halaman katalog kosong tidak layak diindeks).
     *
     * @return array<string, array{path: string, lastmod: ?string}>
     */
    public function sitemapUrls(): array
    {
        $entries = [];
        $add = function (string $path, ?string $lastmod = null) use (&$entries): void {
            // Entri pertama menang; lastmod diisi bila belum ada.
            if (! isset($entries[$path]) || ($lastmod !== null && $entries[$path]['lastmod'] === null)) {
                $entries[$path] = ['path' => $path, 'lastmod' => $lastmod];
            }
        };

        $add('/');

        // Satu pass data produk: membangun entry produk + lastmod game + kategori game.
        $gameLastmod = [];
        $categoryLastmod = [];
        $products = Product::query()->visible()
            ->with(['game', 'merchCategory'])
            ->get(['slug', 'game_id', 'merch_category_id', 'updated_at']);

        foreach ($products as $product) {
            $gameSlug = $product->game?->slug;
            if ($gameSlug === null) {
                continue;
            }

            $lastmod = $product->updated_at?->toDateString();
            $add('/'.$gameSlug.'/'.$product->slug, $lastmod);
            $gameLastmod[$gameSlug] = max($gameLastmod[$gameSlug] ?? '', $lastmod ?? '');

            $categorySlug = $product->merchCategory?->slug;
            if ($categorySlug !== null) {
                $key = $gameSlug.'|'.$categorySlug;
                $categoryLastmod[$key] = max($categoryLastmod[$key] ?? '', $lastmod ?? '');
            }
        }

        foreach (Game::where('is_active', true)->get(['slug']) as $game) {
            $add('/'.$game->slug, ($gameLastmod[$game->slug] ?? '') !== '' ? $gameLastmod[$game->slug] : null);
        }

        foreach ($categoryLastmod as $key => $lastmod) {
            [$gameSlug, $categorySlug] = explode('|', $key);
            $add('/'.$gameSlug.'/kategori/'.$categorySlug, $lastmod ?: null);
        }

        // Developer punya halaman katalog jika punya produk visible (milik sendiri
        // atau lewat pivot game↔developer) — selaras kondisi CatalogController.
        $developerIds = Product::query()->visible()->pluck('developer_id')->filter()->unique()
            ->merge(DB::table('developer_game')
                ->whereIn('game_id', Product::query()->visible()->select('game_id'))
                ->pluck('developer_id'));

        foreach (Developer::query()
            ->where('is_active', true)
            ->whereIn('id', $developerIds)
            ->get(['slug', 'updated_at']) as $developer) {
            $add('/developer/'.$developer->slug, $developer->updated_at?->toDateString());
        }

        foreach (['tentang-kami', 'faq', 'cara-belanja', 'tnc', 'kebijakan-privasi'] as $slug) {
            $add('/'.$slug);
        }

        foreach (Page::where('status', 'publish')->get(['slug', 'updated_at']) as $page) {
            $add('/'.$page->slug, $page->updated_at?->toDateString());
        }

        // Semua PO publik ada di satu halaman /preorder-baru, bukan slug entri admin.
        $latestPreorder = PreorderPage::where('status', 'publish')->orderByDesc('updated_at')->first(['updated_at']);
        if ($latestPreorder !== null) {
            $add('/preorder-baru', $latestPreorder->updated_at?->toDateString());
        }

        return $entries;
    }
}
