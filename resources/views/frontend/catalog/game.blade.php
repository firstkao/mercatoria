@extends('layouts.app')

@section('title', $title.' — MERCATORIA')

@section('content')
    @include('frontend.partials._auth-style')

    <style>
        #cg-filter-sheet { box-shadow: 0 -1px 0 #e5e7eb !important; }
        #cg-filter-sheet::before, #cg-filter-sheet::after { display: none !important; }
    </style>

    <div class="cg-wrap">

        {{-- ═══════════════════════════════════════════════
             BREADCRUMB — handle 3 konteks
             ═══════════════════════════════════════════════ --}}
        <nav class="cg-crumb cg-crumb--mobile-hide">
            <a href="/">Beranda</a>
            <span>/</span>
            @if ($developer)
                <a href="{{ route('catalog.all') }}">Semua Produk</a>
            @elseif ($game)
                <a href="{{ route('catalog.all') }}">Semua Produk</a>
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
                <x-product-image :path="$game->logo_path ?? null" alt=""
                    :placeholder="asset('img/placeholder/placeholder-profil-512x512.png')"
                    class="cg-logo" />
                <h1 class="au-title cg-title is-head">{{ $game->name }}</h1>
            </div>

        @elseif ($developer)
            {{-- Header Developer --}}
            <div class="cg-head">
                <h1 class="au-title cg-title is-head">{{ $developer->name }}</h1>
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
                                        {{ $g->name }} <span class="cg-n">({{ $g->products_count }})</span>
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
                                            <x-product-image :path="$offer->image_path" :alt="$offer->name" />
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
                        {{ $products->total() > 0 ? ($products->firstItem()).'–'.($products->lastItem()) : 0 }}
                        dari {{ $products->total() }} hasil
                    </p>

                    {{-- Tombol filter mobile — buka bottom sheet --}}
                    <button type="button" class="cg-filter-btn md:hidden" data-cg-filter-open aria-label="Buka filter">
                        <i class="bi bi-sliders"></i> Filter
                    </button>

                    <form method="GET" class="cg-filters">
                        <select name="tag" class="cg-sel">
                            <option value="">Semua Tag</option>
                            @foreach ($tags as $t)
                                <option value="{{ $t->slug }}" @selected(request('tag') === $t->slug)>{{ $t->name }}</option>
                            @endforeach
                        </select>
                        <select name="availability" class="cg-sel">
                            <option value="">Ketersediaan</option>
                            <option value="tersedia" @selected(request('availability') === 'tersedia')>Tersedia</option>
                            <option value="kosong" @selected(request('availability') === 'kosong')>Kosong</option>
                        </select>
                        @if ($priceBounds['max'] > 0)
                            {{-- Filter harga: slider ganda ala katalog lama. Nilai min/max
                                 tayangan dihitung PHP (ongkir + diskon), batas di-cache. --}}
                            <div class="cg-range" data-range-min="{{ $priceBounds['min'] }}" data-range-max="{{ $priceBounds['max'] }}"
                                 data-step="1000"
                                 data-cur-min="{{ request('min_price', '') }}" data-cur-max="{{ request('max_price', '') }}">
                                <div class="cg-range-track">
                                    <div class="cg-range-fill" data-fill></div>
                                    <input type="range" class="cg-range-input is-min" data-thumb="min"
                                           min="{{ $priceBounds['min'] }}" max="{{ $priceBounds['max'] }}" step="1000"
                                           value="{{ request('min_price') ?: $priceBounds['min'] }}" aria-label="Harga minimum">
                                    <input type="range" class="cg-range-input is-max" data-thumb="max"
                                           min="{{ $priceBounds['min'] }}" max="{{ $priceBounds['max'] }}" step="1000"
                                           value="{{ request('max_price') ?: $priceBounds['max'] }}" aria-label="Harga maksimum">
                                </div>
                                <p class="cg-range-vals">
                                    <span data-val="min">{{ format_rp(request('min_price') ?: $priceBounds['min']) }}</span>
                                    <span data-val="max">{{ format_rp(request('max_price') ?: $priceBounds['max']) }}</span>
                                </p>
                                <input type="hidden" name="min_price" data-hid="min" value="{{ request('min_price') }}">
                                <input type="hidden" name="max_price" data-hid="max" value="{{ request('max_price') }}">
                            </div>
                        @endif
                        <label for="sort" class="cg-sort-label">Urutkan</label>
                        <select name="sort" id="sort"
                                class="cg-sel">
                            <option value="">Relevansi</option>
                            <option value="termurah" @selected(request('sort') === 'termurah')>Termurah</option>
                            <option value="termahal" @selected(request('sort') === 'termahal')>Termahal</option>
                            <option value="terpopuler" @selected(request('sort') === 'terpopuler')>Terpopuler</option>
                            <option value="terbaru" @selected(request('sort') === 'terbaru')>Terbaru</option>
                            <option value="abjad" @selected(request('sort') === 'abjad')>Abjad (A-Z)</option>
                        </select>
                        <x-button type="submit" class="au-btn is-sm">Terapkan</x-button>
                    </form>
                </div>

                @if ($products->isEmpty())
                    <x-empty class="cg-empty" message="Tidak ada produk ditemukan." />
                @else
                    <div class="cg-grid">
                        @foreach ($products as $product)
                            <x-product-card :product="$product" :shipping="$shipping" />
                        @endforeach
                    </div>

                    <div class="cg-pager">
                        {{ $products->links("vendor.pagination.catalog-pager") }}
                    </div>
                @endif
            </div>

            {{-- ═══ BOTTOM SHEET FILTER (mobile) ═══ --}}
            {{-- Scrim transparan: tidak menggelapkan halaman, tapi tap di luar tetap menutup --}}
            <div class="cg-filter-scrim md:hidden" data-cg-filter-scrim
                 style="display:none; background:transparent !important; backdrop-filter:none !important;"></div>
            <div class="cg-filter-sheet md:hidden" id="cg-filter-sheet" style="display:none;">
                <div class="cg-filter-sheet__head">
                    <p class="cg-filter-sheet__title">Filter & Urutkan</p>
                    <button type="button" data-cg-filter-close aria-label="Tutup filter">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
                <div class="cg-filter-sheet__body">
                    {{-- Navigasi Katalog (game/developer/merch) --}}
                    @unless ($developer)
                        <p class="cg-filter-label">Kategori Game</p>
                        <div class="cg-filter-chips" data-filter-nav>
                            <button type="button" class="cg-link {{ ! $game ? 'is-on' : '' }}" data-go="{{ route('catalog.all') }}">Semua Produk</button>
                            @foreach ($games as $g)
                                <button type="button" class="cg-link {{ ($game?->id ?? null) === $g->id ? 'is-on' : '' }}" data-go="/{{ $g->slug }}">{{ $g->name }}</button>
                            @endforeach
                        </div>
                    @endunless

                    @if ($developer)
                        <p class="cg-filter-label">Developer Lain</p>
                        <div class="cg-filter-chips" data-filter-nav>
                            @foreach (($footerDevelopers ?? collect()) as $dev)
                                @if ($dev->id !== $developer->id)
                                    <button type="button" class="cg-link" data-go="{{ route('catalog.developer', $dev) }}">{{ $dev->name }}</button>
                                @endif
                            @endforeach
                        </div>
                    @endif

                    @if ($game)
                        <p class="cg-filter-label">Kategori Merch</p>
                        <div class="cg-filter-chips" data-filter-nav>
                            <button type="button" class="cg-link {{ ! $activeCategory ? 'is-on' : '' }}" data-go="/{{ $game->slug }}">Semua</button>
                            @foreach ($categories as $category)
                                <button type="button" class="cg-link {{ ($activeCategory?->id ?? null) === $category->id ? 'is-on' : '' }}" data-go="/{{ $game->slug }}/kategori/{{ $category->slug }}">{{ $category->name }}</button>
                            @endforeach
                        </div>
                    @endif

                    <form method="GET" class="cg-filter-sheet__form" id="cg-filter-form">
                        <input type="hidden" name="_go" id="cg-filter-go" value="">
                        <label class="cg-filter-label">Tag</label>
                        <select name="tag" class="cg-sel cg-filter-full">
                            <option value="">Semua Tag</option>
                            @foreach ($tags as $t)
                                <option value="{{ $t->slug }}" @selected(request('tag') === $t->slug)>{{ $t->name }}</option>
                            @endforeach
                        </select>

                        <label class="cg-filter-label">Ketersediaan</label>
                        <select name="availability" class="cg-sel cg-filter-full">
                            <option value="">Semua</option>
                            <option value="tersedia" @selected(request('availability') === 'tersedia')>Tersedia</option>
                            <option value="kosong" @selected(request('availability') === 'kosong')>Kosong</option>
                        </select>

                        <label class="cg-filter-label">Urutan</label>
                        <select name="sort" class="cg-sel cg-filter-full">
                            <option value="">Relevansi</option>
                            <option value="termurah" @selected(request('sort') === 'termurah')>Termurah</option>
                            <option value="termahal" @selected(request('sort') === 'termahal')>Termahal</option>
                            <option value="terpopuler" @selected(request('sort') === 'terpopuler')>Terpopuler</option>
                            <option value="terbaru" @selected(request('sort') === 'terbaru')>Terbaru</option>
                            <option value="abjad" @selected(request('sort') === 'abjad')>Abjad (A-Z)</option>
                        </select>

                        @if ($priceBounds['max'] > 0)
                            <label class="cg-filter-label">Rentang Harga</label>
                            <div class="cg-range" data-range-min="{{ $priceBounds['min'] }}" data-range-max="{{ $priceBounds['max'] }}"
                                 data-step="1000"
                                 data-cur-min="{{ request('min_price', '') }}" data-cur-max="{{ request('max_price', '') }}">
                                <div class="cg-range-track">
                                    <div class="cg-range-fill" data-fill></div>
                                    <input type="range" class="cg-range-input is-min" data-thumb="min"
                                           min="{{ $priceBounds['min'] }}" max="{{ $priceBounds['max'] }}" step="1000"
                                           value="{{ request('min_price') ?: $priceBounds['min'] }}" aria-label="Harga minimum">
                                    <input type="range" class="cg-range-input is-max" data-thumb="max"
                                           min="{{ $priceBounds['min'] }}" max="{{ $priceBounds['max'] }}" step="1000"
                                           value="{{ request('max_price') ?: $priceBounds['max'] }}" aria-label="Harga maksimum">
                                </div>
                                <p class="cg-range-vals">
                                    <span data-val="min">{{ format_rp(request('min_price') ?: $priceBounds['min']) }}</span>
                                    <span data-val="max">{{ format_rp(request('max_price') ?: $priceBounds['max']) }}</span>
                                </p>
                                <input type="hidden" name="min_price" data-hid="min" value="{{ request('min_price') }}">
                                <input type="hidden" name="max_price" data-hid="max" value="{{ request('max_price') }}">
                            </div>
                        @endif

                        <div class="cg-filter-sheet__actions">
                            <button type="submit" class="au-btn is-sm">Terapkan</button>
                            <a href="{{ url()->current() }}" class="au-btn is-sm is-ghost">Reset</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            // Pastikan filter tertutup saat halaman dimuat / di-restore (bfcache)
            (function resetFilter() {
                var sh = document.getElementById('cg-filter-sheet');
                var sc = document.querySelector('[data-cg-filter-scrim]');
                if (sh) { sh.classList.remove('is-open'); sh.style.display = 'none'; }
                if (sc) { sc.style.opacity = '0'; sc.style.display = 'none'; }
                document.body.style.overflow = '';
            })();
            window.addEventListener('pageshow', function () {
                var sh = document.getElementById('cg-filter-sheet');
                var sc = document.querySelector('[data-cg-filter-scrim]');
                if (sh) { sh.classList.remove('is-open'); sh.style.display = 'none'; }
                if (sc) { sc.style.opacity = '0'; sc.style.display = 'none'; }
                document.body.style.overflow = '';
            });

            // Bottom sheet filter mobile
            var openBtn = document.querySelector('[data-cg-filter-open]');
            var sheet = document.getElementById('cg-filter-sheet');
            var scrim = document.querySelector('[data-cg-filter-scrim]');

            if (openBtn && sheet && scrim) {
                var timer;
                var open = function () {
                    clearTimeout(timer);
                    sheet.style.display = 'flex';
                    scrim.style.display = 'block';
                    scrim.style.opacity = '1';
                    void sheet.offsetHeight;
                    sheet.classList.add('is-open');
                    document.body.style.overflow = 'hidden';
                };
                var close = function () {
                    sheet.classList.remove('is-open');
                    scrim.style.opacity = '0';
                    document.body.style.overflow = '';
                    timer = setTimeout(function () {
                        sheet.style.display = 'none';
                        scrim.style.display = 'none';
                    }, 220);
                };
                openBtn.addEventListener('click', open);
                scrim.addEventListener('click', close);
                sheet.querySelector('[data-cg-filter-close]').addEventListener('click', close);
                document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });

                // Chip navigasi (game/dev/merch): tidak langsung pindah halaman,
                // hanya tandai pilihan; pindah saat klik Terapkan.
                var goInput = document.getElementById('cg-filter-go');
                document.querySelectorAll('[data-filter-nav] .cg-link').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        document.querySelectorAll('[data-filter-nav] .cg-link').forEach(function (b) { b.classList.remove('is-on'); });
                        btn.classList.add('is-on');
                        if (goInput) goInput.value = btn.getAttribute('data-go') || '';
                    });
                });
                var form = document.getElementById('cg-filter-form');
                if (form) {
                    form.addEventListener('submit', function (e) {
                        var go = goInput ? goInput.value : '';
                        if (go) {
                            e.preventDefault();
                            window.location.href = go;
                        }
                    });
                }
            }

            function rp(n) {
                return 'Rp ' + String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            }

            // Slider harga: jalan untuk desktop DAN mobile
            document.querySelectorAll('.cg-range').forEach(function (box) {
                var q = function (s) { return box.querySelector(s); };
                var lo = +box.dataset.rangeMin, hi = +box.dataset.rangeMax;
                var min = q('[data-thumb="min"]'), max = q('[data-thumb="max"]');

                function render() {
                    var a = +min.value, b = +max.value, span = (hi - lo) || 1;
                    q('[data-fill]').style.left = ((a - lo) / span * 100) + '%';
                    q('[data-fill]').style.right = (100 - (b - lo) / span * 100) + '%';
                    q('[data-val="min"]').textContent = rp(a);
                    q('[data-val="max"]').textContent = rp(b);
                    // Nilai di batas = tanpa filter, hidden dikosongkan
                    q('[data-hid="min"]').value = a > lo ? a : '';
                    q('[data-hid="max"]').value = b < hi ? b : '';
                }

                min.addEventListener('input', function () {
                    if (+min.value > +max.value) min.value = max.value;
                    render();
                });
                max.addEventListener('input', function () {
                    if (+max.value < +min.value) max.value = min.value;
                    render();
                });
                render();
            });
        })();
    </script>
@endsection
