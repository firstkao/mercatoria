<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <x-seo-head :seo="$seo" :json-ld="$jsonLd" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-ga4 />
    @include('frontend.partials._home-style')
</head>
<body id="top" class="has-mnav flex min-h-screen flex-col font-sans text-ink antialiased" style="background:#f7f7f7;font-family:'Roboto',system-ui,-apple-system,'Segoe UI',sans-serif">
    @include('frontend.partials._header')

    @if (setting('footer_position', 'bottom') === 'top')
        @include('frontend.partials._footer')
    @endif

    <main style="flex:1 1 auto">
        <div class="hp">
            <h1 class="sr-only">Mercatoria — Jelajahi game favoritmu &amp; merch baru</h1>

            {{-- ═══ HERO ═══ --}}
            <section id="hero" class="hp-hero">
                @if (count($heroSlides ?? []) > 0)
                    <div class="hp-hero-box" id="hero-carousel">
                        <div class="hp-hero-track" id="hero-track">
                            @foreach ($heroSlides as $i => $slide)
                                @php($slideImage = data_get($slide, 'image'))
                                @php($slideDisplay = $slideImage ? \App\Services\Image\ImageOptimizerService::displayPath($slideImage, 'compressed') : null)
                                @php($slideImageExists = $slideDisplay && \Illuminate\Support\Facades\Storage::disk('local')->exists($slideDisplay))
                                <a href="{{ data_get($slide, 'url') ?? '#' }}" class="hp-slide {{ $i === 0 ? 'is-on' : '' }}" data-hero-slide="{{ $i }}" aria-label="Lihat promo, slide {{ $i + 1 }} dari {{ count($heroSlides) }}">
                                    <img src="{{ $slideImageExists ? \Illuminate\Support\Facades\Storage::url($slideDisplay) : asset('img/placeholder/placeholder-lanskap-1200x400.png') }}" alt="" style="object-fit:{{ $slideImageExists ? 'cover' : 'contain' }};background:#eff1f3"{{ $i === 0 ? '' : ' loading="lazy"' }}>
                                </a>
                            @endforeach
                        </div>

                        <button type="button" id="hero-prev" class="hp-arrow prev" aria-label="Sebelumnya">
                            <svg width="22" height="22" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="M10 3 5 8l5 5"/></svg>
                        </button>
                        <button type="button" id="hero-next" class="hp-arrow next" aria-label="Berikutnya">
                            <svg width="22" height="22" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="m6 3 5 5-5 5"/></svg>
                        </button>

                        <div class="hp-dots" id="hero-dots">
                            @foreach ($heroSlides as $i => $slide)
                                <button type="button" data-hero-dot="{{ $i }}" class="{{ $i === 0 ? 'is-on' : '' }}" aria-label="Slide {{ $i + 1 }}"></button>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="hp-hero-box">
                        {{-- Tanpa slide, gambar placeholder 1200×400 (3:1) dipasang
                             `contain`. Frame-nya ikut 3:1 supaya tidak menyisakan
                             rongga kosong di atas-bawah banner. --}}
                        <div class="hp-hero-track hp-hero-track--empty">
                            <div class="hp-slide is-on">
                                <img src="{{ asset('img/placeholder/placeholder-lanskap-1200x400.png') }}" alt="Belum ada banner promo" style="width:100%;height:100%;object-fit:contain;background:#eff1f3">
                            </div>
                        </div>
                    </div>
                @endif
                <div class="hp-line"></div>
            </section>

            {{-- ═══ JELAJAHI GAME FAVORITMU ═══ --}}
            <section id="game-grid">
                <h2 class="hp-h2">Jelajahi Game Favoritmu</h2>
                <p class="hp-sub">Temukan merchandise eksklusif dari game favoritmu dan lihat koleksi lengkapnya di setiap kategori!</p>

                <div class="hp-games">
                    @forelse (($games ?? collect()) as $game)
                        @php($gameLogo = $game->logo_path ? \App\Services\Image\ImageOptimizerService::displayPath($game->logo_path, 'thumb') : null)
                        @php($gameLogoExists = $gameLogo && \Illuminate\Support\Facades\Storage::disk('local')->exists($gameLogo))
                        <a href="{{ route('catalog.game', $game->slug) }}" class="hp-game">
                            <div class="hp-game-img">
                                <img src="{{ $gameLogoExists ? \Illuminate\Support\Facades\Storage::url($gameLogo) : asset('img/placeholder/placeholder-profil-512x512.png') }}" alt="{{ $game->name }}" loading="lazy" decoding="async">
                                <div class="hp-game-label"><h3>{{ $game->name }}</h3></div>
                            </div>
                        </a>
                    @empty
                        <p class="hp-empty">Game akan segera hadir.</p>
                    @endforelse
                </div>
            </section>

            {{-- ═══ MERCH BARU ═══ --}}
            <section id="merch-baru">
                <h2 class="hp-merch-h">Merch Baru</h2>

                <div class="hp-merch">
                    @forelse (($products ?? collect()) as $product)
                        <a href="{{ route('product.show', [$product->game->slug, $product->slug]) }}" class="hp-card">
                            <div class="hp-card-img">
                                <x-product-image :path="$product->image_path" :alt="$product->name" loading="lazy" decoding="async" />
                                @if ($product->tags->contains('slug', 'presale'))
                                    <span class="hp-flag is-presale">PRESALE</span>
                                @elseif ($product->tags->contains('slug', 'limited'))
                                    <span class="hp-flag is-limited">LIMITED</span>
                                @elseif ($product->tags->contains('slug', 'last-stock'))
                                    <span class="hp-flag is-last-stock">LAST STOCK</span>
                                @endif
                            </div>

                            <p class="hp-name">{{ $product->name }}</p>

                            @if (!empty($product->price_min) && !empty($product->price_max) && $product->price_min != $product->price_max)
                                <p class="hp-price">{{ format_rp($product->price_min) }} <i>–</i> {{ format_rp($product->price_max) }}</p>
                            @elseif (!empty($product->price_idr))
                                <p class="hp-price">{{ format_rp($product->price_idr) }}</p>
                            @elseif (!empty($product->price_max))
                                <p class="hp-price">{{ format_rp($product->price_max) }}</p>
                            @endif
                        </a>
                    @empty
                        <p class="hp-empty">Belum ada merch.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </main>

    @if (setting('footer_position', 'bottom') !== 'top')
        @include('frontend.partials._footer')
    @endif

    <script>
        (function () {
            var carousel = document.getElementById('hero-carousel');
            if (!carousel) return;
            var slides = carousel.querySelectorAll('[data-hero-slide]');
            var dots = carousel.querySelectorAll('[data-hero-dot]');
            if (slides.length < 2) return;
            var index = 0, timer = null;
            var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            function show(i) {
                index = (i + slides.length) % slides.length;
                slides.forEach(function (s, n) { s.classList.toggle('is-on', n === index); });
                dots.forEach(function (d, n) { d.classList.toggle('is-on', n === index); });
            }
            function next() { show(index + 1); }
            function prev() { show(index - 1); }
            function stop() { if (timer) clearInterval(timer); timer = null; }
            function start() { if (reduced) return; stop(); timer = setInterval(next, {{ (int) setting('slider_rotate_seconds', 5) * 1000 }}); }

            var prevBtn = document.getElementById('hero-prev');
            var nextBtn = document.getElementById('hero-next');
            if (prevBtn) prevBtn.addEventListener('click', function () { prev(); start(); });
            if (nextBtn) nextBtn.addEventListener('click', function () { next(); start(); });
            dots.forEach(function (d) {
                d.addEventListener('click', function () { show(parseInt(d.getAttribute('data-hero-dot'), 10) || 0); start(); });
            });

            carousel.addEventListener('mouseenter', stop);
            carousel.addEventListener('mouseleave', start);
            carousel.addEventListener('focusin', stop);
            carousel.addEventListener('focusout', start);

            var touchX = null;
            carousel.addEventListener('touchstart', function (e) { touchX = e.changedTouches[0].clientX; stop(); }, { passive: true });
            carousel.addEventListener('touchend', function (e) {
                if (touchX === null) return;
                var dx = e.changedTouches[0].clientX - touchX;
                if (Math.abs(dx) > 40) { dx < 0 ? next() : prev(); }
                touchX = null; start();
            }, { passive: true });

            show(0);
            if (!reduced) start();
        })();
    </script>

    {{-- Homepage = halaman mandiri (bukan extends layouts.app) → aksi mengapungnya
         tetap di sini; halaman lain lewat layouts/app. Satu komponen untuk
         panah ke atas + WhatsApp supaya keduanya tidak bertumpuk. --}}
    <x-floating-actions />
</body>
</html>
