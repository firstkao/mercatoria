@props(['product', 'shipping', 'matchedVariant' => null])

@php
    // Produk varian: kalau tidak ada matchedVariant, pakai varian termurah
    // supaya harga tidak 0 (price_rmb induk = 0 untuk produk varian).
    if ($matchedVariant === null && $product->isVariable() && $product->variants->isNotEmpty()) {
        $matchedVariant = $product->variants->sortBy(fn ($v) => $shipping->calculateItemShipping($product, $v)['final_price_bersih'])->first();
    }
    $pricing = $shipping->calculateItemShipping($product, $matchedVariant);
    $tags = $product->tags;
    $href = '/'.$product->game->slug.'/'.$product->slug
        .($matchedVariant ? '?variant='.$matchedVariant->id : '');

    // Kartu grid memuat ±30 gambar per halaman — pakai thumb 300x300, bukan
    // master ber-watermark. Fallback aman: tanpa varian thumb -> file asli
    // (ImageOptimizerService::displayPath sudah menangani urutan fallback).
    $cardImage = $matchedVariant?->image_path ?? $product->image_path;
@endphp

@once
    <style>
        .pc-card, .pc-card *, .pc-card *::before, .pc-card *::after { box-sizing: border-box; }
        .pc-card {
            display: flex; flex-direction: column; height: 100%; overflow: hidden;
            background: #fff; border: 1px solid #ddd; border-radius: 0;
            font-family: 'Roboto', system-ui, sans-serif; color: #555;
            text-decoration: none; -webkit-font-smoothing: antialiased;
            transition: border-color .15s;
        }
        .pc-card:hover { border-color: #26222f; }

        .pc-img { position: relative; aspect-ratio: 1 / 1; overflow: hidden; background: #fff; }
        .pc-img > img {
            display: block; width: 100%; height: 100%; object-fit: cover;
            transition: transform .3s ease;
        }
        .pc-card:hover .pc-img > img { transform: scale(1.03); }
        .pc-tags { position: absolute; top: 0; left: 0; z-index: 2; display: flex; flex-direction: column; align-items: flex-start; gap: 2px; }
        .pc-flag {
            height: 22px; padding: 0 16px 0 9px; line-height: 22px;
            font-size: 11px; font-weight: 600; letter-spacing: .02em; text-transform: uppercase; color: #fff;
            background: #9E2B25;
            clip-path: polygon(0 0, 100% 0, calc(100% - 9px) 100%, 0 100%);
        }
        .pc-flag.is-presale { background: #0277BD; }
        .pc-flag.is-new { background: #0C6FA6; }
        .pc-flag.is-limited { background: #9E2B25; }
        .pc-flag.is-last-stock { background: #FEF3C7; color: #92400E; }
        .pc-flag-more {
            height: 18px; padding: 0 8px; line-height: 18px;
            font-size: 10px; font-weight: 700; text-transform: uppercase; color: #fff;
            background: rgba(0, 0, 0, .6);
        }

        .pc-body { display: flex; flex: 1; flex-direction: column; gap: 8px; padding: 12px; }

        .pc-name {
            margin: 0; font-size: 14px; line-height: 21px; font-weight: 500; color: #26222f;
            /* Nama panjang di-clamp 3 baris — kartu grid tetap rapi sejajar. */
            display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;
        }

        .pc-variant {
            display: inline-block; width: fit-content; padding: 2px 8px;
            border: 1px solid #ddd; background: #fff;
            font-size: 11px; line-height: 16px; color: #0C6FA6;
        }

        .pc-price { margin-top: auto; padding-top: 6px; }
        .pc-was { display: block; font-size: 12px; line-height: 18px; color: #757575; text-decoration: line-through; white-space: nowrap; }
        .pc-now { display: block; font-size: 14px; line-height: 21px; font-weight: 500; color: #0C6FA6; white-space: nowrap; }
    </style>
@endonce

<a href="{{ $href }}" class="pc-card">
    <div class="pc-img">
        <x-product-image :path="$cardImage" :alt="$product->name" loading="lazy" decoding="async" />

        {{-- Tag selalu tampil, termasuk di kartu ringkas (produk terkait). --}}
        @if ($tags->isNotEmpty())
            <div class="pc-tags">
                @foreach ($tags->take(2) as $tag)
                    <span class="{{ $tag->slug === 'presale' ? 'pc-flag is-presale' : ($tag->slug === 'limited' ? 'pc-flag is-limited' : ($tag->slug === 'last-stock' ? 'pc-flag is-last-stock' : ($tag->slug === 'new' ? 'pc-flag is-new' : 'pc-flag'))) }}">
                        {{ $tag->name }}
                    </span>
                @endforeach
                @if ($tags->count() > 2)
                    <span class="pc-flag-more">+{{ $tags->count() - 2 }}</span>
                @endif
            </div>
        @endif
    </div>

    {{-- Nama produk sudah diawali [GAME] (paritas katalog.txt) — chip game/developer
         di atas nama hanya mengulang info yang sama, jadi tidak dirender. --}}
    <div class="pc-body">
        <p class="pc-name">{{ $product->name }}</p>

        @if ($matchedVariant)
            <p class="pc-variant">
                Varian tersedia: {{ $matchedVariant->name }}
            </p>
        @endif

        <div class="pc-price">
            @if ($product->hasActiveDiscount())
                <span class="pc-was">{{ format_rp($pricing['base_price_bersih']) }}</span>
            @endif
            @if ($product->isVariable() && $product->variants->isNotEmpty())
                @php
                    $vPrices = $product->variants->map(fn ($v) => $shipping->calculateItemShipping($product, $v)['final_price_bersih']);
                    $vMin = $vPrices->min();
                    $vMax = $vPrices->max();
                @endphp
                <span class="pc-now">
                    @if ($vMin != $vMax)
                        {{ format_rp($vMin) }} – {{ format_rp($vMax) }}
                    @else
                        {{ format_rp($vMin) }}
                    @endif
                </span>
            @else
                <span class="pc-now">{{ format_rp($pricing['final_price_bersih']) }}</span>
            @endif
        </div>
    </div>
</a>
