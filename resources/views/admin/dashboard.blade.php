@extends('admin.layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <div class="w-full min-h-screen bg-[#F8F9FA] p-4 sm:p-6 lg:p-8">
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

        {{-- ─── BARIS 1: 4 CARD STATISTIK (4x1) ─── --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <!-- Total Pesanan -->
            <div class="flex flex-col rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-gray-500">Total Pesanan</p>
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><i class="bi bi-receipt"></i></div>
                </div>
                <div class="mt-4">
                    <h3 class="text-2xl font-bold text-gray-900">{{ number_format($totalOrders) }}</h3>
                    <div class="mt-1 text-xs">
                        @if ($orderGrowthPercent !== null)
                            <span class="{{ $orderGrowthPercent >= 0 ? 'text-green-600' : 'text-red-600' }} font-semibold">
                                {{ $orderGrowthPercent >= 0 ? '↑' : '↓' }} {{ abs($orderGrowthPercent) }}%
                            </span>
                            <span class="text-gray-400">vs bulan lalu</span>
                        @else
                            <span class="text-gray-400">Total keseluruhan</span>
                        @endif
                    </div>
                </div>
            </div>
            <!-- Pesanan Hari Ini -->
            <div class="flex flex-col rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-gray-500">Pesanan Hari Ini</p>
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600"><i class="bi bi-bag-check"></i></div>
                </div>
                <div class="mt-4">
                    <h3 class="text-2xl font-bold text-gray-900">{{ number_format($todayOrders) }}</h3>
                    <p class="mt-1 text-xs text-gray-400">{{ number_format($weeklyOrders->sum()) }} dalam 7 hari terakhir</p>
                </div>
            </div>
            <!-- Pendapatan -->
            <div class="flex flex-col rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-gray-500">Pendapatan Bln Ini</p>
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600"><i class="bi bi-wallet2"></i></div>
                </div>
                <div class="mt-4">
                    <h3 class="text-xl font-bold text-gray-900 truncate">{{ format_rp($monthRevenue) }}</h3>
                    <div class="mt-1 text-xs">
                        @if ($revenueGrowthPercent !== null)
                            <span class="{{ $revenueGrowthPercent >= 0 ? 'text-green-600' : 'text-red-600' }} font-semibold">
                                {{ $revenueGrowthPercent >= 0 ? '↑' : '↓' }} {{ abs($revenueGrowthPercent) }}%
                            </span>
                            <span class="text-gray-400">vs bulan lalu</span>
                        @else
                            <span class="text-gray-400">Belum ada data</span>
                        @endif
                    </div>
                </div>
            </div>
            <!-- User Baru -->
            <div class="flex flex-col rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-gray-500">User Baru Mgg Ini</p>
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-pink-50 text-pink-600"><i class="bi bi-people"></i></div>
                </div>
                <div class="mt-4">
                    <h3 class="text-2xl font-bold text-gray-900">{{ number_format($newUsers) }}</h3>
                    <p class="mt-1 text-xs text-gray-400">Pendaftaran 7 hari terakhir</p>
                </div>
            </div>
        </div>

        {{-- ─── BARIS 2: LAYOUT BARU ─── --}}
        <div class="mt-8 space-y-6">

            {{-- Line Chart Pendapatan 30 Hari (Full Width) --}}
            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm flex flex-col">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Pendapatan 30 Hari</h2>
                        <p class="text-xs text-gray-500">Berdasarkan order valid</p>
                    </div>
                    <span class="rounded-full border border-gray-200 bg-gray-50 px-3 py-1 text-xs font-semibold text-gray-600">30 Hari</span>
                </div>
                <div class="w-full h-[220px] relative">
                    <canvas id="revenue-chart"></canvas>
                    <div id="chart-empty" class="absolute inset-0 z-10 hidden items-center justify-center">
                        <p class="text-sm font-medium text-gray-400">Belum ada data pendapatan</p>
                    </div>
                </div>
            </div>

            {{-- Row 1: Butuh Perhatian + Produk Terlaris --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                
                {{-- Butuh Perhatian (termasuk Spammer Baru) --}}
                <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                    <h2 class="text-base font-bold text-gray-900 mb-4">Butuh Perhatian</h2>
                    <div class="space-y-3">
                        <a href="#" class="flex items-center justify-between p-3 rounded-xl bg-orange-50 hover:bg-orange-100 transition-colors group">
                            <div class="flex items-center gap-3">
                                <i class="bi bi-file-earmark-check text-orange-500 text-lg group-hover:scale-110 transition-transform"></i>
                                <span class="text-sm font-medium text-orange-900">Verifikasi Bukti</span>
                            </div>
                            <span class="bg-white text-orange-600 text-xs font-bold px-2 py-1 rounded-md shadow-sm">{{ $pesananMenungguAksi['verifikasi_bukti'] }}</span>
                        </a>
                        <a href="#" class="flex items-center justify-between p-3 rounded-xl bg-red-50 hover:bg-red-100 transition-colors group">
                            <div class="flex items-center gap-3">
                                <i class="bi bi-arrow-return-left text-red-500 text-lg group-hover:scale-110 transition-transform"></i>
                                <span class="text-sm font-medium text-red-900">Refund Pending</span>
                            </div>
                            <span class="bg-white text-red-600 text-xs font-bold px-2 py-1 rounded-md shadow-sm">{{ $pesananMenungguAksi['refund_pending'] }}</span>
                        </a>
                        <a href="#" class="flex items-center justify-between p-3 rounded-xl bg-yellow-50 hover:bg-yellow-100 transition-colors group">
                            <div class="flex items-center gap-3">
                                <i class="bi bi-hourglass-split text-yellow-600 text-lg group-hover:scale-110 transition-transform"></i>
                                <span class="text-sm font-medium text-yellow-900">Hampir Hangus</span>
                            </div>
                            <span class="bg-white text-yellow-700 text-xs font-bold px-2 py-1 rounded-md shadow-sm">{{ $pesananMenungguAksi['hampir_hangus'] }}</span>
                        </a>
                        <div class="flex items-center justify-between p-3 rounded-xl bg-gray-50 border border-gray-100">
                            <div class="flex items-center gap-3">
                                <i class="bi bi-shield-exclamation text-red-500 text-lg"></i>
                                <span class="text-sm font-medium text-gray-700">Spammer Baru</span>
                            </div>
                            <span class="text-lg font-bold text-red-600">{{ $pesananMenungguAksi['spammer_baru'] }}</span>
                        </div>
                    </div>
                </div>

                {{-- Produk Terlaris --}}
                <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-base font-bold text-gray-900">Produk Terlaris</h2>
                        <i class="bi bi-fire text-orange-500 text-lg"></i>
                    </div>
                    <div class="space-y-3">
                        @forelse($topProducts as $index => $product)
                            <div class="flex items-center gap-3 p-2.5 rounded-xl border border-gray-50 bg-gray-50/50">
                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white border border-gray-100 text-xs font-bold text-gray-600 shadow-sm">
                                    #{{ $index + 1 }}
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-medium text-gray-900 truncate" title="{{ $product->name }}">{{ $product->name }}</p>
                                    @if ((int) $product->sold_count === 0)
                                        <span class="mt-0.5 inline-block rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-medium text-[#6B7280]">Belum ada penjualan</span>
                                    @else
                                        <p class="text-[10px] text-gray-500">{{ number_format($product->sold_count) }} terjual</p>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-gray-500 text-center py-4">Belum ada data.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Row 2: Tabel Pesanan Terbaru + Donut Chart --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                
                {{-- Tabel Pesanan Terbaru --}}
                <div class="rounded-2xl border border-gray-100 bg-white shadow-sm overflow-hidden flex flex-col">
                    <div class="flex items-center justify-between border-b border-gray-100 px-5 py-3">
                        <h2 class="text-base font-bold text-gray-900">Pesanan Terbaru</h2>
                        <a href="{{ route('office.orders.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">Lihat Semua</a>
                    </div>
                    <div class="overflow-x-auto flex-grow">
                        <table class="w-full text-left text-sm whitespace-nowrap">
                            <thead class="bg-gray-50/50 text-gray-500 border-b border-gray-100">
                                <tr>
                                    <th class="px-5 py-2.5 font-medium">No Order</th>
                                    <th class="px-5 py-2.5 font-medium">Customer</th>
                                    <th class="px-5 py-2.5 font-medium">Total</th>
                                    <th class="px-5 py-2.5 font-medium">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($recentOrders as $order)
                                    <tr class="transition-colors hover:bg-gray-50/50">
                                        <td class="px-5 py-3 font-medium text-gray-900 text-xs">
                                            <a href="{{ route('office.orders.show', $order->no_order) }}" class="hover:text-indigo-600 hover:underline">
                                                {{ $order->no_order }}
                                            </a>
                                        </td>
                                        <td class="px-5 py-3 text-gray-600 text-xs">{{ $order->user->name ?? '-' }}</td>
                                        <td class="px-5 py-3 font-medium text-gray-900 text-xs">{{ format_rp($order->total) }}</td>
                                        <td class="px-5 py-3"><x-order-status-badge :status="$order->status" /></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-5 py-8 text-center text-gray-500 text-xs">Belum ada pesanan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Donut Chart Status Order --}}
                <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm flex flex-col justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Status Order</h2>
                        <p class="text-xs text-gray-500 mb-4">Distribusi seluruh pesanan</p>
                        <div class="relative flex h-[200px] items-center justify-center">
                            <canvas id="status-donut"></canvas>
                            <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                                <span class="text-3xl font-bold text-gray-900">{{ number_format($totalOrders) }}</span>
                                <span class="text-[10px] font-semibold uppercase tracking-widest text-gray-400">Total</span>
                            </div>
                        </div>
                    </div>
                    <div id="donut-legend" class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2.5 pt-4 border-t border-gray-100"></div>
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
                gradient.addColorStop(0, 'rgba(79, 70, 229, 0.15)'); 
                gradient.addColorStop(1, 'rgba(79, 70, 229, 0)');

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
                                    x: { 
                                        grid: { display: false }, 
                                        ticks: { color: '#9CA3AF', font: { size: 10 }, maxTicksLimit: 8 } 
                                    },
                                    y: { 
                                        border: { display: false }, 
                                        grid: { color: '#F3F4F6' }, 
                                        suggestedMax: Math.max(...values) > 0 ? Math.max(...values) * 1.2 : 1000000,
                                        ticks: { 
                                            color: '#9CA3AF', 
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
                var palette = { selesai: '#10B981', menunggu_pembayaran: '#F59E0B', pembayaran_gagal: '#EF4444', hangus: '#9CA3AF', hangus_permanen: '#9CA3AF', dana_dikembalikan: '#9CA3AF' };
                var labels = [], data = [], colors = [], legendHtml = '';
                
                Object.keys(counts).forEach(function (k) {
                    labels.push(statusLabels[k] || k);
                    data.push(Math.round(Number(counts[k]) || 0));
                    var c = palette[k] || (['ditahan','pembayaran_diterima','sedang_diproses','sampai_wh_china','dikirim_ke_indonesia','bea_cukai','sampai_wh_indonesia','menunggu_pelunasan_pengambilan','sedang_dikemas','menunggu_denda'].indexOf(k) >= 0 ? '#4F46E5' : '#D1D5DB');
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
                                backgroundColor: '#111827',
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
                            <span class="text-xs text-gray-600 truncate" title="${lbl}">${lbl}</span>
                            <span class="text-xs font-bold text-gray-900 shrink-0">(${Math.round(data[i])})</span>
                        </div>
                    `;
                });
                document.getElementById('donut-legend').innerHTML = legendHtml;
            }
        })();
        </script>
    </div>
@endsection