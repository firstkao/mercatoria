@extends('layouts.app')

@section('title', $title.' — MERCATORIA')

@section('content')
    @include('frontend.partials._auth-style')

    <div class="cg-wrap">

        {{-- ═══════════════════════════════════════════════
             BREADCRUMB — handle 3 konteks
             ═══════════════════════════════════════════════ --}}
        <nav class="cg-crumb">
            <a href="/">Beranda</a>
            <span>/</span>
            @if ($developer)
                <a href="{{ route('catalog.all') }}">Semua Produk</a>
                <span>/</span>
                <a href="/">Developer</a>
            @elseif ($game)
                <a href="{{ route('catalog.all') }}">Semua Produk</a>
                <span>/</span>
                <a href="/">Game</a>
            @else
                <a href="/">Produk</a>
            @endif
            <span>/</span>
            <span class="is-current">{{ $title }}</span>
        </nav>

        {{-- ═══════════════════════════════════════════════
             HEADER — handle 3 konteks
             ═══════════════════════════════════════════════ --}}
        @if ($game)
            {{-- Header Game --}}
            <div class="cg-head">
                @if ($game->logo_path ?? null)
                    <img src="{{ \App\Services\Image\ImageOptimizerService::url($game->logo_path, 'thumb') }}" alt="{{ $game->name }}"
                         class="cg-logo">
                @endif
                <h1 class="au-title cg-title is-head">{{ $game->name }}</h1>
                <p class="au-eyebrow">Game</p>
            </div>

        @elseif ($developer)
            {{-- Header Developer --}}
            <div class="cg-head">
                @if ($developer->logo_path)
                    <img src="{{ \App\Services\Image\ImageOptimizerService::url($developer->logo_path, 'thumb') }}" alt="{{ $developer->name }}"
                         class="cg-logo">
                @endif
                <h1 class="au-title cg-title is-head">{{ $developer->name }}</h1>
                <p class="au-eyebrow">Developer</p>
            </div>

        @else
            {{-- Header Semua Produk --}}
            <div class="cg-head">
                <h1 class="au-title cg-title">{{ $title }}</h1>
                <p class="cg-sub">Jelajahi seluruh koleksi Mercatoria</p>
            </div>
        @endif

        {{-- ═══════════════════════════════════════════════
             LAYOUT — sidebar + grid
             ═══════════════════════════════════════════════ --}}
        <div class="cg-layout">

            {{-- ═══ SIDEBAR ═══ --}}
            <aside class="cg-side">

                {{-- Navigasi Game — tampil kecuali di halaman developer --}}
                @unless ($developer)
                    <div class="cg-card">
                        <h2 class="cg-card-h">Kategori Game</h2>
                        <ul class="cg-list">
                            {{-- Link "Semua Produk" — highlighted kalau lagi di halaman ini --}}
                            @if (! $game)
                                <li>
                                    <a href="{{ route('catalog.all') }}" class="cg-link is-on">
                                        Semua Produk
                                    </a>
                                </li>
                            @else
                                <li>
                                    <a href="{{ route('catalog.all') }}" class="cg-link">
                                        Semua Produk
                                    </a>
                                </li>
                            @endif

                            @foreach ($games as $g)
                                <li>
                                    <a href="/{{ $g->slug }}"
                                       class="cg-link {{ ($game?->id ?? null) === $g->id ? 'is-on' : '' }}">
                                        {{ $g->name }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endunless

                {{-- Developer lain — tampil cuma di halaman developer --}}
                @if ($developer)
                    <div class="cg-card">
                        <h2 class="cg-card-h">Developer Lain</h2>
                        <ul class="cg-list">
                            @foreach (($footerDevelopers ?? collect()) as $dev)
                                @if ($dev->id !== $developer->id)
                                    <li>
                                        <a href="{{ route('catalog.developer', $dev) }}"
                                           class="cg-link">
                                            {{ $dev->name }}
                                        </a>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Kategori Merch — tampil cuma kalau ada game context --}}
                @if ($game)
                    <div class="cg-card">
                        <h2 class="cg-card-h">Kategori Merch</h2>
                        <ul class="cg-list">
                            <li>
                                <a href="/{{ $game->slug }}"
                                   class="cg-link {{ ! $activeCategory ? 'is-on' : '' }}">
                                    Semua
                                </a>
                            </li>
                            @foreach ($categories as $category)
                                <li>
                                    <a href="/{{ $game->slug }}/kategori/{{ $category->slug }}"
                                       class="cg-link {{ ($activeCategory?->id ?? null) === $category->id ? 'is-on' : '' }}">
                                        {{ $category->name }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Penawaran Terbaik — selalu tampil --}}
                @if ($bestOffers->isNotEmpty())
                    <div class="cg-card">
                        <h2 class="cg-card-h">Penawaran Terbaik</h2>
                        <ul class="cg-offers">
                            @foreach ($bestOffers as $offer)
                                <li>
                                    <a href="/{{ $offer->game->slug }}/{{ $offer->slug }}" class="cg-offer">
                                        <span class="cg-thumb">
                                            @if ($offer->image_path)
                                                <img src="{{ \App\Services\Image\ImageOptimizerService::url($offer->image_path, 'thumb') }}" alt="">
                                            @endif
                                        </span>
                                        <p class="cg-offer-name">{{ $offer->name }}</p>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </aside>

            {{-- ═══ MAIN — grid produk (sama untuk semua konteks) ═══ --}}
            <div class="cg-main">
                <div class="cg-toolbar">
                    <p class="cg-count">
                        Menampilkan
                        {{ $products->total() > 0 ? ($products->firstItem()).'&ndash;'.($products->lastItem()) : 0 }}
                        dari {{ $products->total() }} hasil
                    </p>

                    <form method="GET" class="cg-filters">
                        <select name="tag" onchange="this.form.submit()" class="cg-sel">
                            <option value="">Semua Tag</option>
                            @foreach ($tags as $t)
                                <option value="{{ $t->slug }}" @selected(request('tag') === $t->slug)>{{ $t->name }}</option>
                            @endforeach
                        </select>
                        <select name="availability" onchange="this.form.submit()" class="cg-sel">
                            <option value="">Ketersediaan</option>
                            <option value="tersedia" @selected(request('availability') === 'tersedia')>Tersedia</option>
                <option value="kosong" @selected(request('availability') === 'kosong')>Kosong</option>
                        </select>
                        <input type="number" name="min_price" min="0" value="{{ request('min_price') }}" placeholder="Harga min"
                               class="cg-sel cg-narrow">
                        <input type="number" name="max_price" min="0" value="{{ request('max_price') }}" placeholder="Harga maks"
                               class="cg-sel cg-narrow">
                        <label for="sort" class="cg-sort-label">Urutkan</label>
                        <select name="sort" id="sort" onchange="this.form.submit()"
                                class="cg-sel">
                            <option value="">Relevansi</option>
                            <option value="termurah" @selected(request('sort') === 'termurah')>Termurah</option>
                            <option value="termahal" @selected(request('sort') === 'termahal')>Termahal</option>
                            <option value="terpopuler" @selected(request('sort') === 'terpopuler')>Terpopuler</option>
                            <option value="terbaru" @selected(request('sort') === 'terbaru')>Terbaru</option>
                            <option value="abjad" @selected(request('sort') === 'abjad')>Abjad (A-Z)</option>
                        </select>
                        <button type="submit" class="au-btn is-sm">Terapkan</button>
                    </form>
                </div>

                @if ($products->isEmpty())
                    <div class="cg-empty">
                        Tidak ada produk ditemukan.
                    </div>
                @else
                    <div class="cg-grid">
                        @foreach ($products as $product)
                            <x-product-card :product="$product" :shipping="$shipping" />
                        @endforeach
                    </div>

                    <div class="cg-pager">
                        {{ $products->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection