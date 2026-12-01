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
        'sedang_dikirim' => ['bg' => '#DBEAFE', 'fg' => '#1E40AF'],
        'sampai_wh_china' => ['bg' => '#DBEAFE', 'fg' => '#1E40AF'],
        'dikirim_ke_indonesia' => ['bg' => '#DBEAFE', 'fg' => '#1E40AF'],
        'bea_cukai' => ['bg' => '#DBEAFE', 'fg' => '#1E40AF'],
        'sampai_wh_indonesia' => ['bg' => '#DBEAFE', 'fg' => '#1E40AF'],
        'menunggu_pelunasan_pengambilan' => ['bg' => '#DBEAFE', 'fg' => '#1E40AF'],
        'selesai' => ['bg' => '#CDE8D4', 'fg' => '#167A3D'],
        'pembayaran_gagal' => ['bg' => '#FEE2E2', 'fg' => '#991B1B'],
        'hangus' => ['bg' => '#FEE2E2', 'fg' => '#991B1B'],
        'hangus_permanen' => ['bg' => '#FEE2E2', 'fg' => '#991B1B'],
        'dana_dikembalikan' => ['bg' => '#FCE7F3', 'fg' => '#9D174D'],
    ];
    $badge = fn ($status) => $badgeStyles[$status] ?? ['bg' => '#F9FAFB', 'fg' => '#555'];
    $bdg = $badge($order->status);

    $orderOngkir = (float) $order->items->sum(fn ($item) => (float) ($item->snapshot?->ongkir_total_idr ?? 0));
    $orderRefunded = (float) $order->refunds()->where('status', \App\Models\Refund::STATUS_COMPLETED)->sum('amount');
    $orderNetPaid = max(0, (float) $order->total - $orderRefunded);

    // Sisa pelunasan (DP): total barang − yang sudah dibayar (DP + settlement + full)
    // − refund tercatat (termasuk refund yang dikredit ke pelunasan).
    $paidVerified = (float) $order->payments->where('status', \App\Models\Payment::STATUS_VERIFIED)
        ->whereIn('type', [\App\Models\Payment::TYPE_DP, \App\Models\Payment::TYPE_SETTLEMENT, \App\Models\Payment::TYPE_FULL])
        ->sum('amount');
    $sisaPelunasan = max(0, (float) $order->total - $paidVerified - $orderRefunded);

    // Nilai refund per baris item (hasil RefundItem — sudah termasuk share diskon).
    $refundedLineByItem = \App\Models\RefundItem::whereIn('order_item_id', $order->items->pluck('id'))
        ->get()->groupBy('order_item_id')->map(fn ($g) => (float) $g->sum('amount'));

    $refundableItems = $order->items->filter(fn ($item) => $item->refundableQty() > 0);
    $proofPayment = $order->payments->sortByDesc('id')->first(fn ($p) => filled($p->file_path));
    $proofUrl = $proofPayment ? route('office.payment-proofs.show', ['path' => basename($proofPayment->file_path)]) : null;

    $statusList = ['menunggu_pembayaran', 'ditahan', 'pembayaran_diterima', 'sedang_diproses', 'sampai_wh_china', 'dikirim_ke_indonesia', 'bea_cukai', 'sampai_wh_indonesia', 'menunggu_pelunasan_pengambilan', 'sedang_dikemas', 'sedang_dikirim', 'selesai', 'pembayaran_gagal', 'dana_dikembalikan', 'hangus', 'hangus_permanen', 'menunggu_denda'];
@endphp

