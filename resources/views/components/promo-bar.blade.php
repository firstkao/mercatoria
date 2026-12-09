@php
    // Fallback = copy lama supaya promo tidak hilang saat setting belum pernah disimpan.
    $promoText = trim((string) setting('promo_text', 'Gunakan kode promo'));
    $promoCode = trim((string) setting('promo_code', 'NEWWEB'));
    $promoDiscount = (int) setting('promo_discount', 25000);
    $promoMinSpend = (int) setting('promo_min_spend', 150000);
@endphp
@if ($promoText !== '')
    <div id="promo-bar" style="position:relative;background:#f7f7f7;padding:10px 40px;min-height:40px;height:auto;display:flex;align-items:center;justify-content:center;text-align:center">
        <style>
            /* Teks promo lebih ramping di layar kecil biar bar-nya pendek. */
            @media (max-width: 560px) {
                #promo-bar { padding: 6px 14px !important; }
                #promo-bar p { font-size: 11px !important; line-height: 15px !important; }
            }
        </style>
        <p style="margin:0;font-size:13px;line-height:19px;color:#26222F">
            {{ $promoText }}
            @if ($promoCode !== '')
                <strong style="color:#9E2B25">{{ $promoCode }}</strong>
            @endif
            @if ($promoDiscount > 0)
                dan nikmati potongan harga sebesar <strong><em>{{ format_rp($promoDiscount) }}</em></strong>
            @endif
            @if ($promoMinSpend > 0)
                dengan minimal pembelanjaan <strong><em>{{ format_rp($promoMinSpend) }}</em></strong>
            @endif
            .
        </p>
    </div>
@endif
