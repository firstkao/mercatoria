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
    <title>@yield('title', 'MERCATORIA')</title>
    {{-- Halaman auth tidak punya nilai di hasil pencarian — jangan diindeks. --}}
    <meta name="robots" content="noindex, follow">
    <meta name="description" content="Masuk atau daftar akun MERCATORIA untuk belanja merchandise IP favoritmu.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw.js').catch(function () {});
            });
        }
    </script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="{{ asset('js/app-modal.js') }}" defer></script>
    <x-ga4 />
</head>
<body id="top" class="has-mnav flex min-h-screen flex-col font-sans text-ink antialiased" style="overscroll-behavior-y: contain;">
    @include('frontend.partials._header')

    <main class="flex flex-1 items-start justify-center px-4 py-8 sm:py-10">
        <div class="@yield('width', 'w-full max-w-md')">
            @if (session('status'))
                <div class="mb-4 rounded-lg border border-rule bg-white px-4 py-3 text-sm text-ink">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 rounded-lg border border-danger/35 bg-white px-4 py-3 text-sm text-danger">
                    {{ session('error') }}
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    @include('frontend.partials._footer')

    {{-- Halaman auth juga halaman user: tetap ada panah ke atas + WA admin. --}}
    <x-floating-actions />
</body>
</html>