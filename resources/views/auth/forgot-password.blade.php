@extends('layouts.guest')

@section('title', 'Lupa Kata Sandi — MERCATORIA')

@section('content')
    @include('frontend.partials._auth-style')

    <div class="au">
        <div class="au-card">
            <h1 class="au-title">Lupa Kata Sandi?</h1>
            <p class="au-lead">Masukkan email yang terdaftar dan sistem akan mengirimkan tautan untuk mengatur ulang kata sandimu.</p>

            <div class="au-hr"></div>

            <form method="POST" action="{{ route('password.email') }}" class="au-form" data-validate>
                @csrf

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
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required autocomplete="email"
                           placeholder="nama@email.com" aria-describedby="email-err" class="au-input {{ $errors->has('email') ? 'is-invalid' : '' }}">
                    @error('email')<p id="email-err" class="au-err">{{ $message }}</p>@enderror
                </div>

                <x-turnstile />

                <button type="submit" class="au-btn">Kirim Link Reset</button>

                <p class="au-center">
                    <a href="{{ route('login') }}" class="au-link">Kembali ke halaman Masuk</a>
                </p>
            </form>
        </div>
    </div>
@endsection