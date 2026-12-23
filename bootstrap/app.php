<?php

use App\Exceptions\InvalidOrderTransitionException;
use App\Http\Controllers\CspReportController;
use App\Http\Middleware\DetectBotCrawler;
use App\Http\Middleware\EnforceIpBlacklist;
use App\Http\Middleware\EnsureCheckoutReady;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\LogUserActivity;          // ← tambah ini
use App\Http\Middleware\NormalizeAmpQuery;
use App\Http\Middleware\NoStoreCache;
use App\Http\Middleware\ProtectImages;
use App\Http\Middleware\RejectHoneypot;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrackVisitor;
use App\Http\Middleware\VerifyTurnstile;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Contracts\Session\Middleware\AuthenticatesSessions;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;
use Illuminate\Routing\Middleware\ThrottleRequestsWithRedis;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',

        // Route di luar grup `web`: browser mengirim laporan CSP tanpa token
        // CSRF dan tanpa session. Kalau ditempel ke `web`, setiap laporan
        // ditolak 419 dan malah membuat file session baru. Throttle membatasi
        // banjir laporan dari satu IP; body juga dibatasi di controller.
        then: function (): void {
            Route::post('/csp-report', CspReportController::class)
                ->middleware('throttle:60,1')
                ->name('csp.report');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            DetectBotCrawler::class,
            EnforceIpBlacklist::class,
            TrackVisitor::class,
            ProtectImages::class,
            LogUserActivity::class,               // ← tambah ini
            SecurityHeaders::class,               // header keamanan + CSP (lihat middleware)
        ]);

        // EnforceIpBlacklist harus jalan SEBELUM auth (guest kena blokir IP
        // sebelum dialihkan ke /login) — DetectBotCrawler lebih dulu untuk is_bot.
        $middleware->priority([
            HandlePrecognitiveRequests::class,
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            ShareErrorsFromSession::class,
            DetectBotCrawler::class,
            EnforceIpBlacklist::class,
            AuthenticatesRequests::class,
            ThrottleRequests::class,
            ThrottleRequestsWithRedis::class,
            AuthenticatesSessions::class,
            SubstituteBindings::class,
            Authorize::class,
        ]);

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'honeypot' => RejectHoneypot::class,
            'turnstile' => VerifyTurnstile::class,
            'checkout.ready' => EnsureCheckoutReady::class,
            'log.activity' => LogUserActivity::class,   // ← opsional, kalau mau pakai manual
            'no.store' => NoStoreCache::class,          // Back = data fresh, bukan snapshot bfcache
            'amp.query' => NormalizeAmpQuery::class,    // link verifikasi dari log HTML (&amp;)
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Transisi status order tidak sah = kesalahan input admin, bukan 500.
        $exceptions->render(function (InvalidOrderTransitionException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['status' => $e->getMessage()]);
        });

        // Link verifikasi email kedaluwarsa/tidak valid → arahkan minta link baru,
        // bukan halaman 403 generik yang tidak memberi jalan keluar.
        $exceptions->render(function (InvalidSignatureException $e, Request $request) {
            if (! $request->is('email/verify/*')) {
                return null;
            }

            return $request->user()
                ? redirect()->route('verification.notice')->withErrors([
                    'email' => 'Link verifikasi sudah kedaluwarsa atau tidak valid. Silakan minta link baru.',
                ])
                : redirect()->route('login')->withErrors([
                    'email' => 'Link verifikasi sudah kedaluwarsa atau tidak valid. Silakan login lalu minta link baru.',
                ]);
        });
    })->create();
