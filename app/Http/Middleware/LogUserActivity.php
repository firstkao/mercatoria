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
        if (auth()->check() && $request->isMethod('GET') && !$request->ajax()) {
            $action = $this->detectAction($request);

            if ($action) {
                ActivityLog::create([
                    'user_id'     => auth()->id(),
                    'action'      => $action['action'],
                    'description' => $action['description'],
                    'url'         => $request->fullUrl(),
                    'ip_address'  => $request->ip(),
                ]);
            }
        }

        return $response;
    }

    private function detectAction(Request $request): ?array
{
    $path = $request->path();
    $routeName = $request->route()?->getName() ?? '';

    // Home
    if ($path === '/' || $routeName === 'home') {
        return [
            'action' => 'view_home',
            'description' => 'Membuka beranda',
        ];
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
            'description' => 'Melihat produk: ' . $name,
        ];
    }

    // Search
    if ($request->filled('q') || str_contains($path, 'search') || $routeName === 'search') {
        return [
            'action' => 'search',
            'description' => 'Mencari: ' . ($request->q ?? ''),
        ];
    }

    return null;
}
}