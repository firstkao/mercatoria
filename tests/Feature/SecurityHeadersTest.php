<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Security headers (CSP bertahap)
|--------------------------------------------------------------------------
| Header dipasang global lewat App\Http\Middleware\SecurityHeaders pada grup
| "web", jadi cukup satu route ringan untuk membuktikan semuanya terkirim.
*/

test('respons web memuat seluruh header keamanan wajib', function () {
    $response = $this->get('/login');

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');

    expect($response->headers->get('Permissions-Policy'))
        ->toContain('camera=()')
        ->toContain('microphone=()')
        ->toContain('geolocation=()');
});

test('content security policy memuat directive pengunci domain', function () {
    $csp = $this->get('/login')->headers->get('Content-Security-Policy');

    expect($csp)->toBeString()->not->toBeEmpty()
        ->and($csp)->toContain("default-src 'self'")
        // anti clickjacking & pembajakan form/base/plugin
        ->and($csp)->toContain("frame-ancestors 'self'")
        ->and($csp)->toContain("form-action 'self'")
        ->and($csp)->toContain("base-uri 'self'")
        ->and($csp)->toContain("object-src 'none'")
        // aset pihak ketiga yang benar-benar dipakai aplikasi
        ->and($csp)->toContain('https://cdn.jsdelivr.net')
        ->and($csp)->toContain('https://fonts.googleapis.com')
        ->and($csp)->toContain('https://challenges.cloudflare.com')
        ->and($csp)->toContain('https://www.googletagmanager.com');
});

test('directive pengunci tidak membuka wildcard apa pun', function () {
    $csp = $this->get('/login')->headers->get('Content-Security-Policy');

    expect($csp)->not->toContain("object-src 'unsafe-inline'")
        ->and($csp)->not->toContain("frame-ancestors *")
        ->and($csp)->not->toContain('object-src *')
        ->and($csp)->not->toContain('form-action *');
});

test('csp tidak menambahkan izin dev server di luar lingkungan pengembangan', function () {
    // Middleware menambah unsafe-eval + localhost:5173 hanya saat env testing/local
    // supaya Vite HMR jalan; di production keduanya harus hilang.
    $this->app->detectEnvironment(fn () => 'production');

    $csp = $this->get('/login')->headers->get('Content-Security-Policy');

    expect($csp)->not->toContain('unsafe-eval')
        ->and($csp)->not->toContain('localhost:5173')
        ->and($csp)->toContain("frame-ancestors 'self'");
});

test('halaman publik lain ikut membawa csp', function () {
    foreach (['/login', '/register', '/forgot-password'] as $path) {
        $response = $this->get($path);

        expect($response->headers->get('Content-Security-Policy'))
            ->not->toBeNull("CSP hilang pada {$path}");
    }
});

test('hsts tidak dikirim pada permintaan http biasa', function () {
    expect($this->get('/login')->headers->get('Strict-Transport-Security'))->toBeNull();
});

test('setiap domain aset yang dipakai view sudah diizinkan csp', function () {
    $csp = $this->get('/login')->headers->get('Content-Security-Policy');

    // Kumpulkan domain dari <script src> / <link href> / <img src> di SEMUA blade.
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(base_path('resources/views'), FilesystemIterator::SKIP_DOTS),
    );

    $used = collect();
    foreach ($files as $file) {
        if (! str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }
        preg_match_all(
            '#<(?:script|link|img|source)[^>]*(?:src|href)="https://([a-zA-Z0-9.-]+)#',
            (string) file_get_contents($file->getPathname()),
            $m,
        );
        $used = $used->merge($m[1]);
    }

    // Anchor navigasi biasa, bukan aset yang dimuat browser dalam halaman.
    $navigationOnly = [
        'wa.me', 'shopeepay.com', 'www.facebook.com', 'twitter.com',
        'www.threads.net', 'www.w3.org',
    ];

    $used = $used->unique()->reject(fn (string $d) => in_array($d, $navigationOnly, true))->values();

    expect($used)->not->toBeEmpty();

    $missing = $used->reject(fn (string $d) => str_contains($csp, $d))->values();

    expect($missing->all())->toBe([], 'Domain aset belum diizinkan CSP: '.$missing->implode(', '));
});

test('halaman admin tetap membawa csp untuk chart dan iframe pratinjau', function () {
    $admin = App\Models\User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)->get('/office');

    $response->assertOk();
    expect($response->headers->get('Content-Security-Policy'))
        ->toContain('https://cdn.jsdelivr.net')
        ->toContain("frame-src 'self'")
        ->toContain("frame-ancestors 'self'");
});
