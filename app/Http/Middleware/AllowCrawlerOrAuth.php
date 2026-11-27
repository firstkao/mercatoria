<?php

namespace App\Http\Middleware;

use App\Services\Seo\Ga4EventService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Katalog publik untuk crawler, wajib login untuk manusia.
 *
 * PRD 8.8 (SEO) + PRD 7.2 (guest barrier): bot boleh membaca halaman katalog
 * dan detail produk supaya terindeks, manusia harus punya akun.
 *
 * PRD 8.8: crawler MESIN PENCARI hanya dapat pengecualian ini kalau lolos
 * verifikasi reverse + forward DNS (`is_verified_bot`). UA `Googlebot` palsu
 * diperlakukan sebagai manusia dan masuk ke dinding login. Bot AI/sosial
 * tetap boleh membaca katalog lewat UA (desain yang sudah dikunci test),
 * tapi tidak mendapat pengecualian ban IP (lihat EnforceIpBlacklist).
 *
 * Kebijakan aksesnya dihitung satu pintu di DetectBotCrawler::mayReadCatalog()
 * supaya route katalog lain (mis. halaman game di PublicSlugController)
 * memakai aturan yang sama.
 */
class AllowCrawlerOrAuth
{
    public function __construct(private DetectBotCrawler $crawler) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->crawler->mayReadCatalog($request)) {
            return $next($request);
        }

        if ($request->user() === null) {
            // PRD 38: manusia tanpa login dipantulkan ke dinding login.
            app(Ga4EventService::class)->track('guest_redirected_to_login', [
                'url_path' => '/'.$request->path(),
            ]);

            return redirect()->guest(route('login'));
        }

        return $next($request);
    }
}
