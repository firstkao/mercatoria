<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Katalog publik untuk crawler, wajib login untuk manusia.
 *
 * PRD 8.8 (SEO) + PRD 7.2 (guest barrier): bot boleh membaca halaman katalog
 * dan detail produk supaya terindeks, manusia harus punya akun.
 */
class AllowCrawlerOrAuth
{
    public function __construct(private DetectBotCrawler $crawler) {}

    public function handle(Request $request, Closure $next): Response
    {
        // DetectBotCrawler global sudah menandai is_bot; fallback hitung ulang
        // supaya middleware ini tetap benar bila dipakai tanpa pipeline web.
        $isBot = (bool) ($request->attributes->get('is_bot') ?? $this->crawler->isCrawler($request));

        if ($isBot) {
            return $next($request);
        }

        if ($request->user() === null) {
            return redirect()->guest(route('login'));
        }

        return $next($request);
    }
}
