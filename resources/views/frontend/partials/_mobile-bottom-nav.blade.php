{{--
    Bilah tab bawah — SATU-SATUNYA navigasi utama di layar < 1024px.

    Rombakan 21 Des 2026. Sebelumnya navigasi mobile tersebar di tiga tempat
    (hamburger: Beranda + Akun Saya · header: keranjang + profil · tab bar:
    Home, Katalog, keranjang, Pesanan, Akun) sehingga satu tujuan bisa dicapai
    lewat dua-tiga tombol berbeda. Sekarang tab bar memegang semua tujuan
    utama; header hanya menyisakan logo + cari + notifikasi, dan laci menu
    hanya memuat hal yang tidak muat di tab (game/developer, program, info).

    Tab "Akun" membuka bottom sheet: tamu melihat Masuk/Daftar, pengguna login
    melihat pintasan akun + Keluar. Jadi tab ini bukan tautan ke halaman
    desktop, melainkan pintu akun versi ponsel.
--}}
@php
    $auth = auth()->check();
    $cartCount = $auth ? ($cartCount ?? 0) : 0;
    $unreadCount = (int) ($bellUnreadCount ?? 0);
    $routeName = (string) request()->route()?->getName();

    $tabs = [
        [
            'key' => 'home',
            'label' => 'Beranda',
            'href' => route('home'),
            'icon' => 'home',
            'on' => $routeName === 'home',
        ],
        [
            'key' => 'catalog',
            'label' => 'Katalog',
            'href' => route('catalog.all'),
            'icon' => 'grid',
            'needs_auth' => true,
            'on' => str_starts_with($routeName, 'catalog') || in_array($routeName, ['search', 'product.show', 'page.preorder-baru'], true),
        ],
        [
            'key' => 'cart',
            'label' => 'Keranjang',
            'href' => route('cart.index'),
            'icon' => 'shopping-cart',
            'needs_auth' => true,
            'badge' => $cartCount,
            'on' => str_starts_with($routeName, 'cart') || str_starts_with($routeName, 'checkout'),
        ],
        [
            'key' => 'orders',
            'label' => 'Pesanan',
            'href' => route('orders.index'),
            'icon' => 'receipt',
            'needs_auth' => true,
            'on' => str_starts_with($routeName, 'orders'),
        ],
    ];

    $accountOn = str_starts_with($routeName, 'profile') || in_array($routeName, ['dashboard', 'verification.notice'], true);

    // PRD 7.2 + 38: katalog, keranjang, dan pesanan tertutup untuk tamu. Di desktop
    // middleware yang memantulkan mereka ke /login; di ponsel pantulan itu terasa
    // seperti tombol rusak (ketuk tab → ditolak). Jadi untuk tamu, tab yang butuh
    // akun langsung menuju /login dan membawa halaman asal sebagai ?redirect=,
    // supaya setelah masuk mereka mendarat di tempat yang tadi dituju.
    //
    // request()->getRequestUri() dipakai, bukan url()->current(): helper
    // safe_redirect_target() hanya menerima path internal, sedangkan url()
    // menghasilkan URL absolut (skema + host) yang justru ditolak.
    $backPath = request()->getRequestUri();
    $loginBack = route('login').'?redirect='.urlencode($backPath);

    foreach ($tabs as $i => $tab) {
        // Pengaman needs_auth dihapus — tab bar selalu tampil untuk semua pengguna
// if (! empty($tab['needs_auth']) && ! $auth) {
//             $tabs[$i]['href'] = $loginBack;
//             $tabs[$i]['on'] = false;
//         }
    }
@endphp

<nav class="mtb" aria-label="Navigasi utama">
    @foreach ($tabs as $tab)
        <a href="{{ $tab['href'] }}" class="mtb-item {{ $tab['on'] ? 'is-on' : '' }}" @if ($tab['on']) aria-current="page" @endif>
            <span class="mtb-ico">
                <x-dynamic-component :component="'icons.'.$tab['icon']" width="22" height="22" />
                @if (($tab['badge'] ?? 0) > 0)
                    <span class="mtb-badge">{{ $tab['badge'] > 99 ? '99+' : $tab['badge'] }}</span>
                @endif
            </span>
            <span class="mtb-label">{{ $tab['label'] }}</span>
        </a>
    @endforeach

    <button type="button" class="mtb-item {{ $accountOn ? 'is-on' : '' }}" data-mnav-open="account" aria-expanded="false" aria-controls="mnav-account">
        <span class="mtb-ico">
            <x-icons.user width="22" height="22" />
            @if ($auth && $unreadCount > 0)
                <span class="mtb-badge mtb-badge--dot" aria-hidden="true"></span>
            @endif
        </span>
        <span class="mtb-label">Akun</span>
    </button>
