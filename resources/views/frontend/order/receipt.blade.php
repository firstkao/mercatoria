@php
    // ── Receipt versi halaman web (bukan PDF) — catatan BE (d) changelog 2026-12-02.
    // Bedanya dengan invoice PDF: alamat pembeli TAMPIL di sini dan bisa
    // disembunyikan lewat toggle sebelum cetak/simpan. Data derivasi
    // (refund per item, status item, pengiriman) dari InvoiceDataService.
    $accent = setting('doc_accent_color', '#202585');
    $brandName = setting('doc_brand_name', 'MERCATORIA');
    $emailCs = setting('doc_email_cs', 'cs@mercatoria.id');
    // Fallback sama seperti preview Desain Dokumen: setting kosong tetap tampil default.
    $tagline = (setting('doc_invoice_tagline', '') ?: 'Official Chinese IP & Game Merchandise Store');
    $footerText = setting('doc_footer_text', 'Terima kasih telah berbelanja di Mercatoria. Simpan dokumen ini sebagai bukti pembayaran resmi untuk klaim pesanan maupun layanan pelanggan.');
    $logoPath = setting('doc_logo_path', '');
    $logoUrl = ($logoPath && str_starts_with($logoPath, 'documents/')) ? asset('private/'.$logoPath) : '';

    $verifiedPayment = $order->payments()->where('status', 'verified')->orderByDesc('verified_at')->first();
    $paymentDate = $verifiedPayment?->verified_at
        ? $verifiedPayment->verified_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i').' WIB'
        : null;

    $paidVerified = (float) $order->payments()->where('status', 'verified')->sum('amount');
    $orderTotal = (float) $order->total;
    // Stempel status bayar: order tanpa pembayaran terverifikasi tetap mendapat
    // stempel (BELUM DIBAYAR) + kartu Tagihan — selaras invoice PDF.
    $stampText = null;
    if ($paidVerified >= $orderTotal && $orderTotal > 0) {
        $stampText = 'PAID / LUNAS';
    } elseif ($paidVerified > 0) {
        $stampText = 'DP DIBAYAR';
    } else {
        $stampText = 'BELUM DIBAYAR';
    }
    $netPaid = max(0, $paidVerified - $refundTotal);

    $coinTx = $order->coinTransactions;
    $coinEarned = (float) $coinTx->filter(fn ($t) => str_starts_with($t->type, 'earned'))->sum('amount');
    $coinSpent = (float) ($coinTx->where('type', 'used_at_checkout')->sum('amount') ?: $order->coin_spent);
    $couponCode = $order->userVoucher?->voucher?->code;

    $schemeUpper = strtoupper((string) $order->scheme);
    $schemeLabel = str_contains($schemeUpper, 'FULL') || str_contains($schemeUpper, 'PENUH')
        ? 'Full Payment (100%)'
        : 'DP (Down Payment)';
    $coNominal = (float) $order->fee_co_marketplace;

    $shipCity = $order->shipping_city ?: $order->shipping_district;
    $addressLines = array_filter([
        trim((string) $order->shipping_address),
        trim(($order->shipping_district && $shipCity !== $order->shipping_district ? $order->shipping_district : '').''),
        trim((string) $shipCity),
        trim((string) $order->shipping_province),
        trim((string) $order->shipping_postal_code),
    ]);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt {{ $order->no_order }} — Mercatoria</title>
    <style>
        body { font-family: 'Roboto', system-ui, sans-serif; background-color: var(--color-neutral-paper); color: var(--color-ink); margin: 0; }
        .toolbar { position: sticky; top: 0; z-index: 10; background-color: var(--color-neutral-paper); border-bottom: 1px solid var(--color-rule); padding: 10px 16px; display: flex; gap: 16px; align-items: center; flex-wrap: wrap; }
        .toolbar a, .toolbar button { display: inline-block; padding: 8px 14px; border-radius: 8px; font-size: 14px; font-weight: 600; text-decoration: none; border: 1px solid var(--color-rule); background-color: var(--color-neutral-paper); color: var(--color-ink); cursor: pointer; }
        .toolbar .btn-print { background-color: var(--color-secondary-accent-sky); border-color: var(--color-secondary-accent-sky); color: #FFFFFF; }
        .toolbar .toggle { display: inline-flex; align-items: center; gap: 6px; font-size: 14px; color: var(--color-neutral-muted); cursor: pointer; }
        .paper { max-width: 820px; margin: 20px auto 40px; background-color: #FFFFFF; border: 1px solid var(--color-rule); border-radius: 8px; padding: 24px 32px; }
        .sigbar { width: 100%; border-collapse: separate; border-spacing: 0; }
        .sigbar td { height: 6px; padding: 0; }
        .section-label { font-size: 11px; font-weight: 600; letter-spacing: 0.8px; text-transform: uppercase; color: #94A3B8; }
        .muted { color: #64748B; }
        h1 { font-family: 'Roboto', sans-serif; font-size: 20px; font-weight: 700; letter-spacing: -0.5px; text-transform: uppercase; color: var(--color-secondary-accent-sky); margin: 0; }
        .stamp { display: inline-block; border: 2px solid #059669; color: #059669; background-color: #ECFDF5; padding: 4px 14px; font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 2px; transform: rotate(-5deg); border-radius: 8px; }
        .stamp-dp { border-color: {{ $accent }}; color: {{ $accent }}; background-color: #EEF1FB; }
        .stamp-unpaid { border-color: #F59E0B; color: #B45309; background-color: #FFFBEB; }
        .item-badge { display: inline-block; background-color: #EEF2FF; color: {{ $accent }}; border: 1px solid #E0E7FF; padding: 1px 6px; font-size: 10px; font-weight: 600; border-radius: 4px; }
        .refunded-badge { display: inline-block; background-color: #FFF1F2; color: #E11D48; border: 1px solid #FECDD3; padding: 1px 6px; font-size: 10px; font-weight: 700; border-radius: 4px; letter-spacing: 0.8px; text-transform: uppercase; }
        table.items { width: 100%; border-collapse: collapse; }
        table.items th { text-align: left; padding: 8px 10px 8px 0; border-bottom: 1px solid #E2E8F0; font-size: 11px; font-weight: 600; letter-spacing: 0.8px; text-transform: uppercase; color: #94A3B8; }
        table.items td { padding: 8px 10px 8px 0; border-bottom: 1px solid #F1F5F9; font-size: 13px; color: #334155; vertical-align: top; }
        table.items tr.refunded td { background-color: #FFF1F2; }
        .item-name { font-weight: 600; color: #0F172A; }
        .item-sku { font-size: 11px; color: #64748B; margin-top: 3px; font-family: ui-monospace, monospace; }
        .mono { font-family: ui-monospace, 'Cascadia Mono', monospace; }
        .grandcard { background-color: #EEF1FB; border: 1px solid #C7D2FE; border-radius: 12px; padding: 12px 14px; margin-top: 8px; }
        .grand-amount { font-size: 18px; font-weight: 700; color: {{ $accent }}; }
        #receipt-address.is-hidden { display: none; }
        @media print {
            body { background-color: #FFFFFF; }
            .toolbar { display: none; }
            .paper { max-width: none; margin: 0; border: 0; border-radius: 0; padding: 0; }
        }
        @media (max-width: 640px) { .paper { margin: 12px; padding: 16px; } }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <a href="{{ route('orders.show', $order->no_order) }}">← Kembali ke Pesanan</a>
        <a href="{{ route('orders.invoice', $order->no_order) }}">Unduh PDF</a>
        <label class="toggle"><input type="checkbox" id="toggle-address"> Sembunyikan alamat</label>
        <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <div class="paper">
        <table class="sigbar">
            <tr>
                <td style="width:34%; background-color:{{ $accent }};"></td>
                <td style="width:33%; background-color:#635EE2;"></td>
                <td style="width:33%; background-color:#67CCF7;"></td>
            </tr>
        </table>

        <table style="width:100%; border-collapse:collapse; margin-top:16px;">
            <tr>
                <td style="width:55%; vertical-align:top;">
                    <div style="font-family:'Plus Jakarta Sans','Inter',sans-serif; font-size:24px; font-weight:700; letter-spacing:2px; color:#635EE2;">{{ $brandName }}</div>
                    <div style="margin-top:4px; font-size:10px; letter-spacing:2px; text-transform:uppercase; color:#67CCF7;">Merch For Better Future</div>
                    <div class="muted" style="margin-top:12px; font-size:12px;">{{ $tagline }}</div>
                    <div style="margin-top:12px; font-size:12px; color:#475569;">● {{ config('app.url') ? parse_url(config('app.url'), PHP_URL_HOST) ?: 'mercatoria.id' : 'mercatoria.id' }} &nbsp; ✉ {{ $emailCs }}</div>
                </td>
                <td style="width:45%; text-align:right; vertical-align:top;">
                    @if ($stampText)
                        <div style="margin-bottom:8px;"><span class="stamp {{ $stampText === 'PAID / LUNAS' ? '' : ($stampText === 'BELUM DIBAYAR' ? 'stamp-unpaid' : 'stamp-dp') }}">{{ $stampText }}</span></div>
                    @endif
                    <h1>Receipt</h1>
                    <div style="margin-top:12px; font-size:12px;">
                        <div><span class="muted">Invoice / Order</span> &nbsp;<span class="mono" style="font-weight:600;">#{{ $order->no_order }}</span></div>
                        <div style="margin-top:6px;"><span class="muted">Tanggal Order</span> &nbsp;{{ $order->created_at->timezone('Asia/Jakarta')->translatedFormat('d F Y') }}</div>
                        @if ($paymentDate)
                            <div style="margin-top:6px;"><span class="muted">Tanggal Bayar</span> &nbsp;{{ $paymentDate }}</div>
                        @endif
                    </div>
                </td>
            </tr>
        </table>

        <table style="width:100%; border-collapse:collapse; margin-top:20px;">
            <tr>
                <td style="width:50%; vertical-align:top; padding-right:24px;">
                    <div class="section-label">Billed To &nbsp;<span class="mono" style="font-size:10px; font-weight:500; background-color:#F1F5F9; color:#475569; padding:2px 6px; border-radius:4px; text-transform:none;">Customer ID #{{ $order->user_id }}</span></div>
                    <div style="font-family:'Plus Jakarta Sans','Inter',sans-serif; margin-top:8px; font-size:16px; font-weight:600; color:#0F172A;">{{ $order->user->name }}</div>
                    <div style="margin-top:10px; font-size:12px; color:#475569; line-height:1.6;">
                        ✉ {{ $order->user->email }}
                        @if ($order->shipping_phone)
                            <br>☎ {{ $order->shipping_phone }}
                        @endif
                    </div>
                    {{-- Alamat pembeli: khusus halaman web, bisa disembunyikan lewat toggle (PDF invoice tidak memuat alamat). --}}
                    <div id="receipt-address" style="margin-top:8px; font-size:12px; color:#475569; line-height:1.6;">
                        <span class="section-label" style="letter-spacing:0.4px;">Alamat Pengiriman</span>
                        <div style="margin-top:4px;">
                            @if ($addressLines)
                                {{ implode(', ', $addressLines) }}
                            @else
                                <span class="muted">Alamat belum tersedia</span>
                            @endif
                        </div>
                    </div>
                </td>
                <td style="width:50%; vertical-align:top;">
                    <div style="background-color:#F8FAFC; border:1px solid #E2E8F0; border-radius:12px; padding:20px;">
                        <div class="section-label" style="margin-bottom:10px;">Payment &amp; Fulfillment</div>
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
                            <tr>
                                <td style="padding:4px 0; color:#64748B;">Rute&nbsp;Pengiriman</td>
                                <td style="padding:4px 0; text-align:right; font-weight:600; color:#0F172A;">{{ $shipRoute ?? 'China → Indonesia' }}</td>
                            </tr>
                            <tr>
                                <td style="padding:4px 0; color:#64748B;">Ongkir</td>
                                <td style="padding:4px 0; text-align:right; font-weight:600; {{ ($shipOngkir ?? 0) > 0 ? 'color:#0F172A;' : 'color:#059669;' }} white-space:nowrap;">{{ ($shipOngkir ?? 0) > 0 ? format_rp($shipOngkir).' (termasuk di harga)' : 'Gratis Ongkir' }}</td>
                            </tr>
                        </table>
                    </div>
                </td>
            </tr>
        </table>

        <table class="items" style="margin-top:16px;">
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
                        $itemRefundedQty = $refundedQtyByItem[$item->id] ?? (int) $item->refunded_qty;
                        $itemRefunded = $itemRefundedQty > 0;
                    @endphp
                    <tr @class(['refunded' => $itemRefunded])>
                        <td>
                            <span class="item-name">{{ $snapshot->product_name }}</span>
                            @if ($snapshot->variant_name)
                                <div style="font-size:11px; color:#64748B; margin-top:2px;">Tipe: <strong style="font-weight:500; color:#475569;">{{ $snapshot->variant_name }}</strong></div>
                            @endif
                            @if ($snapshot->product_sku)
                                <div class="item-sku">SKU: {{ $snapshot->product_sku }}@if ($snapshot->variant_sku && $snapshot->variant_sku !== $snapshot->product_sku) · Varian: {{ $snapshot->variant_sku }}@endif</div>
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

        <table style="width:100%; border-collapse:collapse; margin-top:16px;">
            <tr>
                <td style="width:50%; vertical-align:top; padding-right:24px;">
                    @if ($coinEarned > 0 || $coinSpent > 0 || $couponCode)
                        <div class="section-label" style="margin-bottom:6px;">Koin Mercatoria &amp; Promo</div>
                        <table style="width:100%; border-collapse:collapse; font-size:12px;">
                            @if ($coinEarned > 0)
                                <tr><td style="padding:3px 0; color:#475569;">Koin Didapatkan</td><td class="mono" style="padding:3px 0; text-align:right; font-weight:600; color:#167A3D; white-space:nowrap;">+ {{ number_format($coinEarned, 0, ',', '.') }}</td></tr>
                            @endif
                            @if ($coinSpent > 0)
                                <tr><td style="padding:3px 0; color:#475569;">Koin Ditukarkan</td><td class="mono" style="padding:3px 0; text-align:right; font-weight:600; color:#92400E; white-space:nowrap;">− {{ number_format($coinSpent, 0, ',', '.') }}</td></tr>
                            @endif
                            @if ($couponCode)
                                <tr><td style="padding:3px 0; color:#475569;">Kupon</td><td class="mono" style="padding:3px 0; text-align:right; font-weight:600; color:#0F172A; white-space:nowrap;">{{ $couponCode }}</td></tr>
                            @endif
                        </table>
                    @endif
                </td>
                <td style="width:50%; vertical-align:top;">
                    <table style="width:100%; border-collapse:collapse; font-size:12px;">
                        <tr><td style="padding:4px 0; color:#475569;">Subtotal Item</td><td class="mono" style="padding:4px 0; text-align:right; font-weight:500; color:#0F172A; white-space:nowrap;">{{ format_rp($orderTotal) }}</td></tr>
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
                                        <div style="font-family:'Plus Jakarta Sans','Inter',sans-serif; font-size:13px; font-weight:700; color:{{ $accent }};">Tagihan</div><div style="font-size:10px; font-weight:600; color:#B45309;">Amount Due</div>
                                    @else
                                        <div style="font-family:'Plus Jakarta Sans','Inter',sans-serif; font-size:13px; font-weight:700; color:{{ $accent }};">Pembayaran Bersih</div><div style="font-size:10px; font-weight:600; color:#059669;">Net Paid</div>
                                    @endif
                                </td>
                                <td class="grand-amount mono" style="text-align:right; white-space:nowrap;">{{ format_rp($paidVerified <= 0 ? (float) $order->tagihan_web : ($refundTotal > 0 ? $netPaid : $paidVerified)) }}</td>
                            </tr>
                        </table>
                    </div>
                </td>
            </tr>
        </table>

        <div style="margin-top:16px; padding-top:12px; border-top:1px solid #F1F5F9;">
            <table style="width:100%; border-collapse:collapse;">
                <tr>
                    <td style="vertical-align:top; width:70%;"><div style="font-size:11px; color:#64748B; line-height:1.5;">{!! str_replace('Mercatoria', '<strong style="color:'.e($accent).'">Mercatoria</strong>', e($footerText)) !!}</div></td>
                    <td style="vertical-align:top; text-align:right; width:30%;"><span style="display:inline-block; border:1px solid #E2E8F0; background-color:#F8FAFC; border-radius:8px; padding:6px 12px; font-size:11px; font-weight:500; color:#334155;">Verified Digital Receipt</span></td>
                </tr>
            </table>
        </div>
    </div>

    <script>
        // Toggle alamat: centang = sembunyikan (untuk dicetak/disimpan tanpa alamat).
        var toggle = document.getElementById('toggle-address');
        var address = document.getElementById('receipt-address');
        function syncAddress() {
            address.classList.toggle('is-hidden', toggle.checked);
        }
        toggle.addEventListener('change', syncAddress);
    </script>
</body>
</html>
