@extends('admin.layouts.admin')

@section('title', 'Verifikasi Pembayaran')

@section('content')
@php
    $typeLabels = [
        \App\Models\Payment::TYPE_DP => 'DP',
        \App\Models\Payment::TYPE_FULL => 'Bayar Penuh',
        \App\Models\Payment::TYPE_SETTLEMENT => 'Pelunasan',
        \App\Models\Payment::TYPE_REFUND => 'Refund',
        \App\Models\Payment::TYPE_PENALTY => 'Denda',
    ];
    $typeLabel = fn ($t) => $typeLabels[$t] ?? ucfirst((string) $t);
@endphp
<style>
    .pay-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; height:38px; padding:0 20px;
               border-radius:9999px; font-size:13px; font-weight:600; cursor:pointer; text-decoration:none; }
    .pay-btn-sm { height:30px; padding:0 12px; font-size:12px; font-weight:500; }
    .pay-btn-success { background:#E8F5E9; color:#167A3D; border:1px solid #CDE8D4; }
    .pay-btn-success:hover { background:#CDE8D4; }
    .pay-btn-solid { background:#167A3D; color:#fff; border:1px solid #167A3D; }
    .pay-btn-solid:hover { background:#126431; border-color:#126431; }
    .pay-btn-danger { background:#fff; color:#9E2B25; border:1px solid #F3C4C4; }
    .pay-btn-danger:hover { border-color:#9E2B25; background:#FFF5F5; }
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
        <p style="margin:4px 0 0; font-size:13px; color:#757575;">Cek bukti transfer, cocokkan nominalnya, lalu terima atau tolak.</p>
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
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Tipe</th>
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
                            <td style="padding:16px 20px; color:#555; font-size:13px;">{{ $typeLabel($payment->type) }}</td>
                            <td style="padding:16px 20px; color:#555; font-size:13px;">{{ strtoupper($payment->method ?? $order->payment_method ?? '-') }}</td>
                            <td style="padding:16px 20px; font-weight:500; color:#26222f; font-family:'Roboto Mono',monospace; font-size:13px;">{{ format_rp($payment->amount) }}</td>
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
                            <td colspan="8" style="padding:48px 20px; text-align:center; color:#757575;">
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

{{-- ─── MODAL DETAIL: bukti + rincian DP/FP/Pelunasan ─── --}}
@foreach ($payments as $payment)
    @php
        $order = $payment->order;
        $statusMeta = match ($payment->status) {
            'pending' => ['label' => 'Menunggu Verifikasi', 'bg' => '#FEF3C7', 'fg' => '#92400E'],
            'verified' => ['label' => 'Terverifikasi', 'bg' => '#E8F5E9', 'fg' => '#167A3D'],
            default => ['label' => 'Ditolak', 'bg' => '#FFF5F5', 'fg' => '#9E2B25'],
        };
        $proof = $payment->proof_path ?? $payment->file_path ?? null;
        $bd = $breakdowns[$order->id] ?? null;
        $isMoneyIn = in_array($payment->type, [\App\Models\Payment::TYPE_DP, \App\Models\Payment::TYPE_FULL, \App\Models\Payment::TYPE_SETTLEMENT], true);
        $sisaSekarang = $bd ? max(0, $bd['total'] - $bd['paid'] - $bd['refunded']) : 0;
        $sisaSetelah = $bd && $payment->status === 'pending' && $isMoneyIn
            ? max(0, $bd['total'] - $bd['paid'] - $bd['refunded'] - (float) $payment->amount)
            : $sisaSekarang;
    @endphp

    <dialog id="pay-{{ $payment->id }}" aria-labelledby="pay-title-{{ $payment->id }}"
            style="margin:auto; width:calc(100% - 2rem); max-width:760px; border:1px solid #ddd; border-radius:16px; padding:0; box-shadow:0 25px 50px rgba(0,0,0,0.15);">

        {{-- Head modal --}}
        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; padding:16px 24px; border-bottom:1px solid #F9FAFB;">
            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:10px;">
                <span id="pay-title-{{ $payment->id }}" style="font-family:'Roboto Mono',monospace; font-size:16px; font-weight:700; color:#26222f;">{{ $order->no_order ?? '-' }}</span>
                @if ($bd)
                    <span class="pay-badge" style="background:#F1F0F4; color:#26222f;">{{ $bd['scheme'] }}</span>
                @endif
                <span class="pay-badge" style="background:{{ $statusMeta['bg'] }}; color:{{ $statusMeta['fg'] }};"><span class="pay-badge-dot"></span>{{ $statusMeta['label'] }}</span>
            </div>
            <button type="button" class="pay-close" onclick="document.getElementById('pay-{{ $payment->id }}').close()"
                    aria-label="Tutup">&times;</button>
        </div>

        <div style="padding:20px 24px; max-height:calc(100vh - 220px); overflow-y:auto;">
            {{-- Bukti (kiri) + pembayaran ini & rincian uang (kanan) --}}
            <div style="display:flex; flex-wrap:wrap; align-items:flex-start; gap:20px; margin-bottom:16px;">
                <div style="flex:0 1 360px;">
                    <p style="margin:0 0 8px; font-size:12px; font-weight:600; color:#757575;">BUKTI TRANSFER</p>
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
                </div>

                <div style="flex:1 1 260px; min-width:240px;">
                    <p style="margin:0 0 8px; font-size:12px; font-weight:600; color:#757575;">PEMBAYARAN INI</p>
                    <div style="display:flex; flex-wrap:wrap; align-items:baseline; gap:10px; margin-bottom:12px;">
                        <span style="font-family:'Roboto Mono',monospace; font-size:22px; font-weight:700; color:#26222f;">{{ format_rp($payment->amount) }}</span>
                        <span class="pay-badge" style="background:#F1F0F4; color:#26222f;">{{ $typeLabel($payment->type) }}</span>
                    </div>
                    <p style="margin:0; font-size:13px; color:#555;">{{ $order->user->name ?? '-' }} <span style="color:#757575;">· {{ strtoupper($payment->method ?? $order->payment_method ?? '-') }}</span></p>
                    <p style="margin:2px 0 0; font-size:12px; color:#757575;">
                        Upload: {{ $payment->uploaded_at?->format('d/m/Y H:i') ?? '-' }}
                        @if ($payment->verified_at)
                            · Diverifikasi {{ $payment->verified_at->format('d/m/Y H:i') }}{{ $payment->verifier?->name ? ' oleh '.$payment->verifier->name : '' }}
                        @endif
                    </p>
                    @if ($payment->reject_reason)
                        <p style="margin:6px 0 0; font-size:12px; color:#9E2B25;">Alasan tolak: {{ $payment->reject_reason }}</p>
                    @endif

                    @if ($bd)
                        <div style="margin-top:14px; border:1px solid #ddd; border-radius:12px; padding:14px 16px; font-size:13px;">
                            <p style="margin:0 0 10px; font-size:12px; font-weight:600; color:#757575;">RINCIAN PESANAN ({{ $bd['scheme'] }})</p>
                            <div style="display:flex; flex-direction:column; gap:7px;">
                                <div style="display:flex; justify-content:space-between; gap:12px;">
                                    <span style="color:#757575;">Nilai barang</span>
                                    <span style="font-family:'Roboto Mono',monospace; color:#26222f;">{{ format_rp($bd['total']) }}</span>
                                </div>
                                @if ($bd['paid'] > 0)
                                    <div style="display:flex; justify-content:space-between; gap:12px;">
                                        <span style="color:#757575;">Sudah diterima</span>
                                        <span style="font-family:'Roboto Mono',monospace; color:#167A3D;">−{{ format_rp($bd['paid']) }}</span>
                                    </div>
                                    @if ($bd['dp'] > 0 && $bd['settlement'] > 0)
                                        <div style="display:flex; justify-content:space-between; gap:12px;">
                                            <span style="color:#757575; padding-left:12px;">DP · Pelunasan</span>
                                            <span style="font-family:'Roboto Mono',monospace; font-size:12px; color:#757575;">{{ format_rp($bd['dp']) }} · {{ format_rp($bd['settlement']) }}</span>
                                        </div>
                                    @endif
                                @endif
                                @if ($bd['refunded'] > 0)
                                    <div style="display:flex; justify-content:space-between; gap:12px;">
                                        <span style="color:#757575;">Refund selesai</span>
                                        <span style="font-family:'Roboto Mono',monospace; color:#9E2B25;">−{{ format_rp($bd['refunded']) }}</span>
                                    </div>
                                @endif
                                <div style="display:flex; justify-content:space-between; gap:12px; border-top:1px solid #F9FAFB; padding-top:7px;">
                                    <span style="font-weight:600; color:#26222f;">Sisa pelunasan</span>
                                    <span style="font-family:'Roboto Mono',monospace; font-weight:700; color:{{ $sisaSekarang > 0 ? '#26222f' : '#167A3D' }};">{{ $sisaSekarang > 0 ? format_rp($sisaSekarang) : 'Lunas' }}</span>
                                </div>
                                @if ($bd['biaya_co'] > 0)
                                    <div style="display:flex; justify-content:space-between; gap:12px;">
                                        <span style="color:#757575;">Bayar di CO Marketplace <span style="font-size:11px;">(info harga)</span></span>
                                        <span style="font-family:'Roboto Mono',monospace; color:#757575;">{{ format_rp($bd['biaya_co']) }}</span>
                                    </div>
                                @endif
                            </div>
                            @if ($payment->status === 'pending' && $isMoneyIn)
                                <p style="margin:10px 0 0; padding-top:10px; border-top:1px solid #F9FAFB; font-size:12px; color:#757575;">
                                    Kalau pembayaran ini diterima → sisa
                                    <strong style="color:{{ $sisaSetelah > 0 ? '#26222f' : '#167A3D' }}">{{ $sisaSetelah > 0 ? format_rp($sisaSetelah) : 'Rp 0 — lunas' }}</strong>
                                </p>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            {{-- Item pesanan --}}
            <table style="width:100%; font-size:13px; border-collapse:collapse; margin-bottom:4px;">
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
        </div>

        {{-- Aksi --}}
        @if ($payment->status === 'pending')
            <div style="padding:16px 24px; border-top:1px solid #F9FAFB; background:#F9FAFB;">
                {{-- Alasan tolak di baris sendiri; aksi sejajar di bawah —
                     urutan baca: isi alasan (kalau menolak) → Tolak / Terima. --}}
                <form method="POST" action="{{ route('office.payments.reject', [$order->no_order, $payment->id]) }}"
                      data-confirm="Tolak pembayaran ini?">
                    @csrf
                    <input type="text" name="reason" id="reason-{{ $payment->id }}" required maxlength="500"
                           placeholder="Alasan tolak — wajib kalau menolak, cth: nominal tidak sesuai"
                           class="pay-input" aria-label="Alasan tolak"
                           style="height:38px; width:100%; border-radius:8px; border:1px solid #ddd; padding:0 12px; font-size:13px; color:#555; box-sizing:border-box; margin-bottom:12px;" />
                    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px;">
                        <a href="{{ route('office.orders.show', $order->no_order) }}" class="pay-btn pay-btn-ghost">
                            Buka detail pesanan →
                        </a>
                        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:10px;">
                            <button type="submit" class="pay-btn pay-btn-danger">
                                <i class="bi bi-x-circle"></i> Tolak
                            </button>
                        </div>
                    </div>
                </form>
                <form method="POST" action="{{ route('office.payments.verify', [$order->no_order, $payment->id]) }}"
                      data-confirm="Terima pembayaran ini?" style="margin-top:12px; display:flex; justify-content:flex-end;">
                    @csrf
                    <button type="submit" class="pay-btn pay-btn-solid">
                        <i class="bi bi-check2-circle"></i> Terima Pembayaran
                    </button>
                </form>
            </div>
        @else
            <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; padding:16px 24px; border-top:1px solid #F9FAFB; background:#F9FAFB;">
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
