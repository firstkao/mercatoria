<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\HeroSlide;
use App\Models\Product;
use App\Services\Order\ShippingCalculatorService;
use App\Services\Seo\SeoMetaService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private SeoMetaService $seo,
        private ShippingCalculatorService $shipping,
    ) {}

    /**
     * Landing (PRD 40): Top Promo Bar · Hero · Jelajahi Game · Merch Baru · Footer.
     */
    public function index(Request $request): View
    {
        $games = Game::where('is_active', true)->orderBy('name')->get();
        $products = Product::query()->visible()
            ->with(['game.defaultStore', 'store', 'tags', 'variants'])
            ->orderByDesc('id')
            ->limit(14)
            ->get();

        // PRD 40.5 Penawaran Terbaik — produk diskon.
        $bestOffers = Product::query()->visible()
            ->whereNotNull('discount_amount')
            ->orderByDesc('discount_amount')
            ->limit((int) setting('best_offers_count', 5))
            ->with(['game.defaultStore', 'store', 'tags', 'variants'])
            ->get();

        // PRD 47.11: customer cuma lihat harga final (final_price_bersih).
        // Variable: harga varian termurah (induk price_rmb = 0), bukan harga level produk.
        foreach ([$products, $bestOffers] as $set) {
            foreach ($set as $product) {
                $product->setAttribute('price_idr', $this->shipping->displayPriceIdr($product));
            }
        }

        // Range harga min-maks varian (tampilan "Rp50.000 – Rp190.000") bila harga varian berbeda.
        foreach ($products as $product) {
            if ($product->variants->count() < 2) {
                continue;
            }

            $prices = $product->variants->map(
                fn ($variant) => (float) $this->shipping->calculateItemShipping($product, $variant)['final_price_bersih']
            );

            if ($prices->min() !== $prices->max()) {
                $product->setAttribute('price_min', $prices->min());
                $product->setAttribute('price_max', $prices->max());
            }
        }

        // PRD 40.2 Hero Carousel — struktur {image, url} terurut sort_order.
        $heroSlides = HeroSlide::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (HeroSlide $slide) => [
                'image' => $slide->image,
                'url' => $slide->url,
            ])
            ->values();

        // PRD 8.8: crawler dapat varian ringan (tanpa JS interaktif) dengan konten SEO utuh.
        $view = $request->attributes->get('is_bot')
            ? 'frontend.home.bot'
            : 'frontend.home.index';

        return view($view, [
            'games' => $games,
            'products' => $products,
            'bestOffers' => $bestOffers,
            'heroSlides' => $heroSlides,
            // SEO: judul & deskripsi beranda diatur admin (Settings → SEO), biar
            // copy hasil pencarian bisa dipoles tanpa ganti kode.
            'seo' => $this->seo->meta(
                setting('seo_home_title') ?: 'MERCATORIA',
                setting('seo_home_description') ?: 'MERCATORIA — merchandise resmi IP favoritmu dibeli dari toko Tiongkok dengan harga final dalam Rupiah (ongkir & bea termasuk), dikirim sampai Indonesia.'
            ),
            'jsonLd' => $this->seo->jsonLd(),
        ]);
    }

    public function sitemap(): Response
    {
        $urls = collect($this->seo->sitemapUrls())
            ->map(fn (array $entry) => '<url><loc>'.e(url($entry['path'])).'</loc>'
                .($entry['lastmod'] !== null && $entry['lastmod'] !== '' ? '<lastmod>'.e($entry['lastmod']).'</lastmod>' : '')
                .'</url>')
            ->implode('');

        return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$urls.'</urlset>', 200)
            ->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        // Area privat + halaman tanpa nilai hasil pencarian (login, reset, 2FA, pencarian tipis).
        $disallow = ['/office', '/cart', '/checkout', '/profile', '/profile/orders', '/search', '/login', '/register', '/password', '/2fa', '/verify-email'];

        $content = "User-agent: *\n"
            .collect($disallow)->map(fn (string $path) => 'Disallow: '.$path)->implode("\n")."\n";

        // Baris tambahan dari admin (Settings → SEO, satu "Disallow: /path" per baris).
        foreach (preg_split('/\R/', (string) setting('seo_robots_extra', '')) as $line) {
            $line = trim((string) $line);
            if ($line !== '' && preg_match('#^(?:Disallow|Allow): /\S*$#', $line) === 1) {
                $content .= $line."\n";
            }
        }

        $content .= "\n".'Sitemap: '.url('/sitemap.xml')."\n";

        return response($content, 200)->header('Content-Type', 'text/plain');
    }
}
