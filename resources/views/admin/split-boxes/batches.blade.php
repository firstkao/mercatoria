@extends('admin.layouts.admin')

@section('title', 'Kloter SplitBox')

@section('content')
<div style="background:#F8F9FA; min-height:100vh; padding:24px;">
    <div style="margin-bottom:24px;">
        <p style="margin:0 0 2px; font-family:monospace; font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:0.14em; color:#6B7280;">Katalog</p>
        <h1 style="margin:0; font-size:24px; font-weight:700; color:#111827;">Kloter SplitBox</h1>
        <p style="margin:4px 0 0; font-size:14px; color:#6B7280;">{{ $product->name }}</p>
    </div>

    <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="overflow-x:auto;">
            <table style="width:100%; font-size:14px; border-collapse:collapse;">
                <thead>
                    <tr style="background:#F9FAFB; border-bottom:1px solid #F3F4F6; text-align:left;">
                        <th style="padding:12px 20px; font-family:monospace; font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:0.14em; color:#6B7280;">Kloter</th>
                        <th style="padding:12px 20px; font-family:monospace; font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:0.14em; color:#6B7280;">Status</th>
                        <th style="padding:12px 20px; font-family:monospace; font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:0.14em; color:#6B7280;">Batas Isi</th>
                        <th style="padding:12px 20px; font-family:monospace; font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:0.14em; color:#6B7280;">Slot</th>
                        <th style="padding:12px 20px; font-family:monospace; font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:0.14em; color:#6B7280;">Order</th>
                        <th style="padding:12px 20px;"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($batches as $batch)
                        @php($isOpen = in_array($batch->status, [\App\Models\SplitBoxBatch::STATUS_OPEN, \App\Models\SplitBoxBatch::STATUS_FULL], true))
                        <tr style="border-bottom:1px solid #F3F4F6;">
                            <td style="padding:14px 20px; font-weight:600; color:#111827;">#{{ $batch->batch_no }}{{ $batch->is_auto_opened ? ' <span style="font-size:11px;color:#6B7280;">(auto)</span>' : '' }}</td>
                            <td style="padding:14px 20px;">
                                @php($statusLabels = ['open' => 'Terbuka', 'full' => 'Penuh', 'closed' => 'Ditutup', 'cancelled' => 'Dibatalkan'])
                                <span style="font-size:12px; padding:4px 10px; border-radius:999px; background:{{ $isOpen ? '#ECFDF5' : '#F3F4F6' }}; color:{{ $isOpen ? '#047857' : '#6B7280' }}; font-weight:600;">
                                    {{ $statusLabels[$batch->status] ?? $batch->status }}
                                </span>
                            </td>
                            <td style="padding:14px 20px; color:#374151;">{{ $batch->closes_at ? $batch->closes_at->format('d/m/Y H:i') : '—' }}</td>
                            <td style="padding:14px 20px; color:#374151;">{{ $batch->batch_slots_count }}</td>
                            <td style="padding:14px 20px; color:#374151;">{{ $orderCounts[$batch->id] ?? 0 }}</td>
                            <td style="padding:14px 20px; text-align:right;">
                                @if ($isOpen)
                                    <form method="POST" action="{{ route('office.split-box-batches.close-refund', $batch) }}" style="display:inline;" data-confirm="Tutup kloter #{{ $batch->batch_no }} dan buat refund semua order terdampak (transfer manual)?">
                                        @csrf
                                        <button type="submit" style="background:#B91C1C; color:#fff; border:none; border-radius:8px; padding:8px 14px; font-size:13px; font-weight:600; cursor:pointer;">Tutup &amp; Refund</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="padding:24px 20px; text-align:center; color:#6B7280;">Belum ada kloter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
