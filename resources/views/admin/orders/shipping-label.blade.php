@php
    // ── Label Pengiriman "gudang" — dokumen kecil terpisah yang NEMPAL di bungkusan.
    // Beda dari packing list: di SINI alamat pembeli justru intinya (keputusan pemilik
    // 3 Des 2026 — packing list tetap tanpa alamat). Gaya comp Official Receipt,
    // aman Dompdf: layout tabel, bar = 3 sel, tanpa gradient.
    $accent = setting('doc_accent_color', '#202585');
    $brandName = setting('doc_brand_name', 'MERCATORIA');
    $logoPath = setting('doc_logo_path', '');
    $logoData = '';
    if ($logoPath && str_starts_with($logoPath, 'documents/') && is_file(storage_path('app/private/'.$logoPath))) {
        $logoData = 'data:'.(mime_content_type(storage_path('app/private/'.$logoPath)) ?: 'image/png').';base64,'.base64_encode((string) file_get_contents(storage_path('app/private/'.$logoPath)));
    }
    $fontBase = str_replace('\\', '/', resource_path('fonts'));
    $logoSize = (int) setting('doc_logo_size', 56);
    $emailCs = setting('doc_email_cs', 'info@mercatoria.id');
    $platformLabel = doc_platform_label((string) $order->platform, $order->courier);
    $penerima = $order->user?->name ?? '-';
    $alamatBaris = collect([
        $order->shipping_address,
        trim(($order->shipping_district ?? '').' '.($order->shipping_city ?? '')),
        ($order->shipping_province ?? ''),
        trim($order->shipping_postal_code ?? ''),
    ])->filter(fn ($v) => (string) $v !== '')->values()->all();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Label Pengiriman {{ $order->no_order }} — Mercatoria</title>
    <style>
        @font-face { font-family: 'Inter'; src: url('file://{{ $fontBase }}/Inter-Regular.ttf'); font-weight: normal; font-style: normal; }
        @font-face { font-family: 'Inter'; src: url('file://{{ $fontBase }}/Inter-Bold.ttf'); font-weight: bold; font-style: normal; }
        @font-face { font-family: 'Plus Jakarta Sans'; src: url('file://{{ $fontBase }}/PlusJakartaSans-Regular.ttf'); font-weight: normal; font-style: normal; }
        @font-face { font-family: 'Plus Jakarta Sans'; src: url('file://{{ $fontBase }}/PlusJakartaSans-Bold.ttf'); font-weight: bold; font-style: normal; }
        body { font-family: 'Inter', 'Helvetica', 'DejaVu Sans', sans-serif; font-size: 12px; color: #0F172A; margin: 0; background-color: #F9FAFB; }
        .mono { font-family: 'Roboto Mono', 'DejaVu Sans Mono', monospace; }
        .display { font-family: 'Plus Jakarta Sans', 'Inter', 'DejaVu Sans', sans-serif; }
        .paper { background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 16px; margin: 12px; padding: 16px 32px 18px; }
        h1 { font-size: 24px; font-weight: 700; letter-spacing: -0.5px; text-transform: uppercase; color: {{ $accent }}; margin: 0; }
        .sigbar { width: 100%; border-collapse: separate; border-spacing: 0; table-layout: fixed; }
        .sigbar td { height: 6px; padding: 0; }
        .section-label { font-size: 10.5px; font-weight: 600; letter-spacing: 0.8px; text-transform: uppercase; color: #94A3B8; }
        .alamat { font-size: 15px; line-height: 1.55; color: #0F172A; font-weight: 600; }
        .kv { font-size: 12px; color: #334155; margin: 0; }
        .kv b { color: #0F172A; }
        .footer-note { font-size: 10.5px; color: #64748B; line-height: 1.5; }
    </style>
</head>
<body>
    <div class="paper">
        {{-- Bar: 3 sel (aksen → iris → sky) --}}
        <table class="sigbar">
            <tr>
                <td style="background:{{ $accent }};"></td>
                <td style="background:#635EE2;"></td>
                <td style="background:#67CCF7;"></td>
            </tr>
        </table>

        {{-- Header: brand kiri, judul + metadata kanan (sama dgn Packing List) --}}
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
                    <h1 class="display">Label Pengiriman</h1>
                    <div style="margin-top:10px; font-size:12px;">
                        <div><span style="color:#94A3B8;">No. Order</span> &nbsp;<span class="mono" style="font-weight:600; color:#0F172A;">#{{ $order->no_order }}</span></div>
                        <div style="margin-top:6px;"><span style="color:#94A3B8;">Tanggal Order</span> &nbsp;<span style="font-weight:500; color:#334155;">{{ $order->created_at->timezone('Asia/Jakarta')->translatedFormat('d F Y') }}</span></div>
                        <div style="margin-top:6px;"><span style="color:#94A3B8;">Platform</span> &nbsp;<span style="font-weight:600; color:#047857;">{{ $platformLabel }}</span></div>
                    </div>
                </td>
            </tr>
        </table>

        {{-- Alamat pengiriman: inti dokumen --}}
        <div class="section-label" style="margin-top:20px;">Dikirim Kepada</div>
        <div class="alamat display" style="margin-top:6px;">{{ $penerima }}</div>
        <div class="alamat" style="margin-top:8px; font-weight:400;">
            @if (count($alamatBaris))
                {!! implode('<br>', array_map(fn ($v) => e($v), $alamatBaris)) !!}
            @else
                <span style="color:#9E2B25;">Alamat pengiriman belum terisi di order ini.</span>
            @endif
        </div>

        <table style="width:100%; border-collapse:collapse; margin-top:14px;">
            <tr>
                <td style="width:50%; vertical-align:top;">
                    <div class="section-label">No. HP</div>
                    <div class="kv mono" style="margin-top:3px;"><b>{{ $order->shipping_phone ?? '-' }}</b></div>
                </td>
                <td style="width:50%; vertical-align:top;">
                    <div class="section-label">Isi Paket</div>
                    <div class="kv" style="margin-top:3px;">{{ $order->items->count() }} jenis barang — lihat Packing List</div>
                </td>
            </tr>
            {{-- Layanan & berat dibaca petugas saat menyerahkan paket ke kurir:
                 salah pilih REG vs YES di loket berarti tarif di label tidak cocok
                 dengan yang dibayar pembeli. --}}
            <tr>
                <td style="width:50%; vertical-align:top; padding-top:12px;">
                    <div class="section-label">Layanan</div>
                    <div class="kv" style="margin-top:3px;">
                        <b>{{ $platformLabel }}{{ $order->courier_service ? ' '.$order->courier_service : '' }}</b>
                        @if ($order->shipping_etd)
                            <span style="color:#475569;"> · {{ $order->shipping_etd }}</span>
                        @endif
                    </div>
                </td>
                <td style="width:50%; vertical-align:top; padding-top:12px;">
                    <div class="section-label">Berat</div>
                    {{-- Berat tagih = berat yang diserahkan ke kurir (produk CN difaktorkan
                         btm→jkt lalu dibulatkan per kg). Berat produk tetap dicantumkan
                         kecil sebagai asal-usul kalau kurir menimbang ulang. --}}
                    <div class="kv mono" style="margin-top:3px;"><b>{{ number_format((int) ($order->billable_weight_gram ?: $order->weight_gram), 0, ',', '.') }} gram</b></div>
                    @if ((int) $order->billable_weight_gram > 0 && (int) $order->billable_weight_gram !== (int) $order->weight_gram)
                        <div style="margin-top:2px; font-size:10px; color:#94A3B8;">Berat produk {{ number_format((int) $order->weight_gram, 0, ',', '.') }} g</div>
                    @endif
                </td>
            </tr>
        </table>

        <div class="footer-note" style="margin-top:16px; padding-top:10px; border-top:1px solid #F1F5F9;">
            Tempelkan label ini pada bungkusan sebelum dikirim. Isi paket dan kondisi barang
            dicek lewat Packing List (dokumen terpisah).
        </div>
        <table style="width:100%; border-collapse:collapse; margin-top:8px; padding-top:10px; border-top:1px solid #F1F5F9; font-size:11px;">
            <tr>
                <td style="color:#475569;">
                    <strong style="color:#202585;">●</strong> mercatoria.id
                    @if ($emailCs !== '') &nbsp;&nbsp;<strong style="color:#635EE2;">✉</strong> {{ $emailCs }} @endif
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
