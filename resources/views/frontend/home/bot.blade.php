<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <x-seo-head :seo="$seo" :json-ld="$jsonLd" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    @include('frontend.partials._home-style')
</head>
<body id="top" class="has-mnav flex min-h-screen flex-col font-sans text-ink antialiased" style="background:#f7f7f7;font-family:'Roboto',system-ui,-apple-system,'Segoe UI',sans-serif">
    @include('frontend.partials._header')

    <main style="flex:1 1 auto">
        <div class="hp">
            <h1 class="sr-only">Mercatoria — Jelajahi game favoritmu &amp; merch baru</h1>

            {{-- ═══ HERO (statis, tanpa JS) ═══ --}}
            <section id="hero" class="hp-hero">
                @forelse (($heroSlides ?? []) as $slide)
                    @php($slideImage = data_get($slide, 'image'))
                    @php($slideDisplay = $slideImage ? \App\Services\Image\ImageOptimizerService::displayPath($slideImage, 'compressed') : null)
                    @php($slideImageExists = $slideDisplay && \Illuminate\Support\Facades\Storage::disk('local')->exists($slideDisplay))
                    <a href="{{ data_get($slide, 'url') ?? '#' }}" class="hp-hero-track" style="display:block;margin-bottom:12px">
                        <img src="{{ $slideImageExists ? \Illuminate\Support\Facades\Storage::url($slideDisplay) : asset('img/placeholder/placeholder-lanskap-1200x400.png') }}" alt=""{{ $loop->first ? '' : ' loading="lazy"' }} style="width:100%;height:100%;object-fit:{{ $slideImageExists ? 'cover' : 'contain' }};background:#eff1f3">
                    </a>
                @empty
                    <div class="hp-hero-track" style="display:block;margin-bottom:12px">
                        <img src="{{ asset('img/placeholder/placeholder-lanskap-1200x400.png') }}" alt="Belum ada banner promo" style="width:100%;height:100%;object-fit:contain;background:#eff1f3">
                    </div>
                @endforelse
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

    @include('frontend.partials._footer')

    {{-- Halaman mandiri: panah ke atas + WA admin, sama seperti beranda. --}}
    <x-floating-actions />
</body>
</html>
