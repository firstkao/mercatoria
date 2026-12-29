@php
    $unreadCount = (int) ($bellUnreadCount ?? 0);

    // Tombol Masuk membawa halaman asal sebagai ?redirect= supaya setelah login
    // tamu mendarat di tempat yang tadi dituju. Di halaman auth sendiri parameter
    // redirect tidak digunakan (sudah ada di form).
    $backPath = request()->getRequestUri();
    $loginBack = route('login').'?redirect='.urlencode($backPath);
    $registerBack = route('register').'?redirect='.urlencode($backPath);

    $auth = \Illuminate\Support\Facades\Auth::check();

    // Daftar tab untuk mobile bottom nav
    // - Hanya tampil "Daftar" untuk tamu
    // - Butuh login untuk Pesanan/Keranjang (tapi dikecuali untuk tamu)
    $tabs = [
        [
            'label' => 'Daftar',
            'icon' => 'ri-user-line',
            'href' => $registerBack,
            'needs_auth' => false,
            'guest_only' => true,
            'on' => request()->routeIs('register', 'register.store'),
        ],
    ];
@endphp

<nav class="mtb" aria-label="Navigasi utama">
    @foreach ($tabs as $tab)
        @if ($tab['guest_only'] && !$auth)
            <a href="{{ $tab['href'] }}" class="mtb-item mtb-item--auth-req">
                <span>{{ $tab['label'] }}</span>
            </a>
        @elseif ($tab['needs_auth'] && $auth)
            <a href="{{ $tab['href'] }}" class="mtb-item {{ $tab['on'] ? 'is-on' : '' }}" @if ($tab['on']) aria-current="page" @endif>
                <span>{{ $tab['label'] }}</span>
            </a>
        @elseif (!$tab['needs_auth'] && !$tab['guest_only'])
            <a href="{{ $tab['href'] }}" class="mtb-item {{ $tab['on'] ? 'is-on' : '' }}" @if ($tab['on']) aria-current="page" @endif>
                <span>{{ $tab['label'] }}</span>
            </a>
        @endif
    @endforeach
</nav>
