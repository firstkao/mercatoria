@extends('layouts.app')

@section('title', 'Pesanan '.$order->no_order.' — MERCATORIA')

@section('content')
    @include('frontend.partials._auth-style')

    <div class="od">
        <div class="od-head-wrap">
            <div class="od-backbar" style="display:flex;flex-wrap:wrap;align-items:center;gap:12px;margin-bottom:16px">
                <a href="{{ route('orders.index') }}" class="au-btn is-ghost is-sm">&larr; Daftar Pesanan Saya</a>
                <a href="{{ route('dashboard') }}" class="au-btn is-ghost is-sm">Profil</a>
            </div>
            <h1 class="od-title">Detail Pesanan</h1>
            @php
                $statusHints = [
                    'menunggu_pembayaran' => 'Pesananmu menunggu pembayaran. Silakan klik Bayar Sekarang untuk melihat tagihan dan mengunggah bukti transfer.',
                    'menunggu_denda' => 'Ada denda yang perlu dibayar. Silakan klik Bayar Sekarang untuk melihat tagihan denda dan mengunggah bukti transfer.',
                    'ditahan' => 'Bukti pembayaranmu sedang diperiksa admin. Kamu akan diberi tahu begitu sudah diverifikasi.',
                    'menunggu_pelunasan_pengambilan' => 'Barangmu sudah sampai di gudang Indonesia. Selesaikan pelunasan untuk bisa diambil/dikirim.',
                ];

                // Sisa pelunasan (DP): total barang − yang sudah dibayar − refund tercatat.
                $paidVerified = (float) $order->payments->where('status', \App\Models\Payment::STATUS_VERIFIED)
                    ->whereIn('type', [\App\Models\Payment::TYPE_DP, \App\Models\Payment::TYPE_SETTLEMENT, \App\Models\Payment::TYPE_FULL])
                    ->sum('amount');
                $refundedTotal = (float) $order->refunds()->where('status', \App\Models\Refund::STATUS_COMPLETED)->sum('amount');
                $sisaPelunasan = max(0, (float) $order->total - $paidVerified - $refundedTotal);

                // Nilai refund per baris item (termasuk share diskon).
                $refundedLineByItem = \App\Models\RefundItem::whereIn('order_item_id', $order->items->pluck('id'))
                    ->get()->groupBy('order_item_id')->map(fn ($g) => (float) $g->sum('amount'));
            @endphp
            @if (isset($statusHints[$order->status]))
                <p style="margin:8px 0 0;font-size:14px;line-height:22px;color:#6f6a72">{{ $statusHints[$order->status] }}</p>
            @endif
        </div>

        <div class="od-card">
            <div class="od-head">
                <div>
                    <p class="od-no-label">Nomor Pesanan</p>
                    <p class="od-no">{{ $order->no_order }}</p>
                    @if ($order->invoice_number)
                        <p class="od-inv">{{ $order->invoice_number }}</p>
                    @endif
                </div>
                <div class="od-actions">
                    <x-order-status-badge :status="$order->status" size="lg" />
                    <a href="{{ route('orders.invoice', $order->no_order) }}" class="au-btn is-ghost is-sm">
                        Download Invoice PDF
                    </a>
                </div>
            </div>

            <table class="od-table">
                <thead>
                    <tr>
                        <th></th>
                        <th>Item</th>
                        <th>Harga</th>
                        <th>Qty</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->items as $item)
                        @php
                            $snapshot = $item->snapshot;
                            $itemImg = $snapshot->variant_image_path ?: $snapshot->product_image_path;
                        @endphp
                        <tr>
                            <td style="width:60px;padding-right:8px">
                                @if ($itemImg)
                                    <img src="{{ \App\Services\Image\ImageOptimizerService::url($itemImg, 'thumb') }}" alt="{{ $snapshot->product_name }}"
                                         style="width:52px;height:52px;object-fit:cover;border:1px solid #eee;background:#fff">
                                @else
                                    <span style="display:flex;align-items:center;justify-content:center;width:52px;height:52px;border:1px solid #eee;background:#fafafa;color:#bbb;font-size:10px">Foto</span>
                                @endif
                            </td>
                            <td>
                                <p class="od-item-name">{{ $snapshot->product_name }}</p>
                                @if ($snapshot->variant_name)
                                    <p class="od-item-var">Varian: {{ $snapshot->variant_name }}</p>
                                @endif
                                @if ($snapshot->store_name)
                                    <p class="od-item-store">Store: {{ $snapshot->store_name }}</p>
                                @endif
                            </td>
                            <td>{{ format_rp($snapshot->final_price) }}</td>
                            <td>
                                {{ $snapshot->qty }}
                                @if ($item->refunded_qty > 0)
                                    <del style="color:#9E2B25;margin-left:3px">−{{ $item->refunded_qty }}</del>
                                @endif
                            </td>
                            <td>
                                {{ format_rp($snapshot->subtotal) }}
                                @if ($item->refunded_qty > 0 && ($refundedLineByItem[$item->id] ?? 0) > 0)
                                    <div style="font-size:12px;color:#9E2B25">− {{ format_rp($refundedLineByItem[$item->id]) }} (direfund)</div>
                                    <div style="font-size:12px;color:#757575;text-decoration:line-through">{{ format_rp($snapshot->subtotal) }}</div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <dl class="od-sum">
                <div class="od-sum-row"><dt>Subtotal</dt><dd>{{ format_rp($order->subtotal) }}</dd></div>
                @if ((float) $order->discount_amount > 0)
                    <div class="od-sum-row is-danger">
                        <dt>Diskon {{ $order->discount_type === 'coin' ? 'Koin' : 'Voucher' }}</dt>
                        <dd>- {{ format_rp($order->discount_amount) }}</dd>
                    </div>
                @endif
                <div class="od-sum-row is-main"><dt>Total Harga Barang</dt><dd>{{ format_rp($order->total) }}</dd></div>
                @if (($paymentMethod->type ?? '') === 'qris' && (float) $order->fee_qris > 0)
                    <div class="od-sum-row"><dt>Fee QRIS</dt><dd>{{ format_rp($order->fee_qris) }}</dd></div>
                @endif
                <div class="od-sum-row is-total"><dt>Bayar di Web</dt><dd>{{ format_rp($order->tagihan_web) }}</dd></div>
                @if ($order->scheme === 'dp')
                    <div class="od-sum-row"><dt>Sudah dibayar</dt><dd>{{ format_rp($paidVerified) }}</dd></div>
                    <div class="od-sum-row"><dt>Sisa pelunasan</dt><dd>{{ format_rp($sisaPelunasan) }}</dd></div>
                @endif
                @if ($order->estimasi_co_marketplace)
                    <div class="od-sum-row"><dt>Estimasi CO Marketplace</dt><dd>{{ format_rp($order->estimasi_co_marketplace) }}</dd></div>
                @endif
            </dl>

            @if ($order->customer_note)
                <div class="au-note" style="margin-top:16px">
                    <span>Catatan: {{ $order->customer_note }}</span>
                </div>
            @endif
        </div>

        @if ($order->status === 'menunggu_pelunasan_pengambilan' && $order->pickup_deadline_at)
            @php
                $sisaJam = now()->diffInHours($order->pickup_deadline_at, false);
            @endphp
            <div class="od-card">
                <h2 class="od-h2">Batas Waktu Pelunasan &amp; Pengambilan</h2>
                <p style="margin:0 0 8px;font-size:14px;color:#555">
                    Barang sudah sampai di gudang Indonesia. Selesaikan pelunasan lewat marketplace dan ambil
                    barang sebelum <strong>{{ $order->pickup_deadline_at->format('d/m/Y H:i') }}</strong>.
                    @if ($sisaJam > 0)
                        · Sisa <strong>{{ max(1, (int) ceil($sisaJam / 24)) }} hari</strong>
                    @else
                        · <strong>Tenggat sudah lewat</strong>
                    @endif
                </p>
                <p style="margin:0;font-size:13px;line-height:20px;color:#8a1c1c">
                    Kalau tenggat lewat, pesanan menjadi Hangus: koin dan voucher yang sudah dipakai hangus
                    dan dananya tidak dikembalikan.
                </p>
            </div>
        @endif

        @if (in_array($order->status, ['menunggu_pembayaran', 'menunggu_denda'], true))
            @php $isDenda = $order->status === 'menunggu_denda'; @endphp
            <div class="od-card">
                <h2 class="od-h2">{{ $isDenda ? 'Denda Belum Dibayar' : 'Tagihan Belum Dibayar' }}</h2>
                <p style="margin:0 0 16px;font-size:14px;color:#555">
                    {{ $isDenda ? 'Denda' : 'Tagihan' }}: <strong>{{ format_rp($isDenda ? $order->penalty_amount : $order->tagihan_web) }}</strong>
                    @if ($isDenda && $order->penalty_deadline_at)
                        · Batas waktu: {{ $order->penalty_deadline_at->format('d/m/Y H:i') }}
                    @elseif ($order->payment_deadline_at)
                        · Batas waktu: {{ $order->payment_deadline_at->format('d/m/Y H:i') }}
                    @endif
                </p>
                <p style="margin:0 0 16px;font-size:13px;line-height:20px;color:#6f6a72">
                    Instruksi transfer dan unggah bukti bayar ada di halaman pembayaran.
                </p>
                <a href="{{ route('orders.pay', $order->no_order) }}" class="od-cta" onclick="window.mtGa4 && mtGa4('click_bayar_unggah_bukti', { no_order: @js($order->no_order) })">Bayar Sekarang</a>
            </div>
        @elseif ($order->status === 'ditahan')
            <div class="od-card">
                <h2 class="od-h2">Bukti Bayar Terkirim</h2>
                <div class="au-note" style="display:flex;align-items:center;gap:10px">
                    <span style="display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;background:#e8f5e9;color:#2e7d32;font-weight:700">&#10003;</span>
                    <span>Bukti transfer sudah terkirim — menunggu verifikasi admin.</span>
                </div>
            </div>
        @endif

        <div class="od-card">
            <h2 class="od-h2">Riwayat Status</h2>
            {{-- Timeline: event = ikon + label + aktor; status baru = label + aktor;
                 status lama (label null) = badge + note (backward-compat). --}}
            <ol class="od-tl">
                @if ($order->statusLogs->isEmpty())
                    <li>
                        <span class="od-dot"></span>
                        <p class="od-tl-status">Order dibuat</p>
                        <p class="od-tl-meta">{{ $order->created_at->format('d/m/Y H:i') }}</p>
                    </li>
                    <li>
                        <span class="od-dot is-on"></span>
                        <p class="od-tl-status"><x-order-status-badge :status="$order->status" /></p>
                        <p class="od-tl-meta">Status saat ini</p>
                    </li>
                @else
                    @foreach ($order->statusLogs as $log)
                        <x-order-timeline-row :log="$log" variant="frontend" :is-last="$loop->last" />
                    @endforeach
                @endif
            </ol>
        </div>
    </div>
@endsection
