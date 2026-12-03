@extends('admin.layouts.admin')

@section('title', 'Kloter SplitBox')

@section('content')
<div class="p-4 sm:p-6 lg:p-8">
    <div style="margin-bottom:24px;">
        <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Kloter SplitBox</h1>
        <p style="margin:4px 0 0; font-size:13px; color:#757575;">{{ $product->name }}</p>
    </div>

    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="overflow-x:auto;">
            <table style="width:100%; font-size:14px; border-collapse:collapse;">
                <thead>
                    <tr style="background:#F9FAFB; border-bottom:1px solid #F9FAFB; text-align:left;">
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Kloter</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Status</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Batas Isi</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Slot</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Pesanan</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($batches as $batch)
                        @php($isOpen = in_array($batch->status, [\App\Models\SplitBoxBatch::STATUS_OPEN, \App\Models\SplitBoxBatch::STATUS_FULL], true))
                        <tr style="border-bottom:1px solid #F9FAFB;">
                            <td style="padding:14px 20px; font-weight:600; color:#26222f;">#{{ $batch->batch_no }}{{ $batch->is_auto_opened ? ' <span style="font-size:11px;color:#757575;">(auto)</span>' : '' }}</td>
                            <td style="padding:14px 20px;">
                                @php($statusLabels = ['open' => 'Terbuka', 'full' => 'Penuh', 'closed' => 'Ditutup', 'cancelled' => 'Dibatalkan'])
                                <span style="font-size:12px; padding:4px 10px; border-radius:999px; background:{{ $isOpen ? '#E8F5E9' : '#F9FAFB' }}; color:{{ $isOpen ? '#167A3D' : '#757575' }}; font-weight:600;">
                                    {{ $statusLabels[$batch->status] ?? $batch->status }}
                                </span>
                            </td>
                            <td style="padding:14px 20px; color:#555;">{{ $batch->closes_at ? $batch->closes_at->format('d/m/Y H:i') : '—' }}</td>
                            <td style="padding:14px 20px; color:#555;">{{ $batch->batch_slots_count }}</td>
                            <td style="padding:14px 20px; color:#555;">{{ $orderCounts[$batch->id] ?? 0 }}</td>
                            <td style="padding:14px 20px; text-align:right;">
                                @if ($isOpen)
                                    <form method="POST" action="{{ route('office.split-box-batches.close-refund', $batch) }}" style="display:inline;" data-confirm="Tutup kloter #{{ $batch->batch_no }} dan buat refund semua order terdampak (transfer manual)?">
                                        @csrf
                                        <button type="submit" style="background:#fff; color:#9E2B25; border:1px solid #F3C4C4; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">Tutup &amp; Refund</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="padding:24px 20px; text-align:center; color:#757575;">Belum ada kloter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
