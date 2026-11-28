@php
    // ── Dokumen invoice "Official Receipt" — desain baru 28 Nov (mockup pemilik).
    // Amannya buat Dompdf: layout pakai tabel (bukan grid/flex), tanpa CSS
    // gradient (bar tanda tangan = 3 sel), radius & rotate didukung.
    $accent = setting('doc_accent_color', '#202585');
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
    $socialIg = setting('doc_social_ig', '@mercatoria_id');
    $socialThreads = setting('doc_social_threads', '');
    $socialX = setting('doc_social_x', '');
    $socialFb = setting('doc_social_fb', '');

    // PRD 18.7: 2 badge mini (Role/State + Tier) di samping nama pembeli,
    // dibaca dari data terkini user (bukan snapshot).
    $invCustomer = $order->user?->customer;
    $invState = $invCustomer?->current_state ?? ucfirst((string) ($order->user->role ?? ''));
    $invTier = ['silver' => 'MVP Silver', 'gold' => 'MVP Gold', 'platinum' => 'MVP Platinum'][$invCustomer?->tier] ?? null;

    // Status bayar dari pembayaran terverifikasi: Lunas / DP / Belum ada stempel.
    $paidVerified = (float) $order->payments()->where('status', 'verified')->sum('amount');
    $orderTotal = (float) $order->total;
    $stampText = null;
    if ($paidVerified >= $orderTotal && $orderTotal > 0) {
        $stampText = 'LUNAS';
    } elseif ($paidVerified > 0) {
        $stampText = 'DP DIBAYAR';
    }
    $hasPartialRefund = $order->refunds()->where('type', 'partial')->where('status', 'completed')->exists();
    $totalItemsQty = $order->items->sum(fn ($i) => (int) ($i->snapshot->qty ?? 0));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $order->no_order }}</title>
    <style>
        body { font-family: 'Roboto', 'DejaVu Sans', sans-serif; font-size: 11px; color: #555; margin: 0; }
        .mono { font-family: 'Roboto Mono', 'DejaVu Sans Mono', monospace; }
        /* Bar tanda tangan brand: 3 sel warna (pengganti gradient, aman dompdf). */
        .sigbar { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .sigbar td { height: 5px; padding: 0; }
        .brandcell { vertical-align: top; }
        .brand img { max-height: 44px; }
        .brand-name { font-size: 17px; font-weight: 800; letter-spacing: 2.5px; color: {{ $accent }}; }
        .brand-tag { font-size: 8px; letter-spacing: 1.6px; text-transform: uppercase; color: #67CCF7; margin-top: 2px; }
        .contact { font-size: 9.5px; color: #757575; margin-top: 6px; }
        h1 { font-size: 20px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; color: #202585; margin: 0; }
        .stamp {
            display: inline-block; border: 2px solid #059669; color: #059669; background: #ECFDF5;
            padding: 3px 10px; font-size: 10px; font-weight: 800; text-transform: uppercase;
            letter-spacing: 2.5px; transform: rotate(-5deg);
        }
        .stamp-dp { border-color: #202585; color: #202585; background: #EEF1FB; }
        .refund-badge {
            display: inline-block; border: 1px solid #F0DCC0; background: #FEF3C7; color: #92400E;
            padding: 1px 8px; font-size: 8.5px; font-weight: 700;
        }
        .meta-label { color: #9aa1ab; font-size: 10px; }
        .meta-val { color: #26222f; font-size: 10px; }
        .section-label { font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.2px; color: #9aa1ab; }
        .paycard { background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px; padding: 10px 12px; }
        table.items { width: 100%; border-collapse: collapse; }
        table.items th {
            text-align: left; padding: 5px 6px; border-bottom: 1px solid #e5e7eb;
            font-size: 9px; font-weight: 700; letter-spacing: 0.9px; text-transform: uppercase; color: #9aa1ab;
        }
        table.items td { padding: 7px 6px; border-bottom: 1px solid #f0f0f0; font-size: 10.5px; color: #555; vertical-align: top; }
        .item-name { font-weight: 700; color: #26222f; }
        .item-ip { font-size: 9px; color: #635EE2; font-weight: 500; margin-top: 1px; }
        .var { color: #757575; font-size: 9.5px; }
        .num { text-align: right; }
        table.totals { width: 100%; border-collapse: collapse; }
        table.totals td { padding: 3px 0; font-size: 10.5px; color: #555; }
        table.totals td.r { text-align: right; color: #26222f; }
        .disc td.r { color: #167A3D; }
        .grandcard { background: #EEF1FB; border: 1px solid #DBE2F8; border-radius: 8px; padding: 10px 12px; margin-top: 8px; }
        .grand { font-weight: 800; color: #202585; font-size: 13px; }
        .note { background: #F8FAFC; border-radius: 8px; padding: 10px 12px; font-size: 10px; color: #757575; }
        .note strong { color: #26222f; }
        .footer { margin-top: 18px; padding-top: 8px; border-top: 1px solid #eee; font-size: 9px; color: #757575; }
        .verified { display: inline-block; border: 1px solid #e2e8f0; background: #F8FAFC; border-radius: 6px; padding: 3px 8px; font-size: 8.5px; color: #555; }
        .socials { font-size: 9px; color: #757575; }
        .socials strong { color: {{ $accent }}; }
    </style>
</head>
<body>
    @if ((bool) setting('invoice_watermark_enabled', true))
        <div style="position:fixed; top:45%; left:12%; transform:rotate(-30deg); font-size:58px; color:rgba(0,0,0,0.05); font-weight:700; letter-spacing:8px;">{{ $watermarkText }}</div>
    @endif

    {{-- Bar identitas brand (pengganti gradient) --}}
    <table class="sigbar">
        <tr>
            <td style="background:#202585;"></td>
            <td style="background:#635EE2;"></td>
            <td style="background:#67CCF7;"></td>
        </tr>
    </table>

    {{-- Header: brand kiri, judul + stempel kanan --}}
    <table style="width:100%; border-collapse:collapse; margin-top:14px;">
        <tr class="brandcell">
            <td style="width:55%; vertical-align:top;">
                @if ($logoData)
                    <div class="brand"><img src="{{ $logoData }}" alt="{{ $brandName }}"></div>
                @else
                    <div class="brand-name">{{ $brandName }}</div>
                    <div class="brand-tag">Merch For Better Future</div>
                @endif
                <div class="contact">
                    mercatoria.id
                    @if ($emailCs !== '') &nbsp;·&nbsp; {{ $emailCs }} @endif
                    @if ($whatsapp !== '') &nbsp;·&nbsp; WA {{ $whatsapp }} @endif
                </div>
            </td>
            <td style="width:45%; text-align:right; vertical-align:top;">
                @if ($stampText)
                    <div style="margin-bottom:6px;">
                        <span class="stamp {{ $stampText !== 'LUNAS' ? 'stamp-dp' : '' }}">{{ $stampText }}</span>
                        @if ($hasPartialRefund)
                            &nbsp;<span class="refund-badge">Partial Refund</span>
                        @endif
                    </div>
                @elseif ($hasPartialRefund)
                    <div style="margin-bottom:6px;"><span class="refund-badge">Partial Refund</span></div>
                @endif
                <h1>Invoice / Receipt</h1>
                <div style="margin-top:6px;">
                    <div><span class="meta-label">Invoice No.</span> &nbsp;<span class="meta-val mono">{{ $order->invoice_number ?? $order->no_order }}</span></div>
                    <div><span class="meta-label">Order No.</span> &nbsp;<span class="meta-val mono">{{ $order->no_order }}</span></div>
                    <div><span class="meta-label">Tanggal</span> &nbsp;<span class="meta-val">{{ $order->created_at->format('d M Y, H:i') }} WIB</span></div>
                </div>
            </td>
        </tr>
    </table>

    {{-- Info: Billed To kiri, Payment & Fulfillment kanan --}}
    <table style="width:100%; border-collapse:collapse; margin-top:14px;">
        <tr>
            <td style="width:55%; vertical-align:top;">
                <div class="section-label" style="margin-bottom:4px;">Billed To</div>
                <div style="font-size:12px; font-weight:700; color:#26222f;">{{ $order->user->name }}</div>
                <div style="margin-top:3px; font-size:9.5px; color:#757575;">
                    {{ $order->user->email }}
                    @if ($order->user->no_hp)
                        <br>{{ $order->user->no_hp }}
                    @endif
                </div>
                @if ($invState !== '' || $invTier)
                    <div style="margin-top:4px;">
                        @if ($invState !== '')
                            <span style="display:inline-block; border:1px solid #ddd; border-radius:3px; background:#F8FAFC; padding:1px 6px; font-size:8px; font-weight:700; text-transform:uppercase; color:#555;">{{ $invState }}</span>
                        @endif
                        @if ($invTier)
                            <span style="display:inline-block; border:1px solid #ddd; border-radius:3px; background:#F8FAFC; padding:1px 6px; font-size:8px; font-weight:700; text-transform:uppercase; color:#555;">{{ $invTier }}</span>
                        @endif
                    </div>
                @endif
            </td>
            <td style="width:45%; vertical-align:top;">
                <div class="paycard">
                    <div class="section-label" style="margin-bottom:5px;">Payment &amp; Fulfillment</div>
                    <table style="width:100%; border-collapse:collapse;">
                        <tr>
                            <td style="padding:2px 0; font-size:9.5px; color:#757575;">Metode</td>
                            <td class="num" style="padding:2px 0; font-size:9.5px; font-weight:700; color:#26222f;">{{ strtoupper($order->payment_method) }}</td>
                        </tr>
                        <tr>
                            <td style="padding:2px 0; font-size:9.5px; color:#757575;">Referensi</td>
                            <td class="num mono" style="padding:2px 0; font-size:9.5px; color:#26222f;">{{ $order->invoice_number ?? $order->no_order }}</td>
                        </tr>
                        <tr>
                            <td style="padding:2px 0; font-size:9.5px; color:#757575;">Skema</td>
                            <td class="num" style="padding:2px 0; font-size:9.5px; font-weight:700; color:#202585;">{{ strtoupper($order->scheme) }}</td>
                        </tr>
                        <tr>
                            <td style="padding:2px 0; font-size:9.5px; color:#757575;">Platform</td>
                            <td class="num" style="padding:2px 0; font-size:9.5px; font-weight:700; color:#26222f;">{{ ucfirst($order->platform) }}</td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    {{-- Tabel item --}}
    <table class="items" style="margin-top:14px;">
        <thead>
            <tr>
                <th style="width:40%;">Item &amp; IP</th>
                <th style="width:20%;">Varian</th>
                <th style="width:8%; text-align:center;">Qty</th>
                <th style="width:16%;" class="num">Harga</th>
                <th style="width:16%;" class="num">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                @php $snapshot = $item->snapshot; @endphp
                <tr>
                    <td><span class="item-name">{{ $snapshot->product_name }}</span></td>
                    <td><span class="var">{{ $snapshot->variant_name ?: '—' }}</span></td>
                    <td style="text-align:center;">{{ $snapshot->qty }}</td>
                    <td class="num mono">{{ format_rp($snapshot->final_price) }}</td>
                    <td class="num mono" style="font-weight:700; color:#26222f;">{{ format_rp($snapshot->subtotal) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Catatan + ringkasan --}}
    <table style="width:100%; border-collapse:collapse; margin-top:14px;">
        <tr>
            <td style="width:52%; vertical-align:top;">
                @if ($order->customer_note)
                    <div class="note"><strong>Catatan Pembelian:</strong><br>{{ $order->customer_note }}</div>
                @endif
            </td>
            <td style="width:48%; vertical-align:top;">
                <table class="totals">
                    <tr><td>Subtotal ({{ $totalItemsQty }} item)</td><td class="r mono">{{ format_rp($order->subtotal) }}</td></tr>
                    @if ((float) $order->discount_amount > 0)
                        <tr class="disc"><td>Diskon {{ $order->discount_type === 'coin' ? 'Koin' : 'Voucher' }}</td><td class="r mono">- {{ format_rp($order->discount_amount) }}</td></tr>
                    @endif
                    @if ((float) ($order->estimasi_co_marketplace ?? 0) > 0)
                        <tr><td>Estimasi Biaya Checkout Marketplace (CO)</td><td class="r mono">{{ format_rp($order->estimasi_co_marketplace) }}</td></tr>
                    @endif
                    @if ((float) ($order->fee_co_marketplace ?? 0) > 0)
                        <tr><td>Fee Checkout Marketplace (CO)</td><td class="r mono">{{ format_rp($order->fee_co_marketplace) }}</td></tr>
                    @endif
                    @if ((float) $order->fee_qris > 0)
                        <tr><td>Fee QRIS</td><td class="r mono">{{ format_rp($order->fee_qris) }}</td></tr>
                    @endif
                </table>
                <div class="grandcard">
                    <table class="totals">
                        <tr><td class="grand">Total</td><td class="r grand mono">{{ format_rp($order->total) }}</td></tr>
                        <tr><td style="padding-top:4px;">Tagihan Web</td><td class="r mono" style="padding-top:4px; font-weight:700; color:#26222f;">{{ format_rp($order->tagihan_web) }}</td></tr>
                        @if ($paidVerified > 0 && $paidVerified < $orderTotal)
                            <tr><td style="padding-top:4px;">Sudah Dibayar (terverifikasi)</td><td class="r mono" style="padding-top:4px;">{{ format_rp($paidVerified) }}</td></tr>
                            <tr><td>Sisa Pelunasan</td><td class="r mono" style="font-weight:700; color:#92400E;">{{ format_rp($orderTotal - $paidVerified) }}</td></tr>
                        @endif
                    </table>
                </div>
            </td>
        </tr>
    </table>

    {{-- Footer --}}
    <div class="footer">
        {{ $footerText }}
        <table style="width:100%; border-collapse:collapse; margin-top:8px;">
            <tr>
                <td style="vertical-align:top;">
                    <span class="verified">Dokumen resmi — simpan sebagai bukti pembayaran</span>
                    @if ($tagline)
                        <div class="socials" style="margin-top:4px;">{{ $tagline }}</div>
                    @endif
                </td>
                <td class="num" style="vertical-align:top;">
                    <span class="socials">
                        @if ($socialIg !== '') <strong>IG</strong> {{ $socialIg }} @endif
                        @if ($socialThreads !== '') &nbsp;·&nbsp; <strong>Threads</strong> {{ $socialThreads }} @endif
                        @if ($socialX !== '') &nbsp;·&nbsp; <strong>X</strong> {{ $socialX }} @endif
                        @if ($socialFb !== '') &nbsp;·&nbsp; <strong>FB</strong> {{ $socialFb }} @endif
                    </span>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
