{{--
    Header halaman user — dipakai SEMUA halaman storefront.

    Dua wujud, satu berkas:
    · ≥1024px : baris 3 kolom (nav kiri, logo tengah, aksi kanan) dari _navbar.
    · <1024px : _mobile-nav-bar (hamburger + logo + cari + notifikasi) dan,
                di luar <header>, _mobile-bottom-nav (tab bar 5 tujuan utama).

    Batas pindahnya 1024px, bukan 768px: pada lebar 768–1023px baris desktop
    sudah berdesakan (nav 5 item + logo + 6 ikon), sementara tab bar bawah
    tetap nyaman sampai tablet. Rombakan 21 Des 2026.
--}}
<x-promo-bar />

<header class="mnav-header bg-white">
    @include('frontend.partials._navbar')
    @include('frontend.partials._mobile-nav-bar')
</header>

@include('frontend.partials._mobile-nav-sheet')

{{-- Tab bar ikut di _header, bukan di layout: beranda & bot adalah halaman
     mandiri tanpa layouts.app, dan halaman error tidak memakai layout sama
     sekali. Kalau dipasang di layout, tiga kelompok halaman itu kehilangan
     navigasi utama di ponsel. --}}
@include('frontend.partials._mobile-bottom-nav')

{{-- Gaya & perilaku dipasang di sini, bukan di layout: halaman mandiri
     (beranda, bot) dan halaman error ikut memakai _header tanpa layout app. --}}
@include('frontend.partials._mobile-nav-style')
@include('frontend.partials._mobile-nav-script')
