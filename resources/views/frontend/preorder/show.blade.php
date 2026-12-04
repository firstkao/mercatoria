@extends('layouts.app')

@php
    $gallery = $page->gallery();
    // Konten v2 lama: baris foto tanpa tahap minimum — dipetakan agar tetap tampil.
    $legacy = $gallery === null ? json_decode((string) ($page->content ?? ''), true) : null;
    $isGallery = $gallery !== null || (is_array($legacy) && ($legacy['v'] ?? 0) === 2);

    // Tanggal Indonesia: "10 – 24 Desember 2026" (sebulan) / "28 Des 2026 – 5 Jan 2027" (beda).
    $bonusRange = null;
    if ($gallery !== null) {
        $start = $gallery['bonus']['start'] ?? null;
        $end = $gallery['bonus']['end'] ?? null;
        if ($start && $end) {
            $s = \Carbon\Carbon::createFromFormat('Y-m-d', $start, 'Asia/Jakarta')->locale('id');
            $e = \Carbon\Carbon::createFromFormat('Y-m-d', $end, 'Asia/Jakarta')->locale('id');
            $bonusRange = $s->isSameMonth($e)
                ? $s->translatedFormat('j').' – '.$e->translatedFormat('j F Y')
                : $s->translatedFormat('j M Y').' – '.$e->translatedFormat('j F Y');
        }
    }
@endphp

@section('title', $seo['title'])

@section('content')
    <article class="mx-auto max-w-[1300px]">
        <h1 class="sr-only">{{ $page->title }}</h1>

        @if ($isGallery)
            {{-- Galeri preorder v3: banner + ketentuan bonus + tahap minimum pembelian --}}
            @if (($gallery['banner'] ?? null))
                <div class="preorder-banner">
                    <img src="{{ asset('storage/'.$gallery['banner']) }}" alt="{{ $page->title }}" loading="eager">
                </div>
            @endif

            @if ($gallery !== null && ($gallery['bonus']['nominal'] ?? 0) > 0)
                <div class="preorder-bonus">
                    <h2 class="preorder-bonus-title">Ketentuan Bonus</h2>
                    <p class="preorder-bonus-text">
                        Untuk pembelian selama masa Special Preorder, Anda dapat memilih bonus dengan
                        nilai maksimal hingga <strong>¥{{ number_format($gallery['bonus']['nominal'], 0, ',', '.') }}</strong>
                        @if (($gallery['bonus']['items'] ?? 0) > 0)
                            atau maksimal <strong>{{ $gallery['bonus']['items'] }} item bonus</strong>
                        @endif
                    </p>
                    @if ($bonusRange)
                        <p class="preorder-bonus-text">Masa preorder: <strong>{{ $bonusRange }}</strong></p>
                    @endif
                    <p class="preorder-bonus-text">Untuk informasi lebih lanjut atau bantuan, silakan hubungi kami melalui chat!</p>
                </div>
            @endif

            @php($tiers = $gallery !== null
                ? ($gallery['tiers'] ?? [])
                : array_map(fn ($row) => ['min' => null, 'cols' => (int) ($row['cols'] ?? 1), 'items' => array_map(
                    fn ($img) => is_string($img) ? ['img' => $img, 'note' => null] : null,
                    (array) ($row['images'] ?? [])
                )], (array) ($legacy['rows'] ?? [])))

            @foreach ($tiers as $tier)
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
        @else
            {{-- Konten lama era GrapesJS (HTML tersaring saat disimpan) --}}
            <div class="preorder-content">{!! $page->content !!}</div>
        @endif
    </article>

    <style>
        .preorder-banner { margin-bottom: 14px; }
        .preorder-banner img { display: block; width: 100%; height: auto; border-radius: 12px; }

        .preorder-bonus { margin: 0 0 20px; padding: 18px 22px; border: 1px solid #E5E7EB; border-radius: 12px; background: #F9FAFB; }
        .preorder-bonus-title { margin: 0 0 8px; font-size: 15px; font-weight: 700; color: #26222f; }
        .preorder-bonus-text { margin: 0 0 6px; font-size: 14px; line-height: 1.7; color: #4B5563; }
        .preorder-bonus-text:last-child { margin-bottom: 0; }
        .preorder-bonus-text strong { color: #26222f; }

        .preorder-tier-title { margin: 22px 0 10px; font-size: 14px; font-weight: 500; color: #555; }
        .preorder-tier-min { font-weight: 700; color: #26222f; }
        .preorder-row { display: grid; gap: 12px; margin-bottom: 12px; align-items: start; }
        .preorder-cell { margin: 0; }
        .preorder-cell img { display: block; width: 100%; height: auto; border-radius: 8px; }
        .preorder-note { margin-top: 6px; font-size: 12px; line-height: 1.5; color: #6B7280; }

        @media (max-width: 640px) {
            /* Baris 3-5 foto jadi 2 kolom di HP agar foto masih terbaca. */
            .preorder-row[data-cols="3"],
            .preorder-row[data-cols="4"],
            .preorder-row[data-cols="5"] { grid-template-columns: repeat(2, 1fr) !important; }
        }
    </style>
@endsection
