@extends('admin.layouts.admin')

@section('title', 'Laporan Penjualan')

@section('content')
<style>
    .rp-cards { display:grid; gap:16px; margin-bottom:24px; grid-template-columns:repeat(3, minmax(0, 1fr)); }
    @media (max-width: 1024px) { .rp-cards { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 640px)  { .rp-cards { grid-template-columns:1fr; } }
    .rp-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; height:38px; padding:0 20px;
              border-radius:9999px; font-size:14px; font-weight:600; text-decoration:none; cursor:pointer; }
    .rp-btn-primary { background:#26222f; color:#fff; border:1px solid #26222f; }
    .rp-btn-primary:hover { background:#3F3A4A; border-color:#3F3A4A; }
    .rp-btn-ghost { background:#fff; color:#555; border:1px solid #ddd; font-weight:500; }
    .rp-btn-ghost:hover { border-color:#757575; }
</style>

<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:24px; font-weight:700; color:#26222f;">Laporan Penjualan</h1>
            <p style="margin:4px 0 0; font-size:14px; color:#757575;">Ringkasan pendapatan & status keuangan</p>
        </div>
        <a href="{{ route('office.reports.export', request()->only(['from','to'])) }}" class="rp-btn rp-btn-primary">
            <i class="bi bi-download"></i> Export CSV
        </a>
    </div>

    {{-- Filter --}}
    <form method="GET" style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; padding:20px; margin-bottom:24px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="display:flex; flex-wrap:wrap; align-items:flex-end; gap:16px;">
            <div>
                <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Dari Tanggal</label>
                <input type="date" name="from" value="{{ $from }}" style="border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; width:160px;">
            </div>
            <div>
                <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Sampai Tanggal</label>
                <input type="date" name="to" value="{{ $to }}" style="border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; width:160px;">
            </div>
            <div style="display:flex; gap:8px;">
                <button type="submit" class="rp-btn rp-btn-primary">
                    Filter
                </button>
                <a href="{{ route('office.reports.index') }}" class="rp-btn rp-btn-ghost">
                    Reset
                </a>
            </div>
        </div>
    </form>

    {{-- Cards --}}
    <div class="rp-cards">
        @php
            $cards = [
                ['label' => 'Total DP Diterima', 'value' => format_rp($totalDp), 'icon' => 'bi-cash-coin', 'bg' => '#E8F0FE', 'color' => '#0C6FA6'],
                ['label' => 'Total Pelunasan', 'value' => format_rp($totalSettlement), 'icon' => 'bi-wallet2', 'bg' => '#E8F5E9', 'color' => '#059669'],
                ['label' => 'Total Penjualan (Selesai)', 'value' => format_rp($totalPenjualan), 'icon' => 'bi-graph-up-arrow', 'bg' => '#DBEAFE', 'color' => '#26222f'],
                ['label' => 'Outstanding', 'value' => format_rp($outstanding), 'icon' => 'bi-hourglass-split', 'bg' => '#FFFBEB', 'color' => '#92400E'],
                ['label' => 'Hangus', 'value' => format_rp($hangus), 'icon' => 'bi-x-circle', 'bg' => '#FFF5F5', 'color' => '#9E2B25'],
                ['label' => 'Denda Diterima', 'value' => format_rp($dendaDiterima), 'icon' => 'bi-exclamation-triangle', 'bg' => '#E8F0FE', 'color' => '#0C6FA6'],
            ];
        @endphp

        @foreach($cards as $card)
        <div style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; padding:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <p style="margin:0; font-size:14px; font-weight:500; color:#757575;">{{ $card['label'] }}</p>
                <div style="width:36px; height:36px; border-radius:8px; background:{{ $card['bg'] }}; color:{{ $card['color'] }}; display:flex; align-items:center; justify-content:center;">
                    <i class="bi {{ $card['icon'] }}"></i>
                </div>
            </div>
            <p style="margin:12px 0 0; font-size:24px; font-weight:700; color:#26222f; font-family:'Roboto Mono', ui-monospace, monospace; font-variant-numeric: tabular-nums;">{{ $card['value'] }}</p>
        </div>
        @endforeach
    </div>

    {{-- Chart --}}
    <div style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; padding:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <div>
                <h2 style="margin:0; font-size:18px; font-weight:700; color:#26222f;">Pendapatan Periode Terpilih</h2>
                <p style="margin:4px 0 0; font-size:12px; color:#757575;">Berdasarkan order valid</p>
            </div>
            <span style="border:1px solid #ddd; background:#F9FAFB; color:#555; padding:4px 12px; border-radius:9999px; font-size:12px; font-weight:600;">
                {{ \Carbon\Carbon::parse($from)->format('d M') }} – {{ \Carbon\Carbon::parse($to)->format('d M Y') }}
            </span>
        </div>
        <div style="position:relative; height:320px;">
            <canvas id="reportChart"></canvas>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('reportChart').getContext('2d');
    const chartData = @json($chartData);

    const gradient = ctx.createLinearGradient(0, 0, 0, 300);
    gradient.addColorStop(0, 'rgba(38, 34, 47, 0.12)');
    gradient.addColorStop(1, 'rgba(38, 34, 47, 0)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: chartData.map(d => d.date.slice(5)),
            datasets: [{
                data: chartData.map(d => d.revenue),
                borderColor: '#26222f',
                backgroundColor: gradient,
                fill: true,
                tension: 0.4,
                borderWidth: 3,
                pointRadius: 0,
                pointHoverRadius: 6,
                pointHoverBackgroundColor: '#fff',
                pointHoverBorderColor: '#26222f',
                pointHoverBorderWidth: 3,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#26222f',
                    padding: 10,
                    displayColors: false,
                    callbacks: {
                        label: function(context) {
                            return 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                        }
                    }
                }
            },
            scales: {
                x: { grid: { display: false }, ticks: { color: '#757575', font: { size: 10 }, maxTicksLimit: 10 } },
                y: {
                    border: { display: false },
                    grid: { color: '#F9FAFB' },
                    ticks: {
                        color: '#757575',
                        font: { size: 10 },
                        callback: function(v) {
                            if (v === 0) return '0';
                            if (Math.abs(v) >= 1000000000) return String(+(v / 1000000000).toFixed(1)).replace('.', ',') + 'M';
                            if (Math.abs(v) >= 1000000) return String(+(v / 1000000).toFixed(1)).replace('.', ',') + 'jt';
                            if (Math.abs(v) >= 1000) return String(+(v / 1000).toFixed(0)) + 'rb';
                            return String(v);
                        }
                    }
                }
            }
        }
    });
});
</script>
@endsection