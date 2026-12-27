{{--
    Bilah atas versi ponsel — bagian dari <header> di _header.blade.php.

    Aturan pembagian tugas (rombakan 21 Des 2026): di layar < 1024px navigasi
    utama HANYA milik tab bar bawah. Bilah ini sengaja tidak lagi memuat
    ikon keranjang maupun profil — keduanya sudah jadi tab, dan menampilkannya
    dua kali membuat pengguna memindai dua baris untuk menemukan tujuan yang
    sama. Sisa tugas bilah ini: menu sekunder (hamburger), logo, cari, notifikasi.

    Rute disembunyikan untuk tamu: keranjang & akun butuh sesi, jadi yang
    tampil tombol Masuk.
--}}
@php
    $unreadCount = (int) ($bellUnreadCount ?? 0);

    // Tombol Masuk membawa halaman asal sebagai ?redirect= supaya setelah login
    // tamu mendarat di tempat yang tadi dituju. Di halaman auth sendiri parameter
    // ini tidak berguna (login → login), jadi tautannya dibiarkan polos.
    // getRequestUri(), bukan url()->current(): safe_redirect_target() hanya
    // menerima path internal, sedangkan url() menghasilkan URL absolut.
    $authRoute = request()->routeIs('login', 'login.store', 'register', 'register.store', 'password.*', 'reseller.masuk');
    $loginHref = $authRoute
        ? route('login')
        : route('login').'?redirect='.urlencode(request()->getRequestUri());
@endphp

<div class="mnav-bar">
    <button type="button" class="mnav-hit" data-mnav-open="menu" aria-expanded="false" aria-controls="mnav-menu" aria-label="Buka menu">
        <x-icons.list width="22" height="22" />
    </button>

    <a href="{{ route('home') }}" class="mnav-logo" aria-label="Mercatoria — beranda">
        <img src="{{ asset('logo.png') }}" alt="Mercatoria" width="1608" height="494">
    </a>

    <div class="mnav-bar__end">
        <a href="{{ route('search') }}" class="mnav-hit" aria-label="Cari produk">
            <x-icons.magnifying-glass width="20" height="20" />
        </a>

        @auth
            <a href="{{ route('profile.notifications') }}" class="mnav-hit" aria-label="Notifikasi{{ $unreadCount > 0 ? ' ('.$unreadCount.' belum dibaca)' : '' }}">
                <x-icons.bell width="20" height="20" />
                <span class="mnav-dot" data-unread @if ($unreadCount < 1) hidden @endif>{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
            </a>
        @else
            {{-- Tamu: dua pintu masuk, tapi hanya satu yang berupa tautan
                 (Masuk). "Daftar" membuka sheet akun yang sudah memuat
                 tombol daftar — halaman login/daftar tetap punya tautan
                 silang sendiri di dalam form. --}}
            <a href="{{ $loginHref }}" class="mnav-login">Masuk</a>
        @endauth
    </div>
</div>
