<?php

namespace App\Services\Seo;

use App\Models\Game;
use App\Models\Page;
use App\Models\PreorderPage;
use App\Models\Product;
use App\Services\Image\ImageOptimizerService;
use App\Services\Order\ShippingCalculatorService;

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
     * Sitemap URL list (PRD 29: game + produk + halaman statis).
     *
     * @return array<int, string>
     */
    public function sitemapUrls(): array
    {
        $urls = ['/'];

        foreach (Game::where('is_active', true)->get(['slug']) as $game) {
            $urls[] = '/'.$game->slug;
        }

        foreach (Product::query()->visible()->with('game')->get(['slug', 'game_id']) as $product) {
            if ($product->game) {
                $urls[] = '/'.$product->game->slug.'/'.$product->slug;
            }
        }

        foreach (['tentang-kami', 'faq', 'cara-belanja', 'tnc', 'kebijakan-privasi'] as $slug) {
            $urls[] = '/'.$slug;
        }

        foreach (Page::where('status', 'publish')->get(['slug']) as $page) {
            $urls[] = '/'.$page->slug;
        }

        foreach (PreorderPage::where('status', 'publish')->get(['slug']) as $page) {
            $urls[] = '/'.$page->slug;
        }

        return array_values(array_unique($urls));
    }
}
