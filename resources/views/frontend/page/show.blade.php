@extends('layouts.app')

@section('title', $page->title)

@section('content')
    @include('frontend.partials._auth-style')

    <style>
        body { background: #f7f7f7; }

        .cm, .cm *, .cm *::before, .cm *::after { box-sizing: border-box; }
        .cm { font-family: 'Roboto', system-ui, sans-serif; color: #26222f; -webkit-font-smoothing: antialiased; }
        .cm a { text-decoration: none; }

        /* Boxed: halaman CMS tampil sebagai kartu putih di canvas abu-abu —
           teks telanjang di background terasa terlalu telanjang/telajang (keputusan desain). */
        .cm-wrap { max-width: 960px; margin: 0 auto; background: #fff; border: 1px solid #ececf1;
            border-radius: 16px; padding: 32px 40px 40px; box-shadow: 0 1px 2px rgba(38,34,47,.05); }
        @media (max-width: 640px) { .cm-wrap { padding: 20px 16px 24px; border-radius: 12px; } }
        .cm-title { margin: 8px 0 0; font-size: 32px; line-height: 40px; font-weight: 700; letter-spacing: -0.02em; color: #26222f; }
        .cm-hr { height: 0; margin: 24px 0 0; border: 0; border-top: 1px solid #ddd; }
        .cm-prose { margin-top: 24px; font-size: 16px; line-height: 28px; color: #44414d; }
        /* Ukuran baca 68ch: paragraf CMS dulu melebar ~115 karakter per baris. */
        .cm-prose p, .cm-prose li, .cm-prose blockquote { max-width: 68ch; }
        .cm-prose p { margin: 0 0 1.05em; }
        .cm-prose p:last-child { margin-bottom: 0; }
        .cm-prose h2 { margin: 1.9em 0 0.55em; font-size: 21px; line-height: 30px; font-weight: 700; letter-spacing: -0.01em; color: #26222f; }
        .cm-prose h3 { margin: 1.5em 0 0.45em; font-size: 17px; line-height: 25px; font-weight: 700; color: #26222f; }
        .cm-prose > :first-child { margin-top: 0; }
        .cm-prose ul, .cm-prose ol { margin: 0 0 1.05em; padding-left: 1.35em; }
        .cm-prose li { margin: 0.35em 0; }
        .cm-prose li::marker { color: #8a8694; }
        .cm-prose ul { list-style: disc; }
        .cm-prose ol { list-style: decimal; }
        .cm-prose a { color: #0C6FA6; text-underline-offset: 2px; }
        .cm-prose a:hover { text-decoration: underline; }
        .cm-prose strong { color: #26222f; font-weight: 700; }
        /* Konten CMS rata tengah (logo & judul Tentang Kami) — class, bukan style
           inline, supaya lolos sanitasi clean_html (h3 cuma memperbolehkan class). */
        .cm-prose .cm-center { text-align: center; }
        /* Preflight Tailwind menjadikan img display:block — text-align center tak
           memengaruhinya. Kembalikan inline-block di dalam blok cm-center. */
        .cm-prose .cm-center img { display: inline-block; }

        .cm-prose blockquote { margin: 0 0 1em; padding: 10px 16px; border-left: 3px solid #ddd; color: #555; }

        /* FAQ dulu kartu berbingkai di dalam kartu halaman (kartu bersarang).
           Sekarang cuma garis pemisah — isi halaman tetap satu permukaan. */
        .faq-item { margin: 0; border-top: 1px solid #e6e6ec; }
        .faq-item:first-child { border-top: 0; }
        .faq-item summary { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 4px 16px 0; font-size: 15px; line-height: 24px; font-weight: 600; letter-spacing: -0.005em; color: #26222f; cursor: pointer; }
        .faq-item summary:hover { color: #0C6FA6; }
        .faq-item summary::-webkit-details-marker { display: none; }
        .faq-item summary::after { content: ''; flex: 0 0 auto; width: 7px; height: 7px; margin-right: 6px; border-right: 1.6px solid #6a6675; border-bottom: 1.6px solid #6a6675; transform: rotate(45deg); transition: transform .18s ease, border-color .18s ease; }
        .faq-item[open] summary::after { transform: rotate(-135deg); border-color: #0C6FA6; }
        .faq-item .faq-a { padding: 0 4px 18px 0; }
        .faq-item .faq-a p:last-child { margin-bottom: 0; }

        /* Permukaan browser ikut dunia halaman: seleksi, fokus, dan caret. */
        .cm ::selection { background: #26222f; color: #fff; }
        .cm :is(a, summary, button):focus-visible { outline: 2px solid #26222f; outline-offset: 3px; border-radius: 4px; }
        @media (prefers-reduced-motion: reduce) { .faq-item summary::after { transition: none; } }
    </style>

    <article class="cm cm-wrap">
        <h1 class="cm-title">{{ $page->title }}</h1>
        <div class="cm-hr"></div>
        <div class="cm-prose">{!! prose_heading_levels(faq_to_details($page->content)) !!}</div>
    </article>
@endsection
