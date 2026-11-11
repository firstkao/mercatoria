@extends('admin.layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    {{-- ─── 4 Stat Cards — mixed indicators ─── --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
        {{-- Total Pesanan — trend arrow --}}
        <div class="relative overflow-hidden rounded-2xl border border-[#EAEAEA] bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between">
                <p class="font-mono text-[11px] font-medium uppercase tracking-[0.12em] text-[#8A8F98]">Total Pesanan</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#EEF2FF] text-[#4F46E5]"><i class="bi bi-receipt" style="font-size:1rem;"></i></span>
            </div>
            <p class="mt-2 font-sans text-[32px] font-semibold leading-none text-[#16181D]">{{ number_format($totalOrders) }}</p>
            <div class="mt-3 flex items-center gap-1.5 text-xs">
                @if ($orderGrowthPercent !== null)
                    <span class="inline-flex items-center gap-1 font-semibold {{ $orderGrowthPercent >= 0 ? 'text-[#16A34A]' : 'text-[#E53935]' }}">
                        <i class="bi bi-arrow-{{ $orderGrowthPercent >= 0 ? 'up' : 'down' }}-right" style="font-size:0.7rem;"></i>
                        {{ abs($orderGrowthPercent) }}%
                    </span>
                    <span class="text-[#8A8F98]">vs bulan lalu</span>
                @else
                    <span class="text-[#8A8F98]">Total keseluruhan</span>
                @endif
            </div>
        </div>

        {{-- Pesanan Hari Ini — mini bar 7 hari --}}
        <div class="relative overflow-hidden rounded-2xl border border-[#EAEAEA] bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between">
                <p class="font-mono text-[11px] font-medium uppercase tracking-[0.12em] text-[#8A8F98]">Pesanan Hari Ini</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#ECFDF5] text-[#16A34A]"><i class="bi bi-bag-check" style="font-size:1rem;"></i></span>
            </div>
            <p class="mt-2 font-sans text-[32px] font-semibold leading-none text-[#16181D]">{{ number_format($todayOrders) }}</p>
            <div class="mt-3 flex h-9 items-end gap-1">
                @foreach ($weeklyOrders as $n)
                    @php $h = max(4, min(100, ($n / max(1, $weeklyOrders->max())) * 100)); @endphp
                    <div class="flex-1 rounded-sm {{ $loop->last ? 'bg-[#4F46E5]' : 'bg-[#E5E7EB]' }}" style="height: {{ $h }}%"></div>
                @endforeach
            </div>
        </div>

        {{-- Pendapatan — trend arrow --}}
        <div class="relative overflow-hidden rounded-2xl border border-[#EAEAEA] bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between">
                <p class="font-mono text-[11px] font-medium uppercase tracking-[0.12em] text-[#8A8F98]">Pendapatan Bln Ini</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#FFF7ED] text-[#F59E0B]"><i class="bi bi-wallet2" style="font-size:1rem;"></i></span>
            </div>
            <p class="mt-2 font-sans text-[32px] font-semibold leading-none text-[#16181D]">{{ format_rp($monthRevenue) }}</p>
            <div class="mt-3 flex items-center gap-1.5 text-xs">
                @if ($revenueGrowthPercent !== null)
                    <span class="inline-flex items-center gap-1 font-semibold {{ $revenueGrowthPercent >= 0 ? 'text-[#16A34A]' : 'text-[#E53935]' }}">
                        <i class="bi bi-arrow-{{ $revenueGrowthPercent >= 0 ? 'up' : 'down' }}-right" style="font-size:0.7rem;"></i>
                        {{ abs($revenueGrowthPercent) }}%
                    </span>
                    <span class="text-[#8A8F98]">vs bulan lalu</span>
                @else
                    <span class="text-[#8A8F98]">Belum ada pendapatan</span>
                @endif
            </div>
        </div>

        {{-- User Baru — progress --}}
        <div class="relative overflow-hidden rounded-2xl border border-[#EAEAEA] bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between">
                <p class="font-mono text-[11px] font-medium uppercase tracking-[0.12em] text-[#8A8F98]">User Baru Mgg Ini</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#FDF2F8] text-[#DB2777]"><i class="bi bi-people" style="font-size:1rem;"></i></span>
            </div>
            <p class="mt-2 font-sans text-[32px] font-semibold leading-none text-[#16181D]">{{ number_format($newUsers) }}</p>
            <div class="mt-3">
                <div class="h-1.5 w-full overflow-hidden rounded-full bg-[#E5E7EB]">
                    <div class="h-full rounded-full bg-[#4F46E5]" style="width: {{ min(100, $newUsers * 10) }}%"></div>
                </div>
                <p class="mt-1.5 text-xs text-[#8A8F98]">Pendaftaran 7 hari terakhir</p>
            </div>
        </div>
    </div>

    {{-- ─── Charts Row ─── --}}
    <div class="mt-6 grid grid-cols-1 gap-5 xl:grid-cols-3">
        {{-- Line chart revenue 30 hari --}}
        <div class="rounded-2xl border border-[#EAEAEA] bg-white p-5 shadow-sm xl:col-span-2">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-[#16181D]">Pendapatan 30 Hari</h2>
                    <p class="mt-0.5 text-xs text-[#8A8F98]">Order valid (tanpa hangus/refund)</p>
                </div>
                <span class="rounded-full bg-[#F4F4F5] px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.08em] text-[#71717A]">30 hari</span>
            </div>
            <div class="mt-4 h-64"><canvas id="revenue-chart"></canvas></div>
        </div>

        {{-- Donut status order --}}
        <div class="rounded-2xl border border-[#EAEAEA] bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-[#16181D]">Status Order</h2>
            <p class="mt-0.5 text-xs text-[#8A8F98]">Distribusi seluruh pesanan</p>
            <div class="mt-4 h-52"><canvas id="status-donut"></canvas></div>
            <div id="donut-legend" class="mt-3 flex flex-wrap gap-x-4 gap-y-1"></div>
        </div>
    </div>

    {{-- ─── Recent Orders Table ─── --}}
    <div class="mt-6 rounded-2xl border border-[#EAEAEA] bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-[#EAEAEA] px-5 py-4">
            <h2 class="text-sm font-semibold text-[#16181D]">Pesanan Terbaru</h2>
            <a href="{{ route('office.orders.index') }}" class="text-xs font-semibold text-[#4F46E5] hover:underline">Lihat Semua</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-[#EAEAEA] bg-[#F8F9FA] text-left">
                        <th class="px-5 py-3 font-mono text-[10px] font-semibold uppercase tracking-[0.1em] text-[#8A8F98]">No Order</th>
                        <th class="px-5 py-3 font-mono text-[10px] font-semibold uppercase tracking-[0.1em] text-[#8A8F98]">Customer</th>
                        <th class="px-5 py-3 font-mono text-[10px] font-semibold uppercase tracking-[0.1em] text-[#8A8F98]">Total</th>
                        <th class="px-5 py-3 font-mono text-[10px] font-semibold uppercase tracking-[0.1em] text-[#8A8F98]">Status</th>
                        <th class="px-5 py-3 text-right font-mono text-[10px] font-semibold uppercase tracking-[0.1em] text-[#8A8F98]">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentOrders as $order)
                        <tr class="border-b border-[#F1F2F4] transition-colors last:border-b-0 hover:bg-[#F8F9FA]">
                            <td class="px-5 py-3.5 font-mono text-xs font-medium text-[#16181D]">{{ $order->no_order }}</td>
                            <td class="px-5 py-3.5 text-[#3F3F46]">{{ $order->user->name ?? '-' }}</td>
                            <td class="px-5 py-3.5 font-mono text-[#3F3F46]">{{ format_rp($order->total) }}</td>
                            <td class="px-5 py-3.5"><x-order-status-badge :status="$order->status" /></td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('office.orders.show', $order->no_order) }}" title="Lihat" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-[#71717A] transition-colors hover:bg-[#EEF2FF] hover:text-[#4F46E5]"><i class="bi bi-eye" style="font-size:0.95rem;"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-[#8A8F98]">Belum ada pesanan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
    (function () {
        var accent = '#4F46E5';
        var grid = 'rgba(0,0,0,0.05)';

        // ── Line chart: revenue 30 hari ──
        var revenueEl = document.getElementById('revenue-chart');
        if (revenueEl) {
            fetch('{{ route("office.reports.sales-chart") }}', { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (rows) {
                    var labels = rows.map(function (d) { return d.date.slice(5); });
                    var values = rows.map(function (d) { return Number(d.revenue) || 0; });
                    new Chart(revenueEl, {
                        type: 'line',
                        data: {
                            labels: labels,
                            datasets: [{
                                label: 'Pendapatan',
                                data: values,
                                borderColor: accent,
                                backgroundColor: 'rgba(79,70,229,0.08)',
                                fill: true,
                                tension: 0.35,
                                borderWidth: 2,
                                pointRadius: 0,
                                pointHoverRadius: 4,
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: {
                                x: { grid: { display: false }, ticks: { color: '#8A8F98', font: { size: 10, family: 'IBM Plex Mono' }, maxTicksLimit: 10 } },
                                y: { border: { display: false }, grid: { color: grid }, ticks: { color: '#8A8F98', font: { size: 10, family: 'IBM Plex Mono' }, callback: function (v) { return 'Rp' + (v >= 1000000 ? (v/1000000).toFixed(1)+'jt' : v >= 1000 ? (v/1000).toFixed(0)+'k' : v); } } }
                            }
                        }
                    });
                });
        }

        // ── Donut: status order ──
        var donutEl = document.getElementById('status-donut');
        if (donutEl) {
            var counts = @json($orderStatusCounts);
            var statusLabels = @json(collect($orderStatusCounts->keys())->mapWithKeys(fn ($s) => [$s => order_status_label($s)]));
            var palette = { selesai: '#16A34A', menunggu_pembayaran: '#F59E0B', pembayaran_gagal: '#E53935', hangus: '#9CA3AF', hangus_permanen: '#9CA3AF', dana_dikembalikan: '#9CA3AF' };
            var labels = [], data = [], colors = [], legendHtml = '';
            Object.keys(counts).forEach(function (k) {
                labels.push(statusLabels[k] || k);
                data.push(counts[k]);
                var c = palette[k] || (['ditahan','pembayaran_diterima','sedang_diproses','sampai_wh_china','dikirim_ke_indonesia','bea_cukai','sampai_wh_indonesia','menunggu_pelunasan_pengambilan','sedang_dikemas','menunggu_denda'].indexOf(k) >= 0 ? '#2563EB' : '#D8D2C4');
                colors.push(c);
            });
            new Chart(donutEl, {
                type: 'doughnut',
                data: { labels: labels, datasets: [{ data: data, backgroundColor: colors, borderWidth: 2, borderColor: '#fff' }] },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '68%',
                    plugins: { legend: { display: false } }
                }
            });
            labels.forEach(function (lbl, i) {
                legendHtml += '<span class="inline-flex items-center gap-1.5 text-xs text-[#3F3F46]"><span class="h-2 w-2 rounded-full" style="background:' + colors[i] + '"></span>' + lbl + ' (' + data[i] + ')</span>';
            });
            document.getElementById('donut-legend').innerHTML = legendHtml;
        }
    })();
    </script>
@endsection
