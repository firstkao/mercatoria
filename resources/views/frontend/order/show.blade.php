@extends('layouts.app')

@section('title', 'Pesanan '.$order->no_order.' — MERCATORIA')

@section('content')
    {{-- Satu kosakata area akun (ac-*): box, judul, section, tabel, tombol — selaras dashboard. --}}
    @include('frontend.partials._account-style')
    @include('frontend.partials._ac-flash')

    <div class="ac-box">

        <p style="margin:0 0 10px"><a href="{{ route('orders.index') }}" class="ac-btn is-ghost is-sm">&larr; Semua Pesanan</a></p>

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

            // Biaya kalau customer melunasi lewat marketplace (nilai barang + fee).
            // Sistem tetap mencatat nilai barang; fee hanya info harga (keputusan desain).
            $biayaCo = (float) $order->estimasi_co_marketplace > 0
                ? (float) $order->estimasi_co_marketplace
                : (float) ($order->fee_co_marketplace ?? 0);
            $penalty = app(\App\Services\Order\LatePenaltyService::class);

            // Nilai refund per baris item (termasuk share diskon).
            $refundedLineByItem = \App\Models\RefundItem::whereIn('order_item_id', $order->items->pluck('id'))
                ->get()->groupBy('order_item_id')->map(fn ($g) => (float) $g->sum('amount'));
        @endphp

        <div class="ac-head">
            <div>
                <h1 class="ac-title">Detail Pesanan</h1>
                <p class="ac-lead">Nomor Pesanan <b style="color:var(--color-ink)">{{ $order->no_order }}</b></p>
                <div class="ac-meta">
                    <x-order-status-badge :status="$order->status" size="lg" />
                    <a href="{{ route('orders.invoice', $order->no_order) }}" class="ac-btn is-ghost is-sm">
                        Download Invoice PDF
                    </a>
                </div>
            </div>
        </div>

        @if (isset($statusHints[$order->status]))
            <div class="ac-note">{{ $statusHints[$order->status] }}</div>
        @endif

        <section class="ac-sec">
            <div class="ac-sec-h">
                <h2>Item Pesanan</h2>
            </div>
            <div class="ac-table-wrap ac-od-items">
                <table class="ac-table ac-od-table">
                    <thead>
                        <tr>
                            <th><span class="sr-only">Foto</span></th>
                            <th>Item</th>
                            <th>Harga</th>
                            <th>Qty</th>
                            <th>Subtotal</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($order->items as $item)
                            @php
                                $snapshot = $item->snapshot;
                                $itemImg = $snapshot->variant_image_path ?: $snapshot->product_image_path;
                            @endphp
                            <tr>
                                <td>
                                    <x-product-image :path="$itemImg" :alt="$snapshot->product_name" loading="lazy" class="ac-od-thumb" />
                                </td>
                                <td>
                                    <p class="ac-od-name">{{ $snapshot->product_name }}</p>
                                    @if ($snapshot->variant_name)
                                        <p class="ac-od-sub">Varian: {{ $snapshot->variant_name }}</p>
                                    @endif
                                    @if ($snapshot->store_name)
                                        <p class="ac-od-sub">Store: {{ $snapshot->store_name }}</p>
                                    @endif
                                </td>
                                <td data-label="Harga">{{ format_rp($snapshot->final_price) }}</td>
                                <td data-label="Jumlah">
                                    {{ $snapshot->qty }}
                                    @if ($item->refunded_qty > 0)
                                        <del class="ac-od-refund-del">−{{ $item->refunded_qty }}</del>
                                    @endif
                                </td>
                                <td data-label="Subtotal">
                                    {{ format_rp($snapshot->subtotal) }}
                                    @if ($item->refunded_qty > 0 && ($refundedLineByItem[$item->id] ?? 0) > 0)
                                        <div class="ac-od-refund">− {{ format_rp($refundedLineByItem[$item->id]) }} (direfund)</div>
                                        <div class="ac-od-refund-old">{{ format_rp($snapshot->subtotal) }}</div>
                                    @endif
                                </td>
                                {{-- Status per item (alur menu admin Progress Item): null = ikut status order,
                                     tanpa catatan tambahan — admin geser, di sini berubah sendiri. --}}
                                <td data-label="Status">
                                    <x-order-status-badge :status="$item->status ?? $order->status" />
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="ac-empty">Item pesanan tidak tersedia.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="ac-sec">
            <div class="ac-sec-h">
                <h2>Ringkasan Pembayaran</h2>
            </div>
            <div class="ac-body ac-od-sumbody">
                <dl class="od-sum">
                    <div class="od-sum-row"><dt>Subtotal</dt><dd>{{ format_rp($order->subtotal) }}</dd></div>
                    @if ((float) $order->discount_amount > 0)
                        <div class="od-sum-row is-danger">
                            <dt>Diskon {{ $order->discount_type === 'coin' ? 'Koin' : 'Voucher' }}</dt>
                            <dd>- {{ format_rp($order->discount_amount) }}</dd>
                        </div>
                    @endif
                    @if ((float) $order->shipping_cost > 0)
                        <div class="od-sum-row">
                            <dt>
                                Ongkir {{ doc_platform_label((string) $order->platform, $order->courier) }}{{ $order->courier_service ? ' '.$order->courier_service : '' }}
                                @if ($order->shipping_etd)<small class="od-sum-sub">{{ $order->shipping_etd }}</small>@endif
                            </dt>
                            <dd>{{ format_rp($order->shipping_cost) }}</dd>
                        </div>
                    @endif
                    {{-- Premi asuransi baris terpisah: pembeli harus bisa membedakan
                         biaya kirim, premi, dan harga barang yang ia beli. --}}
                    @if ((float) $order->insurance_cost > 0)
                        <div class="od-sum-row">
                            <dt>Asuransi Pengiriman @if ((float) $order->insurance_percent > 0)<small class="od-sum-sub">{{ rtrim(rtrim(number_format((float) $order->insurance_percent, 2, ',', '.'), '0'), ',') }}%</small>@endif</dt>
                            <dd>{{ format_rp($order->insurance_cost) }}</dd>
                        </div>
                    @endif
                    {{-- Harga barang saja. Ongkir & premi asuransi punya barisnya
                         sendiri di atas; memakai $order->total di sini akan
                         mencampur keduanya ke dalam "harga barang". --}}
                    <div class="od-sum-row is-main"><dt>Total Harga Barang</dt><dd>{{ format_rp($order->totalBarang()) }}</dd></div>
                    @if (($paymentMethod->type ?? '') === 'qris' && (float) $order->fee_qris > 0)
                        <div class="od-sum-row"><dt>Fee QRIS</dt><dd>{{ format_rp($order->fee_qris) }}</dd></div>
                    @endif
                    @php
                        // Aturan pemilik: SEMUA order (FP/DP) bayar di CO Marketplace.
                        // DP  = estimasi_co (sisa + fee marketplace); FP = fee_co (Rp 1 / Rp 2.000).
                        $biayaCo = (float) $order->estimasi_co_marketplace > 0
                            ? (float) $order->estimasi_co_marketplace
                            : (float) ($order->fee_co_marketplace ?? 0);
                    @endphp
                    <div class="od-sum-row is-total"><dt>Bayar di Web</dt><dd>{{ format_rp($order->tagihan_web) }}</dd></div>
                    @if ($biayaCo > 0)
                        <div class="od-sum-row is-total"><dt>Bayar di CO {{ ucfirst($order->platform) }}</dt><dd>{{ format_rp($biayaCo) }}</dd></div>
                    @elseif ($order->isManualShipment())
                        {{-- Ongkir & premi sudah tampil di rincian atas. Di sini hanya
                             dicatat sebagai penutup kalau nilainya belum tersimpan
                             (order lama sebelum RajaOngkir aktif). --}}
                        @if ((float) $order->shipping_cost <= 0)
                            <div class="od-sum-row"><dt>Ongkir {{ doc_platform_label((string) $order->platform, $order->courier) }}</dt><dd>Dihitung admin</dd></div>
                        @endif
                    @endif
                    @if ($order->scheme === 'dp' && $paidVerified > 0)
                        <div class="od-sum-row"><dt>Sudah dibayar</dt><dd>{{ format_rp($paidVerified) }}</dd></div>
                    @endif
                </dl>

                @if ($order->customer_note)
                    <div class="ac-note" style="margin-top:20px">
                        <span>Catatan: {{ $order->customer_note }}</span>
                    </div>
                @endif
            </div>
        </section>

        @if (filled($order->tracking_number))
            <section class="ac-sec">
                <div class="ac-sec-h">
                    <h2>Pelacakan Pengiriman</h2>
                </div>
                <div class="ac-body">
                    <p style="margin:0 0 8px;font-size:14px;color:var(--color-ink)">
                        Kurir: <strong>{{ strtoupper($order->courier ?: 'JNE') }}</strong>
                        · Resi: <strong>{{ $order->tracking_number }}</strong>
                        @if ($order->shipped_at)
                            · Dikirim {{ $order->shipped_at->translatedFormat('d M Y, H:i') }} WIB
                        @endif
                    </p>
                    <p style="margin:0;font-size:13px;color:var(--color-neutral-muted)">
                        Lacak pengirimanmu di website JNE dengan nomor resi di atas.
                    </p>
                </div>
            </section>
        @endif

        @if ($order->status === 'menunggu_pelunasan_pengambilan' && $order->pickup_deadline_at)
            @php
                $sisaJam = now()->diffInHours($order->pickup_deadline_at, false);
            @endphp
            <section class="ac-sec">
                <div class="ac-sec-h">
                    <h2>Batas Waktu Pelunasan &amp; Pengambilan</h2>
                </div>
                <div class="ac-body">
                    <p style="margin:0 0 8px;font-size:14px;color:var(--color-neutral-muted)">
                        Barang sudah sampai di gudang Indonesia. Selesaikan pelunasan lewat marketplace dan ambil
                        barang sebelum <strong>{{ $order->pickup_deadline_at->translatedFormat('d M Y, H:i') }}</strong> WIB.
                        @if ($sisaJam > 0)
                            · Sisa <strong>{{ max(1, (int) ceil($sisaJam / 24)) }} hari</strong>
                        @else
                            · <strong>Tenggat sudah lewat</strong>
                        @endif
                    </p>
                    <p style="margin:0;font-size:13px;line-height:20px;color:#9E2B25">
                        Kalau tenggat lewat, pesanan menjadi Hangus: koin dan voucher yang sudah dipakai hangus
                        dan dananya tidak dikembalikan.
                    </p>
                </div>
            </section>
        @endif

        @if (in_array($order->status, ['menunggu_pembayaran', 'menunggu_denda'], true))
            @php $isDenda = $order->status === 'menunggu_denda'; @endphp
            <section class="ac-sec">
                <div class="ac-sec-h">
                    <h2>{{ $isDenda ? 'Denda Belum Dibayar' : 'Tagihan Belum Dibayar' }}</h2>
                </div>
                <div class="ac-body">
                    <p style="margin:0 0 14px;font-size:14px;color:var(--color-neutral-muted)">
                        {{ $isDenda ? 'Denda' : 'Tagihan' }}: <strong style="color:var(--color-ink)">{{ format_rp($isDenda ? $order->penalty_amount : $order->tagihan_web) }}</strong>
                        @if ($isDenda && $order->penalty_deadline_at)
                            · Batas waktu: {{ $order->penalty_deadline_at->translatedFormat('d M Y, H:i') }} WIB
                        @elseif ($order->payment_deadline_at)
                            · Batas waktu: {{ $order->payment_deadline_at->translatedFormat('d M Y, H:i') }} WIB
                        @endif
                    </p>
                    <p style="margin:0 0 18px;font-size:13px;line-height:20px;color:var(--color-neutral-muted)">
                        Instruksi transfer dan unggah bukti bayar ada di halaman pembayaran.
                    </p>
                    <a href="{{ route('orders.pay', $order->no_order) }}" class="ac-btn" onclick="window.mtGa4 && mtGa4('click_bayar_unggah_bukti', { no_order: @js($order->no_order) })">Bayar Sekarang</a>
                </div>
            </section>
        @elseif ($order->status === 'ditahan')
            <section class="ac-sec">
                <div class="ac-sec-h">
                    <h2>Bukti Bayar Terkirim</h2>
                </div>
                <div class="ac-body">
                    <div class="ac-note" style="margin-top:0">
                        <span>Bukti transfer sudah terkirim — menunggu verifikasi admin.</span>
                    </div>
                </div>
            </section>
        @endif

        <section class="ac-sec">
            <div class="ac-sec-h">
                <h2>Riwayat Status</h2>
            </div>
            <div class="ac-body ac-od-tlbody">
                @if ($eta = $order->estimatedArrival())
                    {{-- Keputusan desain: estimasi tiba barang preorder —
                         dihitung sejak pesanan masuk "Sedang Diproses" + X hari --}}
                    <div style="display:flex;gap:12px;align-items:flex-start;margin:0 0 18px;padding:14px 16px;border:1px solid #E1E4E8;border-left:4px solid #4FC3F7;border-radius:10px;background:#F6FAFD;">
                        <span aria-hidden="true" style="font-size:20px;line-height:1;">📦</span>
                        <div style="font-size:14px;line-height:1.65;color:#3B3F4A;">
                            <strong>Estimasi kedatangan barang: {{ $eta['arrival']->translatedFormat('d F Y') }}</strong><br>
                            <strong>Estimasi kedatangan barang: {{ $eta['arrival']->translatedFormat('d F Y') }}</strong><br>
                            Dihitung sejak pesanan berstatus <em>Sedang Diproses</em> ({{ $eta['since']->translatedFormat('d F Y') }}) + ± {{ $eta['days'] }} hari masa produksi resmi dan pengiriman internasional. Tanggal bersifat perkiraan dan dapat berubah.
                        </div>
                    </div>
                @endif
                {{-- Timeline cabang: rel utama = status order; pergerakan item
                     jadi cabang per item/kloter (keputusan desain). --}}
                <x-order-timeline :logs="$order->statusLogs" :order="$order" variant="frontend" />
            </div>
        </section>
    </div>
@endsection
