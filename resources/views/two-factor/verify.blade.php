@extends('layouts.app')

@section('title', 'Verifikasi OTP — MERCATORIA')

@section('content')
    @include('frontend.partials._auth-style')

    <style>
        body { background: #f7f7f7; }
        .tf-wrap { max-width: 480px; margin: 0 auto; }
    </style>

    <div class="au tf-wrap">
        <div class="au-card">
            <p class="au-eyebrow">Keamanan</p>
            <h1 class="au-title">Verifikasi OTP Admin</h1>
            <p class="au-lead">Kode 6 digit telah dikirim ke email kamu.</p>
            <p class="au-lead" style="margin-top:4px">
                Berlaku: <span id="otp-countdown" style="font-weight:700;color:#000">05:00</span>
            </p>

            @if (session('status'))
                <p class="au-note" style="margin-top:14px;display:block">{{ session('status') }}</p>
            @endif

            @php($otpExpired = ! $otpExpiresAt || \Illuminate\Support\Carbon::parse($otpExpiresAt)->isPast())

            <p id="otp-expired" class="au-err" style="margin-top:12px;{{ $otpExpired ? '' : 'display:none' }}">
                Kode OTP sudah expired. Minta kode baru lewat tombol di bawah.
            </p>

            <div class="au-hr"></div>

            <form method="POST" action="{{ route('2fa.verify.store') }}" class="au-form">
                @csrf
                <div>
                    <label for="code" class="au-label">Kode OTP</label>
                    <input type="text" name="code" id="code" inputmode="numeric" maxlength="6" required autofocus
                           autocomplete="one-time-code" class="au-input"
                           style="text-align:center;font-family:'Roboto',monospace;font-size:20px;letter-spacing:.35em;font-weight:700">
                    @error('code')<p class="au-err">{{ $message }}</p>@enderror
                </div>

                <button type="submit" id="otp-submit" class="au-btn" @disabled($otpExpired)>Verifikasi</button>
            </form>

            <form method="POST" action="{{ route('2fa.resend') }}" style="margin-top:12px">
                @csrf
                <button type="submit" class="au-btn is-ghost" style="height:42px;line-height:40px;font-size:12px">Kirim Ulang OTP</button>
            </form>
        </div>
    </div>

    <script>
        (function () {
            var el = document.getElementById('otp-countdown');
            if (!el) return;

            var expiresMs = {{ $otpExpiresAt ? \Illuminate\Support\Carbon::parse($otpExpiresAt)->getTimestampMs() : 0 }};
            var remaining = expiresMs > 0 ? Math.max(0, Math.floor((expiresMs - Date.now()) / 1000)) : 0;

            function render() {
                var m = Math.floor(remaining / 60);
                var s = remaining % 60;
                el.textContent = (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
            }

            function markExpired() {
                el.textContent = '00:00';
                var note = document.getElementById('otp-expired');
                if (note) note.style.display = 'block';
                var submit = document.getElementById('otp-submit');
                if (submit) {
                    submit.disabled = true;
                    submit.style.opacity = '.45';
                    submit.style.cursor = 'not-allowed';
                }
            }

            if (remaining <= 0) {
                markExpired();
                return;
            }

            render();
            var t = setInterval(function () {
                remaining -= 1;
                if (remaining <= 0) {
                    clearInterval(t);
                    markExpired();
                    return;
                }
                render();
            }, 1000);
        })();
    </script>
@endsection
