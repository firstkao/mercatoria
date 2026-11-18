@extends('admin.layouts.admin')

@section('title', 'Refund')

@section('content')
<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- Header --}}
    <div style="margin-bottom:24px;">
        <p style="margin:0 0 2px; font-family:monospace; font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:0.14em; color:#6B7280;">Transaksi</p>
        <h1 style="margin:0; font-size:24px; font-weight:700; color:#111827;">Refund</h1>
        <p style="margin:4px 0 0; font-size:14px; color:#6B7280;">Kelola dan tinjau permintaan pengembalian dana.</p>
    </div>

    {{-- Filter Form --}}
    <form method="GET" style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; padding:16px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="display:flex; flex-wrap:wrap; align-items:flex-end; gap:12px;">
            <div>
                <label for="filter-status" style="display:block; font-family:monospace; font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:0.14em; color:#6B7280; margin-bottom:6px;">Status</label>
                <select name="status" id="filter-status" onchange="this.form.submit()"
                        style="border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; color:#111827; background:#fff; min-width:160px;">
                    <option value="">Semua</option>
                    <option value="requested" @selected($status === 'requested')>Requested</option>
                    <option value="completed" @selected($status === 'completed')>Completed</option>
                    <option value="rejected" @selected($status === 'rejected')>Rejected</option>
                </select>
            </div>
        </div>
    </form>

    {{-- Table Card --}}
    <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="overflow-x:auto;">
            <table style="width:100%; font-size:14px; border-collapse:collapse;">
                <thead>
                    <tr style="background:#F9FAFB; border-bottom:1px solid #F3F4F6; text-align:left;">
                        <th style="padding:12px 20px; font-family:monospace; font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:0.14em; color:#6B7280;">Order</th>
                        <th style="padding:12px 20px; font-family:monospace; font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:0.14em; color:#6B7280;">Amount</th>
                        <th style="padding:12px 20px; font-family:monospace; font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:0.14em; color:#6B7280;">Status</th>
                        <th style="padding:12px 20px; font-family:monospace; font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:0.14em; color:#6B7280;">Reason</th>
                        <th style="padding:12px 20px;"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($refunds as $refund)
                        <tr style="border-bottom:1px solid #F3F4F6;">
                            <td style="padding:14px 20px; font-weight:500; color:#111827;">{{ $refund->order->no_order ?? '—' }}</td>
                            <td style="padding:14px 20px; color:#374151;">{{ format_rp($refund->amount) }}</td>
                            <td style="padding:14px 20px;">
                                @php
                                    $badgeStyle = match ($refund->status) {
                                        'completed' => 'background:#ECFDF5; color:#047857; border:1px solid #A7F3D0;',
                                        'rejected' => 'background:#FEF2F2; color:#DC2626; border:1px solid #FECACA;',
                                        default => 'background:#FEF3C7; color:#92400E; border:1px solid #FDE68A;',
                                    };
                                @endphp
                                <span style="display:inline-flex; align-items:center; border-radius:9999px; padding:3px 10px; font-size:11px; font-weight:600; {{ $badgeStyle }}">
                                    {{ ucfirst($refund->status) }}
                                </span>
                            </td>
                            <td style="padding:14px 20px; color:#6B7280;">{{ \Illuminate\Support\Str::limit($refund->reason ?? '—', 50) }}</td>
                            <td style="padding:14px 20px; text-align:right; white-space:nowrap;">
                                @if ($refund->status === 'requested')
                                    <div style="display:inline-flex; align-items:center; gap:10px;">
                                        <form method="POST" action="{{ route('office.refunds.complete', $refund) }}" style="display:inline;" onsubmit="return confirm('Proses refund ini?')">
                                            @csrf
                                            <button type="submit" style="background:none; border:none; color:#10B981; font-weight:600; font-size:13px; cursor:pointer; padding:0;" onmouseover="this.style.textDecoration='underline'" onmouseout="this.style.textDecoration='none'">Proses</button>
                                        </form>
                                        <form method="POST" action="{{ route('office.refunds.reject', $refund) }}" style="display:inline;" onsubmit="return confirm('Tolak refund ini?')">
                                            @csrf
                                            <button type="submit" style="background:none; border:none; color:#DC2626; font-weight:600; font-size:13px; cursor:pointer; padding:0;" onmouseover="this.style.textDecoration='underline'" onmouseout="this.style.textDecoration='none'">Tolak</button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="padding:48px 20px; text-align:center; color:#9CA3AF;">
                                <i class="bi bi-inbox" style="font-size:32px; display:block; margin-bottom:8px;"></i>
                                Belum ada refund.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    <div style="margin-top:20px;">{{ $refunds->links() }}</div>

</div>
@endsection