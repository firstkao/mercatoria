<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Roboto+Mono:wght@400;500&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="{{ asset('js/app-modal.js') }}" defer></script>
    <x-ga4 />
</head>
<body id="top" class="flex min-h-screen flex-col bg-[#f7f7f7] font-sans text-ink antialiased">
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

    {{-- Tombol WhatsApp mengapung — SEMUA halaman user (pemilik 11 Des). --}}
    <x-floating-wa />

    {{-- Back-to-top floating (muncul saat scroll > 400px) — ditempatkan DI ATAS
         tombol WA supaya tidak saling menutupi (pemilik 11 Des). --}}
    <button id="back-to-top" type="button"
            class="fixed bottom-24 right-5 z-40 hidden h-11 w-11 items-center justify-center rounded-full border border-rule bg-white text-ink shadow-sm transition-colors hover:border-ink"
            aria-label="Kembali ke atas">
        <x-icons.chevron-up width="16" height="16" />
    </button>

    <script>
        (function () {
            var btn = document.getElementById('back-to-top');
            if (!btn) return;
            function onScroll() {
                if (window.scrollY > 400) {
                    btn.classList.remove('hidden');
                    btn.classList.add('flex');
                } else {
                    btn.classList.add('hidden');
                    btn.classList.remove('flex');
                }
            }
            window.addEventListener('scroll', onScroll, { passive: true });
            btn.addEventListener('click', function () {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
            onScroll();
        })();

        @if (\Illuminate\Support\Facades\Route::has('profile.notifications.unread-count'))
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