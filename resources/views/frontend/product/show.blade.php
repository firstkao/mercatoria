@extends('layouts.app')

@section('title', $product->name.' — MERCATORIA')

@section('content')
    @php
        $mainPath = $variant?->image_path ?? $product->image_path;
        $shareUrl = request()->getSchemeAndHttpHost().'/'.$game->slug.'/'.$product->slug.(auth()->user() ? '?ref='.auth()->user()->referral_code : '');
        $thumbs = collect();
        if ($product->image_path) {
            $thumbs->push(['path' => $product->image_path, 'label' => 'Produk']);
        }
        foreach ($product->variants as $v) {
            if ($v->image_path && $v->image_path !== $product->image_path) {
                $thumbs->push(['path' => $v->image_path, 'label' => $v->name]);
            }
        }
        $flagTag = $product->tags->first();
        $flagClass = $flagTag ? match ($flagTag->slug) {
            'presale' => 'is-presale',
            'new' => 'is-new',
            'limited' => 'is-limited',
            default => ''
        } : '';
        $coins = $pricing['coins'] ?? intdiv((int) $pricing['final_price_bersih'], 100);

        if (($seo['title'] ?? null) === config('app.name', 'MERCATORIA')) {
            $productUrl = url('/'.$game->slug.'/'.$product->slug);
            $seo = array_merge($seo ?? [], [
                'title'       => $product->name.' — MERCATORIA',
                'description' => 'Beli '.$product->name.' ('.$game->name.') di MERCATORIA. Harga '.format_rp($pricing['final_price_bersih']).', sudah termasuk ongkir CN-ID & bea.',
                'url'         => $productUrl,
                'canonical'   => $productUrl,
                'image'       => $mainPath ? url(Storage::url($mainPath)) : '',
            ]);
        }
    @endphp

    <style>
        body { background: #f7f7f7; }

        .pp-wrap, .pp-modal-overlay {
            --pp-font: 'Roboto', system-ui, sans-serif;
            --pp-ink: #000;
            --pp-line: #e1e1e1;
            --pp-blue: #0C6FA6;
        }
        .pp-wrap {
            font-family: var(--pp-font);
            color: #333;
            -webkit-font-smoothing: antialiased;
        }
        .pp-wrap *, .pp-wrap *::before, .pp-wrap *::after { box-sizing: border-box; }
        .pp-wrap a { color: inherit; text-decoration: none; }

        .pp-box {
            position: relative;
            left: 50%;
            transform: translateX(-50%);
            width: min(1300px, calc(100vw - 48px));
            margin: 32px 0 28px;
            padding: 36px 40px 60px;
            background: #fff;
            border: 0;
            border-radius: 0;
        }

        .pp-top {
            display: grid;
            grid-template-columns: 48% 1fr;
            column-gap: 36px;
            align-items: start;
        }

        .pp-gallery {
            position: relative;
            overflow: hidden;
        }
        .pp-gallery > .pp-img {
            display: block; width: 100%; aspect-ratio: 1/1;
            object-fit: contain; cursor: zoom-in; background: #fff;
            transition: transform .25s ease;
        }
        .pp-gallery:hover > .pp-img {
            transform: scale(1.8);
            cursor: zoom-in;
        }
        .pp-zoom-lens {
            position: absolute;
            top: 10px; right: 11px; z-index: 2;
            width: 26px; height: 26px; border: 0; border-radius: 50%;
            background: #fff; color: #111; display: flex;
            align-items: center; justify-content: center;
            cursor: zoom-in; box-shadow: 0 0 3px rgba(0,0,0,.15);
            pointer-events: none;
        }
        .pp-noimg {
            display: flex; align-items: center; justify-content: center;
            aspect-ratio: 1/1; font-size: 11px; letter-spacing: .15em;
            text-transform: uppercase; color: #757575;
        }

        .pp-flag {
            position: absolute; top: 0; left: 0; z-index: 2;
            height: 26px; padding: 0 18px 0 10px; line-height: 26px;
            font-size: 12px; font-weight: 600; letter-spacing: .02em;
            text-transform: uppercase; color: #fff; background: #FF4949;
            clip-path: polygon(0 0, 100% 0, calc(100% - 10px) 100%, 0 100%);
        }
        .pp-flag.is-presale { background: #3986C6; color: #fff; }
        .pp-flag.is-new { background: #0C6FA6; color: #fff; }
        .pp-flag.is-limited { background: #FF4949; color: #fff; }

        .pp-thumbs { display: flex; gap: 6px; margin-top: 10px; overflow-x: auto; }
        .pp-thumbs button {
            flex: none; width: 56px; height: 56px; padding: 0;
            border: 1px solid var(--pp-line); background: #fff; cursor: pointer;
        }
        .pp-thumbs button.is-on { border-color: #333; }
        .pp-thumbs img { width: 100%; height: 100%; object-fit: cover; display: block; }

        .pp-lightbox-hint {
            position: absolute; top: 20px; left: 50%; transform: translateX(-50%);
            padding: 8px 22px;
            background: rgba(255,255,255,.92); color: #333;
            border-radius: 20px;
            font-family: var(--pp-font); font-size: 13px; font-weight: 500;
            white-space: nowrap;
            box-shadow: 0 2px 12px rgba(0,0,0,.12);
            z-index: 11;
        }
        .pp-lightbox-close {
            position: absolute; top: 18px; right: 18px; z-index: 11;
            width: 42px; height: 42px;
            display: flex; align-items: center; justify-content: center;
            background: #fff; color: #555;
            border: 1.5px solid #ccc; border-radius: 50%;
            font-size: 20px; font-weight: 400; line-height: 1;
            cursor: pointer;
            box-shadow: 0 2px 10px rgba(0,0,0,.12);
            transition: all .15s;
        }
        .pp-lightbox-close:hover {
            background: #f5f5f5; color: #111; border-color: #757575;
        }

        .pp-crumb { margin: 0; font-size: 12px; line-height: 18px; color: #555; }
        .pp-crumb a:hover { color: #222; }

        .pp-title {
            margin: 8px 0 0; font-size: 22px; line-height: 27px;
            font-weight: 500; color: var(--pp-ink);
        }

        .pp-price {
            margin: 10px 0 0; font-size: 28px; line-height: 34px;
            font-weight: 700; color: var(--pp-ink);
        }
        .pp-price s {
            display: block; font-size: 13px; line-height: 16px;
            font-weight: 400; color: rgba(0,0,0,.4);
        }

        .pp-attrs { margin-top: 12px; }
        .pp-attr { margin-bottom: 10px; }
        .pp-attr-label {
            margin: 0 0 6px;
            font-size: 12px;
            font-weight: 600;
            color: #555;
            text-transform: uppercase;
            letter-spacing: .04em;
        }

        .pp-chips { display: flex; flex-wrap: wrap; gap: 6px; margin: 0; }
        .pp-chip {
            display: inline-block; height: 28px; padding: 0 12px;
            border: 1px solid var(--pp-line); border-radius: 2px; background: #fff;
            font-size: 12px; line-height: 26px; color: #333;
            cursor: pointer;
        }
        a.pp-chip:hover, .pp-chip:hover, .pp-chip.is-on { border-color: #333; }
        .pp-chip.is-on { background: #333; color: #fff; }

        .pp-hr { height: 0; margin: 20px 0 0; border: 0; border-top: 1px solid var(--pp-line); }
        .pp-hr.is-2 { margin-top: 14px; }

        .pp-coins {
            margin: 14px 0 0; font-size: 14px; line-height: 20px; color: #333;
        }
        .pp-coins b { font-weight: 700; color: var(--pp-ink); }

        .pp-soldout { margin: 8px 0 0; font-size: 12px; font-weight: 600; color: #9e9e9e; }

        .pp-buy { display: block; margin: 18px 0 0; }
        .pp-buy-row { display: flex; align-items: stretch; gap: 10px; }
        .pp-qty { display: flex; height: 44px; flex: 0 0 auto; }
        .pp-qty > * {
            width: 34px; height: 44px; border: 1px solid var(--pp-line);
            background: #fff; font: 400 14px/42px var(--pp-font);
            color: #555; text-align: center; padding: 0;
        }
        .pp-qty > * + * { border-left: 0; }
        .pp-qty button { cursor: pointer; }
        .pp-qty input {
            width: 48px; -moz-appearance: textfield; outline: 0;
        }
        .pp-qty input::-webkit-outer-spin-button,
        .pp-qty input::-webkit-inner-spin-button {
            -webkit-appearance: none; margin: 0;
        }
        .pp-add {
            flex: 1 1 auto; min-width: 0;
            height: 44px; padding: 0 20px; border: 0; border-radius: 8px;
            background: #26222F; color: #fff; cursor: pointer;
            font: 700 13px/44px var(--pp-font); letter-spacing: .02em;
        }
        .pp-add:hover { background: #3F3A4A; }

        /* Info S&K (tanpa checkbox) */
        .pp-tnc {
            display: flex; align-items: flex-start; gap: 8px;
            margin: 10px 0 0; font-size: 11.5px; line-height: 17px;
            color: #6B7280; text-align: left;
            background: none; border: 0;
        }
        .pp-tnc i { font-size: 13px; line-height: 16px; color: #4F46E5; flex: 0 0 auto; }
        .pp-tnc a { color: #4F46E5; text-decoration: underline; }
        .pp-tnc a:hover { color: #4338CA; }

        /* Kotak sejajar, border tipis & background putih — sama seperti Jaminan Pembayaran */
        .pp-trust {
            display: grid; grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px; margin-top: 16px;
        }
        .pp-trust-item {
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            gap: 6px; padding: 10px 8px; text-align: center;
            border: 1px solid var(--pp-line); border-radius: 3px; background: #fff;
        }
        .pp-trust-item i { font-size: 16px; line-height: 1; }
        .pp-trust-item span {
            font-size: 11px; line-height: 15px; font-weight: 600; color: #444;
        }

        .pp-meta {
            margin: 10px 0 0;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2px 24px;
        }
        .pp-meta-item {
            font-size: 12px; line-height: 20px; color: #6B7280;
        }
        .pp-meta-item .pp-meta-label {
            color: #9CA3AF; margin-right: 4px; font-weight: 600;
        }
        .pp-meta-item a {
            color: #333;
            text-decoration: none;
            transition: color .15s;
        }
        .pp-meta-item a:hover {
            color: #0C6FA6;
        }

        .pp-share {
            margin-top: 18px;
            padding: 14px 16px;
            background: #fafafa;
            border: 1px solid var(--pp-line);
            border-radius: 6px;
        }
        .pp-share-title {
            margin: 0 0 8px;
            font-size: 11px; font-weight: 700;
            text-transform: uppercase; letter-spacing: .12em;
            color: #555;
            display: flex; align-items: center; gap: 6px;
        }
        .pp-share-title::before {
            content: '';
            display: inline-block;
            width: 3px; height: 14px;
            background: var(--pp-ink);
            border-radius: 2px;
        }
        .pp-share-note {
            margin: 0 0 10px; font-size: 11px; color: #777; line-height: 16px;
        }
        .pp-share-note a { text-decoration: underline; text-underline-offset: 2px; color: #333; }

        .pp-share-btns {
            display: flex;
            gap: 6px;
            flex-wrap: nowrap;
        }
        .pp-sbtn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            height: 28px;
            padding: 0 10px;
            border: 1px solid var(--pp-line);
            border-radius: 3px;
            background: #fff;
            font-family: var(--pp-font);
            font-size: 12px;
            font-weight: 600;
            color: #555;
            cursor: pointer;
            white-space: nowrap;
            transition: all .15s;
            flex-shrink: 0;
        }
        .pp-sbtn:hover {
            border-color: var(--pp-ink);
            color: var(--pp-ink);
        }
        .pp-sbtn svg { flex-shrink: 0; }

        .pp-pay {
            position: relative; margin-top: 22px; height: 58px;
            border: 1px solid var(--pp-line); border-radius: 3px;
            display: flex; align-items: center; justify-content: center;
            gap: 32px; padding-top: 6px;
        }
        .pp-pay > b {
            position: absolute; top: -10px; left: 50%; transform: translateX(-50%);
            padding: 0 10px; background: #fff;
            font-size: 13px; line-height: 18px; font-weight: 700;
            color: #222; white-space: nowrap;
        }
        .pp-pay-logo img {
            height: 28px; width: auto;
            filter: brightness(0) opacity(.75);
            transition: opacity .15s;
        }
        .pp-pay-logo img:hover { opacity: 1; }
        .pp-pay-logo.shopee img { height: 24px; }

        .pp-tabs { margin-top: 44px; border-top: 1px solid #e6e6e6; }
        .pp-tab {
            display: inline-block; margin-top: -2px; padding: 6px 0 0;
            border-top: 2px solid #2b2b2b;
            font-size: 13px; line-height: 18px; font-weight: 600; color: #333;
        }

        .pp-desc {
            display: block; width: 100%; max-width: 860px;
            margin: 17px auto 0;
        }

        .pp-rel-h {
            margin: 48px 0 0; font-size: 28px; line-height: 34px;
            font-weight: 500; color: #312e39;
        }
        .pp-rel {
            /* PRD 13.12: scroll horizontal — 6 kartu fixed-width di track yang bisa digeser. */
            display: grid; grid-auto-flow: column;
            grid-auto-columns: minmax(190px, 1fr);
            gap: 12px; margin-top: 20px;
            overflow-x: auto; overflow-y: hidden;
            padding-bottom: 8px;
            scroll-snap-type: x proximity;
            scrollbar-width: thin; scrollbar-color: #d8d2c4 transparent;
        }
        .pp-rel > * { scroll-snap-align: start; }
        @media (min-width: 1100px) {
            .pp-rel { grid-auto-columns: minmax(0, 1fr); overflow-x: visible; }
        }

        .pp-modal-overlay {
            position: fixed; inset: 0;
            background: rgba(0,0,0,.5);
            display: flex; align-items: center; justify-content: center;
            z-index: 9999;
            opacity: 0;
            pointer-events: none;
            transition: opacity .2s;
        }
        .pp-modal-overlay.is-open {
            opacity: 1;
            pointer-events: auto;
        }
        .pp-modal {
            background: #fff;
            border-radius: 12px;
            padding: 32px;
            max-width: 420px; width: 90%;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0,0,0,.2);
            transform: translateY(20px) scale(.96);
            transition: transform .25s cubic-bezier(.34,1.56,.64,1);
        }
        .pp-modal-overlay.is-open .pp-modal {
            transform: translateY(0) scale(1);
        }
        .pp-modal-icon {
            width: 56px; height: 56px;
            margin: 0 auto 16px;
            border-radius: 50%;
            background: #E8F5E9;
            display: flex; align-items: center; justify-content: center;
        }
        .pp-modal-icon svg { color: #167A3D; }
        .pp-modal h3 {
            margin: 0 0 8px;
            font-family: var(--pp-font); font-size: 18px;
            font-weight: 600; color: var(--pp-ink);
        }
        .pp-modal p {
            margin: 0 0 6px;
            font-family: var(--pp-font); font-size: 13px; color: #777; line-height: 20px;
        }
        .pp-modal .pp-modal-product {
            display: flex; align-items: center; gap: 12px;
            padding: 12px;
            background: #f8f8f8;
            border-radius: 8px;
            margin: 16px 0;
            text-align: left;
        }
        .pp-modal .pp-modal-product img {
            width: 48px; height: 48px;
            object-fit: cover; border-radius: 6px;
            border: 1px solid var(--pp-line);
        }
        .pp-modal .pp-modal-product .pp-modal-pinfo {
            flex: 1; min-width: 0;
        }
        .pp-modal .pp-modal-product .pp-modal-pname {
            font-family: var(--pp-font); font-size: 13px;
            font-weight: 600; color: var(--pp-ink);
            overflow: hidden; text-overflow: ellipsis;
            white-space: nowrap;
        }
        .pp-modal .pp-modal-product .pp-modal-pprice {
            font-family: var(--pp-font); font-size: 12px; color: #555; margin-top: 2px;
        }
        .pp-modal .pp-modal-product .pp-modal-pqty {
            font-family: var(--pp-font); font-size: 11px; color: #757575;
            background: #eee; padding: 2px 8px; border-radius: 10px;
            white-space: nowrap;
        }
        .pp-modal-btns {
            display: flex; gap: 10px; margin-top: 20px;
        }
        .pp-modal-btns a, .pp-modal-btns button {
            flex: 1;
            height: 38px;
            display: flex; align-items: center; justify-content: center;
            border-radius: 6px;
            font-family: var(--pp-font); font-size: 13px; font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all .15s;
        }
        .pp-modal-btns .pp-btn-continue {
            background: #fff; border: 1.5px solid var(--pp-line);
            color: var(--pp-ink);
        }
        .pp-modal-btns .pp-btn-continue:hover {
            border-color: var(--pp-ink);
        }
        .pp-modal-btns .pp-btn-cart {
            background: var(--pp-ink); border: 1.5px solid var(--pp-ink);
            color: #fff;
        }
        .pp-modal-btns .pp-btn-cart:hover {
            background: #2a3040;
        }

        @media (max-width: 767px) {
            .pp-box { margin: 16px 0; padding: 16px 16px 40px; }
            .pp-top { grid-template-columns: 1fr; row-gap: 20px; }
            .pp-meta { grid-template-columns: 1fr; }
            .pp-rel { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .pp-rel-h { font-size: 22px; line-height: 28px; }
            .pp-pay { gap: 20px; }
            .pp-pay-logo img { height: 22px; }
            .pp-modal { padding: 24px 20px; }
            .pp-share-btns { flex-wrap: wrap; }
            .pp-trust { gap: 6px; }
            .pp-trust-item { padding: 8px 6px; gap: 5px; }
            .pp-trust-item span { font-size: 10px; line-height: 13px; }
            .pp-buy-row { gap: 8px; }
            .pp-add { padding: 0 12px; font-size: 12px; }
        }
    </style>

    <div class="pp-wrap">
        @if (session('error'))
            <div style="margin:0 0 16px;padding:12px 16px;border:1px solid rgba(158,43,37,.4);background:#fff;font-size:14px;line-height:21px;color:#9E2B25;">{{ session('error') }}</div>
        @endif

        @if (in_array($userState ?? '', ['crush', 'ex', 'ons']) && isset($kuotaViewTotal))
            <div style="width:min(1300px, calc(100vw - 48px));margin:16px auto 0;padding:10px 16px;border:1px solid #fcd34d;background:#fffbeb;font-size:13px;color:#78350f;">
                Kuota jelajah katalog kamu tersisa {{ ($kuotaViewTotal - ($kuotaViewUsed ?? 0)) }} dari {{ $kuotaViewTotal }} produk.
            </div>
        @endif

        <div class="pp-box">

            <div class="pp-top">

                {{-- KIRI: Gallery --}}
                <div>
                    <div class="pp-gallery" id="pp-gallery">
                        @if ($flagTag)
                            <span class="pp-flag {{ $flagClass }}">{{ $flagTag->name }}</span>
                        @endif
                        @if ($mainPath)
                            <img id="product-main-img" class="pp-img"
                                 src="{{ \App\Services\Image\ImageOptimizerService::fullUrl($mainPath) }}"
                                 data-full="{{ \App\Services\Image\ImageOptimizerService::fullUrl($mainPath) }}"
                                 alt="{{ $product->name }}"
                                 onclick="document.getElementById('product-lightbox').showModal()">
                            <div class="pp-zoom-lens">
                                <svg width="13" height="13" viewBox="0 0 16 16" fill="currentColor"><path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001q.044.06.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1 1 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0"/></svg>
                            </div>
                        @else
                            <div class="pp-noimg">Tanpa Foto</div>
                        @endif
                    </div>

                    @if ($thumbs->count() > 1)
                        <div class="pp-thumbs">
                            @foreach ($thumbs as $thumb)
                                <button type="button" class="{{ $mainPath === $thumb['path'] ? 'is-on' : '' }}" title="{{ $thumb['label'] }}"
                                        data-full="{{ \App\Services\Image\ImageOptimizerService::fullUrl($thumb['path']) }}"
                                        onclick="var u=this.dataset.full;document.getElementById('product-main-img').src=u;document.getElementById('product-main-img').dataset.full=u;document.getElementById('lightbox-img').src=u;">
                                    <img src="{{ \App\Services\Image\ImageOptimizerService::url($thumb['path'], 'thumb') }}" alt="{{ $thumb['label'] }}">
                                </button>
                            @endforeach
                        </div>
                    @endif

                    {{-- Lightbox --}}
                    @if ($mainPath)
                        <dialog id="product-lightbox" class="m-0 h-full w-full max-h-none max-w-none bg-transparent p-0">
                            <div class="fixed inset-0 flex items-center justify-center bg-black/85 p-4"
                                 onclick="if(event.target===this)this.closest('dialog').close()">
                                <div class="pp-lightbox-hint">Klik ✕ atau di area gelap untuk menutup</div>
                                <button type="button" class="pp-lightbox-close"
                                        onclick="document.getElementById('product-lightbox').close()"
                                        aria-label="Tutup">
                                    ✕
                                </button>
                                <img id="lightbox-img" src="{{ Storage::url($mainPath) }}"
                                     alt="{{ $product->name }}" class="max-h-full max-w-full object-contain">
                            </div>
                        </dialog>
                    @endif
                </div>

                {{-- KANAN: Info --}}
                <div>
                    <nav class="pp-crumb">
                        <a href="/">Beranda</a> / <a href="/{{ $game->slug }}">{{ $game->name }}</a> / {{ $product->name }}
                    </nav>

                    <h1 class="pp-title">{{ $product->name }}</h1>

                    <p class="pp-price" id="pp-price">
                        @if (($variant?->hasActiveDiscount() ?? false) || $product->hasActiveDiscount())
                            <s>{{ format_rp($pricing['base_price_bersih']) }}</s>
                        @endif
                        {{ format_rp($pricing['final_price_bersih']) }}
                    </p>

                    @if ($coins > 0)
                        <p class="pp-coins">Dapatkan <b>{{ number_format($coins, 0, ',', '.') }}</b> Koin dari produk ini.</p>
                    @endif

                    <div class="pp-meta">
                        <div class="pp-meta-item">
                            <span class="pp-meta-label">SKU:</span> <span id="pp-sku">{{ $variant?->sku ?? $product->sku }}</span>
                        </div>
                        <div class="pp-meta-item">
                            <span class="pp-meta-label">Game:</span> <a href="/{{ $game->slug }}">{{ $game->name }}</a>
                        </div>
                        @if ($product->tags->isNotEmpty())
                            <div class="pp-meta-item">
                                <span class="pp-meta-label">Tag:</span>
                                @foreach ($product->tags as $tag)
                                    <a href="{{ route('catalog.all', ['tag' => $tag->slug]) }}">{{ $tag->name }}</a>{{ $loop->last ? '' : ', ' }}
                                @endforeach
                            </div>
                        @endif
                        @if ($product->developer)
                            <div class="pp-meta-item">
                                <span class="pp-meta-label">Developer:</span> <a href="{{ route('catalog.developer', $product->developer) }}">{{ $product->developer->name }}</a>
                            </div>
                        @endif
                    </div>

                    <hr class="pp-hr">

                    @if ($product->is_split_box && $product->splitBox)
                        <div style="margin-top:4px"><livewire:split-box-picker :product="$product" /></div>
                    @elseif ($product->isVariable() && $product->attributes->isNotEmpty())
                        <div class="pp-attrs" style="margin-top:16px;">
                            @foreach ($product->attributes as $attr)
                                <div class="pp-attr">
                                    <p class="pp-attr-label">{{ $attr->name }}</p>
                                    <div class="pp-chips">
                                        @foreach ($attr->values as $val)
                                            @php
                                                $isSelected = $variant && $variant->attributeValues->contains('id', $val->id);
                                                $modifierLabel = $val->modifier > 0 ? ' +'.$val->modifier : '';
                                            @endphp
                                            <button type="button"
                                                    class="pp-chip {{ $isSelected ? 'is-on' : '' }}"
                                                    data-attr="{{ $attr->id }}"
                                                    data-value="{{ $val->id }}"
                                                    data-modifier="{{ $val->modifier }}">
                                                {{ $val->value }}{{ $modifierLabel }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if (! $buyable)
                        <p class="pp-soldout">Stok Habis</p>
                    @endif

                    @unless ($product->is_split_box && $product->splitBox)
                        <form method="POST" action="{{ route('cart.store') }}" class="pp-buy" id="pp-cart-form"
                              data-buyable="{{ $buyable ? '1' : '0' }}" data-stock="{{ $buyable ? '1' : '0' }}">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                            <input type="hidden" name="variant_id" id="selected-variant-id" value="{{ $variant?->id }}">
                            <div class="pp-buy-row">
                                <div class="pp-qty">
                                    <button type="button" data-qty="-1" aria-label="Kurangi">-</button>
                                    <input type="number" name="qty" id="qty" value="1" min="1" max="999">
                                    <button type="button" data-qty="1" aria-label="Tambah">+</button>
                                </div>
                                <button type="submit" class="pp-add" id="pp-add-btn">Tambah ke Keranjang</button>
                            </div>
                            <div class="pp-tnc">
                                <i class="bi bi-info-circle-fill"></i>
                                <span>Bacalah <a href="{{ url('/faq') }}" target="_blank">Syarat dan Ketentuan Pembelian</a> sebelum memesan.</span>
                            </div>
                        </form>
                        <p id="pp-combo-msg" class="text-red-500 text-sm mt-2" style="display:none;">Kombinasi tidak tersedia</p>
                    @endunless

                    <hr class="pp-hr is-2">

                    <div class="pp-share">
                        <p class="pp-share-title">Bagikan Produk Ini</p>
                        @auth
                            <p class="pp-share-note">Bagikan &amp; dapatkan <strong>+5 koin</strong> per IP Indonesia unik saat link dibuka.</p>
                        @else
                            <p class="pp-share-note">
                                <a href="{{ route('login') }}">Masuk</a> untuk membagikan link referral dan mendapat koin.
                            </p>
                        @endauth
                        <div class="pp-share-btns">
                            <button type="button" data-copy="{{ $shareUrl }}" class="pp-sbtn" title="Salin link" onclick="window.mtGa4 && mtGa4('share_product', { product: @js($product->slug), channel: 'copy' })">
                                <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor"><path d="M4 1.5H3a2 2 0 0 0-2 2V14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V3.5a2 2 0 0 0-2-2h-1v1h1a1 1 0 0 1 1 1V14a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V3.5a1 1 0 0 1 1-1h1z"/><path d="M9.5 1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-3a.5.5 0 0 1-.5-.5v-1a.5.5 0 0 1 .5-.5zm-3-1A1.5 1.5 0 0 0 5 1.5v1A1.5 1.5 0 0 0 6.5 4h3A1.5 1.5 0 0 0 11 2.5v-1A1.5 1.5 0 0 0 9.5 0z"/></svg>
                                <span data-label>Salin Link</span>
                            </button>
                            <a href="https://wa.me/?text={{ urlencode($product->name . ' — ' . $shareUrl) }}" target="_blank" rel="noopener" class="pp-sbtn" title="WhatsApp" onclick="window.mtGa4 && mtGa4('share_product', { product: @js($product->slug), channel: 'whatsapp' })">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                WhatsApp
                            </a>
                            <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($shareUrl) }}" target="_blank" rel="noopener" class="pp-sbtn" title="Facebook" onclick="window.mtGa4 && mtGa4('share_product', { product: @js($product->slug), channel: 'facebook' })">
                                <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor"><path d="M16 8.049c0-4.446-3.582-8.05-8-8.05C3.58 0-.002 3.603-.002 8.05c0 4.017 2.926 7.347 6.75 7.951v-5.625h-2.03V8.05H6.75V6.275c0-2.017 1.195-3.131 3.022-3.131.876 0 1.791.157 1.791.157v1.98h-1.009c-.993 0-1.303.621-1.303 1.258v1.51h2.218l-.354 2.326H9.25V16c3.824-.604 6.75-3.934 6.75-7.951"/></svg>
                                Facebook
                            </a>
                            <a href="https://twitter.com/intent/tweet?url={{ urlencode($shareUrl) }}&text={{ urlencode($product->name) }}" target="_blank" rel="noopener" class="pp-sbtn" title="X / Twitter" onclick="window.mtGa4 && mtGa4('share_product', { product: @js($product->slug), channel: 'x' })">
                                <svg width="13" height="13" viewBox="0 0 16 16" fill="currentColor"><path d="M12.6.75h2.454l-5.36 6.142L16 15.25h-4.937l-3.867-5.07-4.425 5.07H.316l5.733-6.57L0 .75h5.063l3.495 4.633L12.601.75Zm-.86 13.028h1.36L4.323 2.145H2.865z"/></svg>
                                X
                            </a>
                            <a href="https://www.threads.net/intent/post?text={{ urlencode($product->name . ' — ' . $shareUrl) }}" target="_blank" rel="noopener" class="pp-sbtn" title="Threads" onclick="window.mtGa4 && mtGa4('share_product', { product: @js($product->slug), channel: 'threads' })">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M12.186 24h-.007c-3.581-.024-6.334-1.205-8.184-3.509C2.35 18.44 1.5 15.586 1.472 12.01v-.017c.03-3.579.879-6.43 2.525-8.482C5.845 1.205 8.6.024 12.18 0h.014c2.746.02 5.043.725 6.826 2.098 1.677 1.29 2.858 3.13 3.509 5.467l-2.04.569c-1.104-3.96-3.898-5.984-8.304-6.015-2.91.022-5.11.936-6.54 2.717C4.307 6.504 3.616 8.914 3.59 12c.025 3.086.718 5.496 2.057 7.164 1.43 1.783 3.631 2.698 6.54 2.717 2.623-.02 4.358-.631 5.8-2.045 1.647-1.613 1.618-3.593 1.09-4.798-.31-.71-.873-1.3-1.634-1.75-.192 1.352-.622 2.446-1.284 3.272-.886 1.102-2.14 1.704-3.73 1.79-1.202.065-2.361-.218-3.259-.801-1.063-.689-1.685-1.74-1.752-2.96-.065-1.18.408-2.265 1.33-3.064.88-.76 2.119-1.207 3.583-1.291a13.6 13.6 0 0 1 3.02.142c-.126-.742-.375-1.332-.743-1.757-.51-.586-1.308-.883-2.359-.89h-.029c-.844 0-1.992.232-2.721 1.32L7.734 7.847c.98-1.454 2.568-2.256 4.478-2.256h.044c3.194.02 5.097 1.975 5.287 5.388.108.046.216.094.321.142 1.49.7 2.58 1.761 3.154 3.07.797 1.82.871 4.79-1.548 7.158-1.85 1.81-4.094 2.628-7.277 2.65Zm1.003-11.69c-.242 0-.487.007-.739.021-1.836.093-2.98.947-2.916 2.143.067 1.256 1.452 1.839 2.784 1.791 1.224-.045 2.818-.553 3.086-3.71a10.5 10.5 0 0 0-2.215-.245z"/></svg>
                                Threads
                            </a>
                        </div>
                    </div>

                    <div class="pp-pay">
                        <b>Jaminan Pembayaran Aman</b>
                        <div class="pp-pay-logo">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/5/5c/Bank_Central_Asia.svg"
                                 alt="Bank BCA" loading="lazy">
                        </div>
                        <div class="pp-pay-logo">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/e/e0/QRIS_Logo.svg"
                                 alt="QRIS" loading="lazy">
                        </div>
                        <div class="pp-pay-logo">
                            <img src="https://shopeepay.com/static/media/shopeePayLogo.e0c80b4be312ff7fc6bd1220fd56142d.svg"
                                 alt="ShopeePay" loading="lazy">
                        </div>
                    </div>

                    {{-- Trust badges — kotak sejajar, border tipis seperti Jaminan Pembayaran --}}
                    <div class="pp-trust">
                        <span class="pp-trust-item">
                            <i class="bi bi-patch-check-fill" style="color:#26222F;"></i>
                            <span>Berlisensi Resmi</span>
                        </span>
                        <span class="pp-trust-item">
                            <i class="bi bi-truck" style="color:#26222F;"></i>
                            <span>Tracking Transparan</span>
                        </span>
                        <span class="pp-trust-item">
                            <i class="bi bi-lock-fill" style="color:#26222F;"></i>
                            <span>Privasi Terlindungi</span>
                        </span>
                    </div>
                </div>
            </div>

            <div class="pp-tabs"><span class="pp-tab">Deskripsi</span></div>

            @if ($product->description_image_path)
                <img class="pp-desc" loading="lazy"
                     src="{{ \App\Services\Image\ImageOptimizerService::url($product->description_image_path, 'compressed') }}"
                     alt="Deskripsi {{ $product->name }}">
            @endif

            @if ($related->isNotEmpty())
                <h2 class="pp-rel-h">Produk Terkait</h2>
                <div class="pp-rel">
                    @foreach ($related as $relatedProduct)
                        <x-product-card :product="$relatedProduct" :shipping="$shipping" :simple="true" />
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="pp-modal-overlay" id="pp-cart-modal">
        <div class="pp-modal">
            <div class="pp-modal-icon">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                    <polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
            </div>
            <h3>Berhasil Ditambahkan!</h3>
            <p>Produk sudah masuk ke keranjang belanja kamu.</p>

            <div class="pp-modal-product">
                @if ($mainPath)
                    <img src="{{ \App\Services\Image\ImageOptimizerService::url($mainPath, 'thumb') }}" alt="{{ $product->name }}">
                @endif
                <div class="pp-modal-pinfo">
                    <div class="pp-modal-pname">{{ $product->name }}</div>
                    <div class="pp-modal-pprice" id="pp-modal-price">{{ format_rp($pricing['final_price_bersih']) }}</div>
                </div>
                <div class="pp-modal-pqty" id="pp-modal-qty">×1</div>
            </div>

            <div class="pp-modal-btns">
                <button type="button" class="pp-btn-continue" id="pp-modal-close">Lanjut Belanja</button>
                <a href="{{ route('cart.index') }}" class="pp-btn-cart">Lihat Keranjang</a>
            </div>
        </div>
    </div>

    @if (\Illuminate\Support\Facades\Route::has('protected-images.show'))
        @vite('resources/js/image-protection.js')
    @endif

    <script>
        (function () {
            var qty = document.getElementById('qty');

            document.querySelectorAll('[data-qty]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (!qty) return;
                    var n = (parseInt(qty.value, 10) || 1) + parseInt(btn.getAttribute('data-qty'), 10);
                    qty.value = Math.min(999, Math.max(1, n));
                });
            });

            document.querySelectorAll('[data-copy]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (!(navigator.clipboard && navigator.clipboard.writeText)) return;
                    navigator.clipboard.writeText(btn.getAttribute('data-copy'));
                    var l = btn.querySelector('[data-label]');
                    if (!l) return;
                    l.textContent = 'Tersalin!';
                    setTimeout(function () { l.textContent = 'Salin Link'; }, 2000);
                });
            });

            var gallery = document.getElementById('pp-gallery');
            var mainImg = document.getElementById('product-main-img');
            if (gallery && mainImg) {
                gallery.addEventListener('mousemove', function (e) {
                    var rect = gallery.getBoundingClientRect();
                    var x = ((e.clientX - rect.left) / rect.width * 100);
                    var y = ((e.clientY - rect.top) / rect.height * 100);
                    mainImg.style.transformOrigin = x + '% ' + y + '%';
                });
                gallery.addEventListener('mouseleave', function () {
                    mainImg.style.transformOrigin = 'center center';
                });
            }

            // Attribute selection
            var attrButtons = document.querySelectorAll('[data-attr]');
            if (attrButtons.length) {
                var variants = @json($variantOptions);
            
                var selected = {};
            
                attrButtons.forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var attrId = btn.getAttribute('data-attr');
                        var valueId = parseInt(btn.getAttribute('data-value'), 10);
            
                        document.querySelectorAll('[data-attr="' + attrId + '"]').forEach(function (b) {
                            b.classList.remove('is-on');
                        });
                        btn.classList.add('is-on');
                        selected[attrId] = valueId;
            
                        var selectedIds = Object.values(selected);
                        var match = variants.find(function (v) {
                            return selectedIds.length === v.values.length &&
                                   selectedIds.every(function (id) { return v.values.indexOf(id) !== -1; });
                        });
            
                        var hidden = document.getElementById('selected-variant-id');
                        var skuEl = document.getElementById('pp-sku');
                        var addBtn = document.getElementById('pp-add-btn');
                        var comboMsg = document.getElementById('pp-combo-msg');

                        if (match && hidden) {
                            hidden.value = match.id;
                            if (skuEl) skuEl.textContent = match.sku;

                            var priceEl = document.getElementById('pp-price');
                            if (priceEl) {
                                priceEl.innerHTML = match.has_discount
                                    ? '<s>' + match.base_price + '</s> ' + match.final_price
                                    : match.final_price;
                            }

                            var modalPrice = document.getElementById('pp-modal-price');
                            if (modalPrice) modalPrice.textContent = match.final_price;

                            // Varian Kosong tetap tidak bisa dibeli (stok boolean).
                            if (tncForm) tncForm.dataset.stock = match.availability === 'tersedia' ? '1' : '0';
                            if (window.ppSyncAddBtn) window.ppSyncAddBtn();

                            if (match.image) {
                                var mainImgEl = document.getElementById('product-main-img');
                                if (mainImgEl) {
                                    mainImgEl.src = match.image;
                                    mainImgEl.dataset.full = match.image;
                                }
                                var lightboxImg = document.getElementById('lightbox-img');
                                if (lightboxImg) lightboxImg.src = match.image;
                            }

                            if (comboMsg) comboMsg.style.display = 'none';
                        } else {
                            // Kombinasi tidak ada / belum semua atribut dipilih.
                            if (hidden) hidden.value = '';
                            if (tncForm) tncForm.dataset.stock = '0';
                            if (window.ppSyncAddBtn) window.ppSyncAddBtn();
                            if (comboMsg) comboMsg.style.display = '';
                        }
                    });
                });
            }

            // CTA selalu aktif. Stok divalidasi saat submit lewat alert (S&K kini hanya info).
            var tncForm = document.getElementById('pp-cart-form');
            var addBtn = document.getElementById('pp-add-btn');

            window.ppSyncAddBtn = function () {
                if (addBtn) addBtn.disabled = false;
            };

            if (tncForm) {
                tncForm.addEventListener('submit', function (e) {
                    var pesan = null;

                    if (tncForm.dataset.buyable !== '1') {
                        pesan = 'Stok produk ini sedang habis.';
                    } else if (tncForm.dataset.stock !== '1') {
                        pesan = 'Kombinasi varian tidak tersedia.';
                    }

                    if (!pesan) return;

                    e.preventDefault();
                    e.stopImmediatePropagation();
                    alert(pesan);
                }, true);
            }

            window.ppSyncAddBtn();
            var cartForm = document.getElementById('pp-cart-form');
            var modal = document.getElementById('pp-cart-modal');
            var modalClose = document.getElementById('pp-modal-close');
            var modalQty = document.getElementById('pp-modal-qty');

            if (cartForm && modal) {
                cartForm.addEventListener('submit', function (e) {
                    e.preventDefault();

                    var btn = document.getElementById('pp-add-btn');
                    var originalText = btn.textContent;
                    btn.textContent = 'Menambahkan...';
                    btn.disabled = true;

                    var formData = new FormData(cartForm);

                    fetch(cartForm.action, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    })
                    .then(function (res) {
                        if (res.status === 401) { window.location.href = '{{ route('login') }}'; return null; }
                        if (res.ok) return res.json();

                        // 422 validasi (mis. varian belum dipilih): tampilkan alasannya,
                        // jangan reload halaman tanpa pesan.
                        return res.json().then(function (err) {
                            var first = err && err.errors ? Object.values(err.errors)[0] : null;
                            alert((first && first[0]) || (err && err.message) || 'Gagal menambahkan ke keranjang.');
                            return null;
                        });
                    })
                    .then(function (data) {
                        if (!data) return;

                        document.querySelectorAll('[data-cart-total]').forEach(function (el) {
                            el.textContent = data.total_formatted;
                            el.style.display = '';
                        });
                        document.querySelectorAll('[data-cart-count]').forEach(function (el) {
                            el.textContent = data.count;
                            el.style.display = '';
                        });

                        if (modalQty) {
                            modalQty.textContent = '×' + (parseInt(qty.value, 10) || 1);
                        }
                        modal.classList.add('is-open');
                        document.body.style.overflow = 'hidden';
                    })
                    .catch(function () {
                        cartForm.submit();
                    })
                    .finally(function () {
                        btn.textContent = originalText;
                        btn.disabled = false;
                    });
                });

                function closeModal() {
                    modal.classList.remove('is-open');
                    document.body.style.overflow = '';
                }

                if (modalClose) {
                    modalClose.addEventListener('click', closeModal);
                }

                modal.addEventListener('click', function (e) {
                    if (e.target === modal) closeModal();
                });

                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape' && modal.classList.contains('is-open')) {
                        closeModal();
                    }
                });
            }
        })();
    </script>
@endsection