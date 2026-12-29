<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#26222f">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Mercatoria">
    <meta name="mobile-web-app-capable" content="yes">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/logo.png">
    <title>{{ trim($__env->yieldContent('title')) ?: ($seo['title'] ?? 'MERCATORIA') }}</title>
    @if (isset($seo))
        <meta name="description" content="{{ $seo['description'] }}">
        <link rel="canonical" href="{{ $seo['url'] }}">
        <meta property="og:title" content="{{ $seo['title'] }}">
        <meta property="og:description" content="{{ $seo['description'] }}">
        <meta property="og:image" content="{{ $seo['image'] }}">
        <meta property="og:url" content="{{ $seo['url'] }}">
        <meta property="og:type" content="{{ $seo['type'] ?? 'website' }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $seo['title'] }}">
        <meta name="twitter:description" content="{{ $seo['description'] }}">
        <meta name="twitter:image" content="{{ $seo['image'] }}">
    @endif
    @if (! empty($jsonLd))
        <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES) !!}</script>
    @endif
    <x-google-verification />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Roboto+Mono:wght@400;500&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="{{ asset('js/app-modal.js') }}" defer></script>
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw.js').catch(function () {});
            });
        }
    </script>
    <x-ga4 />
</head>
<body id="top" class="has-mnav flex min-h-screen flex-col bg-[#f7f7f7] font-sans text-ink antialiased" style="overscroll-behavior-y: contain;">
    @include('frontend.partials._header')

    @if (setting('footer_position', 'bottom') === 'top')
        @include('frontend.partials._footer')
    @endif

    @if (session('status'))
        <div class="mx-auto w-full max-w-[1300px] px-4 pt-4">
            <div class="flash-note">
                {{ session('status') }}
            </div>
        </div>
    @endif

    {{-- Email belum terverifikasi: pengingat + aksi di SEMUA halaman user yang
         login (dulu hanya di dashboard, padahal verifikasi adalah syarat order).
         Halaman verifikasi sendiri tidak menampilkan ini (lihat daftar exclude). --}}
    @auth
        @unless (in_array(request()->route()?->getName(), [
            'verification.notice', 'verification.verify', 'profile.edit', 'logout',
        ], true) || auth()->user()->hasVerifiedEmail())
            <div class="mx-auto w-full max-w-[1300px] px-4 pt-4">
                <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;
                            padding:12px 16px; border:1px solid rgba(158,43,37,.4); border-radius:8px;
                            background:#FFF5F5; font-size:14px; line-height:22px; color:#9E2B25;">
                    <span>Email <b>{{ auth()->user()->email }}</b> belum diverifikasi — verifikasi dulu biar bisa membuat pesanan.</span>
                    <form method="POST" action="{{ route('verification.resend') }}" style="margin:0">
                        @csrf
                        <button type="submit" class="ac-btn is-ghost is-sm">Kirim Ulang Link Verifikasi</button>
                    </form>
                </div>
            </div>
        @endunless
    @endauth

    <main class="mx-auto w-full max-w-[1300px] flex-1 px-4 py-8">
        @yield('content')
    </main>

    @if (setting('footer_position', 'bottom') !== 'top')
        @include('frontend.partials._footer')
    @endif


    {{-- Aksi mengapung SEMUA halaman user: panah ke atas + WhatsApp admin dalam
         satu tumpukan (keputusan pemilik 19 Des 2026 — sebelumnya panah ke atas
         tertutup tombol WA di beranda dan tak ada sama sekali di halaman mandiri). --}}
    <x-floating-actions />

    <script>
        @if (auth()->check() && \Illuminate\Support\Facades\Route::has('profile.notifications.unread-count'))
        (function () {
            var badge = document.querySelector('[data-unread]');
            if (!badge) return;
            setInterval(function () {
                fetch('{{ route("profile.notifications.unread-count") }}', { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (d) {
                        var n = d.count ?? d.unread ?? 0;
                        badge.textContent = n > 99 ? '99+' : n;
                        badge.style.display = n > 0 ? '' : 'none';
                    })
                    .catch(function () {});
            }, {{ (int) setting('bell_polling_seconds', 60) * 1000 }});
        })();
        @endif
    </script>
</body>
</html>