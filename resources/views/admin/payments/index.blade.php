@extends('admin.layouts.admin')

@section('title', 'Verifikasi Pembayaran')

@section('content')
<style>
    .pay-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; height:38px; padding:0 20px;
               border-radius:9999px; font-size:13px; font-weight:600; cursor:pointer; text-decoration:none; }
    .pay-btn-sm { height:30px; padding:0 12px; font-size:12px; font-weight:500; }
    .pay-btn-success { background:#E8F5E9; color:#167A3D; border:1px solid #CDE8D4; }
    .pay-btn-success:hover { background:#CDE8D4; }
    .pay-btn-danger { background:#FFF5F5; color:#9E2B25; border:1px solid #F3C4C4; }
    .pay-btn-danger:hover { border-color:#9E2B25; }
    .pay-btn-ghost { background:#fff; color:#555; border:1px solid #ddd; padding:0 16px; font-weight:500; }
    .pay-btn-ghost:hover { border-color:#757575; }
    .pay-badge { display:inline-flex; align-items:center; gap:6px; border-radius:9999px; padding:4px 10px; font-size:12px; font-weight:600; }
    .pay-badge-dot { width:6px; height:6px; border-radius:9999px; background:currentColor; }
    .pay-row { cursor:pointer; transition:background 0.15s; }
    .pay-row:hover { background:#F9FAFB; }
    .pay-close { cursor:pointer; border:none; background:none; font-size:1.25rem; line-height:1; color:#757575; padding:4px; }
    .pay-close:hover { color:#26222f; }
    .pay-close:focus { outline:none; }
    .pay-close:focus-visible { outline:2px solid #26222f; outline-offset:2px; border-radius:8px; }
    .pay-btn:focus-visible { outline:2px solid #26222f; outline-offset:2px; }
    .pay-input:focus { outline:none; border-color:#26222f; box-shadow:0 0 0 1px #26222f; }
</style>

<div class="p-4 sm:p-6 lg:p-8">

    {{-- Header --}}
    <div style="margin-bottom:24px;">
        <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Verifikasi Pembayaran</h1>
        <p style="margin:4px 0 0; font-size:13px; color:#757575;">Klik baris untuk memeriksa bukti transfer, lalu verifikasi atau tolak.</p>
    </div>

    {{-- Tabel --}}
    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid #F9FAFB;">
            <div>
                <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Daftar Pembayaran</h2>
                <p style="margin:4px 0 0; font-size:12px; color:#757575;">Terbaru dulu — satu baris satu pembayaran.</p>
            </div>
            <span style="background:#F9FAFB; border:1px solid #ddd; color:#555; font-size:12px; font-weight:600; padding:4px 12px; border-radius:9999px;">{{ $payments->total() }} pembayaran</span>
        </div>

        <div style="overflow-x:auto;">
            <table style="width:100%; font-size:14px; border-collapse:collapse;">
                <thead>
                    <tr style="background:#F9FAFB; border-bottom:1px solid #F9FAFB; text-align:left;">
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">No. Pesanan</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Pelanggan</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Metode</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Nominal</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Status</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Upload</th>
                        <th style="padding:12px 20px; text-align:right; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        @php
                            $order = $payment->order;
                            $statusMeta = match ($payment->status) {
                                'pending' => ['label' => 'Menunggu Verifikasi', 'bg' => '#FEF3C7', 'fg' => '#92400E'],
                                'verified' => ['label' => 'Terverifikasi', 'bg' => '#E8F5E9', 'fg' => '#167A3D'],
                                default => ['label' => 'Ditolak', 'bg' => '#FFF5F5', 'fg' => '#9E2B25'],
                            };
                            $proof = $payment->proof_path ?? $payment->file_path ?? null;
                        @endphp
                        <tr class="pay-row" data-pay-row data-target="pay-{{ $payment->id }}" style="border-bottom:1px solid #F9FAFB;">
                            <td style="padding:16px 20px; font-weight:600; color:#26222f; font-family:'Roboto Mono',monospace; font-size:13px;">{{ $order->no_order ?? '-' }}</td>
                            <td style="padding:16px 20px;">
                                <p style="margin:0; font-weight:500; color:#26222f;">{{ $order->user->name ?? '-' }}</p>
                                <p style="margin:2px 0 0; font-size:12px; color:#757575;">{{ $order->user->email ?? '' }}</p>
                            </td>
                            <td style="padding:16px 20px; color:#555; font-size:13px;">{{ strtoupper($payment->method ?? $order->payment_method ?? '-') }} <span style="color:#757575;">· {{ ['dp' => 'DP', 'full' => 'Full Payment', 'settlement' => 'Pelunasan', 'refund' => 'Refund', 'penalty' => 'Denda'][$payment->type] ?? ucfirst($payment->type) }}</span></td>
                            <td style="padding:16px 20px; font-weight:500; color:#26222f;">{{ format_rp($payment->amount) }}</td>
                            <td style="padding:16px 20px;">
                                <span class="pay-badge" style="background:{{ $statusMeta['bg'] }}; color:{{ $statusMeta['fg'] }};"><span class="pay-badge-dot"></span>{{ $statusMeta['label'] }}</span>
                            </td>
                            <td style="padding:16px 20px; color:#757575; font-size:13px;">{{ $payment->uploaded_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td style="padding:16px 20px; text-align:right;">
                                <button type="button" class="pay-btn pay-btn-ghost pay-btn-sm" data-open="pay-{{ $payment->id }}">
                                    Detail
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="padding:48px 20px; text-align:center; color:#757575;">
                                <i class="bi bi-cash-coin" style="font-size:40px; display:block; margin-bottom:8px; color:#ddd;"></i>
                                Tidak ada pembayaran untuk diverifikasi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($payments->hasPages())
        <div style="margin-top:20px;">{{ $payments->links() }}</div>
    @endif

</div>

{{-- ─── MODAL DETAIL PER PEMBAYARAN ─── --}}
@foreach ($payments as $payment)
    @php
        $order = $payment->order;
        $statusMeta = match ($payment->status) {
            'pending' => ['label' => 'Menunggu Verifikasi', 'bg' => '#FEF3C7', 'fg' => '#92400E'],
            'verified' => ['label' => 'Terverifikasi', 'bg' => '#E8F5E9', 'fg' => '#167A3D'],
            default => ['label' => 'Ditolak', 'bg' => '#FFF5F5', 'fg' => '#9E2B25'],
        };
        $proof = $payment->proof_path ?? $payment->file_path ?? null;
    @endphp

    <dialog id="pay-{{ $payment->id }}" aria-labelledby="pay-title-{{ $payment->id }}"
            style="margin:auto; width:calc(100% - 2rem); max-width:760px; border:1px solid #ddd; border-radius:16px; padding:0; box-shadow:0 25px 50px rgba(0,0,0,0.15);">

        {{-- Head modal (padankan head dialog voucher: 16px 24px) --}}
        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; padding:16px 24px; border-bottom:1px solid #F9FAFB;">
            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:10px;">
                <span id="pay-title-{{ $payment->id }}" style="font-family:'Roboto Mono',monospace; font-size:16px; font-weight:700; color:#26222f;">{{ $order->no_order ?? '-' }}</span>
                <span class="pay-badge" style="background:{{ $statusMeta['bg'] }}; color:{{ $statusMeta['fg'] }};"><span class="pay-badge-dot"></span>{{ $statusMeta['label'] }}</span>
            </div>
            <button type="button" class="pay-close" onclick="document.getElementById('pay-{{ $payment->id }}').close()"
                    aria-label="Tutup">&times;</button>
        </div>

        <div style="padding:20px 24px; max-height:calc(100vh - 220px); overflow-y:auto;">
            {{-- Info pelanggan + nominal --}}
            <div style="display:flex; flex-wrap:wrap; justify-content:space-between; gap:12px; margin-bottom:16px;">
                <div>
                    <p style="margin:0; font-size:14px; font-weight:600; color:#555;">{{ $order->user->name ?? '-' }}</p>
                    <p style="margin:2px 0 0; font-size:12px; color:#757575;">{{ $order->user->email ?? '' }}</p>
                </div>
                <div style="text-align:right;">
                    <p style="margin:0; font-size:12px; font-weight:500; color:#757575;">Total Pembayaran</p>
                    <p style="margin:2px 0 0; font-size:20px; font-weight:700; color:#26222f;">{{ format_rp($payment->amount) }}</p>
                </div>
            </div>

            {{-- Item pesanan --}}
            <table style="width:100%; font-size:13px; border-collapse:collapse; margin-bottom:16px;">
                <thead>
                    <tr style="background:#F9FAFB; border-bottom:1px solid #F9FAFB; text-align:left;">
                        <th style="padding:10px 12px; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Produk</th>
                        <th style="padding:10px 12px; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Varian</th>
                        <th style="padding:10px 12px; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Qty</th>
                        <th style="padding:10px 12px; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Harga</th>
                        <th style="padding:10px 12px; text-align:right; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Subtotal</th>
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

            {{-- Bukti pembayaran --}}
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
                    <p style="margin:0;"><span style="color:#757575;">Tanggal upload:</span> {{ $payment->uploaded_at?->format('d/m/Y H:i') ?? '-' }}</p>
                    <p style="margin:0;"><span style="color:#757575;">Metode:</span> {{ strtoupper($payment->method ?? $order->payment_method ?? '-') }}</p>
                    <p style="margin:0;"><span style="color:#757575;">Tipe:</span> {{ ['dp' => 'DP', 'full' => 'Full Payment', 'settlement' => 'Pelunasan', 'refund' => 'Refund', 'penalty' => 'Denda'][$payment->type] ?? ucfirst($payment->type) }}</p>
                    <p style="margin:0;"><span style="color:#757575;">Status pembayaran:</span> {{ $statusMeta['label'] }}</p>
                </div>
            </div>
        </div>

        {{-- Aksi --}}
        <div style="padding:16px 24px; border-top:1px solid #F9FAFB;">
            @if ($payment->status === 'pending')
                <div style="display:flex; flex-wrap:wrap; align-items:flex-end; gap:16px;">
                    <form method="POST" action="{{ route('office.payments.verify', [$order->no_order, $payment->id]) }}"
                          data-confirm="Terima pembayaran ini?">
                        @csrf
                        <button type="submit" class="pay-btn pay-btn-success" autofocus>
                            <i class="bi bi-check2-circle"></i> Terima Pembayaran
                        </button>
                    </form>

                    <form method="POST" action="{{ route('office.payments.reject', [$order->no_order, $payment->id]) }}"
                          style="display:flex; flex-wrap:wrap; align-items:flex-end; gap:10px;" data-confirm="Tolak pembayaran ini?">
                        @csrf
                        <div>
                            <label for="reason-{{ $payment->id }}" style="display:block; margin-bottom:6px; font-size:12px; font-weight:500; color:#757575;">Alasan tolak</label>
                            <input type="text" name="reason" id="reason-{{ $payment->id }}" required maxlength="500"
                                   placeholder="cth: nominal tidak sesuai" class="pay-input"
                                   style="height:38px; width:240px; border-radius:8px; border:1px solid #ddd; padding:0 12px; font-size:13px; color:#555; box-sizing:border-box;" />
                        </div>
                        <button type="submit" class="pay-btn pay-btn-danger">
                            <i class="bi bi-x-circle"></i> Tolak
                        </button>
                    </form>
                </div>
            @else
                <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px;">
                    <p style="margin:0; font-size:13px; color:#757575;">
                        Pembayaran ini sudah diproses
                        @if ($payment->reject_reason)
                            — alasan tolak: <span style="font-weight:500; color:#9E2B25;">{{ $payment->reject_reason }}</span>
                        @endif
                    </p>
                    <a href="{{ route('office.orders.show', $order->no_order) }}" class="pay-btn pay-btn-ghost">
                        Lihat Pesanan
                    </a>
                </div>
            @endif
        </div>
    </dialog>
@endforeach

<script>
(function () {
    // Klik baris = buka modal detail; tombol Detail pun sama.
    document.querySelectorAll('[data-pay-row]').forEach(function (row) {
        row.addEventListener('click', function (e) {
            if (e.target.closest('button, a, form')) return;
            var dlg = document.getElementById(row.getAttribute('data-target'));
            if (dlg) dlg.showModal();
        });
    });
    document.querySelectorAll('[data-open]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var dlg = document.getElementById(btn.getAttribute('data-open'));
            if (dlg) dlg.showModal();
        });
    });
})();
</script>
@endsection
