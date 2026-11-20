@extends('admin.layouts.admin')

@section('title', 'Order '.$order->no_order)

@section('content')
@php
    $badgeStyles = [
        'menunggu_pembayaran' => ['bg' => '#FEF3C7', 'fg' => '#92400E'],
        'ditahan' => ['bg' => '#FEF3C7', 'fg' => '#92400E'],
        'menunggu_denda' => ['bg' => '#FEF3C7', 'fg' => '#92400E'],
        'pembayaran_diterima' => ['bg' => '#DBEAFE', 'fg' => '#1E40AF'],
        'sedang_diproses' => ['bg' => '#DBEAFE', 'fg' => '#1E40AF'],
        'sedang_dikemas' => ['bg' => '#DBEAFE', 'fg' => '#1E40AF'],
        'sampai_wh_china' => ['bg' => '#E0E7FF', 'fg' => '#3730A3'],
        'dikirim_ke_indonesia' => ['bg' => '#E0E7FF', 'fg' => '#3730A3'],
        'bea_cukai' => ['bg' => '#E0E7FF', 'fg' => '#3730A3'],
        'sampai_wh_indonesia' => ['bg' => '#E0E7FF', 'fg' => '#3730A3'],
        'menunggu_pelunasan_pengambilan' => ['bg' => '#E0E7FF', 'fg' => '#3730A3'],
        'selesai' => ['bg' => '#D1FAE5', 'fg' => '#065F46'],
        'pembayaran_gagal' => ['bg' => '#FEE2E2', 'fg' => '#991B1B'],
        'hangus' => ['bg' => '#FEE2E2', 'fg' => '#991B1B'],
        'hangus_permanen' => ['bg' => '#FEE2E2', 'fg' => '#991B1B'],
        'dana_dikembalikan' => ['bg' => '#FCE7F3', 'fg' => '#9D174D'],
    ];
    $badge = fn ($status) => $badgeStyles[$status] ?? ['bg' => '#F3F4F6', 'fg' => '#374151'];
    $bdg = $badge($order->status);

    $orderOngkir = (float) $order->items->sum(fn ($item) => (float) ($item->snapshot?->ongkir_total_idr ?? 0));
    $orderRefunded = (float) $order->refunds()->where('status', \App\Models\Refund::STATUS_COMPLETED)->sum('amount');
    $orderNetPaid = max(0, (float) $order->total - $orderRefunded);

    $refundableItems = $order->items->filter(fn ($item) => $item->refundableQty() > 0);
    $proofPayment = $order->payments->sortByDesc('id')->first(fn ($p) => filled($p->file_path));
    $proofUrl = $proofPayment ? route('office.payment-proofs.show', ['path' => basename($proofPayment->file_path)]) : null;

    $statusList = ['menunggu_pembayaran', 'ditahan', 'pembayaran_diterima', 'sedang_diproses', 'sampai_wh_china', 'dikirim_ke_indonesia', 'bea_cukai', 'sampai_wh_indonesia', 'menunggu_pelunasan_pengambilan', 'sedang_dikemas', 'selesai', 'pembayaran_gagal', 'dana_dikembalikan', 'hangus', 'hangus_permanen', 'menunggu_denda'];
@endphp

