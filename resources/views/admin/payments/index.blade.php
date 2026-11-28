@extends('admin.layouts.admin')

@section('title', 'Verifikasi Pembayaran')

@section('content')
<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- Header --}}
    <div style="margin-bottom:24px;">
        <h1 style="margin:0; font-size:24px; font-weight:700; color:#26222f;">Verifikasi Pembayaran</h1>
        <p style="margin:4px 0 0; font-size:14px; color:#757575;">Periksa bukti transfer, lalu verifikasi atau tolak.</p>
    </div>

    <div style="display:flex; flex-direction:column; gap:20px;">
        @forelse ($payments as $payment)
            @php
                $order = $payment->order;
                $statusMeta = match ($payment->status) {
                    'pending' => ['label' => 'Menunggu Verifikasi', 'bg' => '#FEF3C7', 'fg' => '#92400E', 'border' => '#FDE68A'],
                    'verified' => ['label' => 'Terverifikasi', 'bg' => '#D1FAE5', 'fg' => '#065F46', 'border' => '#A7F3D0'],
                    default => ['label' => 'Ditolak', 'bg' => '#FEE2E2', 'fg' => '#991B1B', 'border' => '#FECACA'],
                };
                $proof = $payment->proof_path ?? $payment->file_path ?? null;
            @endphp

            <div style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05); overflow:hidden;">
                
                {{-- Header Card: ID pesanan + customer + badge status --}}
                <div style="display:flex; flex-wrap:wrap; align-items:flex-start; justify-content:space-between; gap:16px; padding:20px 24px; border-bottom:1px solid #F9FAFB;">
                    <div>
                        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:10px;">
                            <span style="font-family:monospace; font-size:16px; font-weight:700; color:#26222f;">{{ $order->no_order ?? '-' }}</span>
                            <span style="display:inline-flex; align-items:center; border-radius:9999px; padding:3px 10px; font-size:11px; font-weight:600; background:{{ $statusMeta['bg'] }}; color:{{ $statusMeta['fg'] }}; border:1px solid {{ $statusMeta['border'] }};">
                                {{ $statusMeta['label'] }}
                            </span>
                        </div>
                        <p style="margin:4px 0 0; font-size:14px; font-weight:600; color:#555;">{{ $order->user->name ?? '-' }}</p>
                        <p style="margin:2px 0 0; font-size:12px; color:#757575;">{{ $order->user->email ?? '' }}</p>
                    </div>
                    <div style="text-align:right;">
                        <p style="margin:0; font-family:monospace; font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:0.05em; color:#757575;">Total Pembayaran</p>
                        <p style="margin:2px 0 0; font-size:20px; font-weight:700; color:#26222f;">{{ format_rp($payment->amount) }}</p>
                    </div>
                </div>

                {{-- Item pesanan --}}
                <div style="padding:20px 24px; border-bottom:1px solid #F9FAFB;">
                    <div style="overflow-x:auto;">
                        <table style="width:100%; font-size:13px; border-collapse:collapse;">
                            <thead>
                                <tr style="background:#F9FAFB; border-bottom:1px solid #F9FAFB; text-align:left;">
                                    <th style="padding:10px 12px; font-family:monospace; font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:0.05em; color:#757575;">Produk</th>
                                    <th style="padding:10px 12px; font-family:monospace; font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:0.05em; color:#757575;">Varian</th>
                                    <th style="padding:10px 12px; font-family:monospace; font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:0.05em; color:#757575;">Qty</th>
                                    <th style="padding:10px 12px; font-family:monospace; font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:0.05em; color:#757575;">Harga</th>
                                    <th style="padding:10px 12px; text-align:right; font-family:monospace; font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:0.05em; color:#757575;">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($order->items ?? [] as $item)
                                    <tr style="border-bottom:1px solid #F9FAFB;">
                                        <td style="padding:10px 12px; color:#555;">{{ $item->snapshot->product_name ?? '-' }}</td>
                                        <td style="padding:10px 12px; color:#757575;">{{ $item->snapshot->variant_name ?? '-' }}</td>
                                        <td style="padding:10px 12px; color:#555;">{{ $item->snapshot->qty ?? 0 }}</td>
                                        <td style="padding:10px 12px; color:#555;">{{ format_rp($item->snapshot->final_price ?? 0) }}</td>
                                        <td style="padding:10px 12px; text-align:right; font-weight:600; color:#26222f;">{{ format_rp($item->snapshot->subtotal ?? 0) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" style="padding:16px; text-align:center; color:#757575;">Tidak ada item.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Bukti pembayaran --}}
                <div style="padding:20px 24px; border-bottom:1px solid #F9FAFB;">
                    <div style="display:flex; flex-wrap:wrap; align-items:flex-start; gap:24px;">
                        @if ($proof)
                            <a href="{{ route('office.payment-proofs.show', ['path' => basename($proof)]) }}" target="_blank" rel="noopener"
                               style="display:block; cursor:pointer;" title="Klik untuk buka ukuran penuh di tab baru">
                                <img src="{{ route('office.payment-proofs.show', ['path' => basename($proof)]) }}" alt="Bukti transfer"
                                     style="width:360px; max-width:100%; height:280px; object-fit:contain; border-radius:12px; border:1px solid #ddd; background:#F9FAFB;" />
                            </a>
                        @else
                            <div style="display:flex; height:200px; width:360px; max-width:100%; align-items:center; justify-content:center; border-radius:12px; border:1px dashed #ddd; font-size:13px; color:#757575; background:#F9FAFB;">
                                Belum ada bukti transfer
                            </div>
                        @endif

                        <div style="display:flex; flex-direction:column; gap:6px; font-size:13px; color:#555;">
                            <p style="margin:0 0 4px; font-family:monospace; font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:0.05em; color:#757575;">Detail Pembayaran</p>
                            <p style="margin:0;"><span style="color:#757575;">Tanggal upload:</span> {{ $payment->uploaded_at?->format('d/m/Y H:i') ?? '-' }}</p>
                            <p style="margin:0;"><span style="color:#757575;">Metode:</span> {{ strtoupper($payment->method ?? $payment->order->payment_method ?? '-') }}</p>
                            <p style="margin:0;"><span style="color:#757575;">Tipe:</span> {{ ucfirst($payment->type) }}</p>
                            <p style="margin:0;"><span style="color:#757575;">Status pembayaran:</span> {{ $statusMeta['label'] }}</p>
                        </div>
                    </div>
                </div>

                {{-- Aksi --}}
                <div style="padding:20px 24px;">
                    @if ($payment->status === 'pending')
                        <div style="display:flex; flex-wrap:wrap; align-items:flex-end; gap:16px;">
                            <form method="POST" action="{{ route('office.payments.verify', [$order->no_order, $payment->id]) }}"
                                  data-confirm="Terima pembayaran ini?">
                                @csrf
                                <button type="submit" style="display:inline-flex; height:38px; align-items:center; justify-content:center; border-radius:8px; background:#10B981; padding:0 20px; font-size:13px; font-weight:600; color:#fff; border:none; cursor:pointer;">
                                    <i class="bi bi-check2-circle" style="margin-right:6px;"></i> Terima Pembayaran
                                </button>
                            </form>

                            <form method="POST" action="{{ route('office.payments.reject', [$order->no_order, $payment->id]) }}"
                                  style="display:flex; flex-wrap:wrap; align-items:flex-end; gap:10px;" data-confirm="Tolak pembayaran ini?">
                                @csrf
                                <div>
                                    <label for="reason-{{ $payment->id }}" style="display:block; margin-bottom:6px; font-family:monospace; font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:0.05em; color:#757575;">Alasan tolak</label>
                                    <input type="text" name="reason" id="reason-{{ $payment->id }}" required maxlength="500"
                                           placeholder="cth: nominal tidak sesuai"
                                           style="height:38px; width:240px; border-radius:8px; border:1px solid #ddd; padding:0 12px; font-size:13px; color:#555; box-sizing:border-box;" />
                                </div>
                                <button type="submit" style="display:inline-flex; height:38px; align-items:center; justify-content:center; border-radius:8px; background:#DC2626; padding:0 20px; font-size:13px; font-weight:600; color:#fff; border:none; cursor:pointer;">
                                    <i class="bi bi-x-circle" style="margin-right:6px;"></i> Tolak
                                </button>
                            </form>
                        </div>
                    @else
                        <p style="margin:0 0 12px; font-size:13px; color:#757575;">
                            Pembayaran ini sudah diproses
                            @if ($payment->reject_reason)
                                — alasan tolak: <span style="font-weight:500; color:#991B1B;">{{ $payment->reject_reason }}</span>
                            @endif
                        </p>
                        <a href="{{ route('office.orders.show', $order->no_order) }}"
                           style="display:inline-flex; height:38px; align-items:center; justify-content:center; border-radius:8px; border:1px solid #ddd; background:#fff; padding:0 16px; font-size:13px; font-weight:600; color:#555; text-decoration:none;">
                            Lihat Pesanan
                        </a>
                    @endif
                </div>

            </div>
        @empty
            <div style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; padding:48px 24px; text-align:center; color:#757575; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                Tidak ada pembayaran.
            </div>
        @endforelse
    </div>

    <div style="margin-top:20px;">{{ $payments->links() }}</div>

</div>
@endsection