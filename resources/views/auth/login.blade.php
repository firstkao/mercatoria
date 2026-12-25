@extends('layouts.guest')

@section('title', 'Masuk — MERCATORIA')

@section('content')
    @include('frontend.partials._auth-style')

    @php
        // Halaman login Sócio (reseller.masuk) — form sama, konteks beda:
        // CTA daftar mengarah ke form Sócio, bukan register buyer (PRD §52.1).
        $socioIntent = $socio ?? false;
    @endphp

    <div class="au">
        <div class="au-card">
            <h1 class="au-title">{{ $socioIntent ? 'Masuk Akun Sócio' : 'Masuk ke Akun' }}</h1>

            <div class="au-hr"></div>

            <form method="POST" action="{{ route('login.store') }}" class="au-form" data-validate>
                @csrf

                {{-- Honeypot (PRD 8.2) --}}
                <div class="hidden" style="display:none" aria-hidden="true">
                    <label for="website">Website</label>
                    <input type="text" name="website" id="website" tabindex="-1" autocomplete="off">
                    <label for="url">URL</label>
                    <input type="text" name="url" id="url" tabindex="-1" autocomplete="off">
                    <label for="phone2">Phone</label>
                    <input type="text" name="phone2" id="phone2" tabindex="-1" autocomplete="off">
                </div>

                <div>
                    <label for="email" class="au-label">Email <i>*</i></label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                           placeholder="nama@email.com" aria-describedby="email-err" class="au-input {{ $errors->has('email') ? 'is-invalid' : '' }}">
                    @error('email')<p id="email-err" class="au-err">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password" class="au-label">Kata Sandi <i>*</i></label>
                    <div class="au-pw">
                        <input type="password" name="password" id="password" required autocomplete="current-password" aria-describedby="password-err" class="au-input {{ $errors->has('password') ? 'is-invalid' : '' }}">
                        <button type="button" class="au-eye" data-pw-toggle="password" data-shown="0" aria-pressed="false" aria-label="Tampilkan kata sandi">
                            <svg class="off" width="18" height="18" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M13.359 11.238C15.06 9.72 16 8 16 8s-3-5.5-8-5.5a7 7 0 0 0-2.79.588l.77.771A6 6 0 0 1 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755q-.247.248-.517.486z"/><path d="M11.297 9.176a3.5 3.5 0 0 0-4.474-4.474l.823.823a2.5 2.5 0 0 1 2.829 2.829zm-2.943 1.299.822.822a3.5 3.5 0 0 1-4.474-4.474l.823.823a2.5 2.5 0 0 0 2.829 2.829"/><path d="M3.35 5.47q-.27.24-.518.487A13 13 0 0 0 1.172 8l.195.288c.335.48.83 1.12 1.465 1.755C4.121 11.332 5.881 12.5 8 12.5c.716 0 1.39-.133 2.02-.36l.77.772A7 7 0 0 1 8 13.5C3 13.5 0 8 0 8s.939-1.721 2.641-3.238l.708.709zm10.296 8.884-12-12 .708-.708 12 12z"/></svg>
                            <svg class="on" width="18" height="18" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M10.5 8a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0"/><path d="M0 8s3-5.5 8-5.5S16 8 16 8s-3 5.5-8 5.5S0 8 0 8m8 3.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7"/></svg>
                        </button>
                    </div>
                    @error('password')<p id="password-err" class="au-err">{{ $message }}</p>@enderror
                </div>

                <div class="au-row">
                    <label class="au-check" style="align-items:center">
                        <input type="checkbox" name="remember" value="1" style="margin:0">
                        Ingatkan saya
                    </label>
                    <a href="{{ route('password.request') }}" class="au-link" style="font-size:13px">Lupa Kata Sandi?</a>
                </div>

                <x-turnstile />

                {{-- Guard double-submit (umpan: OTP terkirim 2x) — tombol mati segera setelah submit. --}}
                <button type="submit" class="au-btn" data-login-submit>Masuk</button>

                @if ($socioIntent)
                    <p class="au-center">
                        Belum punya akun Sócio? <a href="{{ route('reseller.daftar') }}" class="au-link">Daftar disini</a>.
                    </p>
                    <p class="au-center" style="margin:6px 0 0; font-size:12px; color:#757575;">
                        Mau login sebagai customer?
                        <a href="{{ route('login') }}" class="au-link" style="font-size:12px">Masuk</a>
                        atau
                        <a href="{{ route('register') }}" class="au-link" style="font-size:12px">Daftar</a>.
                    </p>
                @else
                    <p class="au-center">
                        Belum punya akun?
                        <a href="{{ route('register') }}" class="au-link">Daftar Sekarang</a>
                    </p>
                @endif
            </form>
        </div>
    </div>

    <script>
        // Guard double-submit (umpan: OTP terkirim 2x) — tombol mati segera setelah submit, + show busy state.
        (function () {
            var form = document.querySelector('form[action*="login"], form');
            var btn = document.querySelector('[data-login-submit]');
            if (form && btn) {
                form.addEventListener('submit', function () {
                    btn.disabled = true;
                    btn.setAttribute('aria-busy', 'true');
                });
                // Reset saat form di-load ulang (biar tidak kena state lama dari sesi sebelumnya)
                btn.disabled = false;
                btn.removeAttribute('aria-busy');
            }
        })();
    </script>
@endsection