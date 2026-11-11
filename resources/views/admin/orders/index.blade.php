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

    {{-- Page header --}}
    <div>
        <h1 style="font-size:24px;font-weight:700;color:#111827;">Daftar Pesanan</h1>
        <p style="font-size:14px;color:#6B7280;margin-top:2px;">Kelola semua pesanan customer</p>
    </div>

    {{-- Toolbar --}}
    <form method="GET" class="mt-6">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-t-xl border border-[#E5E7EB] bg-white px-5 py-4" style="border-bottom:none;">
            <div class="flex flex-wrap items-center gap-3">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari pesanan..."
                       style="width:280px;height:40px;border:1px solid #E5E7EB;border-radius:8px;padding:0 12px;font-size:14px;color:#111827;">
                <select name="status" onchange="this.form.submit()"
                        style="height:40px;border:1px solid #E5E7EB;border-radius:8px;padding:0 12px;font-size:14px;color:#111827;background:#fff;">
                    <option value="">Semua Status</option>
                    @foreach (['menunggu_pembayaran', 'ditahan', 'pembayaran_diterima', 'sedang_diproses', 'sampai_wh_china', 'dikirim_ke_indonesia', 'bea_cukai', 'sampai_wh_indonesia', 'menunggu_pelunasan_pengambilan', 'sedang_dikemas', 'selesai', 'pembayaran_gagal', 'dana_dikembalikan', 'hangus', 'hangus_permanen', 'menunggu_denda'] as $s)
                        <option value="{{ $s }}" @selected(request('status') === $s)>{{ order_status_label($s) }}</option>
                    @endforeach
                </select>
                @if (request()->has('status') || request()->has('q'))
                    <a href="{{ route('office.orders.index') }}" style="font-size:14px;color:#6B7280;text-decoration:underline;">Reset</a>
                @endif
            </div>
            <a href="{{ route('office.reports.export') }}"
               class="inline-flex items-center gap-2"
               style="background:#fff;border:1px solid #E5E7EB;color:#374151;height:40px;padding:0 16px;border-radius:8px;font-size:14px;">
                <i class="bi bi-download" style="font-size:15px;"></i>
                Export
            </a>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto rounded-b-xl border border-t-0 border-[#E5E7EB] bg-white" style="overflow:hidden;">
            <table class="w-full">
                <thead>
                    <tr style="background:#F9FAFB;border-bottom:1px solid #E5E7EB;">
                        <th style="padding:12px 20px;font-size:12px;font-weight:600;letter-spacing:0.05em;text-transform:uppercase;color:#6B7280;text-align:left;">No. Order</th>
                        <th style="padding:12px 20px;font-size:12px;font-weight:600;letter-spacing:0.05em;text-transform:uppercase;color:#6B7280;text-align:left;">Customer</th>
                        <th style="padding:12px 20px;font-size:12px;font-weight:600;letter-spacing:0.05em;text-transform:uppercase;color:#6B7280;text-align:left;">Items</th>
                        <th style="padding:12px 20px;font-size:12px;font-weight:600;letter-spacing:0.05em;text-transform:uppercase;color:#6B7280;text-align:left;">Total</th>
                        <th style="padding:12px 20px;font-size:12px;font-weight:600;letter-spacing:0.05em;text-transform:uppercase;color:#6B7280;text-align:left;">Status</th>
                        <th style="padding:12px 20px;font-size:12px;font-weight:600;letter-spacing:0.05em;text-transform:uppercase;color:#6B7280;text-align:left;">Tanggal</th>
                        <th style="padding:12px 20px;font-size:12px;font-weight:600;letter-spacing:0.05em;text-transform:uppercase;color:#6B7280;text-align:right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        @php $bdg = $badge($order->status); @endphp
                        <tr class="transition-colors hover:bg-[#F9FAFB]" style="border-bottom:1px solid #F3F4F6;">
                            <td style="padding:16px 20px;font-size:14px;color:#374151;font-family:'IBM Plex Mono',monospace;font-weight:500;">{{ $order->no_order }}</td>
                            <td style="padding:16px 20px;">
                                <div style="font-size:14px;color:#374151;">{{ $order->user->name ?? '-' }}</div>
                                <div style="font-size:12px;color:#9CA3AF;">{{ $order->user->email ?? '' }}</div>
                            </td>
                            <td style="padding:16px 20px;font-size:14px;color:#374151;">{{ $order->items_count }}</td>
                            <td style="padding:16px 20px;font-size:14px;color:#374151;font-family:'IBM Plex Mono',monospace;font-weight:600;">{{ format_rp($order->total) }}</td>
                            <td style="padding:16px 20px;">
                                <span style="display:inline-flex;padding:4px 10px;border-radius:9999px;font-size:12px;font-weight:500;background:{{ $bdg['bg'] }};color:{{ $bdg['fg'] }};">{{ order_status_label($order->status) }}</span>
                            </td>
                            <td style="padding:16px 20px;font-size:14px;color:#374151;">{{ $order->created_at->format('d M Y, H:i') }}</td>
                            <td style="padding:16px 20px;text-align:right;">
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('office.orders.show', $order->no_order) }}" title="Lihat detail"
                                       style="width:32px;height:32px;border-radius:8px;background:transparent;color:#6B7280;display:flex;align-items:center;justify-content:center;transition:all 0.15s;"
                                       onmouseover="this.style.background='#EEF2FF';this.style.color='#4F46E5'" onmouseout="this.style.background='transparent';this.style.color='#6B7280'">
                                        <i class="bi bi-eye" style="font-size:16px;"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" style="padding:32px;text-align:center;font-size:14px;color:#6B7280;">Tidak ada order ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-b-xl border border-t-0 border-[#E5E7EB] bg-white px-5 py-4">
            <p style="font-size:13px;color:#6B7280;">
                Menampilkan {{ $orders->firstItem() ?? 0 }}-{{ $orders->lastItem() ?? 0 }} dari {{ $orders->total() }} pesanan
            </p>
            <div class="flex items-center gap-2">
                @if ($orders->onFirstPage())
                    <span style="width:36px;height:36px;border-radius:8px;border:1px solid #E5E7EB;display:inline-flex;align-items:center;justify-content:center;color:#9CA3AF;">&larr;</span>
                @else
                    <a href="{{ $orders->previousPageUrl() }}" style="width:36px;height:36px;border-radius:8px;border:1px solid #E5E7EB;display:inline-flex;align-items:center;justify-content:center;color:#374151;">&larr;</a>
                @endif
                @foreach ($orders->getUrlRange(max(1, $orders->currentPage() - 2), min($orders->lastPage(), $orders->currentPage() + 2)) as $page => $url)
                    @if ($page == $orders->currentPage())
                        <span style="width:36px;height:36px;border-radius:8px;background:#4F46E5;color:#fff;border:1px solid #4F46E5;display:inline-flex;align-items:center;justify-content:center;font-weight:600;">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" style="width:36px;height:36px;border-radius:8px;border:1px solid #E5E7EB;display:inline-flex;align-items:center;justify-content:center;color:#374151;">{{ $page }}</a>
                    @endif
                @endforeach
                @if ($orders->hasMorePages())
                    <a href="{{ $orders->nextPageUrl() }}" style="width:36px;height:36px;border-radius:8px;border:1px solid #E5E7EB;display:inline-flex;align-items:center;justify-content:center;color:#374151;">&rarr;</a>
                @else
                    <span style="width:36px;height:36px;border-radius:8px;border:1px solid #E5E7EB;display:inline-flex;align-items:center;justify-content:center;color:#9CA3AF;">&rarr;</span>
                @endif
            </div>
        </div>
    </form>
@endsection
