@php
    $auth = \Illuminate\Support\Facades\Auth::check();

    $cartCount = $auth ? (int) ($cartCount ?? 0) : 0;
    $routeName = (string) request()->route()?->getName();

    // Tombol Masuk membawa halaman asal sebagai ?redirect= supaya setelah login
    // tamu mendarat di tempat yang tadi dituju. Di halaman auth sendiri parameter
    // redirect tidak digunakan (sudah ada di form).
    $backPath = request()->getRequestUri();
    $loginBack = route('login').'?redirect='.urlencode($backPath);
    $registerBack = route('register').'?redirect='.urlencode($backPath);
@endphp

<nav class="mtb {{ $auth ? 'mtb--auth' : 'mtb--guest' }}" aria-label="Navigasi utama">
    @if ($auth)
        <a href="{{ route('home') }}" class="mtb-item {{ $routeName === 'home' ? 'is-on' : '' }}" @if ($routeName === 'home') aria-current="page" @endif>
            <span class="mtb-ico">
                <x-icons.home width="22" height="22" />
            </span>
            <span class="mtb-label">Beranda</span>
        </a>
        <a href="{{ route('catalog.all') }}" class="mtb-item {{ $routeName === 'catalog.all' ? 'is-on' : '' }}" @if ($routeName === 'catalog.all') aria-current="page" @endif>
            <span class="mtb-ico">
                <x-icons.grid width="22" height="22" />
            </span>
            <span class="mtb-label">Katalog</span>
        </a>
        <a href="{{ route('cart.index') }}" class="mtb-item {{ str_starts_with($routeName, 'cart') || str_starts_with($routeName, 'checkout') ? 'is-on' : '' }}" @if (str_starts_with($routeName, 'cart') || str_starts_with($routeName, 'checkout')) aria-current="page" @endif>
            <span class="mtb-ico">
                <x-icons.shopping-cart width="22" height="22" />
                @if ($cartCount > 0)
                    <span class="mtb-badge">{{ $cartCount > 99 ? '99+' : $cartCount }}</span>
                @endif
            </span>
            <span class="mtb-label">Keranjang</span>
        </a>
        <a href="{{ route('orders.index') }}" class="mtb-item {{ str_starts_with($routeName, 'orders') ? 'is-on' : '' }}" @if (str_starts_with($routeName, 'orders')) aria-current="page" @endif>
            <span class="mtb-ico">
                <x-icons.receipt width="22" height="22" />
            </span>
            <span class="mtb-label">Pesanan</span>
        </a>
        <a href="{{ route('dashboard') }}" class="mtb-item {{ str_starts_with($routeName, 'profile') || $routeName === 'dashboard' ? 'is-on' : '' }}" @if (str_starts_with($routeName, 'profile') || $routeName === 'dashboard') aria-current="page" @endif>
            <span class="mtb-ico">
                <x-icons.user width="22" height="22" />
            </span>
            <span class="mtb-label">Akun</span>
        </a>
    @else
        <a href="{{ $registerBack }}" class="mtb-item mtb-item--auth-req">
            <span class="mtb-ico">
                <x-icons.user width="22" height="22" />
            </span>
            <span class="mtb-label">Daftar</span>
        </a>
    @endif
</nav>