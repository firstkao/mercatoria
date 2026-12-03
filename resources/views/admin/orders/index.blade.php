@extends('admin.layouts.admin')

@section('title', 'Daftar Pesanan')

@section('content')
@php
    $badgeStyles = [
        'menunggu_pembayaran' => ['bg' => '#FEF3C7', 'fg' => '#92400E'],
        'ditahan' => ['bg' => '#FEF3C7', 'fg' => '#92400E'],
        'menunggu_denda' => ['bg' => '#FEF3C7', 'fg' => '#92400E'],
        'pembayaran_diterima' => ['bg' => '#E8F5FA', 'fg' => '#0C6FA6'],
        'sedang_diproses' => ['bg' => '#E8F5FA', 'fg' => '#0C6FA6'],
        'sedang_dikemas' => ['bg' => '#E8F5FA', 'fg' => '#0C6FA6'],
        'sedang_dikirim' => ['bg' => '#E8F5FA', 'fg' => '#0C6FA6'],
        'sampai_wh_china' => ['bg' => '#E8F5FA', 'fg' => '#0C6FA6'],
        'dikirim_ke_indonesia' => ['bg' => '#E8F5FA', 'fg' => '#0C6FA6'],
        'bea_cukai' => ['bg' => '#E8F5FA', 'fg' => '#0C6FA6'],
        'sampai_wh_indonesia' => ['bg' => '#E8F5FA', 'fg' => '#0C6FA6'],
        'menunggu_pelunasan_pengambilan' => ['bg' => '#E8F5FA', 'fg' => '#0C6FA6'],
        'selesai' => ['bg' => '#E8F5E9', 'fg' => '#167A3D'],
        'pembayaran_gagal' => ['bg' => '#FFF5F5', 'fg' => '#9E2B25'],
        'hangus' => ['bg' => '#FFF5F5', 'fg' => '#9E2B25'],
        'hangus_permanen' => ['bg' => '#FFF5F5', 'fg' => '#9E2B25'],
        'dana_dikembalikan' => ['bg' => '#FFF5F5', 'fg' => '#9E2B25'],
    ];
    $badge = fn ($status) => $badgeStyles[$status] ?? ['bg' => '#F9FAFB', 'fg' => '#555'];

    $baseQuery = array_filter([
        'q' => request('q'),
        'm' => request('m'),
        'sort' => request('sort'),
    ]);
    $tabUrl = function (string $status) use ($baseQuery) {
        $query = $status === '' ? $baseQuery : $baseQuery + ['status' => $status];

        return route('office.orders.index').($query ? '?'.http_build_query($query) : '');
    };
    $activeStatus = (string) request('status', '');
    $allCount = $statusCounts->sum();
@endphp

