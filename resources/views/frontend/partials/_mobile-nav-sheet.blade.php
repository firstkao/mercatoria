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
        // "Cara Belanja" sudah ada di grup atas.
        ->reject(fn (string $slug) => $slug === 'cara-belanja')
        ->map(function (string $slug) {
            $route = 'page.'.$slug;
            if (! \Illuminate\Support\Facades\Route::has($route)) {
                return null;
            }

            $label = [
                'tentang-kami' => 'Tentang Kami',
                'faq' => 'Tanya Jawab Umum',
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
            <input type="search" name="q" placeholder="Cari merch, karakter, game" aria-label="Kata kunci pencarian" autocomplete="off" enterkeyhint="search">
            <button type="submit">Cari</button>
        </form>

        {{-- Katalog dulu: konten utama yang paling sering dicari. --}}
        <div class="mnav-group">
            <p class="mnav-eyebrow">Katalog</p>
            @forelse (($navGames ?? collect()) as $g)
                <a href="{{ route('catalog.game', $g->slug) }}" class="mnav-row {{ $activeGameSlug === $g->slug ? 'is-on' : '' }}" @if ($activeGameSlug === $g->slug) aria-current="page" @endif>{{ $g->name }}</a>
            @empty
                <p class="mnav-empty">Katalog game menyusul.</p>
            @endforelse
            @if (($navDevelopers ?? collect())->isNotEmpty())
                <p class="mnav-eyebrow" style="margin-top:8px;">Developer</p>
            @endif
            @foreach (($navDevelopers ?? collect()) as $dev)
                <a href="{{ route('catalog.developer', $dev->slug) }}" class="mnav-row {{ $activeDeveloperSlug === $dev->slug ? 'is-on' : '' }}" @if ($activeDeveloperSlug === $dev->slug) aria-current="page" @endif>{{ $dev->name }}</a>
            @endforeach
        </div>

        <div class="mnav-group">
            <p class="mnav-eyebrow">Program</p>
            <a href="{{ url('preorder-baru') }}" class="mnav-row {{ request()->routeIs('page.preorder-baru') ? 'is-on' : '' }}">Pre-order Baru</a>
            <a href="{{ route('reseller.show') }}" class="mnav-row {{ request()->routeIs('reseller.*') ? 'is-on' : '' }}">Sócio <span class="mnav-row__hint">Program reseller</span></a>
        </div>

        <div class="mnav-group">
            <p class="mnav-eyebrow">Informasi</p>
            <a href="{{ route('page.cara-belanja') }}" class="mnav-row {{ request()->routeIs('page.cara-belanja') ? 'is-on' : '' }}">Cara Belanja</a>
            @foreach ($infoLinks as $link)
                <a href="{{ $link['href'] }}" class="mnav-row">{{ $link['label'] }}</a>
            @endforeach
        </div>

        @php
            \$socialIcons = array_filter([
                'url_instagram' => ['instagram', 'Instagram'],
                'url_facebook' => ['facebook', 'Facebook'],
                'url_x' => ['twitter-x', 'X'],
                'url_threads' => ['threads', 'Threads'],
            ], fn (\$key) => social_link(\$key) !== null, ARRAY_FILTER_USE_KEY);
        @endphp
        @if (\$socialIcons || wa_link())
            <div class="mnav-group">
                <p class="mnav-eyebrow">Sosial Media</p>
                <div class="flex items-center gap-3 px-4 py-2">
                    @foreach (\$socialIcons as \$key => [\$icon, \$label])
                        <a href="{{ social_link(\$key) }}" target="_blank" rel="noopener" class="mnav-row" style="min-height:auto; padding:8px;" aria-label="{{ \$label }}"><x-dynamic-component :component="'icons.'.\$icon" width="20" height="20" /></a>
                    @endforeach
                    @if (\$waIcon = wa_link())
                        <a href="{{ \$waIcon }}" target="_blank" rel="noopener" class="mnav-row" style="min-height:auto; padding:8px;" aria-label="WhatsApp"><x-icons.whatsapp width="20" height="20" /></a>
                    @endif
                </div>
            </div>
        @endif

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
