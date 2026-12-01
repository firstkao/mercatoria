@extends('admin.layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <div class="w-full min-h-screen bg-[#F8F9FA] p-4 sm:p-6 lg:p-8">
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

        {{-- ─── BARIS 1: 4 CARD STATISTIK (4x1) ─── --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <!-- Total Pesanan -->
            <div class="flex flex-col rounded-2xl border border-[#ddd] bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-[#757575]">Total Pesanan</p>
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#E8F5FA] text-[#0C6FA6]"><i class="bi bi-receipt"></i></div>
                </div>
                <div class="mt-4">
                    <h3 class="font-mono text-2xl font-bold text-[#26222f]">{{ number_format($totalOrders) }}</h3>
                    <div class="mt-1 text-xs">
                        @if ($orderGrowthPercent !== null)
                            <span class="{{ $orderGrowthPercent >= 0 ? 'text-[#167A3D]' : 'text-[#9E2B25]' }} font-semibold">
                                {{ $orderGrowthPercent >= 0 ? '↑' : '↓' }} {{ abs($orderGrowthPercent) }}%
                            </span>
                            <span class="text-[#757575]">vs bulan lalu</span>
                        @else
                            <span class="text-[#757575]">Total keseluruhan</span>
                        @endif
                    </div>
                </div>
            </div>
            <!-- Pesanan Hari Ini -->
            <div class="flex flex-col rounded-2xl border border-[#ddd] bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-[#757575]">Pesanan Hari Ini</p>
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#E8F5E9] text-[#167A3D]"><i class="bi bi-bag-check"></i></div>
                </div>
                <div class="mt-4">
                    <h3 class="font-mono text-2xl font-bold text-[#26222f]">{{ number_format($todayOrders) }}</h3>
                    <p class="mt-1 text-xs text-[#757575]">{{ number_format($weeklyOrders->sum()) }} dalam 7 hari terakhir</p>
                </div>
            </div>
            <!-- Pendapatan -->
            <div class="flex flex-col rounded-2xl border border-[#ddd] bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-[#757575]">Pendapatan Bln Ini</p>
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#FEF3C7] text-[#92400E]"><i class="bi bi-wallet2"></i></div>
                </div>
                <div class="mt-4">
                    <h3 class="font-mono text-xl font-bold text-[#26222f] truncate">{{ format_rp($monthRevenue) }}</h3>
                    <div class="mt-1 text-xs">
                        @if ($revenueGrowthPercent !== null)
                            <span class="{{ $revenueGrowthPercent >= 0 ? 'text-[#167A3D]' : 'text-[#9E2B25]' }} font-semibold">
                                {{ $revenueGrowthPercent >= 0 ? '↑' : '↓' }} {{ abs($revenueGrowthPercent) }}%
                            </span>
                            <span class="text-[#757575]">vs bulan lalu</span>
                        @else
                            <span class="text-[#757575]">Belum ada data</span>
                        @endif
                    </div>
                </div>
            </div>
            <!-- User Baru -->
            <div class="flex flex-col rounded-2xl border border-[#ddd] bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-[#757575]">Pengguna Baru Mgg Ini</p>
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#F1F0F4] text-[#26222f]"><i class="bi bi-people"></i></div>
                </div>
                <div class="mt-4">
                    <h3 class="font-mono text-2xl font-bold text-[#26222f]">{{ number_format($newUsers) }}</h3>
                    <p class="mt-1 text-xs text-[#757575]">Pendaftaran 7 hari terakhir</p>
                </div>
            </div>
        </div>

        {{-- ─── BARIS 2: LAYOUT BARU ─── --}}
        <div class="mt-8 space-y-6">

            {{-- Line Chart Pendapatan 30 Hari (Full Width) --}}
            <div class="rounded-2xl border border-[#ddd] bg-white p-5 shadow-sm flex flex-col">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-base font-bold text-[#26222f]">Pendapatan 30 Hari</h2>
                        <p class="text-xs text-[#757575]">Berdasarkan order valid</p>
                    </div>
                    <span class="rounded-full border border-[#ddd] bg-[#F9FAFB] px-3 py-1 text-xs font-semibold text-[#555]">30 Hari</span>
                </div>
                <div class="w-full h-[220px] relative">
                    <canvas id="revenue-chart"></canvas>
                    <div id="chart-empty" class="absolute inset-0 z-10 hidden items-center justify-center">
                        <p class="text-sm font-medium text-[#757575]">Belum ada data pendapatan</p>
                    </div>
                </div>
            </div>

            {{-- Row 1: Butuh Perhatian + Produk Terlaris --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                
                {{-- Butuh Perhatian (termasuk Spammer Baru) --}}
                <div class="rounded-2xl border border-[#ddd] bg-white p-5 shadow-sm">
                    <h2 class="text-base font-bold text-[#26222f] mb-4">Butuh Perhatian</h2>
                    <div class="space-y-3">
                        <a href="{{ route('office.payments.index') }}" class="flex items-center justify-between p-3 rounded-xl bg-orange-50 hover:bg-orange-100 transition-colors group">
                            <div class="flex items-center gap-3">
                                <i class="bi bi-file-earmark-check text-orange-500 text-lg group-hover:scale-110 transition-transform"></i>
                                <span class="text-sm font-medium text-orange-900">Verifikasi Bukti Bayar</span>
                            </div>
                            <span class="bg-white text-orange-600 text-xs font-bold px-2 py-1 rounded-md shadow-sm">{{ $pesananMenungguAksi['verifikasi_bukti'] }}</span>
                        </a>
                        <a href="{{ route('office.refunds.index') }}" class="flex items-center justify-between p-3 rounded-xl bg-red-50 hover:bg-red-100 transition-colors group">
                            <div class="flex items-center gap-3">
                                <i class="bi bi-arrow-return-left text-red-500 text-lg group-hover:scale-110 transition-transform"></i>
                                <span class="text-sm font-medium text-red-900">Pengembalian Dana Menunggu</span>
                            </div>
                            <span class="bg-white text-red-600 text-xs font-bold px-2 py-1 rounded-md shadow-sm">{{ $pesananMenungguAksi['refund_pending'] }}</span>
                        </a>
                        <a href="{{ route('office.orders.index', ['status' => 'menunggu_pelunasan_pengambilan']) }}" class="flex items-center justify-between p-3 rounded-xl bg-yellow-50 hover:bg-yellow-100 transition-colors group">
                            <div class="flex items-center gap-3">
                                <i class="bi bi-hourglass-split text-yellow-600 text-lg group-hover:scale-110 transition-transform"></i>
                                <span class="text-sm font-medium text-yellow-900">Hampir Hangus</span>
                            </div>
                            <span class="bg-white text-yellow-700 text-xs font-bold px-2 py-1 rounded-md shadow-sm">{{ $pesananMenungguAksi['hampir_hangus'] }}</span>
                        </a>
                        <a href="{{ route('office.spammers.index') }}" class="flex items-center justify-between p-3 rounded-xl bg-[#F9FAFB] border border-[#ddd] transition-colors hover:border-[#757575]/40">
                            <div class="flex items-center gap-3">
                                <i class="bi bi-shield-exclamation text-red-500 text-lg"></i>
                                <span class="text-sm font-medium text-[#555]">Spammer Baru</span>
                            </div>
                            <span class="text-lg font-bold text-red-600">{{ $pesananMenungguAksi['spammer_baru'] }}</span>
                        </a>
                    </div>
                </div>

                {{-- Produk Terlaris --}}
                <div class="rounded-2xl border border-[#ddd] bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-base font-bold text-[#26222f]">Produk Terlaris</h2>
                        <i class="bi bi-fire text-orange-500 text-lg"></i>
                    </div>
                    <div class="space-y-3">
                        @forelse($topProducts as $index => $product)
                            <div class="flex items-center gap-3 p-2.5 rounded-xl border border-[#ddd] bg-[#F9FAFB]/50">
                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white border border-[#ddd] text-xs font-bold text-[#555] shadow-sm">
                                    #{{ $index + 1 }}
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-medium text-[#26222f] truncate" title="{{ $product->name }}">{{ $product->name }}</p>
                                    @if ((int) $product->sold_count === 0)
                                        <span class="mt-0.5 inline-block rounded-full bg-[#F9FAFB] px-2 py-0.5 text-[10px] font-medium text-[#757575]">Belum ada penjualan</span>
                                    @else
                                        <p class="text-[10px] text-[#757575]">{{ number_format($product->sold_count) }} terjual</p>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-[#757575] text-center py-4">Belum ada data.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Row 2: Tabel Pesanan Terbaru + Donut Chart --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                
                {{-- Tabel Pesanan Terbaru --}}
                <div class="rounded-2xl border border-[#ddd] bg-white shadow-sm overflow-hidden flex flex-col">
                    <div class="flex items-center justify-between border-b border-[#ddd] px-5 py-3">
                        <h2 class="text-base font-bold text-[#26222f]">Pesanan Terbaru</h2>
                        <a href="{{ route('office.orders.index') }}" class="text-xs font-semibold text-[#26222f] hover:underline">Lihat Semua</a>
                    </div>
                    <div class="overflow-x-auto flex-grow">
                        <table class="w-full text-left text-sm whitespace-nowrap">
                            <thead class="bg-[#F9FAFB]/50 text-[#757575] border-b border-[#ddd]">
                                <tr>
                                    <th class="px-5 py-2.5 text-[11px] font-semibold uppercase tracking-[0.08em] text-[#555]">No Order</th>
                                    <th class="px-5 py-2.5 text-[11px] font-semibold uppercase tracking-[0.08em] text-[#555]">Pelanggan</th>
                                    <th class="px-5 py-2.5 text-[11px] font-semibold uppercase tracking-[0.08em] text-[#555]">Total</th>
                                    <th class="px-5 py-2.5 text-[11px] font-semibold uppercase tracking-[0.08em] text-[#555]">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#F9FAFB]">
                                @forelse ($recentOrders as $order)
                                    <tr class="transition-colors hover:bg-[#F9FAFB]/50">
                                        <td class="px-5 py-3 font-medium text-[#26222f] text-xs">
                                            <a href="{{ route('office.orders.show', $order->no_order) }}" class="hover:underline">
                                                {{ $order->no_order }}
                                            </a>
                                        </td>
                                        <td class="px-5 py-3 text-[#555] text-xs">{{ $order->user->name ?? '-' }}</td>
                                        <td class="px-5 py-3 font-medium text-[#26222f] text-xs">{{ format_rp($order->total) }}</td>
                                        <td class="px-5 py-3"><x-order-status-badge :status="$order->status" /></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-5 py-8 text-center text-[#757575] text-xs">Belum ada pesanan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Donut Chart Status Order --}}
                <div class="rounded-2xl border border-[#ddd] bg-white p-5 shadow-sm flex flex-col justify-between">
                    <div>
                        <h2 class="text-base font-bold text-[#26222f]">Status Order</h2>
                        <p class="text-xs text-[#757575] mb-4">Distribusi seluruh pesanan</p>
                        <div class="relative flex h-[200px] items-center justify-center">
                            <canvas id="status-donut"></canvas>
                            <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                                <span class="font-mono text-3xl font-bold text-[#26222f]">{{ number_format($totalOrders) }}</span>
                                <span class="text-[10px] font-semibold uppercase tracking-widest text-[#757575]">Total</span>
                            </div>
                        </div>
                    </div>
                    <div id="donut-legend" class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2.5 pt-4 border-t border-[#ddd]"></div>
                </div>
            </div>

        </div>

        <script>
        (function () {
            // ── Line chart ──
            var revenueEl = document.getElementById('revenue-chart');
            if (revenueEl) {
                var ctx = revenueEl.getContext('2d');
                var gradient = ctx.createLinearGradient(0, 0, 0, 220);
                gradient.addColorStop(0, 'rgba(38, 34, 47, 0.12)'); 
                gradient.addColorStop(1, 'rgba(38, 34, 47, 0)');

                fetch('{{ route("office.reports.sales-chart") }}', { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (rows) {
                        var labels = rows.map(function (d) { return d.date.slice(5); });
                        var values = rows.map(function (d) { return Number(d.revenue) || 0; });

                        if (!values.length || Math.max.apply(null, values) <= 0) {
                            var ov = document.getElementById('chart-empty');
                            if (ov) { ov.classList.remove('hidden'); ov.classList.add('flex'); }
                        }

                        new Chart(revenueEl, {
                            type: 'line',
                            data: {
                                labels: labels,
                                datasets: [{
                                    data: values,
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
                                    x: { 
                                        grid: { display: false }, 
                                        ticks: { color: '#757575', font: { size: 10 }, maxTicksLimit: 8 } 
                                    },
                                    y: { 
                                        border: { display: false }, 
                                        grid: { color: '#F9FAFB' }, 
                                        suggestedMax: Math.max(...values) > 0 ? Math.max(...values) * 1.2 : 1000000,
                                        ticks: { 
                                            color: '#757575', 
                                            font: { size: 10 },
                                            callback: function (v) { 
                                                if (v === 0) return '0';
                                                if (v >= 1000000) return (v / 1000000).toFixed(1).replace('.0', '') + 'jt';
                                                if (v >= 1000) return Math.round(v / 1000) + 'rb';
                                                return String(v);
                                            } 
                                        } 
                                    }
                                }
                            }
                        });
                    });
            }

            // ── Donut ──
            var donutEl = document.getElementById('status-donut');
            if (donutEl) {
                var counts = @json($orderStatusCounts);
                var statusLabels = @json(collect($orderStatusCounts->keys())->mapWithKeys(fn ($s) => [$s => order_status_label($s)]));
                var palette = { selesai: '#167A3D', menunggu_pembayaran: '#92400E', pembayaran_gagal: '#9E2B25', hangus: '#757575', hangus_permanen: '#757575', dana_dikembalikan: '#757575' };
                var labels = [], data = [], colors = [], legendHtml = '';
                
                Object.keys(counts).forEach(function (k) {
                    labels.push(statusLabels[k] || k);
                    data.push(Math.round(Number(counts[k]) || 0));
                    var c = palette[k] || (['ditahan','pembayaran_diterima','sedang_diproses','sampai_wh_china','dikirim_ke_indonesia','bea_cukai','sampai_wh_indonesia','menunggu_pelunasan_pengambilan','sedang_dikemas','sedang_dikirim','menunggu_denda'].indexOf(k) >= 0 ? '#26222f' : '#ddd');
                    colors.push(c);
                });

                new Chart(donutEl, {
                    type: 'doughnut',
                    data: { labels: labels, datasets: [{ data: data, backgroundColor: colors, borderWidth: 0, hoverOffset: 4 }] },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '75%',
                        plugins: { 
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#26222f',
                                padding: 10,
                                displayColors: false,
                                callbacks: {
                                    label: function (ctx) {
                                        return ctx.label + ': ' + Math.round(ctx.parsed) + ' order';
                                    }
                                }
                            }
                        }
                    }
                });

                labels.forEach(function (lbl, i) {
                    legendHtml += `
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background:${colors[i]}"></span>
                            <span class="text-xs text-[#555] truncate" title="${lbl}">${lbl}</span>
                            <span class="text-xs font-bold text-[#26222f] shrink-0">(${Math.round(data[i])})</span>
                        </div>
                    `;
                });
                document.getElementById('donut-legend').innerHTML = legendHtml;
            }
        })();
        </script>
    </div>
@endsection