</nav>

{{-- ═══ Sheet akun ═══ --}}
<div class="mnav-sheet mnav-sheet--account" id="mnav-account" role="dialog" aria-modal="true" aria-label="Akun" hidden>
    <div class="mnav-sheet__head">
        @if ($auth)
            <div class="mnav-account-id">
                <p class="mnav-sheet__title">{{ auth()->user()->name }}</p>
                <p class="mnav-account-mail">{{ auth()->user()->email }}</p>
            </div>
        @else
            <p class="mnav-sheet__title">Akun</p>
        @endif
        <button type="button" class="mnav-hit mnav-hit--quiet" data-mnav-close aria-label="Tutup">
            <x-icons.x-lg width="18" height="18" />
        </button>
    </div>

    <div class="mnav-sheet__body">
        @auth
            @php
                $socio = auth()->user()->customer?->reseller_status;
                $isSocio = $socio !== null && $socio !== 'none';
            @endphp

            <div class="mnav-group">
                <p class="mnav-eyebrow">Belanja</p>
                <a href="{{ route('dashboard') }}" class="mnav-row mnav-row--icon">
                    <x-icons.receipt width="17" height="17" /><span>Tagihan Saya</span>
                </a>
                <a href="{{ route('orders.index') }}" class="mnav-row mnav-row--icon">
                    <x-icons.bag width="17" height="17" /><span>Pesanan Saya</span>
                </a>
                <a href="{{ route('cart.index') }}" class="mnav-row mnav-row--icon">
                    <x-icons.shopping-cart width="17" height="17" /><span>Keranjang</span>
                    @if ($cartCount > 0)<span class="mnav-row__count">{{ $cartCount }}</span>@endif
                </a>
            </div>

            @unless ($isSocio)
                <div class="mnav-group">
                    <p class="mnav-eyebrow">Loyalitas</p>
                    <a href="{{ route('profile.coins') }}" class="mnav-row mnav-row--icon">
                        <x-icons.coins width="17" height="17" /><span>Koin</span>
                    </a>
                    <a href="{{ route('profile.wallet') }}" class="mnav-row mnav-row--icon">
                        <x-icons.ticket width="17" height="17" /><span>Voucher</span>
                    </a>
                    <a href="{{ route('profile.referral') }}" class="mnav-row mnav-row--icon">
                        <x-icons.people width="17" height="17" /><span>Undang Teman</span>
                    </a>
                </div>
            @endunless

            <div class="mnav-group">
                <p class="mnav-eyebrow">Profil</p>
                <a href="{{ route('profile.notifications') }}" class="mnav-row mnav-row--icon">
                    <x-icons.bell width="17" height="17" /><span>Notifikasi</span>
                    @if ($unreadCount > 0)<span class="mnav-row__count">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>@endif
                </a>
                <a href="{{ route('profile.edit') }}" class="mnav-row mnav-row--icon">
                    <x-icons.user width="17" height="17" /><span>Edit Profil</span>
                </a>
                @if ($isSocio)
                    <a href="{{ route('reseller.masuk') }}" class="mnav-row mnav-row--icon">
                        <x-icons.trophy width="17" height="17" /><span>Area Sócio</span>
                    </a>
                @endif
            </div>

            <form method="POST" action="{{ route('logout') }}" class="mnav-group mnav-group--end">
                @csrf
                <button type="submit" class="mnav-row mnav-row--icon mnav-row--danger">
                    <x-icons.box-arrow-right width="17" height="17" /><span>Keluar</span>
                </button>
            </form>
        @else
            <div class="mnav-group">
                <p class="mnav-eyebrow">Masuk dulu, ya</p>
                <p class="mnav-note">Katalog, keranjang, dan pesanan terbuka setelah kamu punya akun. Halaman informasi tetap bisa dibaca tanpa masuk.</p>
                <div class="mnav-auth">
                    <a href="{{ $loginBack }}" class="mnav-auth__btn is-primary">Masuk</a>
                    <a href="{{ route('register') }}?redirect={{ urlencode($backPath) }}" class="mnav-auth__btn">Buat akun</a>
                </div>
            </div>

            <div class="mnav-group">
                <p class="mnav-eyebrow">Kenali dulu</p>
                <a href="{{ route('page.cara-belanja') }}" class="mnav-row">Cara Belanja</a>
                <a href="{{ route('page.faq') }}" class="mnav-row">Tanya Jawab Umum</a>
                <a href="{{ route('reseller.show') }}" class="mnav-row">Program Sócio</a>
            </div>
        @endauth
    </div>
</div>
