<?php

namespace App\Services\Security;

use App\Contracts\HostResolver;
use Illuminate\Support\Facades\Cache;

/**
 * PRD 8.8: crawler mesin pencari diverifikasi lewat reverse DNS + konfirmasi
 * forward DNS, bukan hanya User-Agent. UA bisa dipalsukan siapa saja.
 *
 * AI dan bot sosial sengaja tidak diverifikasi: mereka memang diizinkan membaca
 * katalog, tapi tidak mendapat pengecualian ban IP (lihat EnforceIpBlacklist).
 */
class CrawlerVerifier
{
    /**
     * Token User-Agent (huruf kecil) → domain PTR resmi yang sah.
     */
    private const DOMAINS = [
        'googlebot' => ['.googlebot.com', '.google.com'],
        'bingbot' => ['.search.msn.com'],
        'duckduckbot' => ['.duckduckgo.com'],
        'applebot' => ['.applebot.apple.com', '.apple.com'],
        'yandexbot' => ['.yandex.com', '.yandex.ru', '.yandex.net'],
        'baiduspider' => ['.baidu.com', '.baidu.jp'],
        'sogou' => ['.sogou.com'],
    ];

    public function __construct(private HostResolver $resolver) {}

    public function isEnabled(): bool
    {
        return (bool) setting('bot_verify_dns', true);
    }

    public function verify(string $userAgent, ?string $ip): bool
    {
        if (! $this->isEnabled() || $ip === null || $ip === '') {
            return false;
        }

        $domains = $this->domainsFor($userAgent);

        if ($domains === []) {
            return false;
        }

        $host = $this->confirmedHost($ip);

        if ($host === null) {
            return false;
        }

        foreach ($domains as $suffix) {
            if (str_ends_with($host, $suffix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    private function domainsFor(string $userAgent): array
    {
        $agent = strtolower($userAgent);

        foreach (self::DOMAINS as $token => $domains) {
            if (str_contains($agent, $token)) {
                return $domains;
            }
        }

        return [];
    }

    /**
     * Host PTR yang sudah dikonfirmasi balik oleh forward DNS. Hasil negatif
     * di-cache lebih pendek supaya gangguan DNS tidak mengunci crawler asli
     * terlalu lama, tapi juga tidak menembak DNS tiap request.
     */
    private function confirmedHost(string $ip): ?string
    {
        $key = 'crawler-verify:'.$ip;
        $cached = Cache::get($key);

        if ($cached !== null) {
            return $cached === '' ? null : $cached;
        }

        $host = $this->confirm($ip);

        Cache::put($key, $host ?? '', $host !== null ? now()->addHour() : now()->addMinutes(5));

        return $host;
    }

    private function confirm(string $ip): ?string
    {
        foreach ($this->resolver->reverse($ip) as $host) {
            $host = strtolower(rtrim(trim($host), '.'));

            if ($host === '') {
                continue;
            }

            foreach ($this->resolver->forward($host) as $forwarded) {
                if ($forwarded === $ip) {
                    return $host;
                }
            }
        }

        return null;
    }
}
