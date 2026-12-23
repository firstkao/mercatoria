<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Vite;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan respons — anti clickjacking, anti sniffing, dan CSP bertahap.
 *
 * Kenapa CSP di sini masih memakai 'unsafe-inline'?
 * Seluruh view masih bergantung pada inline <script>/<style> (JSON-LD, snippet GA4,
 * ratusan atribut style=""), jadi nonce/hash belum bisa dipasang tanpa refactor
 * besar. Dengan 'unsafe-inline' proteksi XSS memang melemah, TAPI directive
 * object-src / base-uri / form-action / frame-ancestors tetap efektif menutup
 * vektor injeksi di luar XSS: clickjacking, pensubstitusian <base>, dan
 * pengiriman form ke domain asing.
 *
 * Kalau nanti inline sudah pindah ke aset, cukup ganti 'unsafe-inline' dengan
 * nonce per-request — daftar domain di bawah tidak perlu diubah.
 */
class SecurityHeaders
{
    /** Domain aset pihak ketiga yang aktif di aplikasi (lihat grep resources/views). */
    private const CSP = [
        'script-src' => [
            "'self'", "'unsafe-inline'",
            'https://cdn.jsdelivr.net',            // chart.js, bootstrap-icons
            'https://www.googletagmanager.com',    // GA4 gtag.js
            'https://www.google-analytics.com',    // GA4 fallback beacons
            'https://challenges.cloudflare.com',   // Turnstile widget
        ],
        'style-src' => [
            "'self'", "'unsafe-inline'",
            'https://fonts.googleapis.com',
            'https://cdn.jsdelivr.net',            // bootstrap-icons CSS
        ],
        'font-src' => [
            "'self'", 'data:',
            'https://fonts.gstatic.com',
            'https://cdn.jsdelivr.net',            // bootstrap-icons .woff2
        ],
        'img-src' => [
            "'self'", 'data:', 'blob:',
            'https://upload.wikimedia.org',        // logo BCA / QRIS
            'https://www.google-analytics.com',
            'https://www.googletagmanager.com',
            'https://cdn.jsdelivr.net',
        ],
        'connect-src' => [
            "'self'",
            'https://www.google-analytics.com',
            'https://*.google-analytics.com',
            'https://*.analytics.google.com',
            'https://www.googletagmanager.com',
            'https://challenges.cloudflare.com',   // Turnstile verifikasi
        ],
        'frame-src' => [
            "'self'",
            'https://challenges.cloudflare.com',   // Turnstile iframe
            'https://www.googletagmanager.com',
        ],
        'frame-ancestors' => ["'self'"],           // anti clickjacking
        'form-action' => ["'self'"],
        'base-uri' => ["'self'"],
        'object-src' => ["'none'"],
    ];

    /**
     * Nonce per-request. Belum dipakai sebagai sumber izin (script-src masih
     * 'unsafe-inline'), tapi sudah didaftarkan ke Vite supaya tag hasil build
     * membawa atribut nonce sejak sekarang. Saat migrasi nanti cukup ganti
     * 'unsafe-inline' menjadi "'nonce-…'" — tidak perlu menyentuh view lagi.
     */
    private function nonce(): string
    {
        if (! app()->bound('csp.nonce')) {
            app()->instance('csp.nonce', app(Vite::class)->useCspNonce());
        }

        return (string) app()->make('csp.nonce');
    }

    public function handle(Request $request, Closure $next): Response
    {
        $this->nonce();

        /** @var Response $response */
        $response = $next($request);

        // Tidak menimpa header yang sudah dipasang controller/middleware lain.
        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), magnetometer=(), gyroscope=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        // Mode Report-Only: browser HANYA melapor, tidak memblokir apa pun.
        // Dipakai untuk mengumpulkan pelanggaran nyata sebelum nonce ditegakkan.
        $reportOnly = (bool) config('security.csp_report_only', false);
        $headerName = $reportOnly ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy';

        if (! $response->headers->has('Content-Security-Policy')
            && ! $response->headers->has('Content-Security-Policy-Report-Only')) {
            $response->headers->set($headerName, $this->policy($reportOnly));
        }

        // HSTS hanya masuk akal (dan hanya sah) lewat HTTPS.
        if ($request->secure() && ! $response->headers->has('Strict-Transport-Security')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function policy(bool $reportOnly = false): string
    {
        $directives = self::CSP;

        // Endpoint pelapor hanya berguna pada mode Report-Only.
        if ($reportOnly) {
            $directives['report-uri'] = [route('csp.report')];
            $directives['report-to'] = ['csp-endpoint'];
        }

        // Vite dev server (HMR websocket + module fetch) hanya di lingkungan lokal.
        if (app()->environment('local', 'development', 'testing')) {
            $directives['script-src'][] = "'unsafe-eval'";
            $directives['connect-src'][] = 'ws://localhost:5173';
            $directives['connect-src'][] = 'http://localhost:5173';
            $directives['connect-src'][] = 'ws://127.0.0.1:5173';
            $directives['connect-src'][] = 'http://127.0.0.1:5173';
            $directives['script-src'][] = 'http://localhost:5173';
            $directives['script-src'][] = 'http://127.0.0.1:5173';
            $directives['style-src'][] = 'http://localhost:5173';
            $directives['style-src'][] = 'http://127.0.0.1:5173';
        }

        $parts = ['default-src' => ["'self'"]] + $directives;

        return collect($parts)
            ->map(fn (array $sources, string $name) => $name.' '.implode(' ', array_unique($sources)))
            ->implode('; ');
    }
}
