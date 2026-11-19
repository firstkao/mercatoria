@extends('layouts.app')

@section('title', 'Verifikasi Email — MERCATORIA')

@section('content')
    @include('frontend.partials._auth-style')

    <div class="au" style="max-width:448px;margin:0 auto">
        <div class="au-card">
            <p class="au-eyebrow">Keamanan</p>
            <h1 class="au-title" style="font-size:24px;line-height:30px">Verifikasi Email</h1>
            <p class="au-lead">Silakan cek email Anda untuk verifikasi.</p>
            <p class="au-lead" style="margin-top:4px;font-size:13px;color:#888">
                Link dikirim ke <strong style="color:#000">{{ auth()->user()->email }}</strong> dan berlaku 24 jam.
            </p>

            @error('email')
                <p class="au-err" style="margin-top:14px">{{ $message }}</p>
            @enderror

            @if (session('status'))
                <p class="au-note" style="margin-top:14px;display:block">{{ session('status') }}</p>
            @endif

            <div class="au-hr"></div>

            <form method="POST" action="{{ route('verification.resend') }}" class="au-form">
                @csrf
                <button type="submit" class="au-btn">Kirim Ulang Link Verifikasi</button>
            </form>

            <p class="au-lead" style="margin-top:16px;font-size:13px;color:#888">
                Belum menerima email? Cek folder spam/promosi, atau tunggu satu menit sebelum mengirim ulang.
            </p>
        </div>
    </div>
@endsection
