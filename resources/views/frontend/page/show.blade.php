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
           teks telanjang di background terasa terlalu telanjang/telajang (umpan pemilik 6 Des). */
        .cm-wrap { max-width: 960px; margin: 0 auto; background: #fff; border: 1px solid #ececf1;
            border-radius: 16px; padding: 32px 40px 40px; box-shadow: 0 1px 2px rgba(38,34,47,.05); }
        @media (max-width: 640px) { .cm-wrap { padding: 20px 16px 24px; border-radius: 12px; } }
        .cm-title { margin: 8px 0 0; font-size: 32px; line-height: 40px; font-weight: 700; color: #26222f; }
        .cm-hr { height: 0; margin: 24px 0 0; border: 0; border-top: 1px solid #ddd; }
        .cm-prose { margin-top: 24px; font-size: 16px; line-height: 28px; color: #555; }
        .cm-prose p { margin: 0 0 1em; }
        .cm-prose p:last-child { margin-bottom: 0; }
        .cm-prose h2 { margin: 1.75em 0 0.6em; font-size: 20px; line-height: 28px; font-weight: 700; color: #26222f; }
        .cm-prose h3 { margin: 1.4em 0 0.5em; font-size: 17px; line-height: 24px; font-weight: 700; color: #26222f; }
        .cm-prose ul, .cm-prose ol { margin: 0 0 1em; padding-left: 1.35em; }
        .cm-prose li { margin: 0.3em 0; }
        .cm-prose ul { list-style: disc; }
        .cm-prose ol { list-style: decimal; }
        .cm-prose a { color: #0C6FA6; }
        .cm-prose a:hover { text-decoration: underline; }
        .cm-prose strong { color: #26222f; font-weight: 700; }
        /* Konten CMS rata tengah (logo & judul Tentang Kami) — class, bukan style
           inline, supaya lolos sanitasi clean_html (h3 cuma memperbolehkan class). */
        .cm-prose .cm-center { text-align: center; }
        /* Preflight Tailwind menjadikan img display:block — text-align center tak
           memengaruhinya. Kembalikan inline-block di dalam blok cm-center. */
        .cm-prose .cm-center img { display: inline-block; }

        .cm-prose blockquote { margin: 0 0 1em; padding: 10px 16px; border-left: 3px solid #ddd; color: #555; }

        .faq-item { margin: 0 0 10px; border: 1px solid #ddd; border-radius: 8px; background: #fff; }
        .faq-item:last-child { margin-bottom: 0; }
        .faq-item summary { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 16px; font-size: 15px; font-weight: 600; color: #26222f; cursor: pointer; }
        .faq-item summary::-webkit-details-marker { display: none; }
        .faq-item summary::after { content: ''; flex: 0 0 auto; width: 8px; height: 8px; border-right: 2px solid #555; border-bottom: 2px solid #555; transform: rotate(45deg); transition: transform .2s ease; }
        .faq-item[open] summary::after { transform: rotate(-135deg); }
        .faq-item .faq-a { padding: 2px 16px 14px; }
        .faq-item .faq-a p:last-child { margin-bottom: 0; }
    </style>

    <article class="cm cm-wrap">
        <h1 class="cm-title">{{ $page->title }}</h1>
        <div class="cm-hr"></div>
        <div class="cm-prose">{!! faq_to_details($page->content) !!}</div>
    </article>
@endsection