<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- HEADER UTAMA --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                <h1 style="margin:0; font-size:24px; font-weight:700; color:#111827;">{{ $order->no_order }}</h1>
                <span style="display:inline-flex; align-items:center; border-radius:9999px; padding:3px 10px; font-size:11px; font-weight:600; background:{{ $bdg['bg'] }}; color:{{ $bdg['fg'] }};">
                    {{ order_status_label($order->status) }}
                </span>
            </div>
            @if ($order->invoice_number)
                <p style="margin:2px 0 0; font-family:monospace; font-size:12px; color:#6B7280;">{{ $order->invoice_number }}</p>
            @endif
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="{{ route('orders.invoice', $order->no_order) }}" target="_blank"
               style="border:1px solid #E5E7EB; background:#fff; color:#374151; padding:8px 16px; border-radius:8px; font-size:13px; font-weight:600; text-decoration:none;">
                Invoice PDF
            </a>
            <a href="{{ route('office.orders.packing-list', $order) }}"
               style="border:1px solid #E5E7EB; background:#fff; color:#374151; padding:8px 16px; border-radius:8px; font-size:13px; font-weight:600; text-decoration:none;">
                Packing List PDF
            </a>
        </div>
    </div>

    <x-admin.order-layout>

        {{-- ==========================================================
             KOLOM KIRI: Detail Order → Item Pesanan (+Ringkasan) → Riwayat
             ========================================================== --}}
        <x-slot:left>

            {{-- 1. DETAIL ORDER --}}
            <x-admin.card title="Detail Order">
                <div class="ord-cols-3">
                    <div>
                        <h3 class="ord-col-title">Umum</h3>
                        <div class="ord-field">
                            <label class="ord-label">Tanggal Order</label>
                            <input type="text" readonly class="ord-inp" value="{{ $order->created_at->format('d M Y, H:i') }}" style="background:#F9FAFB; color:#6B7280; cursor:not-allowed;">
                        </div>
                        <div class="ord-field">
                            <label class="ord-label" for="order-status">Status Order</label>
                            <form id="order-status-form" method="POST" action="{{ route('office.orders.status', $order->no_order) }}">
                                @csrf @method('PATCH')
                                <select name="status" id="order-status" class="ord-inp" style="height:38px;">
                                    @foreach ($statusList as $status)
                                        <option value="{{ $status }}" @selected($order->status === $status)>{{ order_status_label($status) }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </div>
                        <div class="ord-field">
                            <label class="ord-label">Customer</label>
                            <input type="text" readonly class="ord-inp" value="{{ $order->user->name ?? '-' }}" style="background:#F9FAFB; color:#6B7280; cursor:not-allowed;">
                        </div>
                    </div>

                    <div>
                        <h3 class="ord-col-title"><span>Catatan Pembeli</span></h3>
                        <div class="ord-field">
                            <textarea rows="6" readonly class="ord-inp" placeholder="Tidak ada catatan pembeli..." style="background:#F9FAFB; color:#6B7280; cursor:not-allowed; resize:none;">{{ $order->customer_note }}</textarea>
                        </div>
                    </div>

                    <div>
                        <h3 class="ord-col-title">Pengiriman</h3>
                        <div class="ord-field">
                            <label class="ord-label">Alamat &amp; Kontak</label>
                            <textarea rows="4" readonly class="ord-inp" style="background:#F9FAFB; color:#6B7280; cursor:not-allowed; resize:none;">{{ $order->shipping_address ?? ($order->user->alamat ?? '-') }}</textarea>
                        </div>
                        <div class="ord-field">
                            <label class="ord-label">No HP</label>
                            <input type="text" readonly class="ord-inp" value="{{ $order->shipping_phone ?? ($order->user->no_hp ?? '-') }}" style="background:#F9FAFB; color:#6B7280; cursor:not-allowed;">
                        </div>
                    </div>
                </div>
            </x-admin.card>

            {{-- 2. ITEM PESANAN (+ Ringkasan Biaya menyatu) --}}
            <x-admin.card title="Item Pesanan">
                <div style="overflow-x:auto;">
                    <table style="width:100%; font-size:13px; border-collapse:collapse;">
                        <thead>
                            <tr style="background:#F9FAFB; border-bottom:1px solid #F3F4F6;">
                                <th class="ord-th" style="width:60px;">Gambar</th>
                                <th class="ord-th">Item</th>
                                <th class="ord-th" style="text-align:right;">Harga</th>
                                <th class="ord-th" style="text-align:center; width:80px;">Qty</th>
                                <th class="ord-th" style="text-align:right;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                @php
                                    $thumb = $item->snapshot->variant_image_path ?: $item->snapshot->product_image_path;
                                    $basePrice = (float) $item->snapshot->base_price;
                                    $finalPrice = (float) $item->snapshot->final_price;
                                    $snapQty = (int) $item->snapshot->qty;
                                    $lineDiscount = max(0, ($basePrice - $finalPrice) * $snapQty);
                                @endphp
                                <tr style="border-bottom:1px solid #F3F4F6;">
                                    <td class="ord-td" style="vertical-align:middle;">
                                        @if ($thumb)
                                            <img src="{{ \Illuminate\Support\Facades\Storage::url($thumb) }}" alt="{{ $item->snapshot->product_name }}"
                                                 style="width:50px; height:50px; border-radius:6px; border:1px solid #E5E7EB; object-fit:cover; display:block;">
                                        @else
                                            <div style="width:50px; height:50px; border-radius:6px; border:1px solid #E5E7EB; background:#F9FAFB; display:flex; align-items:center; justify-content:center; color:#D1D5DB;">
                                                <i class="bi bi-image"></i>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="ord-td">
                                        <p style="margin:0 0 2px; font-weight:600; color:#111827;">{{ $item->snapshot->product_name }}</p>
                                        @if ($item->snapshot->variant_name)
                                            <p style="margin:0 0 2px; font-size:12px; color:#6B7280;">{{ $item->snapshot->variant_name }}</p>
                                        @endif
                                        <p style="margin:0; font-family:monospace; font-size:10px; color:#9CA3AF;">
                                            SKU: {{ $item->snapshot->variant_sku ?: ($item->snapshot->product_sku ?: '—') }}
                                        </p>
                                        @if ($item->snapshot->store_name)
                                            <p style="margin:0; font-family:monospace; font-size:10px; color:#9CA3AF;">Store: {{ $item->snapshot->store_name }}</p>
                                        @endif
                                    </td>
                                    <td class="ord-td" style="text-align:right; color:#374151;">
                                        @if ($basePrice > $finalPrice)
                                            <div style="font-size:11px; color:#9CA3AF; text-decoration:line-through;">{{ format_rp($basePrice) }}</div>
                                        @endif
                                        <div>{{ format_rp($finalPrice) }}</div>
                                    </td>
                                    <td class="ord-td" style="text-align:center; color:#374151; font-weight:600;">
                                        {{ $snapQty }}
                                        @if ($item->refunded_qty > 0)
                                            <del style="color:#DC2626; margin-left:4px;">−{{ $item->refunded_qty }}</del>
                                        @endif
                                    </td>
                                    <td class="ord-td" style="text-align:right;">
                                        @if ($lineDiscount > 0)
                                            <div style="font-size:11px; color:#9CA3AF; text-decoration:line-through;">{{ format_rp($basePrice * $snapQty) }}</div>
                                            <div style="font-size:11px; color:#DC2626;">− {{ format_rp($lineDiscount) }}</div>
                                        @endif
                                        <div style="font-weight:600; color:#111827;">{{ format_rp($item->snapshot->subtotal) }}</div>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="5" style="padding:0 12px 12px 12px;">
                                        <details style="border-radius:8px; border:1px solid #E5E7EB; background:#F9FAFB;">
                                            <summary style="cursor:pointer; padding:6px 12px; font-family:monospace; font-size:10px; font-weight:600; text-transform:uppercase; color:#6B7280;">
                                                Detail Ongkir &amp; Harga
                                            </summary>
                                            <div style="border-top:1px solid #E5E7EB; background:#FFFFFF; padding:10px 14px;">
                                                <dl style="margin:0; display:flex; flex-direction:column; gap:4px; font-family:monospace; font-size:11px;">
                                                    <div style="display:flex; justify-content:space-between;"><dt style="color:#6B7280;">Berat</dt><dd style="margin:0; color:#111827;">{{ number_format($item->snapshot->weight_gram ?? 0) }} gram</dd></div>
                                                    <div style="display:flex; justify-content:space-between;"><dt style="color:#6B7280;">Ongkir Lokal CN</dt><dd style="margin:0; color:#111827;">{{ $item->snapshot->ongkir_lokal_cn_idr ? format_rp($item->snapshot->ongkir_lokal_cn_idr) : '—' }}</dd></div>
                                                    <div style="display:flex; justify-content:space-between;"><dt style="color:#6B7280;">Ongkir CN-BTM</dt><dd style="margin:0; color:#111827;">{{ $item->snapshot->ongkir_cn_btm_idr ? format_rp($item->snapshot->ongkir_cn_btm_idr) : '—' }}</dd></div>
                                                    <div style="display:flex; justify-content:space-between;"><dt style="color:#6B7280;">Ongkir BTM-JKT</dt><dd style="margin:0; color:#111827;">{{ $item->snapshot->ongkir_btm_jkt_idr ? format_rp($item->snapshot->ongkir_btm_jkt_idr) : '—' }}</dd></div>
                                                    <div style="display:flex; justify-content:space-between; border-top:1px solid #E5E7EB; padding-top:4px; font-weight:700;"><dt style="color:#111827;">Total Ongkir</dt><dd style="margin:0; color:#111827;">{{ $item->snapshot->ongkir_total_idr ? format_rp($item->snapshot->ongkir_total_idr) : '—' }}</dd></div>
                                                </dl>
                                            </div>
                                        </details>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Pengembalian Dana: refund manual per baris item --}}
                @if ($refundableItems->isNotEmpty())
                    <div style="margin-top:16px; border-top:1px solid #F3F4F6; padding-top:12px;">
                        <details>
                            <summary style="display:inline-flex; align-items:center; gap:6px; cursor:pointer; border:1px solid #E5E7EB; background:#fff; color:#374151; padding:8px 14px; border-radius:8px; font-size:13px; font-weight:600;">
                                <i class="bi bi-arrow-counterclockwise"></i> Pengembalian Dana
                            </summary>
                            <form method="POST" action="{{ route('office.orders.refund.items', $order) }}" style="margin-top:12px;">
                                @csrf
                                @if ($errors->any())
                                    <p style="margin:0 0 10px; font-size:13px; color:#DC2626;">{{ $errors->first() }}</p>
                                @endif
                                <table style="width:100%; font-size:13px; border-collapse:collapse;">
                                    <thead>
                                        <tr style="background:#F9FAFB; border-bottom:1px solid #F3F4F6;">
                                            <th class="ord-th">Item</th>
                                            <th class="ord-th" style="width:90px;">Sisa Qty</th>
                                            <th class="ord-th" style="width:120px;">Refund Qty</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($refundableItems as $item)
                                            <tr style="border-bottom:1px solid #F3F4F6;">
                                                <td class="ord-td">{{ $item->snapshot->product_name }}</td>
                                                <td class="ord-td">{{ $item->refundableQty() }}</td>
                                                <td class="ord-td">
                                                    <input type="number" name="items[{{ $item->id }}]" min="1" max="{{ $item->refundableQty() }}"
                                                           placeholder="0" class="ord-inp ord-num" data-refund-qty style="width:90px;">
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                <div style="display:flex; gap:8px; margin-top:12px; flex-wrap:wrap;">
                                    <input type="text" name="reason" maxlength="500" placeholder="Alasan refund (opsional)" class="ord-inp" style="flex:1; min-width:220px; height:38px;">
                                    <button type="submit" style="border-radius:8px; background:#4F46E5; padding:9px 16px; font-size:13px; font-weight:600; color:#FFFFFF; border:none; cursor:pointer;">
                                        Proses Refund
                                    </button>
                                </div>
                            </form>
                        </details>
                    </div>
                @endif

                {{-- Ringkasan Biaya (menyatu di kartu Item, ala WooCommerce) --}}
                <div style="margin-top:16px; border-top:1px solid #F3F4F6; padding-top:12px;">
                    <table class="ord-totals">
                        <tr>
                            <td class="label">Subtotal</td>
                            <td class="val">{{ format_rp($order->subtotal) }}</td>
                        </tr>
                        @if ((float) $order->discount_amount > 0)
                            <tr>
                                <td class="label" style="color:#DC2626;">Diskon {{ $order->discount_type === 'coin' ? 'Koin' : ($order->discount_type === 'voucher' ? 'Voucher' : 'Manual') }}</td>
                                <td class="val" style="color:#DC2626;">− {{ format_rp($order->discount_amount) }}</td>
                            </tr>
                        @endif
                        @if ($orderOngkir > 0)
                            <tr>
                                <td class="label">Ongkir</td>
                                <td class="val">{{ format_rp($orderOngkir) }}</td>
                            </tr>
                        @endif
                        <tr class="grand-total">
                            <td class="label">Total Pesanan</td>
                            <td class="val">{{ format_rp($order->total) }}</td>
                        </tr>
                        @if ($orderRefunded > 0)
                            <tr>
                                <td class="label" style="color:#B45309;">Dana Dikembalikan</td>
                                <td class="val" style="color:#B45309;">− {{ format_rp($orderRefunded) }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td class="label" style="font-weight:700;">Pembayaran Bersih</td>
                            <td class="val" style="font-weight:700;">{{ format_rp($orderNetPaid) }}</td>
                        </tr>
                        <tr>
                            <td class="label">Fee QRIS</td>
                            <td class="val">{{ format_rp($order->fee_qris) }}</td>
                        </tr>
                        @if ($order->estimasi_co_marketplace)
                            <tr>
                                <td class="label">Estimasi CO Marketplace</td>
                                <td class="val">{{ format_rp($order->estimasi_co_marketplace) }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td class="label" style="font-weight:700;">Tagihan Web</td>
                            <td class="val" style="font-weight:700;">{{ format_rp($order->tagihan_web) }}</td>
                        </tr>
                    </table>
                </div>
            </x-admin.card>

            {{-- 3. RIWAYAT PEMBAYARAN & STATUS --}}
            <x-admin.card title="Riwayat Pembayaran & Status">
                <h3 class="ord-col-title">Pembayaran</h3>
                <div style="overflow-x:auto;">
                    <table style="width:100%; border-collapse:collapse; text-align:left; font-size:13px;">
                        <thead>
                            <tr style="border-bottom:1px solid #E5E7EB; background:#F9FAFB;">
                                <th class="ord-th">Tipe</th>
                                <th class="ord-th">Nominal</th>
                                <th class="ord-th">Bukti</th>
                                <th class="ord-th">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($order->payments as $payment)
                                <tr style="border-bottom:1px solid #F3F4F6;">
                                    <td class="ord-td" style="color:#374151;">{{ $payment->type }}</td>
                                    <td class="ord-td" style="font-weight:600; color:#111827;">{{ format_rp($payment->amount) }}</td>
                                    <td class="ord-td">
                                        @if ($payment->proof_path ?? $payment->file_path ?? null)
                                            <a href="{{ route('office.payment-proofs.show', ['path' => basename($payment->proof_path ?? $payment->file_path)]) }}" target="_blank" style="color:#4F46E5; text-decoration:underline;">Lihat Bukti</a>
                                        @else
                                            <span style="color:#9CA3AF;">—</span>
                                        @endif
                                    </td>
                                    <td class="ord-td"><x-order-status-badge :status="$payment->status === 'verified' ? 'selesai' : ($payment->status === 'rejected' ? 'pembayaran_gagal' : 'menunggu_pembayaran')" /></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" style="padding:20px; text-align:center; color:#9CA3AF;">Belum ada pembayaran.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <h3 class="ord-col-title" style="margin-top:20px;">Perubahan Status</h3>
                <ol style="margin:0; padding-left:16px; border-left:2px solid #E5E7EB; display:flex; flex-direction:column; gap:12px;">
                    @forelse ($order->statusLogs as $log)
                        <x-order-timeline-row :log="$log" variant="admin" :is-last="$loop->last" />
                    @empty
                        <li style="color:#9CA3AF; font-size:13px;">Belum ada perubahan status.</li>
                    @endforelse
                </ol>
            </x-admin.card>

        </x-slot:left>

        {{-- ==========================================================
             KOLOM KANAN: Aksi → Customer → Atribusi → Bukti → Catatan → Pelunasan
             ========================================================== --}}
        <x-slot:right>

            {{-- 1. AKSI ORDER --}}
            <x-admin.card title="Aksi Order">
                <label class="ord-label" for="order-status-note">Catatan perubahan status</label>
                <input type="text" id="order-status-note" name="note" form="order-status-form" maxlength="255"
                       placeholder="Alasan perubahan (opsional)" class="ord-inp" style="height:38px; margin-bottom:10px;">

                <button type="submit" form="order-status-form"
                        style="width:100%; background:#4F46E5; color:#fff; border:none; border-radius:8px; padding:11px 20px; font-size:14px; font-weight:600; cursor:pointer;">
                    Perbarui Order
                </button>

                <form method="POST" action="{{ route('office.orders.destroy', $order->no_order) }}"
                      onsubmit="return confirm('Hapus pesanan {{ $order->no_order }} permanen? Tindakan ini tidak bisa dibatalkan.')"
                      style="margin-top:14px; padding-top:14px; border-top:1px solid #F3F4F6;">
                    @csrf @method('DELETE')
                    <button type="submit" style="width:100%; border-radius:8px; border:1px solid #FCA5A5; background:#FEF2F2; padding:9px 16px; font-size:13px; font-weight:600; color:#DC2626; cursor:pointer;">
                        Hapus Pesanan
                    </button>
                </form>
            </x-admin.card>

            {{-- 2. INFORMASI CUSTOMER --}}
            <x-admin.card title="Informasi Customer">
                <div style="font-size:13px;">
                    <p style="margin:0 0 4px; font-weight:600; color:#111827;">{{ $order->user->name ?? '-' }}</p>
                    @if ($order->user?->email)
                        <p style="margin:0 0 2px; color:#6B7280;">{{ $order->user->email }}</p>
                    @endif
                    @if ($order->user?->no_hp)
                        <p style="margin:0; color:#6B7280;">{{ $order->user->no_hp }}</p>
                    @endif
                    <div style="display:flex; justify-content:space-between; margin-top:12px; padding-top:10px; border-top:1px solid #F3F4F6; color:#6B7280;">
                        <span>Jumlah pesanan</span>
                        <strong style="color:#111827;">{{ $customerStats['orders_count'] }}x</strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; margin-top:6px; color:#6B7280;">
                        <span>Total belanja</span>
                        <strong style="color:#111827;">{{ format_rp($customerStats['total_spent']) }}</strong>
                    </div>
                </div>
            </x-admin.card>

            {{-- 3. ATRIBUSI / ASAL --}}
            <x-admin.card title="Atribusi / Asal">
                <table class="ord-totals">
                    <tr>
                        <td class="label">Sumber</td>
                        <td class="val">{{ $visit['source'] ?: 'Langsung' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Landing Page</td>
                        <td class="val" style="font-size:12px; word-break:break-all;">{{ $visit['landing_page'] ?: '—' }}</td>
                    </tr>
                </table>
            </x-admin.card>

            {{-- 4. BUKTI PEMBAYARAN --}}
            <x-admin.card title="Bukti Pembayaran">
                @if ($proofPayment)
                    <a href="{{ $proofUrl }}" target="_blank" style="display:block; border:1px solid #E5E7EB; border-radius:10px; overflow:hidden; background:#F9FAFB;">
                        <img src="{{ $proofUrl }}" alt="Bukti pembayaran {{ $order->no_order }}"
                             style="display:block; width:100%; max-height:260px; object-fit:contain;">
                    </a>
                    <p style="margin:8px 0 0; font-size:12px; color:#6B7280;">
                        {{ format_rp($proofPayment->amount ?? 0) }} · {{ ucfirst($proofPayment->status) }}
                    </p>
                    @if ($proofPayment->status === 'pending')
                        <div style="display:flex; gap:8px; margin-top:12px;">
                            <form method="POST" action="{{ route('office.payments.verify', [$order->no_order, $proofPayment->id]) }}" style="flex:1;" onsubmit="return confirm('Verifikasi pembayaran ini?')">
                                @csrf
                                <button type="submit" style="width:100%; border-radius:8px; background:#16A34A; border:none; padding:9px 12px; font-size:13px; font-weight:600; color:#FFFFFF; cursor:pointer;">Verifikasi</button>
                            </form>
                            <form method="POST" action="{{ route('office.payments.reject', [$order->no_order, $proofPayment->id]) }}" style="flex:1;" onsubmit="return confirm('Tolak pembayaran ini?')">
                                @csrf
                                <input type="hidden" name="reason" value="Ditolak admin">
                                <button type="submit" style="width:100%; border-radius:8px; border:1px solid #FCA5A5; background:#FEF2F2; padding:9px 12px; font-size:13px; font-weight:600; color:#DC2626; cursor:pointer;">Tolak</button>
                            </form>
                        </div>
                    @endif
                @else
                    <p style="margin:0; font-size:13px; color:#9CA3AF;">Belum ada bukti pembayaran diunggah.</p>
                @endif
            </x-admin.card>

            {{-- 5. CATATAN PESANAN (Admin + Customer) --}}
            <x-admin.card title="Catatan Pesanan">
                <h3 class="ord-col-title">Catatan Admin</h3>
                <form method="POST" action="{{ route('office.orders.admin-note', $order->no_order) }}">
                    @csrf
                    <textarea name="admin_note" rows="3" maxlength="2000" class="ord-inp"
                              placeholder="Catatan internal admin (tidak dikirim ke pembeli)..."
                              style="resize:vertical;">{{ old('admin_note', $order->admin_note) }}</textarea>
                    <button type="submit" style="margin-top:10px; width:100%; border-radius:8px; background:#4F46E5; padding:9px 16px; font-size:13px; font-weight:600; color:#FFFFFF; border:none; cursor:pointer;">
                        Simpan Catatan
                    </button>
                </form>

                <h3 class="ord-col-title" style="margin-top:20px; padding-top:14px; border-top:1px solid #F3F4F6;">Pesan untuk Customer</h3>
                @if ($order->note_to_customer)
                    <div style="margin-bottom:12px; border-radius:8px; border:1px solid #E5E7EB; background:#F9FAFB; padding:12px;">
                        <p style="margin:0; font-size:13px; color:#374151;">{{ $order->note_to_customer }}</p>
                    </div>
                @endif
                <form method="POST" action="{{ route('office.orders.note-to-customer', $order->no_order) }}">
                    @csrf
                    <textarea name="note_to_customer" rows="3" maxlength="1000" required
                              placeholder="Kirim pesan langsung ke customer..." class="ord-inp" style="resize:vertical;">{{ old('note_to_customer', $order->note_to_customer) }}</textarea>
                    <button type="submit" style="margin-top:10px; width:100%; border-radius:8px; border:1px solid #E5E7EB; background:#fff; padding:9px 16px; font-size:13px; font-weight:600; color:#374151; cursor:pointer;">
                        Kirim Pesan
                    </button>
                </form>
            </x-admin.card>

            {{-- 6. CATAT PELUNASAN & DENDA --}}
            <x-admin.card title="Catat Pelunasan & Denda">
                <h3 class="ord-col-title">Pelunasan</h3>
                <form method="POST" action="{{ route('office.orders.settlements', $order->no_order) }}" style="display:flex; gap:8px;">
                    @csrf
                    <input type="number" step="0.01" name="amount" required placeholder="Nominal" class="ord-inp" style="height:38px; flex:1;">
                    <button type="submit" style="height:38px; border-radius:8px; border:1px solid #D1D5DB; background:#FFFFFF; padding:0 14px; font-size:13px; font-weight:600; color:#374151; cursor:pointer;">Catat</button>
                </form>

                <h3 class="ord-col-title" style="margin-top:20px; padding-top:14px; border-top:1px solid #F3F4F6;">Denda &amp; Hangus</h3>
                @if (in_array($order->status, ['hangus', 'menunggu_denda'], true))
                    <div style="display:flex; flex-direction:column; gap:10px;">
                        @if ($order->status === 'hangus')
                            <form method="POST" action="{{ route('office.orders.unlock-penalty', $order->no_order) }}" style="display:flex; gap:8px;">
                                @csrf
                                <input type="number" name="penalty_amount" min="0" placeholder="Nominal denda" class="ord-inp" style="height:38px; flex:1;">
                                <button type="submit" style="height:38px; border-radius:8px; background:#4F46E5; padding:0 12px; font-size:12px; font-weight:600; color:#FFFFFF; border:none; cursor:pointer;">Buka</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('office.orders.hangus-permanent', $order->no_order) }}" onsubmit="return confirm('Tetapkan Hangus Permanen? Tidak dapat dibuka lagi.')">
                            @csrf
                            <button type="submit" style="width:100%; height:38px; border-radius:8px; border:1px solid #FECACA; background:#FEF2F2; font-size:12px; font-weight:600; color:#DC2626; cursor:pointer;">
                                Hangus Permanen
                            </button>
                        </form>
                    </div>
                @else
                    <p style="margin:0; font-size:12.5px; color:#9CA3AF;">Tidak ada denda aktif untuk status pesanan ini.</p>
                @endif
            </x-admin.card>

        </x-slot:right>

    </x-admin.order-layout>
</div>

<script>
    (function () {
        var form = document.querySelector('form[action$="/refund/items"]');
        if (!form) return;

        // Input refund yang kosong di-disabled supaya tidak ikut tervalidasi
        // (controller menolak items.* yang bukan integer >= 1).
        form.addEventListener('submit', function () {
            Array.prototype.forEach.call(form.querySelectorAll('[data-refund-qty]'), function (input) {
                if (!input.value || parseInt(input.value, 10) < 1) {
                    input.disabled = true;
                }
            });
        });
    })();
</script>
@endsection
