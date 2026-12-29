@php
    $auth = \Illuminate\Support\Facades\Auth::check();

    // Tombol Masuk membawa halaman asal sebagai ?redirect= supaya setelah login
    // tamu mendarat di tempat yang tadi dituju. Di halaman auth sendiri parameter
    // redirect tidak digunakan (sudah ada di form).
    $backPath = request()->getRequestUri();
    $loginBack = route('login').'?redirect='.urlencode($backPath);
    $registerBack = route('register').'?redirect='.urlencode($backPath);
@endphp

<nav class="mtb {{ $auth ? 'mtb--auth' : 'mtb--guest' }}" aria-label="Navigasi utama">
    @if (!$auth)
        <a href="{{ $registerBack }}" class="mtb-item mtb-item--auth-req">
            <span class="mtb-ico">
                <x-icons.user width="22" height="22" />
            </span>
            <span class="mtb-label">Daftar</span>
        </a>
    @endif
</nav>