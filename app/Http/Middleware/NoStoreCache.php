<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman admin: larang browser menyimpan halaman di bfcache/disk-cache.
 * Tanpa ini, tombol Back menampilkan snapshot lama dari memori browser —
 * data yang baru disimpan tidak terlihat sampai reload manual.
 * Halaman publik TIDAK memakai middleware ini (biar tetap cepat & ramah SEO).
 */
class NoStoreCache
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('Cache-Control', 'no-store, max-age=0, must-revalidate');
        $response->headers->set('Pragma', 'no-cache');

        return $response;
    }
}
