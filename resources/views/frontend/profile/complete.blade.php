@extends('layouts.app')

@section('title', 'Lengkapi Profil — MERCATORIA')

@section('content')
    @include('frontend.partials._account-style')

    <div class="ac-box is-narrow">
        <div class="ac-head">
            <div>
                <h1 class="ac-title">Lengkapi Profil Kamu</h1>
                <p class="ac-lead">Tanggal lahir wajib diisi sebelum membuat pesanan. Terkunci permanen setelah disimpan.</p>
            </div>
        </div>

    @include('frontend.partials._ac-flash')

        <form method="POST" action="{{ route('profile.complete.store') }}" class="au-form" style="margin-top:28px">
            @csrf

            <div>
                <label for="complete-birthdate" class="au-label">Tanggal Lahir <i>*</i></label>
                <input id="complete-birthdate" type="date" name="tgl_lahir" value="{{ old('tgl_lahir') }}" required autocomplete="bday" class="au-input"
                       max="{{ now()->subDay()->toDateString() }}" min="1900-01-02">
                @error('tgl_lahir')<p class="au-err">{{ $message }}</p>@enderror
            </div>

            @php
                // Tanggal lahir bukan satu-satunya syarat — tampilkan sisanya supaya
                // user tahu langkah berikutnya tanpa ditelempar redirect bolak-balik.
                $gapsLain = array_diff_key($user->profileGaps(), ['tgl_lahir' => null]);
            @endphp

            @if ($gapsLain !== [])
                <div style="margin-top:16px; padding:12px 16px; border:1px solid rgba(158,43,37,.4); border-radius:8px; background:#FFF5F5;">
                    <p style="margin:0 0 6px; font-size:13px; font-weight:600; color:#9E2B25;">Setelah ini, lengkapi juga:</p>
                    <ul style="margin:0; padding-left:18px; font-size:13px; line-height:20px; color:#9E2B25;">
                        @foreach ($gapsLain as $pesan)
                            <li>{{ $pesan }}</li>
                        @endforeach
                    </ul>
                    <p style="margin:8px 0 0; font-size:13px; color:#9E2B25;">
                        Semua bisa diisi sekaligus di <a href="{{ route('profile.edit') }}">Edit Profil</a>.
                    </p>
                </div>
            @endif

            <div><button type="submit" class="ac-btn">Simpan</button></div>
        </form>
    </div>
@endsection
