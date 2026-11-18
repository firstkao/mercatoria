@extends('admin.layouts.admin')

@section('title', 'Order '.$order->no_order)

@section('content')
<style>
    /* ── Layout Grid Ala WooCommerce Admin (Plek Ketiplek Inject) ── */
    .ord-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 300px;
        gap: 24px;
        align-items: start;
    }
    @media (max-width: 1100px) {
        .ord-layout { grid-template-columns: minmax(0, 1fr); }
    }

    /* 3 Kolom Detail Order di dalam Card (Sama persis seperti Inject) */
    .ord-order-cols {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 24px;
    }
    @media (max-width: 1100px) {
        .ord-order-cols { grid-template-columns: minmax(0, 1fr); gap: 18px; }
    }

    .ord-card {
        background: #fff;
        border: 1px solid #F3F4F6;
        border-radius: 16px;
        padding: 20px;
        box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        margin-bottom: 24px;
    }
    .ord-card:last-child { margin-bottom: 0; }
    
    .ord-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-bottom: 14px;
        margin-bottom: 16px;
        border-bottom: 1px solid #F3F4F6;
    }
    .ord-card-header h2 {
        margin: 0;
        font-size: 16px;
        font-weight: 600;
        color: #111827;
    }

    .ord-col-title {
        margin: 0 0 14px;
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
        color: #4F46E5;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .ord-field { margin-bottom: 14px; }
    .ord-field:last-child { margin-bottom: 0; }
    .ord-label {
        display: block;
        font-size: 13px;
        font-weight: 500;
        color: #374151;
        margin-bottom: 6px;
    }

    .ord-th { padding: 10px 12px; text-align: left; font-size: 11px; font-weight: 600; color: #6B7280; text-transform: uppercase; letter-spacing: .02em; }
    .ord-td { padding: 10px 12px; vertical-align: top; border-bottom: 1px solid #F3F4F6; }

    .ord-inp { width: 100%; border: 1px solid #E5E7EB; border-radius: 8px; padding: 8px 10px; font-size: 13px; box-sizing: border-box; color: #111827; background: #fff; }
    .ord-inp:focus { outline: none; border-color: #4F46E5; box-shadow: 0 0 0 3px rgba(79,70,229,0.12); }
</style>

<div style="background:#F8F9FA; min-height:100vh; padding:24px;">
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
    @endphp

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

    {{-- STRUKTUR GRID 2 KOLOM UTAMA --}}
    <div class="ord-layout">

        {{-- ==========================================================
             KOLOM KIRI (Konten & Data Utama)
             ========================================================== --}}
        <div style="display:flex; flex-direction:column; gap:24px;">

            {{-- METABOX 1: Detail Order (3 Kolom ala Inject: Umum, Catatan Pembeli, Pengiriman) --}}
            <div class="ord-card">
                <div class="ord-card-header">
                    <h2>Detail Order</h2>
                </div>

                <div class="ord-order-cols">
                    {{-- Kolom 1: Umum --}}
                    <div>
                        <h3 class="ord-col-title">Umum</h3>
                        <div class="ord-field">
                            <label class="ord-label">Tanggal Order</label>
                            <input type="text" readonly class="ord-inp" value="{{ $order->created_at->format('d M Y, H:i') }}" style="background:#F9FAFB; color:#6B7280; cursor:not-allowed;">
                        </div>
                        <div class="ord-field">
                            <label class="ord-label">Status Saat Ini</label>
                            <input type="text" readonly class="ord-inp" value="{{ order_status_label($order->status) }}" style="background:#F9FAFB; color:#6B7280; cursor:not-allowed;">
                        </div>
                        <div class="ord-field">
                            <label class="ord-label">Customer</label>
                            <input type="text" readonly class="ord-inp" value="{{ $order->user->name ?? '-' }}" style="background:#F9FAFB; color:#6B7280; cursor:not-allowed;">
                        </div>
                    </div>

                    {{-- Kolom 2: Catatan Pembeli --}}
                    <div>
                        <h3 class="ord-col-title"><span>Catatan Pembeli</span></h3>
                        <div class="ord-field">
                            <textarea rows="6" readonly class="ord-inp" placeholder="Tidak ada catatan pembeli..." style="background:#F9FAFB; color:#6B7280; cursor:not-allowed; resize:none;">{{ $order->customer_note }}</textarea>
                        </div>
                    </div>

                    {{-- Kolom 3: Alamat Pengiriman --}}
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
            </div>

            {{-- METABOX 2: Item Pesanan (Snapshot) --}}
            <div class="ord-card">
                <div class="ord-card-header">
                    <h2>Item Pesanan (Snapshot)</h2>
                </div>
                <div style="overflow-x:auto;">
                    <table style="width:100%; font-size:13px; border-collapse:collapse;">
                        <thead>
                            <tr style="background:#F9FAFB; border-bottom:1px solid #F3F4F6;">
                                <th class="ord-th">Item</th>
                                <th class="ord-th">Qty</th>
                                <th class="ord-th">Harga</th>
                                <th class="ord-th" style="text-align:right;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr style="border-bottom:1px solid #F3F4F6;">
                                    <td class="ord-td">
                                        <p style="margin:0 0 2px; font-weight:600; color:#111827;">{{ $item->snapshot->product_name }}</p>
                                        @if ($item->snapshot->variant_name)
                                            <p style="margin:0 0 2px; font-size:12px; color:#6B7280;">Varian: {{ $item->snapshot->variant_name }}</p>
                                        @endif
                                        @if ($item->snapshot->store_name)
                                            <p style="margin:0; font-family:monospace; font-size:10px; color:#9CA3AF;">Store: {{ $item->snapshot->store_name }}</p>
                                        @endif
                                    </td>
                                    <td class="ord-td" style="color:#374151;">{{ $item->snapshot->qty }}</td>
                                    <td class="ord-td" style="color:#374151;">{{ format_rp($item->snapshot->final_price) }}</td>
                                    <td class="ord-td" style="text-align:right; font-weight:600; color:#111827;">{{ format_rp($item->snapshot->subtotal) }}</td>
                                </tr>
                                <tr>
                                    <td colspan="4" style="padding:0 12px 12px 12px;">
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
            </div>

            {{-- METABOX 3: Ringkasan Biaya --}}
            <div class="ord-card">
                <div class="ord-card-header">
                    <h2>Ringkasan Biaya</h2>
                </div>
                <dl style="margin:0; display:flex; flex-direction:column; gap:8px; font-size:14px;">
                    <div style="display:flex; justify-content:space-between; border-bottom:1px solid #F3F4F6; padding-bottom:6px;"><dt style="color:#6B7280;">Subtotal</dt><dd style="margin:0; color:#111827;">{{ format_rp($order->subtotal) }}</dd></div>
                    @if ((float) $order->discount_amount > 0)
                        <div style="display:flex; justify-content:space-between; border-bottom:1px solid #F3F4F6; padding-bottom:6px; color:#DC2626;">
                            <dt>Diskon {{ $order->discount_type === 'coin' ? 'Koin' : 'Voucher' }}</dt>
                            <dd style="margin:0;">- {{ format_rp($order->discount_amount) }}</dd>
                        </div>
                    @endif
                    <div style="display:flex; justify-content:space-between; border-bottom:1px solid #F3F4F6; padding-bottom:6px;"><dt style="color:#6B7280;">Fee QRIS</dt><dd style="margin:0; color:#111827;">{{ format_rp($order->fee_qris) }}</dd></div>
                    @if ($order->estimasi_co_marketplace)
                        <div style="display:flex; justify-content:space-between; border-bottom:1px solid #F3F4F6; padding-bottom:6px;"><dt style="color:#6B7280;">Estimasi CO Marketplace</dt><dd style="margin:0; color:#111827;">{{ format_rp($order->estimasi_co_marketplace) }}</dd></div>
                    @endif
                    <div style="display:flex; justify-content:space-between; border-bottom:1px solid #F3F4F6; padding-bottom:6px; font-weight:600;"><dt style="color:#111827;">Total</dt><dd style="margin:0; color:#111827;">{{ format_rp($order->total) }}</dd></div>
                    <div style="display:flex; justify-content:space-between; padding-top:2px; font-size:16px; font-weight:700;"><dt style="color:#111827;">Tagihan Web</dt><dd style="margin:0; color:#111827;">{{ format_rp($order->tagihan_web) }}</dd></div>
                </dl>
            </div>

            {{-- METABOX 4: Riwayat Pembayaran --}}
            <div class="ord-card">
                <div class="ord-card-header">
                    <h2>Riwayat Pembayaran</h2>
                </div>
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
            </div>

            {{-- METABOX 5: Pesan untuk Customer --}}
            <div class="ord-card">
                <div class="ord-card-header">
                    <h2>Pesan untuk Customer</h2>
                </div>
                @if ($order->note_to_customer)
                    <div style="margin-bottom:14px; border-radius:8px; border:1px solid #E5E7EB; background:#F9FAFB; padding:14px;">
                        <p style="margin:0; font-size:13px; color:#374151;">{{ $order->note_to_customer }}</p>
                    </div>
                @endif
                <form method="POST" action="{{ route('office.orders.note-to-customer', $order->no_order) }}">
                    @csrf
                    <textarea name="note_to_customer" rows="3" maxlength="1000" required
                              placeholder="Kirim pesan langsung ke customer..." class="ord-inp" style="resize:vertical;">{{ old('note_to_customer', $order->note_to_customer) }}</textarea>
                    <button type="submit" style="margin-top:10px; border-radius:8px; background:#4F46E5; padding:8px 16px; font-size:13px; font-weight:600; color:#FFFFFF; border:none; cursor:pointer;">Kirim Pesan</button>
                </form>
            </div>

            {{-- METABOX 6: Riwayat Status (Timeline) --}}
            <div class="ord-card">
                <div class="ord-card-header">
                    <h2>Riwayat Status</h2>
                </div>
                <ol style="margin:0; padding-left:16px; border-left:2px solid #E5E7EB; display:flex; flex-direction:column; gap:12px;">
                    @foreach ($order->statusLogs as $log)
                        <x-order-timeline-row :log="$log" variant="admin" :is-last="$loop->last" />
                    @endforeach
                </ol>
            </div>

        </div>

        {{-- ==========================================================
             KOLOM KANAN / SIDEBAR (Meta-box ala WooCommerce)
             ========================================================== --}}
        <aside style="display:flex; flex-direction:column; gap:24px;">

            {{-- A. Ubah Status Order --}}
            <div class="ord-card">
                <div class="ord-card-header">
                    <h2>Ubah Status Order</h2>
                </div>
                <form method="POST" action="{{ route('office.orders.status', $order->no_order) }}" style="display:flex; flex-direction:column; gap:12px;">
                    @csrf @method('PATCH')
                    <select name="status" class="ord-inp" style="height:40px;">
                        @foreach (['menunggu_pembayaran', 'ditahan', 'pembayaran_diterima', 'sedang_diproses', 'sampai_wh_china', 'dikirim_ke_indonesia', 'bea_cukai', 'sampai_wh_indonesia', 'menunggu_pelunasan_pengambilan', 'sedang_dikemas', 'selesai', 'pembayaran_gagal', 'dana_dikembalikan', 'hangus', 'hangus_permanen', 'menunggu_denda'] as $status)
                            <option value="{{ $status }}" @selected($order->status === $status)>{{ order_status_label($status) }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="note" placeholder="Alasan perubahan (opsional)" maxlength="255" class="ord-inp" style="height:40px;">
                    <button type="submit" style="width:100%; border-radius:8px; background:#4F46E5; padding:10px 16px; font-size:13px; font-weight:600; color:#FFFFFF; border:none; cursor:pointer;">Simpan Status</button>
                </form>

                <form method="POST" action="{{ route('office.orders.destroy', $order->no_order) }}"
                      onsubmit="return confirm('Hapus pesanan {{ $order->no_order }} permanen? Tindakan ini tidak bisa dibatalkan.')"
                      style="margin-top:14px; padding-top:14px; border-top:1px solid #F3F4F6;">
                    @csrf @method('DELETE')
                    <button type="submit" style="width:100%; border-radius:8px; border:1px solid #FCA5A5; background:#FEF2F2; padding:9px 16px; font-size:13px; font-weight:600; color:#DC2626; cursor:pointer;">
                        Hapus Pesanan
                    </button>
                </form>
            </div>

            {{-- B. Catatan Admin (internal) --}}
            <div class="ord-card">
                <div class="ord-card-header">
                    <h2>Catatan Admin</h2>
                </div>
                <form method="POST" action="{{ route('office.orders.admin-note', $order->no_order) }}">
                    @csrf
                    <textarea name="admin_note" rows="4" maxlength="2000" class="ord-inp"
                              placeholder="Catatan internal admin (tidak dikirim ke pembeli)..."
                              style="resize:vertical;">{{ old('admin_note', $order->admin_note) }}</textarea>
                    <button type="submit" style="margin-top:10px; width:100%; border-radius:8px; background:#4F46E5; padding:9px 16px; font-size:13px; font-weight:600; color:#FFFFFF; border:none; cursor:pointer;">
                        Simpan Catatan
                    </button>
                </form>
            </div>

            {{-- C. Bukti Pembayaran --}}
            @php
                $proofPayment = $order->payments->sortByDesc('id')->first(fn ($p) => filled($p->file_path));
            @endphp
            @if ($proofPayment)
                @php $proofUrl = route('office.payment-proofs.show', ['path' => basename($proofPayment->file_path)]); @endphp
                <div class="ord-card">
                    <div class="ord-card-header">
                        <h2>Bukti Pembayaran</h2>
                    </div>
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
                </div>
            @endif

            {{-- D. Informasi Customer --}}
            <div class="ord-card">
                <div class="ord-card-header">
                    <h2>Informasi Customer</h2>
                </div>
                <div style="font-size:13px;">
                    <p style="margin:0 0 4px; font-weight:600; color:#111827;">{{ $order->user->name ?? '-' }}</p>
                    @if ($order->user?->email)
                        <p style="margin:0 0 2px; color:#6B7280;">{{ $order->user->email }}</p>
                    @endif
                    @if ($order->user?->no_hp)
                        <p style="margin:0; color:#6B7280;">{{ $order->user->no_hp }}</p>
                    @endif
                    @if ($order->user)
                        <div style="margin-top:12px; padding-top:10px; border-top:1px solid #F3F4F6; color:#9CA3AF; font-family:monospace; font-size:10px; text-transform:uppercase;">
                            Total Pesanan User: {{ $order->user->orders()->count() }}x
                        </div>
                    @endif
                </div>
            </div>

            {{-- C. Catat Pelunasan --}}
            <div class="ord-card">
                <div class="ord-card-header">
                    <h2>Catat Pelunasan</h2>
                </div>
                <form method="POST" action="{{ route('office.orders.settlements', $order->no_order) }}" style="display:flex; gap:8px;">
                    @csrf
                    <input type="number" step="0.01" name="amount" required placeholder="Nominal" class="ord-inp" style="height:38px; flex:1;">
                    <button type="submit" style="height:38px; border-radius:8px; border:1px solid #D1D5DB; background:#FFFFFF; padding:0 14px; font-size:13px; font-weight:600; color:#374151; cursor:pointer;">Catat</button>
                </form>
            </div>

            {{-- D. Denda & Hangus (Jika Relevan) --}}
            @if (in_array($order->status, ['hangus', 'menunggu_denda'], true))
            <div class="ord-card">
                <div class="ord-card-header">
                    <h2>Denda &amp; Hangus</h2>
                </div>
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
            </div>
            @endif

        </aside>

    </div>
</div>
@endsection