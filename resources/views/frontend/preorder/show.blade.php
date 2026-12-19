@extends('layouts.app')

@php
    // $blocks dikumpulkan controller (semua banner aktif, satu halaman).
    $isLegacyHtml = $blocks === [] && is_string($legacyHtml ?? null) && $legacyHtml !== '';

    // Tanggal Indonesia: "10 – 24 Desember 2026" (sebulan) / "28 Des 2026 – 5 Jan 2027" (beda).
    $bonusRange = function (array $block): ?string {
        $start = $block['start'] ?? null;
        $end = $block['end'] ?? null;
        if (! $start || ! $end) {
            return null;
        }
        $s = \Carbon\Carbon::createFromFormat('Y-m-d', $start, 'Asia/Jakarta')->locale('id');
        $e = \Carbon\Carbon::createFromFormat('Y-m-d', $end, 'Asia/Jakarta')->locale('id');

        return $s->isSameMonth($e)
            ? $s->translatedFormat('j').' – '.$e->translatedFormat('j F Y')
            : $s->translatedFormat('j M Y').' – '.$e->translatedFormat('j F Y');
    };
@endphp

@section('title', $seo['title'])

@section('content')
    <article class="mx-auto max-w-[1300px]">
        {{-- Judul halaman gaya aslinya (mercatoria.id): besar, uppercase, tengah --}}
        <header class="preorder-page-head">
            <h1 class="preorder-page-title">Preorder Aktif</h1>
        </header>

        @if ($isLegacyHtml)
            <div class="preorder-content">{!! $legacyHtml !!}</div>
        @endif

        @foreach ($blocks as $block)
            @if (! $loop->first)
                {{-- Garis pembatas antar banner, gaya aslinya: putus-putus tipis --}}
                <hr class="preorder-divider" aria-hidden="true">
            @endif
            <section class="preorder-block">
                @if (($block['banner'] ?? null))
                    <div class="preorder-banner">
                        <img src="{{ asset('storage/'.$block['banner']) }}" alt="{{ $title }}" loading="eager">
                    </div>
                @endif

                @php($range = $bonusRange($block))
                @if (($block['bonus']['nominal'] ?? 0) > 0)
                    <div class="preorder-bonus">
                        <h2 class="preorder-bonus-title">Ketentuan Bonus</h2>
                        <p class="preorder-bonus-text">
                            Untuk pembelian selama masa Special Preorder, Anda dapat memilih bonus dengan
                            nilai maksimal hingga <strong>¥{{ number_format((int) $block['bonus']['nominal'], 0, ',', '.') }}</strong>
                            @if (($block['bonus']['items'] ?? 0) > 0)
                                atau maksimal <strong>{{ (int) $block['bonus']['items'] }} item bonus</strong>
                            @endif
                        </p>
                        @if ($range)
                            <p class="preorder-bonus-text">Masa preorder: <strong>{{ $range }}</strong></p>
                        @endif
                        @if ($waChat = wa_link('Halo Admin, saya mau tanya soal preorder ini.'))
                            <p class="preorder-bonus-text">Ada pertanyaan soal preorder ini? <a href="{{ $waChat }}" target="_blank" rel="noopener" style="color:#0C6FA6; text-decoration:underline; text-underline-offset:2px;">Chat admin lewat WhatsApp</a>.</p>
                        @endif
                    </div>
                @endif

                @foreach ((array) ($block['tiers'] ?? []) as $tier)
                    @php($items = array_values(array_filter((array) ($tier['items'] ?? []), fn ($i) => is_array($i) && filled($i['img'] ?? null))))
                    @if (! $items)
                        @continue
                    @endif
                    @if (filled($tier['min'] ?? null) && (int) $tier['min'] > 0)
                        <h2 class="preorder-tier-title">Minimum Pembelian <span class="preorder-tier-min">¥{{ number_format((int) $tier['min'], 0, ',', '.') }}</span></h2>
                    @endif
                    <div class="preorder-row" data-cols="{{ max(1, (int) ($tier['cols'] ?? 1)) }}"
                         style="grid-template-columns: repeat({{ max(1, (int) ($tier['cols'] ?? 1)) }}, 1fr);">
                        @foreach ($items as $item)
                            <figure class="preorder-cell">
                                <img src="{{ asset('storage/'.$item['img']) }}" alt="{{ $item['note'] ?? '' }}" loading="lazy">
                                @if (filled($item['note'] ?? null))
                                    <figcaption class="preorder-note">{{ $item['note'] }}</figcaption>
                                @endif
                            </figure>
                        @endforeach
                    </div>
                @endforeach
            </section>
        @endforeach
    </article>

    <style>
        .preorder-page-head { padding: 26px 0 34px; text-align: center; }
        .preorder-page-title { margin: 0; font-size: clamp(30px, 5vw, 56px); font-weight: 700; letter-spacing: 0.01em; text-transform: uppercase; color: #26222f; }
        .preorder-divider { border: 0; border-top: 1px dotted #26222f; margin: 40px 0; }

        .preorder-banner { margin-bottom: 14px; }
        .preorder-banner img { display: block; width: 100%; height: auto; border-radius: 12px; }

        .preorder-bonus { margin: 0 0 20px; padding: 18px 22px; border: 1px solid #DDDDDD; border-radius: 12px; background: #F7F7F7; }
        .preorder-bonus-title { margin: 0 0 8px; font-size: 15px; font-weight: 700; color: #26222f; }
        .preorder-bonus-text { margin: 0 0 6px; font-size: 14px; line-height: 1.7; color: #555555; }
        .preorder-bonus-text:last-child { margin-bottom: 0; }
        .preorder-bonus-text strong { color: #26222f; }

        .preorder-tier-title { margin: 22px 0 10px; font-size: 14px; font-weight: 500; color: #555; text-align: center; }
        .preorder-tier-min { font-weight: 700; color: #26222f; }
        .preorder-row { display: grid; gap: 12px; margin-bottom: 12px; align-items: start; }
        .preorder-cell { margin: 0; }
        /* Foto item memakai ukuran wajar & rata tengah (acuan situs lama: foto item
           ~300px) — tanpa ini foto tunggal/2 kolom memuar jadi banner penuh lebar
           kolom karena grid 1fr (keputusan desain). */
        .preorder-cell img { display: block; width: auto; max-width: min(100%, 420px); height: auto;
            max-height: 460px; margin: 0 auto; border-radius: 8px; }
        .preorder-note { margin-top: 6px; font-size: 12px; line-height: 1.5; color: #757575; text-align: center; }

        @media (max-width: 640px) {
            /* Baris 3-5 foto jadi 2 kolom di HP agar foto masih terbaca. */
            .preorder-row[data-cols="3"],
            .preorder-row[data-cols="4"],
            .preorder-row[data-cols="5"] { grid-template-columns: repeat(2, 1fr) !important; }
        }
    </style>
@endsection
