@php
    $accent = setting('doc_accent_color', '#141B22');
    $brandName = setting('doc_brand_name', 'MERCATORIA');
    $emailCs = setting('doc_email_cs', 'info@mercatoria.id');
    $whatsapp = setting('doc_whatsapp', '');
    $tagline = setting('doc_invoice_tagline', 'Invoice = Bukti Pembayaran');
    $footerText = setting('doc_footer_text', 'Terima kasih telah berbelanja di Mercatoria. Dengan melanjutkan transaksi Anda menyetujui Syarat & Ketentuan yang berlaku di mercatoria.id.');
    $watermarkText = setting('doc_watermark_text', 'MERCATORIA');
    $logoPath = setting('doc_logo_path', '');
    $logoData = '';
    if ($logoPath && str_starts_with($logoPath, 'documents/') && is_file(storage_path('app/private/'.$logoPath))) {
        $logoData = 'data:'.(mime_content_type(storage_path('app/private/'.$logoPath)) ?: 'image/png').';base64,'.base64_encode((string) file_get_contents(storage_path('app/private/'.$logoPath)));
    }
    $contactParts = ['mercatoria.id'];
    if ($emailCs !== '') {
        $contactParts[] = 'CS: '.$emailCs;
    }
    if ($whatsapp !== '') {
        $contactParts[] = 'WA: '.$whatsapp;
    }
    $contactLine = implode(' · ', $contactParts);

    // PRD 18.7: 2 badge mini (Role/State + Tier) di samping nama pembeli,
    // dibaca dari data terkini user (bukan snapshot).
    $invCustomer = $order->user?->customer;
    $invState = $invCustomer?->current_state ?? ucfirst((string) ($order->user->role ?? ''));
    $invTier = ['silver' => 'MVP Silver', 'gold' => 'MVP Gold', 'platinum' => 'MVP Platinum'][$invCustomer?->tier] ?? null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $order->no_order }}</title>
    <style>
        /* Invoice — palet bahasa visual (putih, garis #e1e1e1, tanpa radius), aman untuk dompdf. */
        body { font-family: 'Roboto', 'DejaVu Sans', sans-serif; font-size: 11px; color: #333; margin: 0; position: relative; }
        .watermark {
            position: fixed; top: 45%; left: 15%; transform: rotate(-30deg);
            font-size: 64px; color: rgba(0, 0, 0, 0.06); font-weight: 700; letter-spacing: 8px;
        }
        .header { border-bottom: 2px solid {{ $accent }}; padding-bottom: 10px; margin-bottom: 14px; }
        .brand { font-size: 18px; font-weight: 700; letter-spacing: 2px; color: {{ $accent }}; }
        .brand img { max-height: 36px; }
        .meta { margin-top: 4px; color: #555; line-height: 1.5; }
        h1 { font-size: 14px; margin: 0 0 2px; color: {{ $accent }}; }
        .no { font-size: 13px; font-weight: 700; letter-spacing: 1px; color: #000; }
        .badge { display: inline-block; font-size: 8px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; padding: 1px 5px; margin-left: 3px; border: 1px solid #c3c4c7; border-radius: 2px; background: #f6f7f7; color: #333; vertical-align: middle; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 12px; background: #fff; }
        table.items th {
            background: #fff; text-align: left; padding: 6px 8px; border: 1px solid #e1e1e1;
            font-size: 10px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: {{ $accent }};
        }
        table.items td { padding: 6px 8px; border: 1px solid #e1e1e1; color: #333; }
        .var { color: #888; }
        .totals { width: 45%; margin-left: auto; margin-top: 12px; }
        .totals td { padding: 3px 6px; color: #333; }
        .totals td.r { text-align: right; }
        .totals .muted, .totals .muted td { color: #555; }
        .grand td { font-weight: 700; color: {{ $accent }}; border-top: 1px solid {{ $accent }}; }
        .note { margin-top: 12px; padding: 8px; background: #f7f7f7; color: #555; }
        .note strong { color: #000; }
        .footer { margin-top: 24px; padding-top: 8px; border-top: 1px solid #e1e1e1; color: #888; font-size: 9px; }
    </style>
</head>
<body>
    @if ((bool) setting('invoice_watermark_enabled', true))
        <div class="watermark">{{ $watermarkText }}</div>
    @endif

    <div class="header">
        <div class="brand">
            @if ($logoData)
                <img src="{{ $logoData }}" alt="{{ $brandName }}">
            @else
                {{ $brandName }}
            @endif
        </div>
        <div class="meta">
            {{ $contactLine }}<br>
            {{ $tagline }}
        </div>
    </div>

    <h1>Invoice</h1>
    <div class="no">{{ $order->no_order }}</div>
    <div class="meta">
        Tanggal: {{ $order->created_at->format('d/m/Y H:i') }}<br>
        Pembeli: {{ $order->user->name }}
        @if ($invState !== '')
            <span class="badge">{{ $invState }}</span>
        @endif
        @if ($invTier)
            <span class="badge">{{ $invTier }}</span>
        @endif
        <br>
        Skema: {{ strtoupper($order->scheme) }} · Metode: {{ strtoupper($order->payment_method) }} · Platform: {{ ucfirst($order->platform) }}
    </div>

    <table class="items">
        <thead>
            <tr>
                <th>Item</th>
                <th>Qty</th>
                <th>Harga</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                @php $snapshot = $item->snapshot; @endphp
                <tr>
                    <td>
                        {{ $snapshot->product_name }}
                        @if ($snapshot->variant_name)
                            <br><span class="var">Varian: {{ $snapshot->variant_name }}</span>
                        @endif
                    </td>
                    <td>{{ $snapshot->qty }}</td>
                    <td>{{ format_rp($snapshot->final_price) }}</td>
                    <td>{{ format_rp($snapshot->subtotal) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td class="r">{{ format_rp($order->subtotal) }}</td></tr>
        @if ((float) $order->discount_amount > 0)
            <tr class="muted">
                <td>Diskon {{ $order->discount_type === 'coin' ? 'Koin' : 'Voucher' }}</td>
                <td class="r">- {{ format_rp($order->discount_amount) }}</td>
            </tr>
        @endif
        @if ((float) ($order->estimasi_co_marketplace ?? 0) > 0)
            <tr class="muted"><td>Estimasi Biaya Checkout Marketplace (CO)</td><td class="r">{{ format_rp($order->estimasi_co_marketplace) }}</td></tr>
        @endif
        @if ((float) ($order->fee_co_marketplace ?? 0) > 0)
            <tr class="muted"><td>Fee Checkout Marketplace (CO)</td><td class="r">{{ format_rp($order->fee_co_marketplace) }}</td></tr>
        @endif
        @if ((float) $order->fee_qris > 0)
            <tr class="muted"><td>Fee QRIS</td><td class="r">{{ format_rp($order->fee_qris) }}</td></tr>
        @endif
        <tr class="grand"><td>Total</td><td class="r">{{ format_rp($order->total) }}</td></tr>
        <tr class="grand"><td>Tagihan Web</td><td class="r">{{ format_rp($order->tagihan_web) }}</td></tr>
    </table>

    @if ($order->customer_note)
        <div class="note"><strong>Catatan Pembelian:</strong> {{ $order->customer_note }}</div>
    @endif

    <div class="footer">
        {{ $footerText }}
    </div>
</body>
</html>
