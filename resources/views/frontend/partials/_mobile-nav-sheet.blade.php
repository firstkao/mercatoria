{{--
    Panel menu mobile (laci bawah) — dibuka hamburger di _mobile-nav-bar.
    Sekali lagi: di sini TIDAK ada Beranda, Katalog, Keranjang, Pesanan, atau
    Akun. Semuanya sudah jadi tab di bilah bawah; menu ini hanya memuat yang
    tidak muat di tab: penjelajahan per game/developer, program, dan halaman
    informasi — plus tombol keluar untuk pengguna login.
--}}
@php
    $activeGameSlug = null;
    $activeDeveloperSlug = null;

    $gameParam = request()->route('game');
    $developerParam = request()->route('developer');
    $routeSlug = request()->route('slug');

    if ($gameParam instanceof \App\Models\Game) {
        $activeGameSlug = $gameParam->slug;
    } elseif (request()->routeIs('catalog.game') && is_string($routeSlug)) {
        $activeGameSlug = $routeSlug;
    }

    if ($developerParam instanceof \App\Models\Developer) {
        $activeDeveloperSlug = $developerParam->slug;
    }

    $infoLinks = collect(\App\Models\Page::STATIC_SLUGS)
        ->map(function (string $slug) {
            $route = 'page.'.$slug;
            if (! \Illuminate\Support\Facades\Route::has($route)) {
                return null;
            }

            $label = [
                'tentang-kami' => 'Tentang Kami',
                'faq' => 'Tanya Jawab Umum',
                'cara-belanja' => 'Cara Belanja',
                'tnc' => 'Syarat & Ketentuan',
                'kebijakan-privasi' => 'Kebijakan Privasi',
                'blacklist' => 'Blacklist',
            ][$slug] ?? null;

            return $label ? ['label' => $label, 'href' => route($route)] : null;
        })
        ->filter()
        ->values();
@endphp

<div class="mnav-scrim" data-mnav-scrim hidden></div>

<div class="mnav-sheet" id="mnav-menu" role="dialog" aria-modal="true" aria-label="Menu navigasi" hidden>
    <div class="mnav-sheet__head">
        <p class="mnav-sheet__title">{{ auth()->check() ? 'Halo, '.Str::before(auth()->user()->name, ' ') : 'Jelajahi Mercatoria' }}</p>
        <button type="button" class="mnav-hit mnav-hit--quiet" data-mnav-close aria-label="Tutup menu">
            <x-icons.x-lg width="18" height="18" />
        </button>
    </div>

    <div class="mnav-sheet__body">
        {{-- Cari: tamu belum punya tab Katalog, jadi akses cari ditaruh di sini juga. --}}
        <form method="GET" action="{{ route('search') }}" class="mnav-search" role="search">
            <x-icons.magnifying-glass width="17" height="17" />
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari merch, karakter, game" aria-label="Kata kunci pencarian" autocomplete="off" enterkeyhint="search">
            <button type="submit">Cari</button>
        </form>

        <div class="mnav-group">
            <p class="mnav-eyebrow">Penjelajahan</p>
            <a href="{{ url('preorder-baru') }}" class="mnav-row {{ request()->routeIs('page.preorder-baru') ? 'is-on' : '' }}">Pre-order Baru</a>
            <a href="{{ route('reseller.show') }}" class="mnav-row {{ request()->routeIs('reseller.*') ? 'is-on' : '' }}">Sócio <span class="mnav-row__hint">Program reseller</span></a>
            <a href="{{ route('page.cara-belanja') }}" class="mnav-row {{ request()->routeIs('page.cara-belanja') ? 'is-on' : '' }}">Cara Belanja</a>
        </div>

        <div class="mnav-group">
            <p class="mnav-eyebrow">Game</p>
            @forelse (($navGames ?? collect()) as $g)
                <a href="{{ route('catalog.game', $g->slug) }}" class="mnav-row {{ $activeGameSlug === $g->slug ? 'is-on' : '' }}" @if ($activeGameSlug === $g->slug) aria-current="page" @endif>{{ $g->name }}</a>
            @empty
                <p class="mnav-empty">Katalog game menyusul.</p>
            @endforelse
        </div>

        <div class="mnav-group">
            <p class="mnav-eyebrow">Katalog</p>
            @forelse (($navGames ?? collect()) as $g)
                <a href="{{ route('catalog.game', $g->slug) }}" class="mnav-row {{ $activeGameSlug === $g->slug ? 'is-on' : '' }}" @if ($activeGameSlug === $g->slug) aria-current="page" @endif>{{ $g->name }}</a>
            @empty
                <p class="mnav-empty">Katalog game menyusul.</p>
            @endforelse
            @if (($navDevelopers ?? collect())->isNotEmpty())
                <span class="mnav-row mnav-row--subtle">{{ __('admin.developer') }}: @foreach ($navDevelopers as $dev) {{ $dev->name }}{@endforeach}</span>
            @endif
        </div>

        <div class="mnav-group">
            <p class="mnav-eyebrow">Informasi</p>
            @foreach ([['label' => 'Tentang Kami', 'href' => route('page.tentang-kami')], ['label' => 'FAQ', 'href' => route('page.faq')], ['label' => 'Cara Belanja', 'href' => route('page.cara-belanja')]] as $link)
                <a href="{{ $link['href'] }}" class="mnav-row">{{ $link['label'] }}</a>
            @endforeach
        </div>

        @auth
            <div class="mnav-group mnav-group--end">
                <p class="mnav-eyebrow">Sesi</p>
                <a href="{{ route('profile.edit') }}" class="mnav-row">Edit Profil</a>
                <a href="{{ route('reseller.masuk') }}" class="mnav-row">Area Sócio</a>
                <form method="POST" action="{{ route('logout') }}" class="mnav-signout">
                    @csrf
                    <button type="submit" class="mnav-row mnav-row--danger">Keluar</button>
                </form>
            </div>
        @endauth
    </div>
</div>
