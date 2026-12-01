@extends('layouts.app')

@php($gallery = json_decode((string) ($page->content ?? ''), true))
@php($isGallery = is_array($gallery) && ($gallery['v'] ?? 0) === 2)

@section('title', $seo['title'])

@section('content')
    <article class="mx-auto max-w-[1300px]">
        <h1 class="sr-only">{{ $page->title }}</h1>

        @if ($isGallery)
            {{-- Galeri preorder: 1 banner besar + baris foto 1-5 kolom (JSON dari Pre-order Builder) --}}
            @if (($gallery['title'] ?? '') !== '')
                <h2 class="mb-4 text-center font-mono text-sm font-semibold uppercase tracking-[0.2em] text-ink">{{ $gallery['title'] }}</h2>
            @endif

            @if (($gallery['banner'] ?? null))
                <div class="preorder-banner">
                    <img src="{{ asset('storage/'.$gallery['banner']) }}" alt="{{ $page->title }}" loading="eager">
                </div>
            @endif

            @foreach (($gallery['rows'] ?? []) as $row)
                @php($images = array_values(array_filter((array) ($row['images'] ?? []))))
                @if (! $images)
                    @continue
                @endif
                <div class="preorder-row" data-cols="{{ max(1, (int) ($row['cols'] ?? 1)) }}"
                     style="grid-template-columns: repeat({{ max(1, (int) ($row['cols'] ?? 1)) }}, 1fr);">
                    @foreach ($images as $image)
                        <img src="{{ asset('storage/'.$image) }}" alt="" loading="lazy">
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
        .preorder-row { display: grid; gap: 12px; margin-bottom: 12px; align-items: start; }
        .preorder-row img { display: block; width: 100%; height: auto; border-radius: 8px; }

        @media (max-width: 640px) {
            /* Baris 3-5 foto jadi 2 kolom di HP agar foto masih terbaca. */
            .preorder-row[data-cols="3"],
            .preorder-row[data-cols="4"],
            .preorder-row[data-cols="5"] { grid-template-columns: repeat(2, 1fr) !important; }
        }
    </style>
@endsection
