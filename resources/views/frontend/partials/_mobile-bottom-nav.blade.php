@php
    $auth = \Illuminate\Support\Facades\Auth::check();
    $routeName = (string) request()->route()?->getName();

    $cartCount = $auth ? (int) ($cartCount ?? 0) : 0;
    $unreadCount = (int) ($bellUnreadCount ?? 0);

    // Halaman asal dibawa sebagai ?redirect= supaya tamu mendarat kembali di
    // tempat yang tadi dituju. getRequestUri() dipakai, bukan url()->current():
    // safe_redirect_target() hanya menerima path internal.
    $backPath = request()->getRequestUri();
    $loginBack = route('login').'?redirect='.urlencode($backPath);
    $registerBack = route('register').'?redirect='.urlencode($backPath);

    $tabs = [
        [
            'label' => 'Pesanan',
            'icon' => 'receipt',
            'href' => route('orders.index'),
            'needs_auth' => true,
            'on' => str_starts_with($routeName, 'orders'),
        ],
        [
            'label' => 'Keranjang',
            'icon' => 'shopping-cart',
            'href' => route('cart.index'),
            'needs_auth' => true,
            'badge' => $cartCount,
            'on' => str_starts_with($routeName, 'cart') || str_starts_with($routeName, 'checkout'),
        ],
        [
            'label' => 'Cari',
            'icon' => 'magnifying-glass',
            'href' => route('search'),
            'needs_auth' => false,
            'on' => $routeName === 'search',
        ],
        [
            'label' => 'Daftar',
            'icon' => 'user',
            'href' => $registerBack,
            'needs_auth' => false,
            'guest_only' => true,
            'on' => request()->routeIs('register', 'register.store'),
        ],
    ];
@endphp

<nav class="mtb {{ $auth ? 'mtb--auth' : 'mtb--guest' }}" aria-label="Navigasi utama">
    @foreach ($tabs as $tab)
        @continue(($tab['needs_auth'] ?? false) && ! $auth)
        @continue(($tab['guest_only'] ?? false) && $auth)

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
</nav>