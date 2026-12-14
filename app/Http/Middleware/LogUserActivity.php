<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use App\Models\Game;
use App\Models\Page;
use App\Models\PreorderPage;
use App\Models\Product;
use App\Models\Tag;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class LogUserActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Hanya log user yang login + method GET
        if (auth()->check() && $request->isMethod('GET') && ! $request->ajax()) {
            $action = $this->detectAction($request);

            if ($action) {
                // Filter tag (?tag=slug) di halaman katalog/produk ikut dicatat
                // dengan NAMA tag-nya (keputusan desain: log harus spesifik).
                $tagSlug = (string) $request->query('tag');
                if ($tagSlug !== '' && (str_starts_with($action['action'], 'view_') || $action['action'] === 'search')) {
                    $tagName = Tag::query()->where('slug', $tagSlug)->value('name');
                    $action['description'] .= ' — tag: '.($tagName ?: $tagSlug);
                }

                ActivityLog::create([
                    'user_id' => auth()->id(),
                    'action' => $action['action'],
                    'description' => $action['description'],
                    'url' => $request->fullUrl(),
                    'ip_address' => $request->ip(),
                ]);
            }
        }

        return $response;
    }

    private function detectAction(Request $request): ?array
    {
        $path = $request->path();
        $routeName = $request->route()?->getName() ?? '';

        // Panel admin bukan konteks event user (GA4 admin lewat AdminLog).
        if ($path === 'office' || str_starts_with($path, 'office/')) {
            return null;
        }

        // File aset (foto produk/game/developer via /storage/*) bukan aktivitas
        // halaman (keputusan desain): tanpa ini, satu katalog dengan 20 foto
        // menghasilkan 20 baris log "Melihat produk: produk" — regex /product/
        // kena ke path /storage/product/....
        if ($routeName === 'storage.file' || $routeName === 'protected-images.show'
            || preg_match('#^storage/.+\.(?:jpe?g|png|webp|gif|avif|svg)$#i', $path)) {
            return null;
        }

        // Home
        if ($path === '/' || $routeName === 'home') {
            return [
                'action' => 'view_home',
                'description' => 'Membuka beranda',
            ];
        }

        // Katalog game / kategori merch / developer (PRD 13.8)
        if ($routeName === 'catalog.game') {
            // Catch-all juga melayani halaman CMS & preorder dinamis (slug arbitrer) —
            // log dengan JUDUL aslinya, bukan sekadar slug (keputusan desain:
            // buka halaman-halaman & preorder-baru harus masuk log aktivitas).
            $slug = (string) $request->route('slug');

            if ($slug !== '' && $page = Page::query()->where('slug', $slug)->first()) {
                return ['action' => 'view_page', 'description' => 'Membuka halaman '.$page->title];
            }

            if ($slug !== '' && $preorder = PreorderPage::query()->where('slug', $slug)->first()) {
                return ['action' => 'view_preorder', 'description' => 'Membuka halaman preorder: '.$preorder->title];
            }

            // Nama game ikut tercatat — dulu cuma "Membuka katalog game" tanpa ambe
            // tahu game mana yang dibuka.
            if ($slug !== '' && $game = Game::query()->where('slug', $slug)->first()) {
                return ['action' => 'view_game_catalog', 'description' => 'Membuka katalog game: '.$game->name];
            }

            return ['action' => 'view_game_catalog', 'description' => 'Membuka katalog game'];
        }

        // Halaman CMS statis (page.tentang-kami, page.faq, …) — judul asli dari DB
        // (mis. "Cara Belanja"), bukan hasil headline dari slug.
        if (str_starts_with($routeName, 'page.')) {
            $slug = (string) ($request->route('slug') ?: str_replace('page.', '', $routeName));

            // preorder-baru = halaman preorder (bukan CMS): pakai judul banner terbaru.
            if ($slug === 'preorder-baru') {
                $title = PreorderPage::query()->orderByDesc('id')->value('title') ?? 'Pre-order Baru';

                return ['action' => 'view_preorder', 'description' => 'Membuka halaman preorder: '.$title];
            }

            $title = Page::query()->where('slug', $slug)->value('title') ?? Str::headline($slug);

            return ['action' => 'view_page', 'description' => 'Membuka halaman '.$title];
        }

        if ($routeName === 'catalog.category') {
            $category = $request->route('category');
            $game = $request->route('game');

            return ['action' => 'view_merch_category', 'description' => 'Membuka kategori merch: '
                .($category ? $category->name : '').($game ? ' — '.$game->name : '')];
        }

        if ($routeName === 'catalog.developer') {
            $developer = $request->route('developer');

            return ['action' => 'view_developer_catalog', 'description' => 'Membuka katalog developer: '
                .($developer ? $developer->name : '')];
        }

        if ($routeName === 'catalog.all') {
            return ['action' => 'view_catalog', 'description' => 'Membuka semua produk'];
        }

        // Keranjang & checkout (PRD 38 transaksi)
        if ($routeName === 'cart.index') {
            return ['action' => 'view_cart', 'description' => 'Membuka keranjang'];
        }

        if ($routeName === 'checkout.show') {
            return ['action' => 'begin_checkout', 'description' => 'Membuka halaman checkout'];
        }

        // Order (PRD 38 order)
        if (in_array($routeName, ['orders.index', 'profile.orders'], true)) {
            return ['action' => 'view_orders', 'description' => 'Membuka daftar order'];
        }

        if ($routeName === 'orders.show' || str_contains($routeName, 'order') && str_contains($routeName, 'show')) {
            return ['action' => 'view_order_detail', 'description' => 'Membuka detail order'];
        }

        // Koin/voucher/undang (PRD 38 koin)
        if (in_array($routeName, ['profile.coins'], true)) {
            return ['action' => 'view_koin_saya', 'description' => 'Membuka Koin Saya'];
        }

        if (in_array($routeName, ['profile.wallet'], true)) {
            return ['action' => 'view_wallet', 'description' => 'Membuka dompet'];
        }

        if (in_array($routeName, ['profile.referral'], true)) {
            return ['action' => 'view_undang_teman', 'description' => 'Membuka Undang Teman'];
        }

        if (str_contains($routeName, 'voucher') && str_contains($routeName, 'index')) {
            return ['action' => 'view_voucher', 'description' => 'Membuka voucher'];
        }

        // Katalog
        if (
            str_contains($path, 'catalog') ||
            in_array($routeName, ['products.index', 'catalog', 'shop']) ||
            $path === 'products'
        ) {
            return [
                'action' => 'view_catalog',
                'description' => 'Membuka katalog produk',
            ];
        }

        // Detail Produk — ambil NAMA aslinya (mis. "[ARKNIGHTS] Dreamland Series
        // Shikishi Board"), bukan slug mentah dari URL.
        if (
            str_contains($routeName, 'product') && str_contains($routeName, 'show') ||
            preg_match('#/(products?|product)/[^/]+#', $path) ||
            $request->route('product') ||
            $request->route('slug')
        ) {
            $product = $request->route('product') ?? $request->route('slug');

            if (is_string($product) && $product !== '') {
                $product = Product::query()->where('slug', $product)->first() ?? $product;
            }

            $name = is_object($product) ? ($product->name ?? $product->slug ?? 'produk') : ($product ?? 'produk');

            return [
                'action' => 'view_product',
                'description' => 'Melihat produk: '.$name,
            ];
        }

        // Search
        if ($request->filled('q') || str_contains($path, 'search') || $routeName === 'search') {
            return [
                'action' => 'search',
                'description' => 'Mencari: '.($request->q ?? ''),
            ];
        }

        return null;
    }
}