<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    <style>
        .or-page { display:inline-flex; align-items:center; justify-content:center; width:36px; height:36px; border:1px solid #ddd;
                   border-radius:9999px; background:#fff; color:#555; text-decoration:none; }
        .or-page:hover { background:#F9FAFB; border-color:#757575; }
        .or-page.is-disabled { color:#ddd; pointer-events:none; }
        .or-page.is-active { background:#26222f; border-color:#26222f; color:#fff; font-weight:600; }
        .or-btn { display:inline-flex; align-items:center; justify-content:center; gap:6px; height:38px; padding:0 18px;
                  border-radius:9999px; font-size:14px; font-weight:600; text-decoration:none; cursor:pointer; }
        .or-btn-primary { background:#26222f; color:#fff; border:1px solid #26222f; }
        .or-btn-primary:hover { background:#3F3A4A; border-color:#3F3A4A; }
        .or-btn-secondary { background:#fff; color:#555; border:1px solid #ddd; }
        .or-btn-secondary:hover { border-color:#26222f; color:#26222f; }
        .or-input { height:38px; border:1px solid #ddd; border-radius:8px; padding:0 12px; font-size:14px; box-sizing:border-box; background:#fff; }
        .or-chips { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:16px; }
        .or-chip { display:inline-flex; align-items:center; gap:6px; height:32px; padding:0 12px; border:1px solid #ddd;
                   border-radius:9999px; background:#fff; color:#555; font-size:13px; font-weight:500; text-decoration:none; }
        .or-chip:hover { border-color:#26222f; color:#26222f; }
        .or-chip.is-active { background:#26222f; border-color:#26222f; color:#fff; }
        .or-chip .or-chip-n { font-size:12px; font-weight:600; padding:1px 7px; border-radius:9999px; background:#F9FAFB; color:#757575; }
        .or-chip.is-active .or-chip-n { background:rgba(255,255,255,.25); color:#fff; }
        .or-th { padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em; }
        .or-check { width:16px; height:16px; cursor:pointer; }
    </style>

    <div style="margin-bottom:24px;">
        <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Daftar Pesanan</h1>
        <p style="margin:4px 0 0; font-size:13px; color:#757575;">Kelola semua pesanan pelanggan.</p>
    </div>

    {{-- Tab status --}}
    <div class="or-chips">
        <a href="{{ $tabUrl('') }}" class="or-chip {{ $activeStatus === '' ? 'is-active' : '' }}">
            Semua <span class="or-chip-n">{{ $allCount }}</span>
        </a>
        @foreach ($statusTabs as $value => $label)
            <a href="{{ $tabUrl($value) }}" class="or-chip {{ $activeStatus === $value ? 'is-active' : '' }}">
                {{ $label }} <span class="or-chip-n">{{ (int) ($statusCounts[$value] ?? 0) }}</span>
            </a>
        @endforeach
    </div>

    {{-- Filter + Ekspor --}}
    <form method="GET" style="background:#fff; border:1px solid #ddd; border-radius:16px; padding:20px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px;">
            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:12px;">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari no. order / nama / email..."
                       class="or-input" style="width:260px;">
                <select name="status" class="or-input">
                    <option value="">Semua Status</option>
                    @foreach ($statusTabs as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                    @foreach (\App\Models\OrderStatus::cases() as $case)
                        @continue(array_key_exists($case->value, $statusTabs))
                        <option value="{{ $case->value }}" @selected(request('status') === $case->value)>{{ $case->label() }}</option>
                    @endforeach
                </select>
                <input type="month" name="m" value="{{ request('m') }}" class="or-input" style="width:170px;"
                       title="Filter bulan">
                <select name="sort" class="or-input">
                    <option value="id:desc" @selected(request('sort') === 'id:desc' || ! request()->filled('sort'))>Terbaru</option>
                    <option value="id:asc" @selected(request('sort') === 'id:asc')>Terlama</option>
                    <option value="total:desc" @selected(request('sort') === 'total:desc')>Total terbesar</option>
                    <option value="total:asc" @selected(request('sort') === 'total:asc')>Total terkecil</option>
                    <option value="created_at:desc" @selected(request('sort') === 'created_at:desc')>Tanggal terbaru</option>
                    <option value="created_at:asc" @selected(request('sort') === 'created_at:asc')>Tanggal terlama</option>
                </select>
                <button type="submit" class="or-btn or-btn-primary">
                    <i class="bi bi-search"></i> Cari
                </button>
                @if (request()->hasAny(['status', 'q', 'm', 'sort']))
                    <a href="{{ route('office.orders.index') }}" class="or-btn or-btn-secondary" style="height:38px;">Reset</a>
                @endif
            </div>
            <div style="display:flex; align-items:center; gap:8px;">
                <a href="{{ route('office.orders.inject') }}" class="or-btn or-btn-primary">
                    <i class="bi bi-plus-lg"></i>
                    Tambah Pesanan
                </a>
                <a href="{{ route('office.reports.export') }}" class="or-btn or-btn-secondary">
                    <i class="bi bi-download"></i>
                    Ekspor
                </a>
            </div>
        </div>
    </form>

    {{-- Bulk action (form terpisah; checkbox di tabel terhubung lewat atribut form) --}}
    <form id="bulk-form" method="POST" action="{{ route('office.orders.bulk-status') }}"
          style="background:#fff; border:1px solid #ddd; border-radius:16px; padding:16px 20px; margin-bottom:20px; display:flex; flex-wrap:wrap; align-items:center; gap:10px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        @csrf
        <select name="status" class="or-input" style="min-width:220px;">
            <option value="">Tindakan massal…</option>
            @foreach ($bulkStatuses as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="or-btn or-btn-primary" style="height:38px;">Terapkan</button>
        <span style="font-size:13px; color:#757575;">Hanya transisi status yang sah yang tersedia.</span>
        @if ($errors->any())
            <span style="font-size:13px; color:#9E2B25;">{{ $errors->first() }}</span>
        @endif
    </form>

    {{-- Tabel --}}
    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid #F9FAFB;">
            <div>
                <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Daftar Pesanan</h2>
                <p style="margin:4px 0 0; font-size:12px; color:#757575;">Centang baris untuk aksi massal — klik mata untuk detail.</p>
            </div>
            <span style="background:#F9FAFB; border:1px solid #ddd; color:#555; font-size:12px; font-weight:600; padding:4px 12px; border-radius:9999px;">{{ $orders->total() }} pesanan</span>
        </div>
        <div style="overflow-x:auto;">
            <table style="width:100%; font-size:14px; border-collapse:collapse;">
                <thead>
                    <tr style="background:#F9FAFB; border-bottom:1px solid #F9FAFB;">
                        <th class="or-th" style="width:44px;">
                            <input type="checkbox" id="check-all" class="or-check" title="Pilih semua di halaman ini">
                        </th>
                        <th class="or-th">Pesanan</th>
                        <th class="or-th">Total</th>
                        <th class="or-th">Status</th>
                        <th class="or-th">Tanggal</th>
                        <th class="or-th" style="text-align:right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        @php $bdg = $badge($order->status); @endphp
                        <tr style="border-bottom:1px solid #F9FAFB;">
                            <td style="padding:16px 20px;">
                                <input type="checkbox" class="or-check" name="no_orders[]" value="{{ $order->no_order }}" form="bulk-form">
                            </td>
                            <td style="padding:16px 20px;">
                                <div style="font-family:'Roboto Mono',monospace; font-weight:600; color:#26222f;">{{ $order->no_order }}</div>
                                <div style="font-weight:500; color:#26222f;">{{ $order->user->name ?? '-' }}</div>
                                <div style="font-size:12px; color:#757575;">{{ $order->user->email ?? '' }}</div>
                            </td>
                            <td style="padding:16px 20px;">
                                @if ((float) $order->discount_amount > 0)
                                    <div style="font-size:12px; color:#757575; text-decoration:line-through;">{{ format_rp($order->subtotal) }}</div>
                                @endif
                                <div style="font-weight:600; color:#26222f;">{{ format_rp($order->total) }}</div>
                            </td>
                            <td style="padding:16px 20px;">
                                <span style="display:inline-flex; align-items:center; gap:6px; padding:4px 10px; border-radius:9999px; font-size:12px; font-weight:600; background:{{ $bdg['bg'] }}; color:{{ $bdg['fg'] }};">
                                    <span style="width:6px; height:6px; border-radius:9999px; background:currentColor;"></span>{{ order_status_label($order->status) }}
                                </span>
                            </td>
                            <td style="padding:16px 20px; color:#555;">{{ $order->created_at->translatedFormat('d M Y, H:i') }}</td>
                            <td style="padding:16px 20px; text-align:right;">
                                <a href="{{ route('office.orders.show', $order->no_order) }}"
                                   style="display:inline-flex; align-items:center; justify-content:center; width:32px; height:32px; border-radius:8px; color:#757575; text-decoration:none;"
                                   onmouseover="this.style.background='#E8F5FA'; this.style.color='#26222f';"
                                   onmouseout="this.style.background='transparent'; this.style.color='#757575';">
                                    <i class="bi bi-eye" style="font-size:16px;"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="padding:48px 20px; text-align:center; color:#757575;">
                                <i class="bi bi-bag-x" style="font-size:40px; display:block; margin-bottom:8px; color:#ddd;"></i>
                                Tidak ada pesanan ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div style="padding:16px 20px; border-top:1px solid #F9FAFB; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <p style="margin:0; font-size:13px; color:#757575;">
                Menampilkan {{ $orders->firstItem() ?? 0 }}-{{ $orders->lastItem() ?? 0 }} dari {{ $orders->total() }} pesanan
            </p>
            <div style="display:flex; align-items:center; gap:4px;">
                @if ($orders->onFirstPage())
                    <span class="or-page is-disabled"><i class="bi bi-chevron-left"></i></span>
                @else
                    <a href="{{ $orders->previousPageUrl() }}" class="or-page"><i class="bi bi-chevron-left"></i></a>
                @endif

                @foreach ($orders->getUrlRange(max(1, $orders->currentPage() - 2), min($orders->lastPage(), $orders->currentPage() + 2)) as $page => $url)
                    @if ($page == $orders->currentPage())
                        <span class="or-page is-active">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="or-page">{{ $page }}</a>
                    @endif
                @endforeach

                @if ($orders->hasMorePages())
                    <a href="{{ $orders->nextPageUrl() }}" class="or-page"><i class="bi bi-chevron-right"></i></a>
                @else
                    <span class="or-page is-disabled"><i class="bi bi-chevron-right"></i></span>
                @endif
            </div>
        </div>
    </div>

</div>

<script>
    (function () {
        var all = document.getElementById('check-all');
        var form = document.getElementById('bulk-form');
        if (!all || !form) return;

        var boxes = function () {
            return Array.prototype.slice.call(document.querySelectorAll('.or-check[name="no_orders[]"]'));
        };

        all.addEventListener('change', function () {
            boxes().forEach(function (box) { box.checked = all.checked; });
        });

        form.addEventListener('submit', function (event) {
            var picked = boxes().filter(function (box) { return box.checked; });
            var action = form.querySelector('select[name="status"]');

            if (!action.value) {
                event.preventDefault();
                window.adminAlert('Pilih tindakan massal dulu.');
                action.focus();
                return;
            }

            if (!picked.length) {
                event.preventDefault();
                window.adminAlert('Pilih minimal 1 pesanan.');
            }
        });
    })();
</script>
@endsection
