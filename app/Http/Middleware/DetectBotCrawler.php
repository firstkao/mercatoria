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
}
