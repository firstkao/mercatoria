<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Perbolehkan admin dan assistant
        if (! $user?->isAdmin() && ! $user?->isAssistant()) {
            abort(403);
        }

        // Jika user assistant, cek apakah halaman yang diakses bukan produk
        // Jika bukan produk, arahkan kembali ke halaman produk
        if ($user?->isAssistant()) {
            $isProductRoute = str_contains($request->url(), ['products', 'product', 'variant'])
                || str_contains($request->server('HTTP_REFERER') ?? '', ['products', 'product'])
                || $request->is('office/products*')
                || $request->is('office/product*');

            if (! $isProductRoute) {
                return redirect()->route('office.products.index')
                    ->with('error', 'Menu ini tidak dapat diakses oleh role Assistant.');
            }
        }

        return $next($request);
    }
}
