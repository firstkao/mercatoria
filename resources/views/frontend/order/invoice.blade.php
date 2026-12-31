@php
    // ── Dokumen invoice "Official Receipt" — mengikuti comp mercatoria_invoice_receipt_v2 (pemilik).
    // Amannya buat Dompdf: layout pakai tabel (bukan grid/flex), tanpa CSS gradient
    // (bar tanda tangan = 3 sel), radius & rotate didukung. Ikon SVG tidak didukung
    // Dompdf — baris kontak memakai label bertitik warna aksen.
    $accent = setting('doc_accent_color', '#202585');
    $brandName = setting('doc_brand_name', 'MERCATORIA');
    $emailCs = setting('doc_email_cs', 'cs@mercatoria.id');
    $whatsapp = setting('doc_whatsapp', '');
    // Fallback sama seperti preview Desain Dokumen: setting kosong tetap tampil default.
    $tagline = (setting('doc_invoice_tagline', '') ?: 'Official Chinese IP & Game Merchandise Store');
    $footerText = setting('doc_footer_text', 'Terima kasih telah berbelanja di Mercatoria. Simpan dokumen ini sebagai bukti pembayaran resmi untuk klaim pesanan maupun layanan pelanggan.');
    $watermarkText = setting('doc_watermark_text', 'MERCATORIA');
    $logoPath = setting('doc_logo_path', '');
    $logoData = '';
    if ($logoPath && str_starts_with($logoPath, 'documents/') && is_file(storage_path('app/private/'.$logoPath))) {
        $logoData = 'data:'.(mime_content_type(storage_path('app/private/'.$logoPath)) ?: 'image/png').';base64,'.base64_encode((string) file_get_contents(storage_path('app/private/'.$logoPath)));
    }
    $socialIg = setting('doc_social_ig', '@mercatoria_id');
    $socialThreads = setting('doc_social_threads', '');
    $socialX = setting('doc_social_x', '');
    $socialFb = setting('doc_social_fb', '');

    // ── Data pembayaran: tanggal bayar = verifikasi pembayaran terakhir ──
    $verifiedPayment = $order->payments()->where('status', 'verified')->orderByDesc('verified_at')->first();
    $paymentDate = $verifiedPayment?->verified_at
        ? $verifiedPayment->verified_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i').' WIB'
        : null;

    // ── Refund/pengiriman/status per item: disuplai controller via
    // InvoiceDataService::derived() (refund_items + snapshot item). ──
    $refunds = $order->refunds()->where('status', 'completed')->with('items')->get();
    $refundTotal = (float) $refunds->sum('amount');
    $refundRef = $refunds->first()?->id;
    $refundDate = $refunds->first()?->completed_at?->timezone('Asia/Jakarta')?->translatedFormat('d M Y');

    // ── Koin per order (transaksi) + kupon ──
    $coinTx = $order->coinTransactions;
    $coinEarned = (float) $coinTx->filter(fn ($t) => str_starts_with($t->type, 'earned'))->sum('amount');
    $coinSpent = (float) ($coinTx->where('type', 'used_at_checkout')->sum('amount') ?: $order->coin_spent);
    $couponCode = $order->userVoucher?->voucher?->code;

    // ── Skema & CO toko ──
    $schemeUpper = strtoupper((string) $order->scheme);
    $schemeLabel = str_contains($schemeUpper, 'FULL') || str_contains($schemeUpper, 'PENUH')
        ? 'Full Payment (100%)'
        : 'DP (Down Payment)';
    $coNominal = (float) $order->estimasi_co_marketplace > 0
        ? (float) $order->estimasi_co_marketplace
        : (float) $order->fee_co_marketplace;

    // Kurir manual (JNE) dicetak sebagai nama kurir, bukan "Manual".
    $platformLabel = doc_platform_label((string) $order->platform, $order->courier);

    // ── Stempel status bayar ──
    $paidVerified = (float) $order->payments()->where('status', 'verified')->sum('amount');
    $orderTotal = (float) $order->total;
    // Stempel status bayar: order yang belum ada pembayaran terverifikasi
    // tetap mendapat stempel (BELUM DIBAYAR) + kartu Tagihan, bukan "Net Paid 0".
    $stampText = null;
    if ($paidVerified >= $orderTotal && $orderTotal > 0) {
        $stampText = 'PAID / LUNAS';
    } elseif ($paidVerified > 0) {
        $stampText = 'DP DIBAYAR';
    } else {
        $stampText = 'BELUM DIBAYAR';
    }
    $netPaid = max(0, $paidVerified - $refundTotal);
    $totalItemsQty = $order->items->sum(fn ($i) => (int) ($i->snapshot->qty ?? 0));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $order->no_order }} — Mercatoria</title>
    <style>
        {{-- Font comp (Inter/Plus Jakarta/Cinzel) ter-install lokal (OFL, resources/fonts)
             — @font-face file:// dibaca Dompdf; fallback tetap DejaVu bila gagal. --}}
        @php
            $fontBase = str_replace('\\', '/', resource_path('fonts'));
        @endphp
        @font-face { font-family: 'Inter'; src: url('file://{{ $fontBase }}/Inter-Regular.ttf'); font-weight: normal; font-style: normal; }
        @font-face { font-family: 'Inter'; src: url('file://{{ $fontBase }}/Inter-Bold.ttf'); font-weight: bold; font-style: normal; }
        @font-face { font-family: 'Plus Jakarta Sans'; src: url('file://{{ $fontBase }}/PlusJakartaSans-Regular.ttf'); font-weight: normal; font-style: normal; }
        @font-face { font-family: 'Plus Jakarta Sans'; src: url('file://{{ $fontBase }}/PlusJakartaSans-Bold.ttf'); font-weight: bold; font-style: normal; }
        @font-face { font-family: 'Cinzel'; src: url('file://{{ $fontBase }}/Cinzel-Bold.ttf'); font-weight: bold; font-style: normal; }
        @font-face { font-family: 'Noto Sans SC'; src: url('file://{{ $fontBase }}/NotoSansSC-Regular.ttf'); font-weight: normal; font-style: normal; }
        @font-face { font-family: 'Noto Sans SC'; src: url('file://{{ $fontBase }}/NotoSansSC-Bold.ttf'); font-weight: bold; font-style: normal; }
        @font-face { font-family: 'Noto Sans SC'; src: url('file://{{ $fontBase }}/NotoSansSC-Bold.ttf'); font-weight: 600; font-style: normal; }
        body { font-family: 'Inter', 'Helvetica', 'DejaVu Sans', 'Noto Sans SC', sans-serif; font-size: 11.5px; color: #0F172A; margin: 0; background-color: #F9FAFB; }
        {{-- Dompdf 3.1 punya fallback PER-GLYPH: family terakhir yang punya glyph dipakai.
             Noto Sans SC di ujung stack = Latin tetap Inter, karakter Mandarin otomatis
             jatuh ke Noto. Weight 600 butuh @font-face tersendiri (dompdf memetakan
             600 sebagai subtype "600", bukan "bold") — tanpa itu CJK jadi "?????". --}}
        .mono { font-family: 'Roboto Mono', 'DejaVu Sans Mono', 'Noto Sans SC', monospace; }
        .display { font-family: 'Plus Jakarta Sans', 'Inter', 'DejaVu Sans', 'Noto Sans SC', sans-serif; }
        .paper { background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 16px; margin: 8px; padding: 10px 28px 10px; }
        .sigbar { width: 100%; border-collapse: separate; border-spacing: 0; table-layout: fixed; border-radius: 0; }
        .sigbar td { height: 6px; padding: 0; }
        .section-label { font-size: 11px; font-weight: 600; letter-spacing: 0.8px; text-transform: uppercase; color: #94A3B8; }
        .muted { color: #64748B; }
        h1 { font-size: 20px; font-weight: 700; letter-spacing: -0.5px; text-transform: uppercase; color: {{ $accent }}; margin: 0; }
        .stamp {
            display: inline-block; border: 2px solid #059669; color: #059669; background-color: #ECFDF5;
            padding: 3px 10px; font-size: 11px; font-weight: 800; text-transform: uppercase;
            letter-spacing: 2px; transform: rotate(-5deg); border-radius: 8px;
        }
        .stamp-dp { border-color: {{ $accent }}; color: {{ $accent }}; background-color: #EEF1FB; }
        .stamp-unpaid { border-color: #F59E0B; color: #B45309; background-color: #FFFBEB; }
        .refund-badge {
            display: inline-block; background-color: #FFFBEB; color: #B45309; border: 1px solid #FDE68A;
            padding: 2px 8px; font-size: 10px; font-weight: 600; border-radius: 6px;
        }
        .item-badge {
            display: inline-block; background-color: #EEF2FF; color: {{ $accent }}; border: 1px solid #E0E7FF;
            padding: 1px 6px; font-size: 10px; font-weight: 600; border-radius: 4px;
        }
        .refunded-badge {
            display: inline-block; background-color: #FFF1F2; color: #E11D48; border: 1px solid #FECDD3;
            padding: 1px 6px; font-size: 10px; font-weight: 700; border-radius: 4px; letter-spacing: 0.8px; text-transform: uppercase;
        }
        table.items { width: 100%; border-collapse: collapse; }
        table.items th {
            text-align: left; padding: 6px 10px 6px 0; border-bottom: 1px solid #E2E8F0;
            font-size: 11px; font-weight: 600; letter-spacing: 0.8px; text-transform: uppercase; color: #94A3B8;
        }
        table.items td { padding: 5px 10px 5px 0; border-bottom: 1px solid #F1F5F9; font-size: 12px; color: #334155; vertical-align: top; }
        table.items tr.refunded td { background-color: #FFF1F2; }
        .item-name { font-weight: 600; color: #0F172A; }
        .item-sku { font-size: 11px; color: #64748B; margin-top: 3px; }
        .strike { text-decoration: line-through; color: #94A3B8; }
        .grandcard { background-color: #EEF1FB; border: 1px solid #C7D2FE; border-radius: 12px; padding: 9px 12px; margin-top: 4px; }
        .grand-label { font-size: 13px; font-weight: 700; color: {{ $accent }}; }
        .grand-sub { font-size: 10px; font-weight: 600; color: #059669; }
        .grand-amount { font-size: 16px; font-weight: 700; color: {{ $accent }}; }
        .verified { display: inline-block; border: 1px solid #E2E8F0; background-color: #F8FAFC; border-radius: 8px; padding: 6px 12px; font-size: 11px; font-weight: 500; color: #334155; }
        .footer-note { font-size: 11px; color: #64748B; line-height: 1.5; }
        .socials { font-size: 11px; color: #475569; }
        .socials strong { color: #635EE2; }
    </style>
</head>
<body>
    @if ((bool) setting('invoice_watermark_enabled', true))
        <div style="position:fixed; top:45%; left:12%; transform:rotate(-30deg); font-size:58px; color:rgba(0,0,0,0.05); font-weight:700; letter-spacing:8px;">{{ $watermarkText }}</div>
    @endif

    <div class="paper">
        {{-- Bar tanda tangan: 3 sel (aksen → iris → sky) --}}
        <table class="sigbar">
            <tr>
                <td style="background:{{ $accent }};"></td>
                <td style="background:#635EE2;"></td>
                <td style="background:#67CCF7;"></td>
            </tr>
        </table>

        {{-- Header: brand kiri, judul + stempel + metadata kanan --}}
        <table style="width:100%; border-collapse:collapse; margin-top:12px; padding-bottom:10px; border-bottom:1px solid #F1F5F9;">
            <tr>
                <td style="width:55%; vertical-align:top;">
                    @if ($logoData)
                        <div><img src="{{ $logoData }}" alt="{{ $brandName }}" style="max-height:{{ (int) setting('doc_logo_size', 56) }}px;"></div>
                    @else
                        <div style="font-size:26px; font-weight:600; letter-spacing:3px; color:#635EE2;">{{ $brandName }}</div>
                        <div style="margin-top:6px; font-size:9.5px; letter-spacing:2px; text-transform:uppercase; color:#67CCF7;">Merch For Better Future</div>
                    @endif
                    @if ($tagline)
                        <div class="muted" style="margin-top:8px; font-size:11.5px;">{{ $tagline }}</div>
                    @endif
                    <div style="margin-top:8px; font-size:11px; color:#475569;">
                        <strong style="color:#202585;">●</strong> mercatoria.id
                        @if ($emailCs !== '') &nbsp;&nbsp;<strong style="color:#635EE2;">✉</strong> {{ $emailCs }} @endif
                        @if ($whatsapp !== '') &nbsp;&nbsp;<strong style="color:#635EE2;">☎</strong> {{ $whatsapp }} @endif
                    </div>
                </td>
                <td style="width:45%; text-align:right; vertical-align:top;">
                    @if ($stampText)
                        <div style="margin-bottom:8px;"><span class="stamp {{ $stampText === 'PAID / LUNAS' ? '' : ($stampText === 'BELUM DIBAYAR' ? 'stamp-unpaid' : 'stamp-dp') }}">{{ $stampText }}</span></div>
                    @endif
                    @if ($refunds->isNotEmpty())
                        <div style="margin-bottom:8px;"><span class="refund-badge"><span style="display:inline-block; width:6px; height:6px; border-radius:3px; background-color:#F59E0B;"></span> Partial Refund Applied</span></div>
                    @endif
                    <h1 class="display">Invoice / Receipt</h1>
                    <div style="margin-top:8px; font-size:12px;">
                        <div><span style="color:#94A3B8;">Invoice / Order</span> &nbsp;<span class="mono" style="font-weight:600; color:#0F172A;">#{{ $order->no_order }}</span></div>
                        <div style="margin-top:6px;"><span style="color:#94A3B8;">Tanggal Order</span> &nbsp;<span style="font-weight:500; color:#334155;">{{ $order->created_at->timezone('Asia/Jakarta')->translatedFormat('d F Y') }}</span></div>
                        @if ($paymentDate)
                            <div style="margin-top:6px;"><span style="color:#94A3B8;">Tanggal Bayar</span> &nbsp;<span style="font-weight:600; color:#059669;">{{ $paymentDate }}</span></div>
                        @endif
                    </div>
                </td>
            </tr>
        </table>

        {{-- Billed To + Payment & Fulfillment --}}
        <table style="width:100%; border-collapse:collapse; margin-top:10px; padding-bottom:10px; border-bottom:1px solid #F1F5F9;">
            <tr>
                <td style="width:50%; vertical-align:top; padding-right:24px;">
                    <div class="section-label">Billed To</div>
                    <div class="display" style="margin-top:4px; font-size:15px; font-weight:600; color:#0F172A;">{{ $order->user->name }}</div>
                    <div style="margin-top:6px; font-size:11.5px; color:#475569; line-height:1.55;">
                        ✉ {{ $order->user->email }}
                        @if ($order->user->no_hp)
                            <br>☎ {{ $order->user->no_hp }}
                        @endif
                        @if ($order->shipping_address)
                            <br><span style="color:#635EE2;">◎</span> {{ $order->shipping_address }}
                            @if ($order->shipping_district) , {{ $order->shipping_district }} @endif
                            @if ($order->shipping_city) , {{ $order->shipping_city }} @endif
                            @if ($order->shipping_province) , {{ $order->shipping_province }} @endif
                            @if ($order->shipping_postal_code) {{ $order->shipping_postal_code }} @endif
                        @endif
                    </div>
                </td>
                <td style="width:50%; vertical-align:top;">
                    <div style="background-color:#F8FAFC; border:1px solid #E2E8F0; border-radius:12px; padding:12px 14px;">
                        <div class="section-label" style="margin-bottom:6px;">Payment &amp; Fulfillment</div>
                        <table style="width:100%; border-collapse:collapse; font-size:12px;">
                            <tr>
                                <td style="padding:4px 0; color:#64748B;">Metode&nbsp;Pembayaran</td>
                                <td style="padding:4px 0; text-align:right; font-weight:600; color:#0F172A; white-space:nowrap;">{{ strtoupper($order->payment_method) }}</td>
                            </tr>
                            <tr>
                                <td style="padding:4px 0; color:#64748B;">Skema&nbsp;Pembayaran</td>
                                <td style="padding:4px 0; text-align:right; font-weight:600; color:{{ $accent }}; white-space:nowrap;">{{ $schemeLabel }}</td>
                            </tr>
                            @if ($coNominal > 0)
                                <tr>
                                    <td style="padding:4px 0; color:#64748B;">Nominal&nbsp;CO&nbsp;Toko</td>
                                    <td style="padding:4px 0; text-align:right; white-space:nowrap;" class="mono"><strong style="color:#1E293B;">{{ format_rp($coNominal) }}</strong> <span style="font-size:9px; color:#64748B;">(saat tiba di ID)</span></td>
                                </tr>
                            @endif
                            @if ($shipStores ?? [])
                                <tr>
                                    <td style="padding:4px 0; color:#64748B;">Pengiriman&nbsp;Dari</td>
                                    <td style="padding:4px 0; text-align:right; font-weight:600; color:#0F172A; white-space:nowrap;">{{ implode(', ', $shipStores) }}</td>
                                </tr>
                            @endif
                        </table>
                    </div>
                </td>
            </tr>
        </table>

        {{-- Tabel rincian item --}}
        <table class="items" style="margin-top:8px;">
            <thead>
                <tr>
                    <th style="width:41%;">Item &amp; SKU</th>
                    <th style="width:7%; text-align:center;">Qty</th>
                    <th style="width:16%; text-align:right;">Harga Satuan</th>
                    <th style="width:16%; text-align:right;">Diskon Item</th>
                    <th style="width:20%; text-align:right;">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    @php
                        $snapshot = $item->snapshot;
                        // Atribusi refund per item (refund_items, fallback refunded_qty).
                        $itemRefundedQty = $refundedQtyByItem[$item->id] ?? (int) $item->refunded_qty;
                        $itemRefundAmount = $refundAmountByItem[$item->id] ?? 0.0;
                        $itemRefunded = $itemRefundedQty > 0;
                    @endphp
                    <tr @class(['refunded' => $itemRefunded])>
                        <td>
                            <span class="item-name">{{ $snapshot->product_name }}</span>
                            @if ($snapshot->variant_name)
                                <div style="font-size:11px; color:#64748B; margin-top:2px;">Tipe: <strong style="font-weight:500; color:#475569;">{{ $snapshot->variant_name }}</strong></div>
                            @endif
                            @if ($snapshot->product_sku)
                                <div class="item-sku mono">SKU: {{ $snapshot->product_sku }}@if ($snapshot->variant_sku && $snapshot->variant_sku !== $snapshot->product_sku) · Varian: {{ $snapshot->variant_sku }}@endif</div>
                            @endif
                        </td>
                        <td style="text-align:center;">
                            {{ $snapshot->qty }}
                            @if ($itemRefunded)
                                <div class="refunded-badge" style="margin-top:2px;">REFUNDED {{ $itemRefundedQty }}</div>
                            @endif
                        </td>
                        <td class="mono" style="text-align:right; white-space:nowrap;">{{ format_rp($snapshot->final_price) }}</td>
                        <td class="mono" style="text-align:right; color:#059669; white-space:nowrap;">{{ (float) $snapshot->discount_amount > 0 ? '- '.format_rp($snapshot->discount_amount) : '-' }}</td>
                        <td class="mono" style="text-align:right; white-space:nowrap;"><strong style="color:#0F172A;">{{ format_rp($snapshot->subtotal) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{-- Koin & catatan skema + kalkulasi --}}
        <table style="width:100%; border-collapse:collapse; margin-top:8px;">
            <tr>
                <td style="width:50%; vertical-align:top; padding-right:24px;">
                    @if ($coinEarned > 0 || $coinSpent > 0 || $couponCode)
                        <div style="background-color:#F8FAFC; border:1px solid #E2E8F0; border-radius:12px; padding:9px 10px;">
                            <div class="display" style="font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:0.8px; color:{{ $accent }};">Koin Mercatoria &amp; Promo</div>
                            <table style="width:100%; border-collapse:separate; border-spacing:8px 0; margin-top:8px; font-size:11px; margin-left:-8px; margin-right:-8px;">
                                <tr>
                                    @if ($coinEarned > 0)
                                        <td style="background-color:#FFFFFF; border:1px solid #F1F5F9; border-radius:8px; padding:8px; width:50%;"><span style="color:#94A3B8;">Koin Didapatkan</span><br><span class="mono" style="font-weight:600; color:#059669;">+{{ number_format($coinEarned, 0, ',', '.') }} Koin</span></td>
                                    @endif
                                    @if ($coinSpent > 0)
                                        <td style="background-color:#FFFFFF; border:1px solid #F1F5F9; border-radius:8px; padding:8px;"><span style="color:#94A3B8;">Koin Ditukarkan</span><br><span class="mono" style="font-weight:600; color:#635EE2;">{{ number_format($coinSpent, 0, ',', '.') }} Koin</span></td>
                                    @endif
                                </tr>
                            </table>
                            @if ($couponCode)
                                <div style="font-size:11px; color:#64748B; margin-top:2px;">Kupon aktif: <span class="mono" style="font-weight:600; color:#334155; background-color:#FFFFFF; padding:1px 6px; border-radius:4px; border:1px solid #E2E8F0;">{{ $couponCode }}</span></div>
                            @endif
                        </div>
                    @endif
                    @if ($order->customer_note)
                        <div style="background-color:#F8FAFC; border-radius:12px; padding:9px 10px; margin-top:6px; font-size:11px; color:#64748B;"><strong style="color:#334155;">Catatan Pembelian:</strong><br>{{ $order->customer_note }}</div>
                    @endif
                </td>
                <td style="width:50%; vertical-align:top;">
                    <table style="width:100%; border-collapse:collapse; font-size:12px;">
                        <tr><td style="padding:4px 0; color:#475569;">Subtotal Item</td><td class="mono" style="padding:4px 0; text-align:right; font-weight:500; color:#0F172A; white-space:nowrap;">{{ format_rp($order->subtotal) }}</td></tr>
                        @if ((float) $order->shipping_cost > 0)
                            <tr>
                                <td style="padding:4px 0; color:#475569;">
                                    Ongkir {{ $platformLabel }}{{ $order->courier_service ? ' '.$order->courier_service : '' }}
                                    @if ($order->shipping_etd)
                                        <br><span style="font-size:10px; color:#94A3B8;">Estimasi {{ $order->shipping_etd }}</span>
                                    @endif
                                </td>
                                <td class="mono" style="padding:4px 0; text-align:right; font-weight:500; color:#0F172A; white-space:nowrap;">{{ format_rp($order->shipping_cost) }}</td>
                            </tr>
                        @endif
                        {{-- Premi asuransi ditagih terpisah dari ongkir: nilainya persentase
                             dari nilai barang, dan persentase itu ikut dibekukan di order. --}}
                        @if ((float) $order->insurance_cost > 0)
                            <tr>
                                <td style="padding:4px 0; color:#475569;">
                                    Asuransi Pengiriman
                                    @if ((float) $order->insurance_percent > 0)
                                        <br><span style="font-size:10px; color:#94A3B8;">{{ rtrim(rtrim(number_format((float) $order->insurance_percent, 2, ',', '.'), '0'), ',') }}% dari nilai barang</span>
                                    @endif
                                </td>
                                <td class="mono" style="padding:4px 0; text-align:right; font-weight:500; color:#0F172A; white-space:nowrap;">{{ format_rp($order->insurance_cost) }}</td>
                            </tr>
                        @endif
                        @if ((float) $order->discount_amount > 0)
                            <tr>
                                <td style="padding:4px 0; color:#475569;">Diskon @if ($couponCode || $coinSpent > 0)<br><span style="font-size:10px; color:#94A3B8;">@if ($couponCode)(Kupon "{{ $couponCode }}") @endif @if ($coinSpent > 0){{ $couponCode ? '&' : '' }} {{ number_format($coinSpent, 0, ',', '.') }} Koin @endif</span>@endif</td>
                                <td class="mono" style="padding:4px 0; text-align:right; font-weight:500; color:#059669; white-space:nowrap;">- {{ format_rp($order->discount_amount) }}</td>
                            </tr>
                        @endif
                        @if ($coNominal > 0)
                            <tr><td style="padding:4px 0; color:#475569;">Bayar di CO {{ ucfirst($order->platform) }}</td><td class="mono" style="padding:4px 0; text-align:right; font-weight:500; color:#0F172A; white-space:nowrap;">{{ format_rp($coNominal) }}</td></tr>
                        @endif
                        @if ((float) $order->fee_qris > 0)
                            <tr><td style="padding:4px 0; color:#475569;">Fee QRIS</td><td class="mono" style="padding:4px 0; text-align:right; font-weight:500; color:#0F172A; white-space:nowrap;">{{ format_rp($order->fee_qris) }}</td></tr>
                        @endif
                        <tr>
                            <td style="padding:8px 0 4px; border-top:1px solid #E2E8F0; font-weight:500; color:#334155;">Total Pesanan Awal (via {{ strtoupper($order->payment_method) }})</td>
                            <td class="mono" style="padding:8px 0 4px; border-top:1px solid #E2E8F0; text-align:right; font-weight:600; color:#0F172A; white-space:nowrap;">{{ format_rp($orderTotal) }}</td>
                        </tr>
                        @if ($refundTotal > 0)
                            <tr>
                                <td style="padding:4px 0; color:#E11D48;">Pengembalian Dana @if ($refundDate)<br><span style="font-size:10px; color:#FB7185;">({{ $refundDate }})</span>@endif</td>
                                <td class="mono" style="padding:4px 0; text-align:right; font-weight:500; color:#E11D48; white-space:nowrap;">- {{ format_rp($refundTotal) }}</td>
                            </tr>
                        @endif
                    </table>

                    <div class="grandcard">
                        <table style="width:100%; border-collapse:collapse;">
                            <tr>
                                <td style="width:62%;">
                                    @if ($paidVerified <= 0)
                                        <div class="grand-label display" style="white-space:nowrap;">Tagihan</div>
                                        <div class="grand-sub" style="color:#B45309;">Amount Due via {{ strtoupper($order->payment_method) }}</div>
                                    @else
                                        <div class="grand-label display" style="white-space:nowrap;">Pembayaran Bersih</div>
                                        <div class="grand-sub">Net Paid via {{ strtoupper($order->payment_method) }}</div>
                                        @if ($paidVerified > 0 && $paidVerified < $orderTotal)
                                            <div style="font-size:10px; color:#92400E; font-weight:600; margin-top:2px;">Sisa pelunasan {{ format_rp($orderTotal - $paidVerified) }}</div>
                                        @endif
                                    @endif
                                </td>
                                <td class="grand-amount mono" style="text-align:right; white-space:nowrap;">{{ format_rp($paidVerified <= 0 ? (float) $order->tagihan_web : ($refundTotal > 0 ? $netPaid : $paidVerified)) }}</td>
                            </tr>
                        </table>
                    </div>
                </td>
            </tr>
        </table>

        {{-- Footer --}}
        <div style="margin-top:8px; padding-top:8px; border-top:1px solid #F1F5F9;">
            <table style="width:100%; border-collapse:collapse;">
                <tr>
                    <td style="vertical-align:top; width:70%;">
                        <div class="footer-note">{!! str_replace('Mercatoria', '<strong style="color:'.e($accent).';">Mercatoria</strong>', e($footerText)) !!}</div>
                    </td>
                    <td style="vertical-align:top; text-align:right; width:30%;">
                        <span class="verified">Verified Digital Receipt — No physical signature required</span>
                    </td>
                </tr>
            </table>
            <table style="width:100%; border-collapse:collapse; margin-top:6px; padding-top:6px; border-top:1px solid #F1F5F9; font-size:10.5px;">
                <tr>
                    <td style="color:#475569;">
                        <strong style="color:#202585;">●</strong> mercatoria.id
                        @if ($emailCs !== '') &nbsp;&nbsp;<strong style="color:#635EE2;">✉</strong> {{ $emailCs }} @endif
                    </td>
                    <td class="socials" style="text-align:right;">
                        @if ($socialIg !== '') <strong>IG</strong> {{ $socialIg }} @endif
                        @if ($socialThreads !== '') &nbsp;·&nbsp; <strong>Threads</strong> {{ $socialThreads }} @endif
                        @if ($socialX !== '') &nbsp;·&nbsp; <strong>X</strong> {{ $socialX }} @endif
                        @if ($socialFb !== '') &nbsp;·&nbsp; <strong>FB</strong> {{ $socialFb }} @endif
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
