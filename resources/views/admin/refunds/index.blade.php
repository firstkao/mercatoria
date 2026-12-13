@extends('admin.layouts.admin')

@section('title', 'Pengembalian Dana')

@section('content')
<style>
    .rf-btn { display:inline-flex; align-items:center; justify-content:center; gap:6px; height:30px; padding:0 12px;
              border-radius:9999px; font-size:12px; font-weight:500; cursor:pointer; text-decoration:none; }
    .rf-btn-ghost { background:#fff; color:#555; border:1px solid #ddd; }
    .rf-btn-ghost:hover { border-color:#757575; }
    .rf-btn-success { background:#E8F5E9; color:#167A3D; border:1px solid #CDE8D4; }
    .rf-btn-success:hover { background:#CDE8D4; }
    .rf-btn-danger { background:#FFF5F5; color:#9E2B25; border:1px solid #F3C4C4; }
    .rf-btn-danger:hover { border-color:#9E2B25; }
    .rf-badge { display:inline-flex; align-items:center; gap:6px; border-radius:9999px; padding:4px 10px; font-size:12px; font-weight:600; }
    .rf-badge-dot { width:6px; height:6px; border-radius:9999px; background:currentColor; }
</style>

<div class="p-4 sm:p-6 lg:p-8">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Pengembalian Dana</h1>
            <p style="margin:4px 0 0; font-size:13px; color:#757575;">Kelola dan tinjau permintaan pengembalian dana.</p>
        </div>
    </div>

    {{-- Filter --}}
    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; padding:20px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <form method="GET">
            <div style="display:flex; flex-wrap:wrap; align-items:flex-end; gap:12px;">
                <div>
                    <label for="filter-status" style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Status</label>
                    <select name="status" id="filter-status" onchange="this.form.submit()"
                            style="border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; color:#26222f; background:#fff; min-width:160px;">
                        <option value="">Semua</option>
                        <option value="requested" @selected($status === 'requested')>Requested</option>
                        <option value="completed" @selected($status === 'completed')>Completed</option>
                        <option value="rejected" @selected($status === 'rejected')>Rejected</option>
                    </select>
                </div>
            </div>
        </form>
    </div>

    {{-- Tabel --}}
    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid #F9FAFB;">
            <div>
                <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Daftar Pengembalian Dana</h2>
                <p style="margin:4px 0 0; font-size:12px; color:#757575;">Proses atau tolak permintaan yang masih menunggu.</p>
            </div>
            <span style="background:#F9FAFB; border:1px solid #ddd; color:#555; font-size:12px; font-weight:600; padding:4px 12px; border-radius:9999px;">{{ $refunds->total() }} permintaan</span>
        </div>

        <div style="overflow-x:auto;">
            <table style="width:100%; font-size:14px; border-collapse:collapse;">
                <thead>
                    <tr style="background:#F9FAFB; border-bottom:1px solid #F9FAFB; text-align:left;">
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Pesanan</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Nominal</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Status</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Alasan</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Dibuat</th>
                        <th style="padding:12px 20px; text-align:right; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($refunds as $refund)
                        <tr style="border-bottom:1px solid #F9FAFB;">
                            <td style="padding:14px 20px; font-weight:500; color:#26222f;">{{ $refund->order->no_order ?? '—' }}</td>
                            <td style="padding:14px 20px; font-weight:500; color:#26222f;">{{ format_rp($refund->amount) }}</td>
                            <td style="padding:14px 20px;">
                                @php
                                    $badgeStyle = match ($refund->status) {
                                        'completed' => 'background:#E8F5E9; color:#167A3D;',
                                        'rejected' => 'background:#FFF5F5; color:#9E2B25;',
                                        default => 'background:#FEF3C7; color:#92400E;',
                                    };
                                @endphp
                                <span class="rf-badge" style="{{ $badgeStyle }}"><span class="rf-badge-dot"></span>{{ ucfirst($refund->status) }}</span>
                            </td>
                            <td style="padding:14px 20px; color:#757575; max-width:280px;">{{ \Illuminate\Support\Str::limit($refund->reason ?? '—', 50) }}</td>
                            <td style="padding:14px 20px; color:#757575; font-size:13px;">{{ $refund->created_at->translatedFormat('d M Y H:i') }}</td>
                            <td style="padding:14px 20px; text-align:right; white-space:nowrap;">
                                @if ($refund->status === 'requested')
                                    <div style="display:inline-flex; align-items:center; gap:6px;">
                                        <form method="POST" action="{{ route('office.refunds.complete', $refund) }}" style="display:inline;" data-confirm="Proses refund ini?">
                                            @csrf
                                            <button type="submit" class="rf-btn rf-btn-success">Proses</button>
                                        </form>
                                        <form method="POST" action="{{ route('office.refunds.reject', $refund) }}" style="display:inline;" data-confirm="Tolak refund ini?">
                                            @csrf
                                            <button type="submit" class="rf-btn rf-btn-danger">Tolak</button>
                                        </form>
                                    </div>
                                @elseif ($refund->status === 'rejected')
                                    <span style="font-size:12px; color:#9E2B25;">Ditolak</span>
                                @elseif ($refund->status === 'completed')
                                    <span style="font-size:12px; color:#167A3D;">Selesai</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="padding:48px 20px; text-align:center; color:#757575;">
                                <i class="bi bi-inbox" style="font-size:40px; display:block; margin-bottom:8px; color:#ddd;"></i>
                                Belum ada permintaan pengembalian dana.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($refunds->hasPages())
        <div style="margin-top:20px;">{{ $refunds->links('pagination::admin-pager') }}</div>
    @endif

</div>
@endsection
