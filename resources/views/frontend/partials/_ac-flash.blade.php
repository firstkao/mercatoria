{{-- Flash error area akun — satu pola untuk semua halaman akun.
     (session('status') dirender oleh layouts/app; error hanya di sini.) --}}
@if (session('error'))
    <div class="ac-note">{{ session('error') }}</div>
@endif
