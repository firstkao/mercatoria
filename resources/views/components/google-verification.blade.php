{{--
    Tag verifikasi Google Search Console (Settings → SEO → Teknis).

    Dirender kosong kalau admin belum mengisi token, supaya tidak ada
    `<meta name="google-site-verification" content="">` yang justru ditolak
    Search Console.

    Cakupan (opsi admin): semua halaman publik, KECUALI halaman auth
    (login/daftar/lupa & reset sandi/verifikasi email/2FA). Halaman auth memang
    `noindex` dan sudah `Disallow` di robots.txt — Googlebot tidak akan
    merayapinya, jadi tag di sana cuma menambah permukaan tanpa manfaat. Dua
    halaman auth memakai `layouts.app` (verify-email & 2FA), bukan
    `layouts.guest`, jadi pengecualian dilakukan by route di sini.
--}}
@php
    $authRoutes = [
        'login', 'login.store',
        'register', 'register.store',
        'password.*',
        'verification.*',
        '2fa.*',
    ];

    $googleVerification = request()->routeIs($authRoutes) ? null : google_site_verification();
@endphp
@if ($googleVerification)
    <meta name="google-site-verification" content="{{ $googleVerification }}">
@endif
