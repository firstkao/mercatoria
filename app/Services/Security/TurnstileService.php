<?php

namespace App\Services\Security;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TurnstileService
{
    /**
     * Verifikasi token Cloudflare Turnstile (PRD 8.1) — custom via Http::asForm() (AMANDEMEN).
     */
    public function verify(string $token, ?string $remoteIp = null): bool
    {
        $secret = (string) config('services.turnstile.secret');

        if ($secret === '') {
            return $this->missingSecret();
        }

        if ($token === '') {
            return false;
        }

        $response = Http::asForm()->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
            'secret' => $secret,
            'response' => $token,
            'remoteip' => $remoteIp,
        ]);

        return (bool) $response->json('success');
    }

    /**
     * Secret kosong. Production wajib blokir kecuali kewajiban dimatikan lewat
     * TURNSTILE_REQUIRED=false (env, recovery path) atau setting `turnstile_required`.
     *
     * env dibaca lebih dulu supaya admin masih bisa login saat secret lupa diisi:
     * tanpa itu, escape hatch di halaman setting ikut terkunci.
     */
    private function missingSecret(): bool
    {
        $required = $this->turnstileRequired();

        if (! app()->isProduction()) {
            Log::warning('Turnstile tidak dikonfigurasi — verifikasi dilewati (non-production).');

            return true;
        }

        if (! $required) {
            Log::warning('Turnstile tidak dikonfigurasi — kewajiban dimatikan lewat TURNSTILE_REQUIRED/setting turnstile_required.');

            return true;
        }

        Log::critical('Turnstile tidak dikonfigurasi di production — login/register diblokir.');

        return false;
    }

    /**
     * Override env (lewat config agar tahan config:cache) menang atas setting DB.
     */
    private function turnstileRequired(): bool
    {
        $override = config('services.turnstile.required');

        if ($override !== null && $override !== '') {
            return filter_var($override, FILTER_VALIDATE_BOOL);
        }

        return (bool) setting('turnstile_required', true);
    }
}
