@php
    // Slug game aktif: route product/kategori punya param `game` (model),
    // sedangkan route katalog game memakai param `slug` (string).
    // Param bisa berupa string mentah (route office yang binding-nya gagal), jadi wajib dicek tipenya.
    $gameParam = request()->route('game');
    $developerParam = request()->route('developer');
    $routeSlug = request()->route('slug');

    $activeGameSlug = $gameParam instanceof \App\Models\Game
        ? $gameParam->slug
        : (request()->routeIs('catalog.game') && is_string($routeSlug) ? $routeSlug : null);

    $activeDeveloperSlug = $developerParam instanceof \App\Models\Developer ? $developerParam->slug : null;

    // Status aktif ikon kanan: keranjang saat di halaman cart, akun saat di dashboard/profil.
    $cartActive = request()->routeIs('cart.*');
    $accountActive = request()->routeIs('dashboard') || request()->routeIs('profile.*');
    // Halaman preorder builder (slug tunggal /preorder-baru) + halaman Sócio (PRD §52).
    $preorderActive = request()->path() === 'preorder-baru';
    $resellerActive = request()->routeIs('reseller.show');
@endphp
{{-- Tombol auth: style lokal, tidak bergantung utility arbitrary-value yang belum ada di build CSS. --}}
<style>
    .nav-auth-login {
        display: inline-block; border: 1px solid #26222f; border-radius: 8px;
        padding: 6px 16px; font-size: 12px; font-weight: 600; color: #26222f;
        transition: border-color .15s, color .15s;
    }
    .nav-auth-login:hover { border-color: #0C6FA6; color: #0C6FA6; }
    .nav-auth-register {
        display: inline-block; border-radius: 8px; padding: 6px 16px;
        font-size: 12px; font-weight: 600; color: #fff; background: #26222f;
        transition: background .15s;
    }
    .nav-auth-register:hover { background: #3f3a4a; }
</style>
<div class="mx-auto hidden min-h-[72px] w-full max-w-[1300px] items-center justify-between gap-3 px-4 lg:grid lg:grid-cols-3">
    <nav class="flex items-center gap-5" aria-label="Menu utama">
        <a href="{{ route('home') }}" class="text-[13px] font-medium {{ request()->routeIs('home') ? 'text-[#0C6FA6]' : 'text-[#26222f]' }}">Beranda</a>

        {{-- Dropdown Game --}}
        <details class="group relative">
            <summary class="flex cursor-pointer list-none items-center gap-1 text-[13px] font-medium {{ request()->routeIs('catalog.game', 'catalog.category', 'catalog.all') ? 'text-[#0C6FA6]' : 'text-[#26222f]' }} transition-colors hover:text-[#0C6FA6]">
                Game
                <span class="text-[10px] transition-transform group-open:rotate-180">&#9662;</span>
            </summary>
            <div class="absolute left-0 top-full z-20 mt-2 max-h-80 w-56 overflow-y-auto rounded-lg border border-rule bg-white py-2 shadow-sm">
                @forelse (($navGames ?? collect()) as $g)
                    <a href="{{ route('catalog.game', $g->slug) }}" class="block px-3.5 py-1.5 text-[12px] transition-colors hover:bg-[#f7f7f7] hover:text-[#0C6FA6] {{ $activeGameSlug === $g->slug ? 'font-semibold text-[#0C6FA6]' : 'text-[#26222f]' }}" @if ($activeGameSlug === $g->slug) aria-current="page" @endif>{{ $g->name }}</a>
                @empty
                    <a href="{{ route('coming-soon') }}" class="block px-3.5 py-1.5 text-[12px] text-[#757575]">Menyusul</a>
                @endforelse
            </div>
        </details>

        {{-- Dropdown Developer --}}
        <details class="group relative">
            <summary class="flex cursor-pointer list-none items-center gap-1 text-[13px] font-medium {{ request()->routeIs('catalog.developer') ? 'text-[#0C6FA6]' : 'text-[#26222f]' }} transition-colors hover:text-[#0C6FA6]">
                Developer
                <span class="text-[10px] transition-transform group-open:rotate-180">&#9662;</span>
            </summary>
            <div class="absolute left-0 top-full z-20 mt-2 max-h-80 w-56 overflow-y-auto rounded-lg border border-rule bg-white py-2 shadow-sm">
                @forelse (($navDevelopers ?? collect()) as $dev)
                    <a href="{{ route('catalog.developer', $dev->slug) }}" class="block px-3.5 py-1.5 text-[12px] transition-colors hover:bg-[#f7f7f7] hover:text-[#0C6FA6] {{ $activeDeveloperSlug === $dev->slug ? 'font-semibold text-[#0C6FA6]' : 'text-[#26222f]' }}" @if ($activeDeveloperSlug === $dev->slug) aria-current="page" @endif>{{ $dev->name }}</a>
                @empty
                    <a href="{{ route('coming-soon') }}" class="block px-3.5 py-1.5 text-[12px] text-[#757575]">Menyusul</a>
                @endforelse
            </div>
        </details>

        <a href="{{ url('preorder-baru') }}" class="text-[13px] font-medium {{ $preorderActive ? 'text-[#0C6FA6]' : 'text-[#26222f]' }} transition-colors hover:text-[#0C6FA6]">Pre-order Baru</a>

        {{-- PRD §52 v4.20: halaman program Sócio (reseller) — program khusus seperti Pre-order Baru. --}}
        <a href="{{ route('reseller.show') }}" title="Program reseller Mercatoria" class="text-[13px] font-medium {{ $resellerActive ? 'text-[#0C6FA6]' : 'text-[#26222f]' }} transition-colors hover:text-[#0C6FA6]">Sócio</a>
    </nav>

    <a href="{{ route('home') }}" class="flex items-center justify-center no-underline">
        <img src="{{ asset('logo.png') }}" alt="Mercatoria" class="h-12 w-auto lg:h-16" width="1608" height="494">
    </a>

    <div class="flex items-center justify-end gap-3">
        <a href="{{ route('search') }}" class="text-[#26222f] transition-colors hover:text-[#0C6FA6]" aria-label="Cari">
            <x-icons.magnifying-glass width="18" height="18" />
        </a>
        {{-- Ikon sosmed: render hanya yang settingnya sudah diisi. Default
             setting adalah "#", dan tautan mati "#" bikin klik melompat ke
             atas halaman (temuan audit 19 Des 2026). WA memakai `wa_admin` —
             nomor yang sama dengan tombol WA mengapung. --}}
        @php
            $socialIcons = array_filter([
                'url_instagram' => ['instagram', 'Instagram'],
                'url_facebook' => ['facebook', 'Facebook'],
                'url_x' => ['twitter-x', 'X'],
                'url_threads' => ['threads', 'Threads'],
            ], fn ($key) => social_link($key) !== null, ARRAY_FILTER_USE_KEY);
        @endphp
        @if ($socialIcons || wa_link())
            <div class="flex items-center gap-2.5 text-[#26222f]">
                @foreach ($socialIcons as $key => [$icon, $label])
                    <a href="{{ social_link($key) }}" target="_blank" rel="noopener" class="transition-colors hover:text-[#0C6FA6]" aria-label="{{ $label }}"><x-dynamic-component :component="'icons.'.$icon" width="16" height="16" /></a>
                @endforeach
                @if ($waIcon = wa_link())
                    <a href="{{ $waIcon }}" target="_blank" rel="noopener" class="transition-colors hover:text-[#0C6FA6]" aria-label="WhatsApp"><x-icons.whatsapp width="16" height="16" /></a>
                @endif
            </div>
        @endif
        @auth
            <a href="{{ route('cart.index') }}" class="group flex items-center gap-2 {{ $cartActive ? 'text-[#0C6FA6] font-semibold' : 'text-[#26222f]' }} transition-colors hover:text-[#0C6FA6]" aria-label="Keranjang" @if ($cartActive) aria-current="page" @endif>
                <span data-cart-total class="text-[13px] font-bold" @if (empty($cartTotal)) style="display:none" @endif>{{ format_rp($cartTotal ?? 0) }}</span>
                <span class="relative inline-flex" style="width:18px;height:18px;">
                    <x-icons.shopping-cart width="18" height="18" />
                    <span data-cart-count class="absolute -right-1.5 -top-1.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-[#9E2B25] px-1 text-[9px] font-semibold text-white" style="z-index:1;@if (($cartCount ?? 0) < 1)display:none;@endif">{{ $cartCount ?? 0 }}</span>
                </span>
            </a>
            <x-notification-bell :notifications="$bellNotifications ?? []" :unread-count="$bellUnreadCount ?? 0" />
            <a href="{{ route('dashboard') }}" class="flex items-center gap-1.5 {{ $accountActive ? 'text-[#0C6FA6] font-semibold' : 'text-[#26222f]' }} transition-colors hover:text-[#0C6FA6]" aria-label="Akun" @if ($accountActive) aria-current="page" @endif><x-icons.user width="18" height="18" /></a>
        @else
            <a href="{{ route('login') }}" class="nav-auth-login">Login</a>
            <a href="{{ route('register') }}" class="nav-auth-register">Daftar</a>
        @endauth
    </div>
</div>

{{-- Mobile --}}
<div class="mx-auto flex min-h-[64px] w-full max-w-[1300px] items-center justify-between gap-3 px-4 lg:hidden">
    <details class="relative">
        <summary class="flex h-10 w-10 cursor-pointer list-none items-center justify-center text-[#26222f]" aria-label="Menu">
            <x-icons.list width="22" height="22" />
        </summary>
        <div class="absolute left-0 top-full z-20 mt-2 w-64 rounded-lg border border-rule bg-white py-2 shadow-sm">
            <a href="{{ route('home') }}" class="block px-4 py-2.5 text-[13px] font-medium {{ request()->routeIs('home') ? 'text-[#0C6FA6]' : 'text-[#26222f]' }}">Beranda</a>
            <a href="{{ url('preorder-baru') }}" class="block px-4 py-2.5 text-[13px] {{ $preorderActive ? 'text-[#0C6FA6]' : 'text-[#26222f]' }}">Pre-order Baru</a>
            <a href="{{ route('reseller.show') }}" title="Program reseller Mercatoria" class="block px-4 py-2.5 text-[13px] {{ $resellerActive ? 'text-[#0C6FA6]' : 'text-[#26222f]' }}">Sócio</a>

            <details class="group mt-1 border-t border-rule pt-1">
                <summary class="flex cursor-pointer list-none items-center justify-between px-4 py-2.5 text-[13px] font-medium {{ $activeGameSlug ? 'text-[#0C6FA6]' : 'text-[#26222f]' }}">
                    Game
                    <span class="text-[10px] text-[#757575] transition-transform group-open:rotate-180">&#9662;</span>
                </summary>
                <div class="max-h-64 overflow-y-auto">
                    @forelse (($navGames ?? collect()) as $g)
                        <a href="{{ route('catalog.game', $g->slug) }}" class="block px-4 py-2 text-[12px] {{ $activeGameSlug === $g->slug ? 'font-semibold text-[#0C6FA6]' : 'text-[#26222f]' }}" @if ($activeGameSlug === $g->slug) aria-current="page" @endif>{{ $g->name }}</a>
                    @empty
                        <p class="px-4 py-2 text-[12px] text-[#757575]">Menyusul</p>
                    @endforelse
                </div>
            </details>

            <details class="group mt-1 border-t border-rule pt-1">
                <summary class="flex cursor-pointer list-none items-center justify-between px-4 py-2.5 text-[13px] font-medium {{ $activeDeveloperSlug ? 'text-[#0C6FA6]' : 'text-[#26222f]' }}">
                    Developer
                    <span class="text-[10px] text-[#757575] transition-transform group-open:rotate-180">&#9662;</span>
                </summary>
                <div class="max-h-64 overflow-y-auto">
                    @forelse (($navDevelopers ?? collect()) as $dev)
                        <a href="{{ route('catalog.developer', $dev->slug) }}" class="block px-4 py-2 text-[12px] {{ $activeDeveloperSlug === $dev->slug ? 'font-semibold text-[#0C6FA6]' : 'text-[#26222f]' }}" @if ($activeDeveloperSlug === $dev->slug) aria-current="page" @endif>{{ $dev->name }}</a>
                    @empty
                        <p class="px-4 py-2 text-[12px] text-[#757575]">Menyusul</p>
                    @endforelse
                </div>
            </details>

            @auth
                <div class="mt-1 border-t border-rule pt-1">
                    <a href="{{ route('dashboard') }}" class="block px-4 py-2.5 text-[13px] font-medium text-[#26222f]">Akun Saya</a>
                </div>
            @endauth
        </div>
    </details>

    <a href="{{ route('home') }}" class="flex items-center no-underline">
        <img src="{{ asset('logo.png') }}" alt="Mercatoria" class="h-10 w-auto" width="1608" height="494">
    </a>

    <div class="flex items-center gap-2">
        <a href="{{ route('search') }}" class="flex h-10 w-10 items-center justify-center text-[#26222f] transition-colors hover:text-[#0C6FA6]" aria-label="Cari">
            <x-icons.magnifying-glass width="20" height="20" />
        </a>
        @auth
            <a href="{{ route('cart.index') }}" class="relative flex h-10 w-10 items-center justify-center {{ $cartActive ? 'text-[#0C6FA6]' : 'text-[#26222f]' }} transition-colors hover:text-[#0C6FA6]" aria-label="Keranjang" @if ($cartActive) aria-current="page" @endif>
                <x-icons.shopping-cart width="20" height="20" />
                <span data-cart-count class="absolute right-0 top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-[#9E2B25] px-1 text-[9px] font-bold leading-none text-white" @if (($cartCount ?? 0) < 1) style="display:none" @endif>{{ $cartCount ?? 0 }}</span>
            </a>
            <a href="{{ route('dashboard') }}" class="flex h-10 w-10 items-center justify-center {{ $accountActive ? 'text-[#0C6FA6]' : 'text-[#26222f]' }}" aria-label="Akun" @if ($accountActive) aria-current="page" @endif>
                <x-icons.user width="20" height="20" />
            </a>
        @else
            <a href="{{ route('login') }}" class="nav-auth-login" style="padding:5px 10px;">Login</a>
            <a href="{{ route('register') }}" class="nav-auth-register" style="padding:5px 10px;">Daftar</a>
        @endauth
    </div>
</div>
