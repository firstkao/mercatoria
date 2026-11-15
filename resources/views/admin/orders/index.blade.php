@extends('admin.layouts.admin')

@section('title', 'Orders')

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
@endphp

<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- Header --}}
        <style>
        .or-page { display:inline-flex; align-items:center; justify-content:center; width:36px; height:36px; border:1px solid #E5E7EB;
                   border-radius:8px; background:#fff; color:#374151; text-decoration:none; }
        .or-page:hover { background:#F9FAFB; border-color:#9CA3AF; }
        .or-page.is-disabled { color:#D1D5DB; pointer-events:none; }
        .or-page.is-active { background:#4F46E5; border-color:#4F46E5; color:#fff; font-weight:600; }
        .or-btn { display:inline-flex; align-items:center; justify-content:center; gap:6px; height:38px; padding:0 18px;
                  border-radius:8px; font-size:14px; font-weight:600; text-decoration:none; cursor:pointer; }
        .or-btn-primary { background:#4F46E5; color:#fff; border:1px solid #4F46E5; }
        .or-btn-primary:hover { background:#4338CA; border-color:#4338CA; }
        .or-btn-secondary { background:#fff; color:#374151; border:1px solid #E5E7EB; }
        .or-btn-secondary:hover { border-color:#4F46E5; color:#4F46E5; }
        .or-input { height:38px; border:1px solid #E5E7EB; border-radius:8px; padding:0 12px; font-size:14px; box-sizing:border-box; }
    </style>
<div style="margin-bottom:24px;">
        <h1 style="margin:0; font-size:24px; font-weight:700; color:#111827;">Daftar Pesanan</h1>
        <p style="margin:4px 0 0; font-size:14px; color:#6B7280;">Kelola semua pesanan customer</p>
    </div>

    {{-- Filter + Export --}}
    <form method="GET" style="background:#fff; border:1px solid #F3F4F6; border-radius:16px 16px 0 0; padding:16px 20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px;">
            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:12px;">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari pesanan..."
                       style="width:260px; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px;">
                <select name="status"
                        style="border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; background:#fff;">
                    <option value="">Semua Status</option>
                    @foreach (['menunggu_pembayaran', 'ditahan', 'pembayaran_diterima', 'sedang_diproses', 'sampai_wh_china', 'dikirim_ke_indonesia', 'bea_cukai', 'sampai_wh_indonesia', 'menunggu_pelunasan_pengambilan', 'sedang_dikemas', 'selesai', 'pembayaran_gagal', 'dana_dikembalikan', 'hangus', 'hangus_permanen', 'menunggu_denda'] as $s)
                        <option value="{{ $s }}" @selected(request('status') === $s)>{{ order_status_label($s) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="or-btn or-btn-primary">
                    <i class="bi bi-search"></i> Cari
                </button>
                @if (request()->has('status') || request()->has('q'))
                    <a href="{{ route('office.orders.index') }}" style="font-size:14px; color:#6B7280; text-decoration:underline;">Reset</a>
                @endif
            </div>
            <div style="display:flex; align-items:center; gap:8px;">
                <a href="{{ route('office.orders.inject') }}" class="or-btn or-btn-primary">
                    <i class="bi bi-plus-lg"></i>
                    Tambah Order
                </a>
                <a href="{{ route('office.reports.export') }}" class="or-btn or-btn-secondary">
                    <i class="bi bi-download"></i>
                    Export
                </a>
            </div>
        </div>
    </form>

    {{-- Tabel --}}
    <div style="background:#fff; border:1px solid #F3F4F6; border-top:none; border-radius:0 0 16px 16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="overflow-x:auto;">
            <table style="width:100%; font-size:14px; border-collapse:collapse;">
                <thead>
                    <tr style="background:#F9FAFB; border-bottom:1px solid #F3F4F6;">
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">No. Order</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Customer</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Items</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Total</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Status</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Tanggal</th>
                        <th style="padding:12px 20px; text-align:right; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        @php $bdg = $badge($order->status); @endphp
                        <tr style="border-bottom:1px solid #F3F4F6;">
                            <td style="padding:16px 20px; font-family:monospace; font-weight:500; color:#111827;">{{ $order->no_order }}</td>
                            <td style="padding:16px 20px;">
                                <div style="font-weight:500; color:#111827;">{{ $order->user->name ?? '-' }}</div>
                                <div style="font-size:12px; color:#6B7280;">{{ $order->user->email ?? '' }}</div>
                            </td>
                            <td style="padding:16px 20px; color:#374151;">{{ $order->items_count }}</td>
                            <td style="padding:16px 20px; font-weight:600; color:#111827;">{{ format_rp($order->total) }}</td>
                            <td style="padding:16px 20px;">
                                <span style="display:inline-block; padding:4px 10px; border-radius:9999px; font-size:12px; font-weight:600; background:{{ $bdg['bg'] }}; color:{{ $bdg['fg'] }};">
                                    {{ order_status_label($order->status) }}
                                </span>
                            </td>
                            <td style="padding:16px 20px; color:#374151;">{{ $order->created_at->format('d M Y, H:i') }}</td>
                            <td style="padding:16px 20px; text-align:right;">
                                <a href="{{ route('office.orders.show', $order->no_order) }}"
                                   style="display:inline-flex; align-items:center; justify-content:center; width:32px; height:32px; border-radius:8px; color:#6B7280; text-decoration:none;"
                                   onmouseover="this.style.background='#EEF2FF'; this.style.color='#4F46E5';"
                                   onmouseout="this.style.background='transparent'; this.style.color='#6B7280';">
                                    <i class="bi bi-eye" style="font-size:16px;"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="padding:48px 20px; text-align:center; color:#6B7280;">
                                Tidak ada order ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div style="padding:16px 20px; border-top:1px solid #F3F4F6; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <p style="margin:0; font-size:13px; color:#6B7280;">
                Menampilkan {{ $orders->firstItem() ?? 0 }}-{{ $orders->lastItem() ?? 0 }} dari {{ $orders->total() }} pesanan
            </p>
            <div style="display:flex; align-items:center; gap:4px;">
                @if ($orders->onFirstPage())
                    <span class="or-page is-disabled"><i class="bi bi-chevron-left"></i></span>
                @else
                    <a href="{{ $orders->previousPageUrl() }}" class="or-page"><i class="bi bi-chevron-left"></i></a>
                @endif

                @foreach ($orders->getUrlRange(max(1, $orders->currentPage() - 2), min($orders->lastPage(), $orders->currentPage() + 2)) as $page => $url)
                    @if ($page == $orders->currentPage())
                        <span class="or-page is-active">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="or-page">{{ $page }}</a>
                    @endif
                @endforeach

                @if ($orders->hasMorePages())
                    <a href="{{ $orders->nextPageUrl() }}" class="or-page"><i class="bi bi-chevron-right"></i></a>
                @else
                    <span class="or-page is-disabled"><i class="bi bi-chevron-right"></i></span>
                @endif
            </div>
        </div>
    </div>

</div>
@endsection