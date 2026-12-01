@extends('admin.layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <div class="w-full min-h-screen bg-[#F8F9FA] p-4 sm:p-6 lg:p-8">
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

        {{-- ─── HEADER ─── --}}
        <div class="flex flex-wrap items-end justify-between gap-2 mb-6">
            <div>
                <h1 class="text-xl font-bold tracking-[-0.02em] text-[#26222f]">Dashboard</h1>
                <p class="mt-0.5 text-[13px] text-[#757575]">Ringkasan toko hari ini.</p>
            </div>
        </div>

        {{-- ─── BARIS 1: 4 CARD STATISTIK (4x1) ─── --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Total Pesanan -->
            <div class="flex flex-col rounded-2xl border border-[#F9FAFB] bg-white p-5 shadow-sm">
                <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#757575]">Total Pesanan</p>
                <p class="mt-3 font-mono text-2xl font-semibold tracking-tight text-[#26222f]">{{ number_format($totalOrders) }}</p>
                <div class="mt-1 text-xs">
                    @if ($orderGrowthPercent !== null)
                        <span class="{{ $orderGrowthPercent >= 0 ? 'text-[#167A3D]' : 'text-[#9E2B25]' }} font-semibold inline-flex items-center gap-0.5">
                            <i class="bi {{ $orderGrowthPercent >= 0 ? 'bi-caret-up-fill' : 'bi-caret-down-fill' }}" style="font-size:0.7rem;"></i>
                            {{ abs($orderGrowthPercent) }}%
                        </span>
                        <span class="text-[#757575]">vs bulan lalu</span>
                    @else
                        <span class="text-[#757575]">Total keseluruhan</span>
                    @endif
                </div>
            </div>
            <!-- Pesanan Hari Ini -->
            <div class="flex flex-col rounded-2xl border border-[#F9FAFB] bg-white p-5 shadow-sm">
                <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#757575]">Pesanan Hari Ini</p>
                <p class="mt-3 font-mono text-2xl font-semibold tracking-tight text-[#26222f]">{{ number_format($todayOrders) }}</p>
                <p class="mt-1 text-xs text-[#757575]"><span class="font-mono">{{ number_format($weeklyOrders->sum()) }}</span> dalam 7 hari terakhir</p>
            </div>
            <!-- Pendapatan -->
            <div class="flex flex-col rounded-2xl border border-[#F9FAFB] bg-white p-5 shadow-sm">
                <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#757575]">Pendapatan Bln Ini</p>
                <p class="mt-3 font-mono text-xl font-semibold tracking-tight text-[#26222f] truncate">{{ format_rp($monthRevenue) }}</p>
                <div class="mt-1 text-xs">
                    @if ($revenueGrowthPercent !== null)
                        <span class="{{ $revenueGrowthPercent >= 0 ? 'text-[#167A3D]' : 'text-[#9E2B25]' }} font-semibold inline-flex items-center gap-0.5">
                            <i class="bi {{ $revenueGrowthPercent >= 0 ? 'bi-caret-up-fill' : 'bi-caret-down-fill' }}" style="font-size:0.7rem;"></i>
                            {{ abs($revenueGrowthPercent) }}%
                        </span>
                        <span class="text-[#757575]">vs bulan lalu</span>
                    @else
                        <span class="text-[#757575]">Belum ada data</span>
                    @endif
                </div>
            </div>
            <!-- Pengguna Baru -->
            <div class="flex flex-col rounded-2xl border border-[#F9FAFB] bg-white p-5 shadow-sm">
                <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#757575]">Pengguna Baru Mgg Ini</p>
                <p class="mt-3 font-mono text-2xl font-semibold tracking-tight text-[#26222f]">{{ number_format($newUsers) }}</p>
                <p class="mt-1 text-xs text-[#757575]">Pendaftaran 7 hari terakhir</p>
            </div>
        </div>

        {{-- ─── BARIS 2 ─── --}}
        <div class="mt-6 space-y-6">

            {{-- Line Chart Pendapatan 30 Hari (Full Width) --}}
            <div class="rounded-2xl border border-[#F9FAFB] bg-white p-5 shadow-sm flex flex-col">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-base font-semibold text-[#26222f]">Pendapatan 30 Hari</h2>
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
                <div class="rounded-2xl border border-[#F9FAFB] bg-white p-5 shadow-sm">
                    <h2 class="text-base font-semibold text-[#26222f] mb-4">Butuh Perhatian</h2>
                    <div class="space-y-2.5">
                        {{-- Baris = link beneran; warna status hanya di chip ikon + angka (outline, bukan blok) --}}
                        <a href="{{ route('office.payments.index') }}" class="flex items-center gap-3 rounded-xl border border-[#F9FAFB] bg-[#F9FAFB] p-3 transition-colors hover:border-[#ddd] hover:bg-white">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#E8F5FA] text-[#0C6FA6]"><i class="bi bi-file-earmark-check" style="font-size:1rem;"></i></span>
                            <span class="flex-1 text-sm font-medium text-[#26222f]">Verifikasi Bukti Bayar</span>
                            <span class="rounded-full border border-[#ddd] bg-white px-2.5 py-0.5 font-mono text-xs font-semibold text-[#0C6FA6]">{{ $pesananMenungguAksi['verifikasi_bukti'] }}</span>
                        </a>
                        <a href="{{ route('office.refunds.index') }}" class="flex items-center gap-3 rounded-xl border border-[#F9FAFB] bg-[#F9FAFB] p-3 transition-colors hover:border-[#ddd] hover:bg-white">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#FFF5F5] text-[#9E2B25]"><i class="bi bi-arrow-return-left" style="font-size:1rem;"></i></span>
                            <span class="flex-1 text-sm font-medium text-[#26222f]">Pengembalian Dana Menunggu</span>
                            <span class="rounded-full border border-[#ddd] bg-white px-2.5 py-0.5 font-mono text-xs font-semibold text-[#9E2B25]">{{ $pesananMenungguAksi['refund_pending'] }}</span>
                        </a>
                        <a href="{{ route('office.orders.index', ['status' => 'menunggu_pelunasan_pengambilan']) }}" class="flex items-center gap-3 rounded-xl border border-[#F9FAFB] bg-[#F9FAFB] p-3 transition-colors hover:border-[#ddd] hover:bg-white">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#FEF3C7] text-[#92400E]"><i class="bi bi-hourglass-split" style="font-size:1rem;"></i></span>
                            <span class="flex-1 text-sm font-medium text-[#26222f]">Hampir Hangus</span>
                            <span class="rounded-full border border-[#ddd] bg-white px-2.5 py-0.5 font-mono text-xs font-semibold text-[#92400E]">{{ $pesananMenungguAksi['hampir_hangus'] }}</span>
                        </a>
                        <a href="{{ route('office.spammers.index') }}" class="flex items-center gap-3 rounded-xl border border-[#F9FAFB] bg-[#F9FAFB] p-3 transition-colors hover:border-[#ddd] hover:bg-white">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#FFF5F5] text-[#9E2B25]"><i class="bi bi-shield-exclamation" style="font-size:1rem;"></i></span>
                            <span class="flex-1 text-sm font-medium text-[#26222f]">Spammer Baru</span>
                            <span class="rounded-full border border-[#ddd] bg-white px-2.5 py-0.5 font-mono text-xs font-semibold text-[#9E2B25]">{{ $pesananMenungguAksi['spammer_baru'] }}</span>
                        </a>
                    </div>
                </div>

                {{-- Produk Terlaris --}}
                <div class="rounded-2xl border border-[#F9FAFB] bg-white p-5 shadow-sm">
                    <h2 class="text-base font-semibold text-[#26222f] mb-4">Produk Terlaris</h2>
                    <div class="space-y-2.5">
                        @forelse($topProducts as $index => $product)
                            <div class="flex items-center gap-3 p-2.5 rounded-xl border border-[#F9FAFB] bg-[#F9FAFB]">
                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white border border-[#ddd] font-mono text-xs font-semibold text-[#555]">
                                    {{ $index + 1 }}
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-medium text-[#26222f] truncate" title="{{ $product->name }}">{{ $product->name }}</p>
                                    @if ((int) $product->sold_count === 0)
                                        <span class="mt-0.5 inline-block rounded-full bg-white border border-[#F9FAFB] px-2 py-0.5 text-[10px] font-medium text-[#757575]">Belum ada penjualan</span>
                                    @else
                                        <p class="mt-0.5 text-[10px] text-[#757575]"><span class="font-mono">{{ number_format($product->sold_count) }}</span> terjual</p>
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
                <div class="rounded-2xl border border-[#F9FAFB] bg-white shadow-sm overflow-hidden flex flex-col">
                    <div class="flex items-center justify-between border-b border-[#F9FAFB] px-5 py-3">
                        <h2 class="text-base font-semibold text-[#26222f]">Pesanan Terbaru</h2>
                        <a href="{{ route('office.orders.index') }}" class="text-xs font-semibold text-[#26222f] hover:underline">Lihat Semua</a>
                    </div>
                    <div class="overflow-x-auto flex-grow">
                        <table class="w-full text-left text-sm whitespace-nowrap">
                            <thead class="bg-[#F9FAFB] border-b border-[#F9FAFB]">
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
                                        <td class="px-5 py-3 text-xs">
                                            <a href="{{ route('office.orders.show', $order->no_order) }}" class="font-mono font-medium text-[#26222f] hover:underline">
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
                <div class="rounded-2xl border border-[#F9FAFB] bg-white p-5 shadow-sm flex flex-col justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-[#26222f]">Status Order</h2>
                        <p class="text-xs text-[#757575] mb-4">Distribusi seluruh pesanan</p>
                        <div class="relative flex h-[200px] items-center justify-center">
                            <canvas id="status-donut"></canvas>
                            <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                                <span class="font-mono text-3xl font-semibold text-[#26222f]">{{ number_format($totalOrders) }}</span>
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
                            <span class="text-xs font-mono font-semibold text-[#26222f] shrink-0">(${Math.round(data[i])})</span>
                        </div>
                    `;
                });
                document.getElementById('donut-legend').innerHTML = legendHtml;
            }
        })();
        </script>
    </div>
@endsection