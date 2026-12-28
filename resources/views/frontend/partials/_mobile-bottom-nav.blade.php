@php
    $unreadCount = (int) ($bellUnreadCount ?? 0);

    // Tombol Masuk membawa halaman asal sebagai ?redirect= supaya setelah login
    // tamu mendarat di tempat yang tadi dituju. Di halaman auth sendiri parameter
    // redirect tidak digunakan (sudah ada di form).
    $backPath = request()->getRequestUri();
    $loginBack = route('login').'?redirect='.urlencode($backPath);

    $auth = \Illuminate\Support\Facades\Auth::check();

    // Daftar tab untuk mobile bottom nav
    // - needs_auth = true: hanya tampil untuk pengguna login
    // - needs_auth = false: tampil untuk semua (tamu/login)
    $tabs = [
        // Tab yang butuh login: Pesanan, Keranjang, Akun
        [
            'label' => 'Pesanan',
            'icon' => 'ri-shopping-basket-line',
            'href' => route('profile.orders.index'),
            'needs_auth' => true,
            'on' => str_starts_with($routeName, 'orders'),
        ],
        [
            'label' => 'Keranjang',
            'icon' => 'ri-shopping-cart-line',
            'href' => route('cart.index'),
            'needs_auth' => true,
            'on' => str_starts_with($routeName, 'cart'),
            'badge' => $cartCount,
        ],
        [
            'label' => 'Akun',
            'icon' => 'ri-user-line',
            'href' => route('profile.show'),
            'needs_auth' => true,
            'on' => str_starts_with($routeName, 'profile'),
        ],
        // Tab bebas untuk tamu dan login: Pencarian, Daftar
        [
            'label' => 'Cari',
            'icon' => 'ri-search-line',
            'href' => route('search'),
            'needs_auth' => false,
            'on' => false,
        ],
        [
            'label' => 'Daftar',
            'icon' => 'ri-user-add-line',
            'href' => route('register'),
            'needs_auth' => false,
            'on' => false,
        ],
    ];
@endphp

<nav class="mtb" aria-label="Navigasi utama">
    @foreach ($tabs as $i => $tab)
        @if ($tab['needs_auth'])
            @auth
                <a href="{{ $tab['href'] }}" class="mtb-item {{ $tab['on'] ? 'is-on' : '' }}" @if ($tab['on']) aria-current="page" @endif>
                    <span>{{ $tab['label'] }}</span>
                </a>
            @else
                <a href="{{ $loginBack }}" class="mtb-item mtb-item--auth-req">
                    <span>{{ $tab['label'] }}</span>
                </a>
            @endauth
        @else
            <a href="{{ $tab['href'] }}" class="mtb-item {{ $tab['on'] ? 'is-on' : '' }}" @if ($tab['on']) aria-current="page" @endif>
                <span>{{ $tab['label'] }}</span>
            </a>
        @endif
    @endforeach
</nav>
