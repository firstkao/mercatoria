@php
    // ── Packing List "gudang" — dunia desain comp Official Receipt (pemilik).
    // Tanpa alamat pembeli (keputusan sebelumnya: alamat tidak tercetak di sini).
    // Aman Dompdf: layout tabel, tanpa CSS gradient (bar = 3 sel).
    $accent = setting('doc_accent_color', '#202585');
    $brandName = setting('doc_brand_name', 'MERCATORIA');
    $emailCs = setting('doc_email_cs', 'cs@mercatoria.id');
    $whatsapp = setting('doc_whatsapp', '');
    $logoPath = setting('doc_logo_path', '');
    $logoData = '';
    if ($logoPath && str_starts_with($logoPath, 'documents/') && is_file(storage_path('app/private/'.$logoPath))) {
        $logoData = 'data:'.(mime_content_type(storage_path('app/private/'.$logoPath)) ?: 'image/png').';base64,'.base64_encode((string) file_get_contents(storage_path('app/private/'.$logoPath)));
    }
    $logoSize = (int) setting('doc_logo_size', 56);
    $platformLabel = doc_platform_label((string) $order->platform, $order->courier);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Packing List {{ $order->no_order }} — Mercatoria</title>
    <style>
        {{-- CJK: fallback per-glyph Dompdf 3.1 — Noto Sans SC (subset) di ujung stack
             supaya karakter Mandarin di nama/SKU produk tetap terbaca (keputusan desain).
             Weight 600 butuh @font-face tersendiri (dompdf memetakan 600 sebagai subtype). --}}
        @php
            $fontBase = str_replace('\\', '/', resource_path('fonts'));
        @endphp
        @font-face { font-family: 'Noto Sans SC'; src: url('file://{{ $fontBase }}/NotoSansSC-Regular.ttf'); font-weight: normal; font-style: normal; }
        @font-face { font-family: 'Noto Sans SC'; src: url('file://{{ $fontBase }}/NotoSansSC-Bold.ttf'); font-weight: bold; font-style: normal; }
        @font-face { font-family: 'Noto Sans SC'; src: url('file://{{ $fontBase }}/NotoSansSC-Bold.ttf'); font-weight: 600; font-style: normal; }
        body { font-family: 'Inter', 'Helvetica', 'DejaVu Sans', 'Noto Sans SC', sans-serif; font-size: 11.5px; color: #0F172A; margin: 0; background-color: #F9FAFB; }
        .mono { font-family: 'Roboto Mono', 'DejaVu Sans Mono', 'Noto Sans SC', monospace; }
        .display { font-family: 'Plus Jakarta Sans', 'Inter', 'DejaVu Sans', 'Noto Sans SC', sans-serif; }
        .paper { background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 16px; margin: 12px; padding: 14px 32px 14px; }
        .sigbar { width: 100%; border-collapse: separate; border-spacing: 0; table-layout: fixed; }
        .sigbar td { height: 6px; padding: 0; }
        .section-label { font-size: 11px; font-weight: 600; letter-spacing: 0.8px; text-transform: uppercase; color: #94A3B8; }
        h1 { font-size: 24px; font-weight: 700; letter-spacing: -0.5px; text-transform: uppercase; color: {{ $accent }}; margin: 0; }
        table.items { width: 100%; border-collapse: collapse; }
        table.items th {
            text-align: left; padding: 8px 10px 8px 0; border-bottom: 1px solid #E2E8F0;
            font-size: 11px; font-weight: 600; letter-spacing: 0.8px; text-transform: uppercase; color: #94A3B8;
        }
        table.items td { padding: 9px 10px 9px 0; border-bottom: 1px solid #F1F5F9; font-size: 12.5px; color: #334155; vertical-align: top; }
        .box { display: inline-block; width: 15px; height: 15px; border: 1.5px solid #94A3B8; border-radius: 4px; }
        .item-name { font-weight: 600; color: #0F172A; }
        .item-sku { font-size: 11px; color: #64748B; margin-top: 3px; }
        .note { background-color: #FEF3C7; border: 1px solid #FDE68A; border-radius: 12px; padding: 12px 16px; font-size: 12px; color: #92400E; line-height: 1.5; }
        .sign { display: inline-block; width: 200px; border-top: 1px solid #94A3B8; padding-top: 6px; font-size: 11px; color: #64748B; text-align: center; }
        .footer-note { font-size: 11px; color: #64748B; line-height: 1.5; }
    </style>
</head>
<body>
    <div class="paper">
        {{-- Bar tanda tangan: 3 sel (aksen → iris → sky) --}}
        <table class="sigbar">
            <tr>
                <td style="background:{{ $accent }};"></td>
                <td style="background:#635EE2;"></td>
                <td style="background:#67CCF7;"></td>
            </tr>
        </table>

        {{-- Header: brand kiri, judul + metadata kanan --}}
        <table style="width:100%; border-collapse:collapse; margin-top:20px; padding-bottom:14px; border-bottom:1px solid #F1F5F9;">
            <tr>
                <td style="width:50%; vertical-align:top;">
                    @if ($logoData)
                        <div><img src="{{ $logoData }}" alt="{{ $brandName }}" style="max-height:{{ $logoSize }}px;"></div>
                    @else
                        <div style="font-size:26px; font-weight:600; letter-spacing:3px; color:#635EE2;">{{ $brandName }}</div>
                        <div style="margin-top:6px; font-size:9.5px; letter-spacing:2px; text-transform:uppercase; color:#67CCF7;">Merch For Better Future</div>
                    @endif
                </td>
                <td style="width:50%; text-align:right; vertical-align:top;">
                    <h1 class="display">Packing List</h1>
                    <div style="margin-top:10px; font-size:12px;">
                        <div><span style="color:#94A3B8;">No. Order</span> &nbsp;<span class="mono" style="font-weight:600; color:#0F172A;">#{{ $order->no_order }}</span></div>
                        <div style="margin-top:6px;"><span style="color:#94A3B8;">Tanggal Order</span> &nbsp;<span style="font-weight:500; color:#334155;">{{ $order->created_at->timezone('Asia/Jakarta')->translatedFormat('d F Y') }}</span></div>
                        <div style="margin-top:6px;"><span style="color:#94A3B8;">Pembeli</span> &nbsp;<span style="font-weight:500; color:#334155;">{{ $order->user->name }}</span></div>
                        <div style="margin-top:6px;"><span style="color:#94A3B8;">Platform</span> &nbsp;<span style="font-weight:600; color:#047857;">{{ $platformLabel }}</span></div>
                        @if ($order->isManualShipment())
                            {{-- Order kurir: gudang butuh berat untuk banding tarif & ongkir untuk rekonsiliasi. --}}
                            {{-- Layanan ikut dicetak supaya pemilihan REG/YES di loket tidak
                                 tertukar — tarif di label harus sama dengan yang dibayar. --}}
                            <div style="margin-top:6px;"><span style="color:#94A3B8;">Layanan</span> &nbsp;<span style="font-weight:500; color:#334155;">{{ $platformLabel }}{{ $order->courier_service ? ' '.$order->courier_service : '' }}@if ($order->shipping_etd) · {{ $order->shipping_etd }}@endif</span></div>
                            {{-- Berat tagih dipakai untuk banding tarif di loket; berat produk CN
                                 tetap dicetak kecil supaya gudang bisa menelusuri asalnya.
                                 Order lama (billable 0) jatuh ke berat produk agar tidak tercetak 0 gram. --}}
                            @php
                                $beratTagih = (int) ($order->billable_weight_gram ?: $order->weight_gram);
                                $beratProduk = (int) $order->weight_gram;
                                // Disusun sebagai teks utuh: direktif Blade yang menempel
                                // pada huruf (mis. "gram@if") tidak ikut dikompilasi.
                                $beratTeks = number_format($beratTagih, 0, ',', '.').' gram';
                                if ($beratProduk > 0 && $beratProduk !== $beratTagih) {
                                    $beratTeks .= ' (produk '.number_format($beratProduk, 0, ',', '.').' g)';
                                }
                            @endphp
                            <div style="margin-top:6px;"><span style="color:#94A3B8;">Berat Tagih</span> &nbsp;<span style="font-weight:500; color:#334155;">{{ $beratTeks }}</span></div>
                            <div style="margin-top:6px;"><span style="color:#94A3B8;">Ongkir</span> &nbsp;<span style="font-weight:500; color:#334155;">{{ (float) $order->shipping_cost > 0 ? format_rp($order->shipping_cost) : 'Dihitung admin' }}</span></div>
                        @endif
                    </div>
                </td>
            </tr>
        </table>

        {{-- Tabel centang isi paket --}}
        <table class="items" style="margin-top:10px;">
            <thead>
                <tr>
                    <th style="width:6%; text-align:center;">✓</th>
                    <th style="width:54%;">Produk &amp; SKU</th>
                    <th style="width:24%;">Varian</th>
                    <th style="width:16%; text-align:center;">Qty</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    @php $snapshot = $item->snapshot; @endphp
                    <tr>
                        <td style="text-align:center;"><span class="box"></span></td>
                        <td>
                            <span class="item-name">{{ $snapshot->product_name }}</span>
                            @if ($snapshot->product_sku)
                                <div class="item-sku mono">SKU: {{ $snapshot->product_sku }}@if ($snapshot->variant_sku && $snapshot->variant_sku !== $snapshot->product_sku) · Varian: {{ $snapshot->variant_sku }}@endif</div>
                            @endif
                        </td>
                        <td>{{ $snapshot->variant_name ?: '—' }}</td>
                        <td class="mono" style="text-align:center; font-weight:600; color:#0F172A;">{{ $snapshot->qty }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($order->customer_note)
            <div class="note" style="margin-top:16px;"><strong style="font-weight:600;">Catatan Pembelian:</strong> {{ $order->customer_note }}</div>
        @endif

        {{-- Footer: panduan + tanda tangan packer --}}
        <div style="margin-top:24px; padding-top:12px; border-top:1px solid #F1F5F9;">
            <table style="width:100%; border-collapse:collapse;">
                <tr>
                    <td style="vertical-align:bottom; width:60%;">
                        <div class="footer-note">Periksa isi paket sesuai checklist sebelum ditutup.</div>
                    </td>
                    <td style="vertical-align:bottom; width:40%; text-align:right;">
                        <span class="sign">Tanda tangan packer</span>
                    </td>
                </tr>
            </table>
            <table style="width:100%; border-collapse:collapse; margin-top:10px; padding-top:10px; border-top:1px solid #F1F5F9; font-size:11px;">
                <tr>
                    <td style="color:#475569;">
                        <strong style="color:#202585;">●</strong> mercatoria.id
                        @if ($emailCs !== '') &nbsp;&nbsp;<strong style="color:#635EE2;">✉</strong> {{ $emailCs }} @endif
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
