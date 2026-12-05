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

<div class="p-4 sm:p-6 lg:p-8">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Laporan Penjualan</h1>
            <p style="margin:4px 0 0; font-size:13px; color:#757575;">Ringkasan pendapatan & status keuangan.</p>
        </div>
        <a href="{{ route('office.reports.export', request()->only(['from','to'])) }}" class="rp-btn rp-btn-primary">
            <i class="bi bi-download"></i>Ekspor CSV
        </a>
    </div>

    {{-- Filter --}}
    <form method="GET" style="background:#fff; border:1px solid #ddd; border-radius:16px; padding:20px; margin-bottom:24px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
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
                // Baris 1 — uang masuk (per tanggal pembayaran terverifikasi).
                ['label' => 'Total DP Diterima', 'value' => format_rp($totalDp), 'sub' => $dpCount.' order DP terverifikasi', 'icon' => 'bi-cash-coin', 'bg' => '#E8F5FA', 'color' => '#0C6FA6'],
                ['label' => 'Total Pelunasan', 'value' => format_rp($totalSettlement), 'sub' => $settlementCount.' pelunasan · nilai barang, fee marketplace di luar laporan', 'icon' => 'bi-wallet2', 'bg' => '#E8F5E9', 'color' => '#167A3D'],
                ['label' => 'Bayar Penuh Diterima', 'value' => format_rp($totalFull), 'sub' => $fullCount.' order bayar penuh via web', 'icon' => 'bi-credit-card-2-front', 'bg' => '#EEF2FF', 'color' => '#4F46E5'],
                // Baris 2 — nilai & piutang (per tanggal order).
                ['label' => 'Total Penjualan (Selesai)', 'value' => format_rp($totalPenjualan), 'sub' => $selesaiCount.' order selesai — bayar penuh '.($selesaiCount - $selesaiDp).' · DP '.$selesaiDp, 'icon' => 'bi-graph-up-arrow', 'bg' => '#F1F0F4', 'color' => '#26222f'],
                ['label' => 'Pesanan Dibuat', 'value' => $orderCount.' order', 'sub' => 'semua status di periode ini', 'icon' => 'bi-bag-plus', 'bg' => '#F1F0F4', 'color' => '#26222f'],
                ['label' => 'Outstanding', 'value' => format_rp($outstanding), 'sub' => $outstandingCount.' order DP belum lunas', 'icon' => 'bi-hourglass-split', 'bg' => '#FEF3C7', 'color' => '#92400E'],
                // Baris 3 — kejadian luar biasa.
                ['label' => 'Dana Dikembalikan', 'value' => format_rp($totalRefund), 'sub' => $refundCount.' refund selesai', 'icon' => 'bi-arrow-counterclockwise', 'bg' => '#FCE7F3', 'color' => '#9D174D'],
                ['label' => 'Hangus', 'value' => format_rp($hangus), 'sub' => $hangusCount.' order hangus — koin/voucher hangus tidak kembali', 'icon' => 'bi-x-circle', 'bg' => '#FFF5F5', 'color' => '#9E2B25'],
                ['label' => 'Denda Diterima', 'value' => format_rp($dendaDiterima), 'sub' => $dendaCount.' denda terbayar', 'icon' => 'bi-exclamation-triangle', 'bg' => '#E8F5FA', 'color' => '#0C6FA6'],
            ];
        @endphp

        @foreach($cards as $card)
        <div style="background:#fff; border:1px solid #ddd; border-radius:16px; padding:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <p class="font-mono" style="margin:0; font-size:10px; font-weight:600; letter-spacing:0.12em; text-transform:uppercase; color:#757575;">{{ $card['label'] }}</p>
                <div style="width:36px; height:36px; border-radius:8px; background:{{ $card['bg'] }}; color:{{ $card['color'] }}; display:flex; align-items:center; justify-content:center;">
                    <i class="bi {{ $card['icon'] }}"></i>
                </div>
            </div>
            <p class="font-mono" style="margin:12px 0 0; font-size:24px; font-weight:700; color:#26222f;">{{ $card['value'] }}</p>
            @if ($card['sub'])
                <p style="margin:6px 0 0; font-size:12px; line-height:17px; color:#757575;">{{ $card['sub'] }}</p>
            @endif
        </div>
        @endforeach
    </div>

    {{-- Chart --}}
    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; padding:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <div>
                <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Pendapatan Periode Terpilih</h2>
                <p style="margin:4px 0 0; font-size:12px; color:#757575;">Berdasarkan order valid</p>
            </div>
            <span style="border:1px solid #ddd; background:#F9FAFB; color:#555; padding:4px 12px; border-radius:9999px; font-size:12px; font-weight:600;">
                {{ \Carbon\Carbon::parse($from)->translatedFormat('d M') }} – {{ \Carbon\Carbon::parse($to)->translatedFormat('d M Y') }}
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