<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- HEADER --}}
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:40px; gap:12px; flex-wrap:wrap;">
        <div>
            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                <h1 style="margin:0; font-size:24px; font-weight:700; color:#26222f;">{{ $order->no_order }}</h1>
                <span style="display:inline-flex; align-items:center; border-radius:9999px; padding:2px 9px; font-size:11px; font-weight:600; background:{{ $bdg['bg'] }}; color:{{ $bdg['fg'] }};">
                    {{ order_status_label($order->status) }}
                </span>
                @if ($order->invoice_number)
                    <span class="ord-mono" style="font-size:11px; color:#757575;">{{ $order->invoice_number }}</span>
                @endif
            </div>
            <p style="margin:4px 0 0; font-size:14px; color:#757575;">Detail pesanan, pembayaran &amp; status</p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="{{ route('orders.invoice', $order->no_order) }}" target="_blank" class="ord-btn ord-btn-secondary">Invoice PDF</a>
            <a href="{{ route('office.orders.packing-list', $order) }}" class="ord-btn ord-btn-secondary">Packing List</a>
        </div>
    </div>

    <x-admin.order-layout>

        {{-- KOLOM KIRI --}}
        <x-slot:left>

            {{-- 1. DETAIL ORDER --}}
            <x-admin.card title="Detail Order">
                <div class="ord-cols-3">
                    <div>
                        <h3 class="ord-col-title">Umum</h3>
                        <div class="ord-field">
                            <label class="ord-label" for="order-tanggal">Tanggal Order</label>
                            <form method="POST" action="{{ route('office.orders.date', $order->no_order) }}" style="display:flex; gap:6px;">
                                @csrf @method('PATCH')
                                <input type="datetime-local" name="tanggal_order" id="order-tanggal" class="ord-inp" style="flex:1; min-width:0;"
                                       value="{{ $order->created_at->format('Y-m-d\TH:i') }}" required>
                                <button type="submit" class="ord-btn ord-btn-secondary ord-btn-sm">Simpan</button>
                            </form>
                            @error('tanggal_order')<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                        </div>
                        <div class="ord-field">
                            <label class="ord-label" for="order-status">Status Order</label>
                            <form id="order-status-form" method="POST" action="{{ route('office.orders.status', $order->no_order) }}">
                                @csrf @method('PATCH')
                                <select name="status" id="order-status" class="ord-inp">
                                    @foreach ($statusList as $status)
                                        <option value="{{ $status }}" @selected($order->status === $status)>{{ order_status_label($status) }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </div>
                        <div class="ord-field">
                            <label class="ord-label">Pelanggan</label>
                            <input type="text" readonly class="ord-inp" value="{{ $order->user->name ?? '-' }}">
                        </div>
                    </div>

                    <div>
                        <h3 class="ord-col-title">Catatan Pembeli</h3>
                        <div class="ord-field">
                            <textarea rows="5" readonly class="ord-inp" placeholder="Tidak ada catatan pembeli...">{{ $order->customer_note }}</textarea>
                        </div>
                    </div>

                    <div>
                        <h3 class="ord-col-title">Pengiriman</h3>
                        <div class="ord-field">
                            <label class="ord-label">Alamat &amp; Kontak</label>
                            <textarea rows="3" readonly class="ord-inp">{{ $order->shipping_address ?? ($order->user->alamat ?? '-') }}</textarea>
                        </div>
                        <div class="ord-field">
                            <label class="ord-label">No HP</label>
                            <input type="text" readonly class="ord-inp" value="{{ $order->shipping_phone ?? ($order->user->no_hp ?? '-') }}">
                        </div>
                        <form method="POST" action="{{ route('office.orders.pull-address', $order->no_order) }}"
                              data-confirm="Tarik alamat & No HP terbaru dari profil pelanggan ke pesanan ini?"
                              style="margin-top:6px;">
                            @csrf
                            <button type="submit" class="ord-btn ord-btn-secondary ord-btn-sm"
                                    title="Menarik alamat & No HP terverifikasi dari profil customer">
                                <i class="bi bi-cloud-download"></i> Tarik dari Profil
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Info customer & atribusi (alur WooCommerce: digabung di detail) --}}
                <hr class="ord-divider" style="margin:16px 0;">
                <div class="ord-cols-2">
                    <div>
                        <h3 class="ord-col-title">Informasi Pelanggan</h3>
                        <dl style="margin:0;">
                            @if ($order->user?->email)
                                <div class="ord-kv"><dt>Email</dt><dd style="font-weight:500;">{{ $order->user->email }}</dd></div>
                            @endif
                            <div class="ord-kv"><dt>Jumlah pesanan</dt><dd>{{ $customerStats['orders_count'] }}x</dd></div>
                            <div class="ord-kv"><dt>Total belanja</dt><dd>{{ format_rp($customerStats['total_spent']) }}</dd></div>
                        </dl>
                        {{-- PRD 18.2: tombol WA kontekstual per status barang (logika di OrderController). --}}
                        @if ($waAction ?? null)
                            <a href="https://wa.me/{{ $waAction['digits'] }}?text={{ rawurlencode($waAction['text']) }}" target="_blank" rel="noopener"
                               class="ord-btn ord-btn-primary" style="margin-top:10px;">
                                <i class="bi bi-whatsapp"></i> {{ $waAction['label'] }}
                            </a>
                        @endif
                    </div>
                    <div>
                        <h3 class="ord-col-title">Atribusi / Asal</h3>
                        <dl style="margin:0;">
                            <div class="ord-kv"><dt>Sumber</dt><dd>{{ $visit['source'] ?: 'Langsung' }}</dd></div>
                            <div class="ord-kv"><dt>Landing Page</dt><dd style="font-weight:500; font-size:11.5px; max-width:220px;">{{ $visit['landing_page'] ?: '—' }}</dd></div>
                        </dl>
                    </div>
                </div>
            </x-admin.card>

            {{-- 2. ITEM PESANAN + RINGKASAN BIAYA --}}
            <x-admin.card title="Item Pesanan">
                <div style="overflow-x:auto;">
                    <table class="ord-table">
                        <thead>
                            <tr>
                                <th class="ord-th" style="width:56px;">Gambar</th>
                                <th class="ord-th">Item</th>
                                <th class="ord-th ord-td-num">Harga</th>
                                <th class="ord-th" style="text-align:center; width:76px;">Qty</th>
                                <th class="ord-th ord-td-num">Total</th>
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
                                <tr>
                                    <td class="ord-td">
                                        @if ($thumb)
                                            <img src="{{ \Illuminate\Support\Facades\Storage::url($thumb) }}" alt="{{ $item->snapshot->product_name }}"
                                                 class="inj-thumb" style="display:block;">
                                        @else
                                            <div class="inj-thumb-empty"><i class="bi bi-image"></i></div>
                                        @endif
                                    </td>
                                    <td class="ord-td">
                                        <p style="margin:0; font-size:13px; font-weight:600; color:#26222f;">{{ $item->snapshot->product_name }}</p>
                                        @if ($item->snapshot->variant_name)
                                            <p style="margin:1px 0 0; font-size:11.5px; color:#757575;">{{ $item->snapshot->variant_name }}</p>
                                        @endif
                                        <p class="ord-mono" style="margin:1px 0 0; font-size:10px; color:#757575;">
                                            SKU: {{ $item->snapshot->variant_sku ?: ($item->snapshot->product_sku ?: '—') }}
                                        </p>
                                        @if ($item->snapshot->store_name)
                                            <p class="ord-mono" style="margin:0; font-size:10px; color:#757575;">Store: {{ $item->snapshot->store_name }}</p>
                                        @endif
                                    </td>
                                    <td class="ord-td ord-td-num" style="color:#555;">
                                        @if ($basePrice > $finalPrice)
                                            <div style="font-size:11px; color:#757575; text-decoration:line-through;">{{ format_rp($basePrice) }}</div>
                                        @endif
                                        <div>{{ format_rp($finalPrice) }}</div>
                                    </td>
                                    <td class="ord-td" style="text-align:center; color:#555; font-weight:600;">
                                        {{ $snapQty }}
                                        @if ($item->refunded_qty > 0)
                                            <del style="color:#9E2B25; margin-left:3px;">−{{ $item->refunded_qty }}</del>
                                        @endif
                                    </td>
                                    <td class="ord-td ord-td-num">
                                        @if ($lineDiscount > 0)
                                            <div style="font-size:11px; color:#757575; text-decoration:line-through;">{{ format_rp($basePrice * $snapQty) }}</div>
                                            <div style="font-size:11px; color:#9E2B25;">− {{ format_rp($lineDiscount) }}</div>
                                        @endif
                                        <div style="font-weight:600; color:#26222f;">{{ format_rp($item->snapshot->subtotal) }}</div>
                                        @if ($item->refunded_qty > 0 && ($refundedLineByItem[$item->id] ?? 0) > 0)
                                            {{-- Ala WooCommerce (#321): total baris dicoret + refund di bawahnya. --}}
                                            <div style="font-size:11px; color:#9E2B25;">− {{ format_rp($refundedLineByItem[$item->id]) }} (direfund)</div>
                                            <div style="font-size:11px; color:#757575; text-decoration:line-through;">{{ format_rp($item->snapshot->subtotal) }}</div>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="5" style="padding:0 10px 8px;">
                                        <details style="border:1px solid #ddd; border-radius:8px; background:#F9FAFB;">
                                            <summary class="ord-mono" style="cursor:pointer; padding:5px 10px; font-size:10px; font-weight:600; color:#757575;">
                                                Detail Ongkir &amp; Harga
                                            </summary>
                                            <div style="border-top:1px solid #ddd; background:#fff; padding:8px 12px;">
                                                <dl class="ord-mono" style="margin:0; display:flex; flex-direction:column; gap:3px; font-size:11px;">
                                                    <div style="display:flex; justify-content:space-between;"><dt style="color:#757575;">Berat</dt><dd style="margin:0; color:#26222f;">{{ number_format($item->snapshot->weight_gram ?? 0) }} gram</dd></div>
                                                    <div style="display:flex; justify-content:space-between;"><dt style="color:#757575;">Ongkir Lokal CN</dt><dd style="margin:0; color:#26222f;">{{ $item->snapshot->ongkir_lokal_cn_idr ? format_rp($item->snapshot->ongkir_lokal_cn_idr) : '—' }}</dd></div>
                                                    <div style="display:flex; justify-content:space-between;"><dt style="color:#757575;">Ongkir CN-BTM</dt><dd style="margin:0; color:#26222f;">{{ $item->snapshot->ongkir_cn_btm_idr ? format_rp($item->snapshot->ongkir_cn_btm_idr) : '—' }}</dd></div>
                                                    <div style="display:flex; justify-content:space-between;"><dt style="color:#757575;">Ongkir BTM-JKT</dt><dd style="margin:0; color:#26222f;">{{ $item->snapshot->ongkir_btm_jkt_idr ? format_rp($item->snapshot->ongkir_btm_jkt_idr) : '—' }}</dd></div>
                                                    <div style="display:flex; justify-content:space-between; border-top:1px solid #ddd; padding-top:3px; font-weight:700;"><dt style="color:#26222f;">Total Ongkir</dt><dd style="margin:0; color:#26222f;">{{ $item->snapshot->ongkir_total_idr ? format_rp($item->snapshot->ongkir_total_idr) : '—' }}</dd></div>
                                                </dl>
                                            </div>
                                        </details>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Pengembalian Dana --}}
                @if ($refundableItems->isNotEmpty())
                    <details style="margin-top:12px;">
                        <summary class="ord-btn ord-btn-secondary ord-btn-sm" style="display:inline-flex;">
                            <i class="bi bi-arrow-counterclockwise"></i> Pengembalian Dana
                        </summary>
                        <form method="POST" action="{{ route('office.orders.refund.items', $order) }}" style="margin-top:10px;">
                            @csrf
                            @if ($errors->any())
                                <p style="margin:0 0 8px; font-size:12.5px; color:#9E2B25;">{{ $errors->first() }}</p>
                            @endif
                            <table class="ord-table">
                                <thead>
                                    <tr>
                                        <th class="ord-th">Item</th>
                                        <th class="ord-th" style="width:80px; text-align:center;">Sisa</th>
                                        <th class="ord-th" style="width:110px;">Refund Qty</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($refundableItems as $item)
                                        <tr>
                                            <td class="ord-td">{{ $item->snapshot->product_name }}</td>
                                            <td class="ord-td" style="text-align:center;">{{ $item->refundableQty() }}</td>
                                            <td class="ord-td">
                                                <input type="number" name="items[{{ $item->id }}]" min="1" max="{{ $item->refundableQty() }}"
                                                       placeholder="0" class="ord-inp ord-inp-sm ord-num" data-refund-qty>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <div style="display:flex; gap:8px; margin-top:10px; flex-wrap:wrap;">
                                <input type="text" name="reason" maxlength="500" placeholder="Alasan refund (opsional)" class="ord-inp" style="flex:1; min-width:200px;">
                                <button type="submit" class="ord-btn ord-btn-primary">Proses Refund</button>
                            </div>
                        </form>
                    </details>
                @endif

                {{-- Ringkasan Biaya --}}
                <div style="margin-top:12px; border-top:1px solid #F9FAFB; padding-top:10px;">
                    <table class="ord-totals">
                        <tr>
                            <td class="label">Subtotal</td>
                            <td class="val">{{ format_rp($order->subtotal) }}</td>
                        </tr>
                        @if ((float) $order->discount_amount > 0)
                            <tr>
                                <td class="label" style="color:#9E2B25;">Diskon {{ $order->discount_type === 'coin' ? 'Koin' : ($order->discount_type === 'voucher' ? 'Voucher' : 'Manual') }}</td>
                                <td class="val" style="color:#9E2B25;">− {{ format_rp($order->discount_amount) }}</td>
                            </tr>
                            @if ($order->discount_type === 'coin')
                                <tr>
                                    <td class="label">Koin Ditukarkan</td>
                                    <td class="val">{{ number_format((float) $order->coin_spent, 0, ',', '.') }} koin</td>
                                </tr>
                            @elseif ($order->discount_type === 'voucher')
                                <tr>
                                    <td class="label">Kode Voucher</td>
                                    <td class="val ord-mono">{{ $order->userVoucher?->voucher?->code ?? '—' }}</td>
                                </tr>
                            @endif
                        @endif
                        @if ($orderOngkir > 0)
                            <tr>
                                <td class="label">Ongkir</td>
                                <td class="val">{{ format_rp($orderOngkir) }}</td>
                            </tr>
                        @endif
                        <tr class="grand-total">
                            <td class="label" style="color:#26222f;">Total Pesanan</td>
                            <td class="val">{{ format_rp($order->total) }}</td>
                        </tr>
                        @if ($orderRefunded > 0)
                            <tr>
                                <td class="label" style="color:#92400E;">Dana Dikembalikan</td>
                                <td class="val" style="color:#92400E;">− {{ format_rp($orderRefunded) }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td class="label" style="font-weight:700; color:#26222f;">Pembayaran Bersih</td>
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
                            <td class="label" style="font-weight:700; color:#26222f;">Tagihan Web</td>
                            <td class="val" style="font-weight:700;">{{ format_rp($order->tagihan_web) }}</td>
                        </tr>
                        @if ($order->scheme === 'dp')
                            <tr>
                                <td class="label">Sudah Dibayar</td>
                                <td class="val">{{ format_rp($paidVerified) }}</td>
                            </tr>
                            <tr>
                                <td class="label" style="font-weight:700; color:#26222f;">Sisa Pelunasan</td>
                                <td class="val" style="font-weight:700;">{{ format_rp($sisaPelunasan) }}</td>
                            </tr>
                        @endif
                    </table>
                </div>
            </x-admin.card>

            {{-- 3. RIWAYAT PEMBAYARAN & STATUS --}}
            <x-admin.card title="Riwayat Pembayaran & Status">
                <h3 class="ord-col-title">Pembayaran</h3>
                <div style="overflow-x:auto;">
                    <table class="ord-table">
                        <thead>
                            <tr>
                                <th class="ord-th">Tipe</th>
                                <th class="ord-th ord-td-num">Nominal</th>
                                <th class="ord-th">Bukti</th>
                                <th class="ord-th">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($order->payments as $payment)
                                <tr>
                                    <td class="ord-td" style="color:#555;">{{ ucfirst($payment->type) }}</td>
                                    <td class="ord-td ord-td-num" style="color:#26222f;">{{ format_rp($payment->amount) }}</td>
                                    <td class="ord-td">
                                        @if ($payment->proof_path ?? $payment->file_path ?? null)
                                            <a href="{{ route('office.payment-proofs.show', ['path' => basename($payment->proof_path ?? $payment->file_path)]) }}" target="_blank" style="color:#26222f; text-decoration:underline; font-size:12.5px;">Lihat Bukti</a>
                                        @else
                                            <span style="color:#757575;">—</span>
                                        @endif
                                    </td>
                                    <td class="ord-td"><x-order-status-badge :status="$payment->status === 'verified' ? 'selesai' : ($payment->status === 'rejected' ? 'pembayaran_gagal' : 'menunggu_pembayaran')" /></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="ord-td" style="text-align:center; color:#757575;">Belum ada pembayaran.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <h3 class="ord-subhead">Perubahan Status</h3>
                <ol style="margin:0; padding-left:14px; border-left:2px solid #ddd; display:flex; flex-direction:column; gap:10px;">
                    @forelse ($order->statusLogs as $log)
                        <x-order-timeline-row :log="$log" variant="admin" :is-last="$loop->last" />
                    @empty
                        <li style="color:#757575; font-size:12.5px;">Belum ada perubahan status.</li>
                    @endforelse
                </ol>
            </x-admin.card>

        </x-slot:left>

        {{-- KOLOM KANAN --}}
        <x-slot:right>

            {{-- 1. AKSI ORDER --}}
            <x-admin.card title="Aksi Order">
                <div class="ord-field">
                    <label class="ord-label" for="order-status-note">Catatan perubahan</label>
                    <input type="text" id="order-status-note" name="note" form="order-status-form" maxlength="255"
                           placeholder="Alasan perubahan (opsional)" class="ord-inp">
                </div>
                <button type="submit" form="order-status-form" class="ord-btn ord-btn-primary ord-btn-block">
                    Perbarui Order
                </button>
                <hr class="ord-divider">
                <form method="POST" action="{{ route('office.orders.destroy', $order->no_order) }}"
                      data-confirm="Hapus pesanan {{ $order->no_order }} permanen? Tindakan ini tidak bisa dibatalkan.">
                    @csrf @method('DELETE')
                    <button type="submit" class="ord-btn ord-btn-danger ord-btn-block">Hapus Pesanan</button>
                </form>
            </x-admin.card>

            {{-- 2. BUKTI PEMBAYARAN --}}
            <x-admin.card title="Bukti Pembayaran">
                @if ($proofPayment)
                    <a href="{{ $proofUrl }}" target="_blank" style="display:block; border:1px solid #ddd; border-radius:8px; overflow:hidden; background:#F9FAFB;">
                        <img src="{{ $proofUrl }}" alt="Bukti pembayaran {{ $order->no_order }}"
                             style="display:block; width:100%; max-height:220px; object-fit:contain;">
                    </a>
                    <p style="margin:6px 0 0; font-size:11.5px; color:#757575;">
                        {{ format_rp($proofPayment->amount ?? 0) }} · {{ ucfirst($proofPayment->status) }}
                    </p>
                    @if ($proofPayment->status === 'pending')
                        <div style="display:flex; gap:8px; margin-top:10px;">
                            <form method="POST" action="{{ route('office.payments.verify', [$order->no_order, $proofPayment->id]) }}" style="flex:1;" data-confirm="Verifikasi pembayaran ini?">
                                @csrf
                                <button type="submit" class="ord-btn ord-btn-block" style="background:#167A3D; border-color:#167A3D; color:#fff;">Verifikasi</button>
                            </form>
                            <form method="POST" action="{{ route('office.payments.reject', [$order->no_order, $proofPayment->id]) }}" style="flex:1;" data-confirm="Tolak pembayaran ini?">
                                @csrf
                                <input type="hidden" name="reason" value="Ditolak admin">
                                <button type="submit" class="ord-btn ord-btn-danger ord-btn-block">Tolak</button>
                            </form>
                        </div>
                    @endif
                @else
                    <p class="ord-empty">Belum ada bukti pembayaran diunggah.</p>
                @endif
            </x-admin.card>

            {{-- 3. CATAT PELUNASAN & DENDA --}}
            {{-- 3. PELUNASAN & DENDA (nominal turunan — alur marketplace) --}}
            @php
                $paidVerified = (float) $order->payments()->where('status', \App\Models\Payment::STATUS_VERIFIED)->sum('amount');
                $sisaPelunasan = max(0, (float) $order->total - $paidVerified);
                $penalty = app(\App\Services\Order\LatePenaltyService::class);
            @endphp
            <x-admin.card title="Pelunasan & Denda">
                <h3 class="ord-col-title">Pelunasan</h3>
                <dl style="margin:0;">
                    <div class="ord-kv"><dt>Pembayaran (Web)</dt><dd class="ord-mono">{{ format_rp($paidVerified) }}</dd></div>
                    <div class="ord-kv"><dt>Pelunasan · {{ ucfirst($order->platform) }} (di marketplace)</dt><dd class="ord-mono">{{ format_rp($sisaPelunasan) }}</dd></div>
                </dl>
                @if ($sisaPelunasan > 0)
                    <form method="POST" action="{{ route('office.orders.settlements', $order->no_order) }}" style="margin-top:10px;">
                        @csrf
                        <button type="submit" class="ord-btn ord-btn-primary ord-btn-block"
                                data-confirm="Tandai pelunasan {{ format_rp($sisaPelunasan) }} diterima di {{ ucfirst($order->platform) }}?">
                            Tandai Pelunasan Diterima
                        </button>
                    </form>
                @else
                    <p class="ord-empty" style="margin-top:8px; color:#167A3D;">Pelunasan diterima — order lunas.</p>
                @endif

                <h3 class="ord-subhead">Denda &amp; Hangus</h3>
                @if ($order->status === 'hangus')
                    <dl style="margin:0 0 8px;">
                        <div class="ord-kv"><dt>Denda berjalan</dt><dd class="ord-mono" style="color:#92400E;">{{ format_rp($penalty->calculate($order)) }}</dd></div>
                        <div class="ord-kv"><dt>Hitungan</dt><dd style="font-weight:500;">{{ $penalty->days($order) }} hari × {{ format_rp($penalty->perDay()) }}</dd></div>
                    </dl>
                    <div class="ord-stack-sm">
                        <form method="POST" action="{{ route('office.orders.unlock-penalty', $order->no_order) }}">
                            @csrf
                            <button type="submit" class="ord-btn ord-btn-primary ord-btn-block"
                                    data-confirm="Pelanggan mau ambil kembali barang? Denda {{ format_rp($penalty->calculate($order)) }} dibekukan, pelanggan punya {{ setting('late_penalty_pay_hours', 24) }} jam untuk bayar.">
                                Pelanggan Ambil Kembali — Tebus via Denda
                            </button>
                        </form>
                        <form method="POST" action="{{ route('office.orders.hangus-permanent', $order->no_order) }}" data-confirm="Tetapkan Hangus Permanen? Tidak dapat dibuka lagi.">
                            @csrf
                            <button type="submit" class="ord-btn ord-btn-danger ord-btn-block">Hangus Permanen</button>
                        </form>
                    </div>
                @elseif ($order->status === 'menunggu_denda')
                    <dl style="margin:0 0 8px;">
                        <div class="ord-kv"><dt>Denda dibekukan</dt><dd class="ord-mono" style="color:#92400E;">{{ format_rp($order->penalty_amount ?? 0) }}</dd></div>
                        <div class="ord-kv"><dt>Batas bayar</dt><dd style="font-weight:500;">{{ $order->penalty_deadline_at?->translatedFormat('d M Y, H:i') ?? '—' }}</dd></div>
                    </dl>
                    <p class="ord-empty">Pelanggan unggah bukti denda di web; lewat batas waktu, sistem otomatis mengembalikan status ke Hangus.</p>
                @else
                    <p class="ord-empty">Tidak ada denda aktif untuk status pesanan ini.</p>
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
