<?php

namespace App\Http\Middleware;

use App\Services\Security\CrawlerVerifier;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DetectBotCrawler
{
    public function __construct(private CrawlerVerifier $verifier) {}

    /**
     * PRD 8.8: daftar bot whitelist (search engine, AI, social preview).
     *
     * @var array<int, string>
     */
    private const CRAWLERS_SEARCH = ['Googlebot', 'Bingbot', 'YandexBot', 'Baiduspider', 'DuckDuckBot', 'Sogou'];

    private const CRAWLERS_AI = ['GPTBot', 'ChatGPT-User', 'OAI-SearchBot', 'ClaudeBot', 'anthropic-ai', 'PerplexityBot'];

    private const CRAWLERS_SOCIAL = ['facebookexternalhit', 'Twitterbot', 'WhatsApp', 'Pinterestbot', 'LinkedInBot'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->isCrawler($request)) {
            $request->attributes->set('is_bot', true);

            // PRD 8.8: baru dianggap crawler tepercaya kalau reverse DNS cocok
            // dengan domain resmi dan forward DNS mengembalikan IP yang sama.
            if ($this->verifier->verify((string) $request->userAgent(), get_real_ip($request))) {
                $request->attributes->set('is_verified_bot', true);
            }
        }

        return $next($request);
    }

    public function isCrawler(Request $request): bool
    {
        $agent = strtolower((string) $request->userAgent());

        $crawlers = [];

        if ((bool) setting('bot_whitelist_search', true)) {
            $crawlers = [...$crawlers, ...self::CRAWLERS_SEARCH];
        }

        if ((bool) setting('bot_whitelist_ai', true)) {
            $crawlers = [...$crawlers, ...self::CRAWLERS_AI];
        }

        if ((bool) setting('bot_whitelist_social', true)) {
            $crawlers = [...$crawlers, ...self::CRAWLERS_SOCIAL];
        }

        foreach ($crawlers as $crawler) {
            if (str_contains($agent, strtolower($crawler))) {
                return true;
            }
        }

        return false;
    }

    /**
     * PRD 8.8 + 7.2: bolehkah request ini membaca katalog tanpa login?
     *
     * - Crawler pencarian: hanya jika lolos verifikasi reverse + forward DNS.
     * - Bot AI/sosial: boleh lewat UA (desain yang dikunci test), tanpa
     *   pengecualian ban IP.
     * - Klaim mesin pencari tanpa bukti DNS = manusia → dinding login.
     */
    public function mayReadCatalog(Request $request): bool
    {
        if ($request->attributes->get('is_verified_bot')) {
            return true;
        }

        if (! (bool) ($request->attributes->get('is_bot') ?? $this->isCrawler($request))) {
            return false;
        }

        if ($this->isSearchCrawler($request)) {
            return (bool) ($request->attributes->get('is_verified_bot')
                ?? $this->verifier->verify((string) $request->userAgent(), get_real_ip($request)));
        }

        return true;
    }

    /**
     * PRD 8.8: token crawler mesin pencari. Ini satu-satunya kelompok yang
     * wajib lolos verifikasi DNS sebelum mendapat pengecualian apa pun —
     * UA `Googlebot` palsu tidak boleh menembus guest barrier katalog.
     */
    public function isSearchCrawler(Request $request): bool
    {
        if (! (bool) setting('bot_whitelist_search', true)) {
            return false;
        }

        $agent = strtolower((string) $request->userAgent());

        foreach (self::CRAWLERS_SEARCH as $crawler) {
            if (str_contains($agent, strtolower($crawler))) {
                return true;
            }
        }

        return false;
    }
}
