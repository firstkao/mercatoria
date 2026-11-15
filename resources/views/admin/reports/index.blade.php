@extends('admin.layouts.admin')

@section('title', 'Laporan Penjualan')

@section('content')
<style>
    .rp-cards { display:grid; gap:16px; margin-bottom:24px; grid-template-columns:repeat(3, minmax(0, 1fr)); }
    @media (max-width: 1024px) { .rp-cards { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 640px)  { .rp-cards { grid-template-columns:1fr; } }
    .rp-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; height:38px; padding:0 20px;
              border-radius:8px; font-size:14px; font-weight:600; text-decoration:none; cursor:pointer; }
    .rp-btn-primary { background:#4F46E5; color:#fff; border:1px solid #4F46E5; }
    .rp-btn-primary:hover { background:#4338CA; border-color:#4338CA; }
    .rp-btn-ghost { background:#fff; color:#374151; border:1px solid #E5E7EB; font-weight:500; }
    .rp-btn-ghost:hover { border-color:#9CA3AF; }
</style>

<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:24px; font-weight:700; color:#111827;">Laporan Penjualan</h1>
            <p style="margin:4px 0 0; font-size:14px; color:#6B7280;">Ringkasan pendapatan & status keuangan</p>
        </div>
        <a href="{{ route('office.reports.export', request()->only(['from','to'])) }}" class="rp-btn rp-btn-primary">
            <i class="bi bi-download"></i> Export CSV
        </a>
    </div>

    {{-- Filter --}}
    <form method="GET" style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; padding:20px; margin-bottom:24px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="display:flex; flex-wrap:wrap; align-items:flex-end; gap:16px;">
            <div>
                <label style="display:block; font-size:12px; font-weight:500; color:#6B7280; margin-bottom:6px;">Dari Tanggal</label>
                <input type="date" name="from" value="{{ $from }}" style="border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; width:160px;">
            </div>
            <div>
                <label style="display:block; font-size:12px; font-weight:500; color:#6B7280; margin-bottom:6px;">Sampai Tanggal</label>
                <input type="date" name="to" value="{{ $to }}" style="border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; width:160px;">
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
                ['label' => 'Total DP Diterima', 'value' => format_rp($totalDp), 'icon' => 'bi-cash-coin', 'bg' => '#EFF6FF', 'color' => '#2563EB'],
                ['label' => 'Total Pelunasan', 'value' => format_rp($totalSettlement), 'icon' => 'bi-wallet2', 'bg' => '#ECFDF5', 'color' => '#059669'],
                ['label' => 'Total Penjualan (Selesai)', 'value' => format_rp($totalPenjualan), 'icon' => 'bi-graph-up-arrow', 'bg' => '#EEF2FF', 'color' => '#4F46E5'],
                ['label' => 'Outstanding', 'value' => format_rp($outstanding), 'icon' => 'bi-hourglass-split', 'bg' => '#FFFBEB', 'color' => '#D97706'],
                ['label' => 'Hangus', 'value' => format_rp($hangus), 'icon' => 'bi-x-circle', 'bg' => '#FEF2F2', 'color' => '#DC2626'],
                ['label' => 'Denda Diterima', 'value' => format_rp($dendaDiterima), 'icon' => 'bi-exclamation-triangle', 'bg' => '#FAF5FF', 'color' => '#9333EA'],
            ];
        @endphp

        @foreach($cards as $card)
        <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; padding:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <p style="margin:0; font-size:14px; font-weight:500; color:#6B7280;">{{ $card['label'] }}</p>
                <div style="width:36px; height:36px; border-radius:8px; background:{{ $card['bg'] }}; color:{{ $card['color'] }}; display:flex; align-items:center; justify-content:center;">
                    <i class="bi {{ $card['icon'] }}"></i>
                </div>
            </div>
            <p style="margin:12px 0 0; font-size:24px; font-weight:700; color:#111827;">{{ $card['value'] }}</p>
        </div>
        @endforeach
    </div>

    {{-- Chart --}}
    <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; padding:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <div>
                <h2 style="margin:0; font-size:18px; font-weight:700; color:#111827;">Pendapatan Periode Terpilih</h2>
                <p style="margin:4px 0 0; font-size:12px; color:#6B7280;">Berdasarkan order valid</p>
            </div>
            <span style="border:1px solid #E5E7EB; background:#F9FAFB; color:#4B5563; padding:4px 12px; border-radius:9999px; font-size:12px; font-weight:600;">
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
    gradient.addColorStop(0, 'rgba(79, 70, 229, 0.15)');
    gradient.addColorStop(1, 'rgba(79, 70, 229, 0)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: chartData.map(d => d.date.slice(5)),
            datasets: [{
                data: chartData.map(d => d.revenue),
                borderColor: '#4F46E5',
                backgroundColor: gradient,
                fill: true,
                tension: 0.4,
                borderWidth: 3,
                pointRadius: 0,
                pointHoverRadius: 6,
                pointHoverBackgroundColor: '#fff',
                pointHoverBorderColor: '#4F46E5',
                pointHoverBorderWidth: 3,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#111827',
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
                x: { grid: { display: false }, ticks: { color: '#9CA3AF', font: { size: 10 }, maxTicksLimit: 10 } },
                y: {
                    border: { display: false },
                    grid: { color: '#F3F4F6' },
                    ticks: {
                        color: '#9CA3AF',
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