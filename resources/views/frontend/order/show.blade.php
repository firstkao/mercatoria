@extends('layouts.app')

@section('title', 'Pesanan '.$order->no_order.' — MERCATORIA')

@section('content')
    @include('frontend.partials._auth-style')

    <style>
        .od, .od *, .od *::before, .od *::after { box-sizing: border-box; }
        .od {
            position: relative;
            left: 50%;
            transform: translateX(-50%);
            width: min(1300px, calc(100vw - 48px));
            margin: 32px 0 28px;
            font-family: 'Roboto', system-ui, sans-serif;
            color: #3d3439;
            -webkit-font-smoothing: antialiased;
        }
        .od a { text-decoration: none; }

        .od-head-wrap { padding: 36px 40px 28px; background: #fff; }
        .od-title { margin: 0; font-size: 32px; line-height: 40px; font-weight: 500; color: #26222f; }

        .od-card { background: #fff; border: 1px solid #eee; padding: 24px; margin-top: 20px; }
        .od-h2 { margin: 0 0 12px; font-size: 12px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #26222f; }

        .od-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
        .od-no-label { margin: 0; font-size: 12px; font-weight: 500; letter-spacing: .1em; text-transform: uppercase; color: #555; }
        .od-no { margin: 6px 0 0; font-size: 20px; font-weight: 700; color: #26222f; }
        .od-inv { margin: 4px 0 0; font-size: 13px; color: #6f6a72; }
        .od-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }

        .od-table { width: 100%; margin-top: 16px; border-collapse: collapse; }
        .od-table th { padding: 10px 0; border-bottom: 1px solid #eee; text-align: left; font-size: 12px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #555; }
        .od-table td { padding: 12px 0; border-bottom: 1px solid #f5f5f5; font-size: 14px; color: #333; }
        .od-table tbody tr:last-child td { border-bottom: 0; }
        .od-item-name { margin: 0; font-weight: 600; color: #26222f; }
        .od-item-var, .od-item-store { margin: 2px 0 0; font-size: 12px; color: #555; }

        .od-sum { margin: 16px 0 0; }
        .od-sum-row { display: flex; justify-content: space-between; gap: 12px; padding: 6px 0; font-size: 14px; color: #555; }
        .od-sum-row dt, .od-sum-row dd { margin: 0; }
        .od-sum-row.is-danger, .od-sum-row.is-danger dd { color: #9E2B25; }
        .od-sum-row.is-main, .od-sum-row.is-main dt, .od-sum-row.is-main dd { font-weight: 600; color: #26222f; }
        .od-sum-row.is-total { padding-top: 10px; border-top: 1px solid #eee; font-size: 16px; font-weight: 700; color: #26222f; }

        .od-cta { display: inline-block; height: 46px; padding: 0 28px; border: 1px solid #4f46e5; border-radius: 8px;
                  background: #4f46e5; color: #fff; font: 700 13px/44px 'Roboto', system-ui, sans-serif;
                  letter-spacing: .08em; text-transform: uppercase; transition: background .15s, border-color .15s; }
        .od-cta:hover { background: #4338ca; border-color: #4338ca; color: #fff; }

        .od-tl { margin: 14px 0 0; padding: 0 0 0 16px; border-left: 1px solid #eee; list-style: none; }
        .od-tl li { position: relative; padding-bottom: 14px; }
        .od-tl li:last-child { padding-bottom: 0; }
        .od-dot { position: absolute; left: -21px; top: 6px; width: 10px; height: 10px; border-radius: 50%; background: #ddd; }
        .od-dot.is-on { background: #26222f; }
        .od-tl-status { margin: 0; font-size: 14px; }
        .od-tl-meta { margin: 4px 0 0; font-size: 12px; color: #555; }

        @media (max-width: 767px) {
            .od-head-wrap { padding: 24px 16px; }
            .od-title { font-size: 26px; }
            .od-card { padding: 16px; }
        }
    </style>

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
                            <td>{{ $snapshot->qty }}</td>
                            <td>{{ format_rp($snapshot->subtotal) }}</td>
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
                @if ($order->estimasi_co_marketplace)
                    <div class="od-sum-row"><dt>Estimasi CO Marketplace</dt><dd>{{ format_rp($order->estimasi_co_marketplace) }}</dd></div>
                @endif
            </dl>

            @if ($order->customer_note)
                <div class="au-note" style="margin-top:16px">
                    <span>Catatan: {{ $order->customer_note }}</span>
                </div>
            @endif

            @if ($order->note_to_customer)
                <div class="au-note" style="margin-top:12px">
                    <span>
                        <b>Pesan dari Admin</b><br>
                        {{ $order->note_to_customer }}
                    </span>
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
