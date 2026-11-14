@php
    // Fallback = copy lama supaya promo tidak hilang saat setting belum pernah disimpan.
    $promoText = trim((string) setting('promo_text', 'Gunakan kode promo'));
    $promoCode = trim((string) setting('promo_code', 'NEWWEB'));
    $promoDiscount = (int) setting('promo_discount', 25000);
    $promoMinSpend = (int) setting('promo_min_spend', 150000);
@endphp
@if ($promoText !== '')
    <div id="promo-bar" style="position:relative;background:#f7f7f7;padding:0 40px;height:40px;display:flex;align-items:center;justify-content:center;text-align:center">
        <p style="margin:0;font-size:13px;line-height:19px;color:#000">
            {{ $promoText }}
            @if ($promoCode !== '')
                <strong style="color:#fd0000">{{ $promoCode }}</strong>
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
