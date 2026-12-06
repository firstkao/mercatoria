<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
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
            // log sebagai halaman bila slug-nya milik Page/PreorderPage (umpan pemilik 6 Des:
            // buka halaman-halaman & preorder-baru harus masuk log aktivitas).
            $slug = (string) $request->route('slug');
            if ($slug !== '' && \App\Models\Page::query()->where('slug', $slug)->exists()) {
                return ['action' => 'view_page', 'description' => 'Membuka halaman '.\Illuminate\Support\Str::headline($slug)];
            }

            if ($slug !== '' && \App\Models\PreorderPage::query()->where('slug', $slug)->exists()) {
                return ['action' => 'view_preorder', 'description' => 'Membuka halaman preorder'];
            }

            return ['action' => 'view_game_catalog', 'description' => 'Membuka katalog game'];
        }

        // Halaman CMS statis (page.tentang-kami, page.faq, …) + preorder-baru —
        // sebelumnya tidak tercatat sama sekali di log aktivitas.
        if (str_starts_with($routeName, 'page.')) {
            $slug = (string) ($request->route('slug') ?: str_replace('page.', '', $routeName));

            return ['action' => 'view_page', 'description' => 'Membuka halaman '.\Illuminate\Support\Str::headline($slug)];
        }

        if ($routeName === 'catalog.category') {
            return ['action' => 'view_merch_category', 'description' => 'Membuka kategori merch'];
        }

        if ($routeName === 'catalog.developer') {
            return ['action' => 'view_developer_catalog', 'description' => 'Membuka katalog developer'];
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

        // Detail Produk (lebih longgar)
        if (
            str_contains($routeName, 'product') && str_contains($routeName, 'show') ||
            preg_match('#/(products?|product)/[^/]+#', $path) ||
            $request->route('product') ||
            $request->route('slug')
        ) {
            $product = $request->route('product') ?? $request->route('slug');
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
