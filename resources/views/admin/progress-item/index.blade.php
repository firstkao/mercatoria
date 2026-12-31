@extends('admin.layouts.admin')

@section('title', 'Progress Item')

@section('content')
<div class="p-4 sm:p-6 lg:p-8">
    <style>
        .pi-input { height:38px; border:1px solid #ddd; border-radius:8px; padding:0 12px; font-size:14px; box-sizing:border-box; background:#fff; }
        .pi-btn { display:inline-flex; align-items:center; gap:6px; height:38px; padding:0 18px; border:none; border-radius:9999px;
                  background:#26222f; color:#fff; font-size:13px; font-weight:600; cursor:pointer; text-decoration:none; }
        .pi-btn-secondary { display:inline-flex; align-items:center; height:38px; padding:0 16px; border:1px solid #ddd; border-radius:9999px;
                            background:#fff; color:#555; font-size:13px; font-weight:500; cursor:pointer; text-decoration:none; }
        .pi-btn-secondary:hover { border-color:#26222f; color:#26222f; }
        .pi-chips { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:16px; }
        .pi-chip { display:inline-flex; align-items:center; gap:6px; height:32px; padding:0 12px; border:1px solid #ddd;
                   border-radius:9999px; background:#fff; color:#555; font-size:13px; font-weight:500; text-decoration:none; }
        .pi-chip:hover { border-color:#26222f; color:#26222f; }
        .pi-chip.is-active { background:#26222f; border-color:#26222f; color:#fff; }
        .pi-chip .pi-chip-n { font-size:12px; font-weight:600; padding:1px 7px; border-radius:9999px; background:#F9FAFB; color:#757575; }
        .pi-chip.is-active .pi-chip-n { background:rgba(255,255,255,.25); color:#fff; }
        .pi-th { padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em; white-space:nowrap; }
        .pi-check { width:16px; height:16px; accent-color:#26222f; cursor:pointer; }
    </style>

    {{-- Header --}}
    <div style="margin-bottom:24px;">
        <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Progress Item</h1>
        <p style="margin:4px 0 0; font-size:13px; color:#757575;">Antrian item per pesanan — geser statusnya di sini, order keluar otomatis begitu semua item sampai gudang Indonesia.</p>
    </div>

    {{-- Tab status global --}}
    <div class="pi-chips">
        @foreach ($statusTabs as $tab)
            @php
                $isActive = (string) request('status') === (string) $tab['key'];
                $tabUrl = route('office.progress-item.index', array_filter(
                    array_merge(request()->except(['status', 'page']), ['status' => $tab['key']]),
                    fn ($v) => $v !== null && $v !== ''
 ));
            @endphp
            <a href="{{ $tabUrl }}" class="pi-chip {{ $isActive ? 'is-active' : '' }}">
                {{ $tab['label'] }} <span class="pi-chip-n">{{ $tab['count'] }}</span>
            </a>
        @endforeach
    </div>

    {{-- Pencarian --}}
    <form method="GET" action="{{ route('office.progress-item.index') }}"
          style="background:#fff; border:1px solid #ddd; border-radius:16px; padding:16px 20px; margin-bottom:20px; display:flex; flex-wrap:wrap; align-items:center; gap:12px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        @if (request('status'))
            <input type="hidden" name="status" value="{{ request('status') }}">
        @endif
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari no. order, produk, SKU, toko…"
               class="pi-input" style="width:280px;">
        <button type="submit" class="pi-btn">
            <i class="bi bi-search"></i> Cari
        </button>
        @if (request('q'))
            <a href="{{ route('office.progress-item.index', request('status') ? ['status' => request('status')] : []) }}"
               class="pi-btn-secondary">Reset</a>
        @endif
    </form>

    {{-- Bar bulk (keputusan desain): item sering bergerak berbarengan —
         centang sekali, geser sekali. Checkbox di baris item ikut form ini via atribut form. --}}
    <form id="pi-bulk" method="POST" action="{{ route('office.progress-item.items.bulk') }}" style="display:flex; flex-wrap:wrap; align-items:center; gap:10px; background:#fff; border:1px solid #ddd; border-radius:12px; padding:10px 16px; margin-bottom:16px;">
        @csrf
        <span style="font-size:12px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Bulk</span>
        <select name="status" required class="pi-input" style="width:auto; min-width:180px;">
            <option value="" disabled selected>Pilih status…</option>
            @foreach ($itemStatuses as $st)
                <option value="{{ $st->value }}">{{ $st->label() }}</option>
            @endforeach
        </select>
        <button type="submit" id="pi-bulk-btn" class="pi-btn" disabled>
            <i class="bi bi-stack"></i>Terapkan ke <span id="pi-bulk-count">0</span> item
        </button>
        <span style="font-size:12px; color:#757575;">Centang item di tabel — boleh lintas pesanan.</span>
    </form>

    {{-- Antrian item: satu baris per item, dikelompokkan per pesanan --}}
    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid #F9FAFB;">
            <div>
                <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Item dalam Proses</h2>
                <p style="margin:4px 0 0; font-size:12px; color:#757575;">Geser status per item — status order mengikuti item paling telat.</p>
            </div>
            <span style="background:#F9FAFB; border:1px solid #ddd; color:#555; font-size:12px; font-weight:600; padding:4px 12px; border-radius:9999px;">{{ $orders->total() }} pesanan</span>
        </div>
        <div style="overflow-x:auto;">
            <table style="width:100%; font-size:14px; border-collapse:collapse;">
                <thead>
                    <tr style="background:#F9FAFB; border-bottom:1px solid #F9FAFB;">
                        <th class="pi-th" style="width:36px;"><input type="checkbox" class="pi-check" id="pi-check-all" aria-label="Pilih semua item"></th>
                        <th class="pi-th">Pesanan</th>
                        <th class="pi-th">Item</th>
                        <th class="pi-th" style="width:56px;">Qty</th>
                        <th class="pi-th" style="width:230px;">Status Item</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        @if (! $loop->first)
                            {{-- Pemisah antar pesanan: pita #F9FAFB — pembatas grup terasa tanpa garis keras --}}
                            <tr aria-hidden="true">
                                <td colspan="5" style="height:10px; background:#F9FAFB;"></td>
                            </tr>
                        @endif
                        @php($rowPad = ($loop->count === 1)
                            ? '20px 20px'
                            : ($loop->first ? '20px 20px 16px' : ($loop->last ? '16px 20px 20px' : '16px 20px')))
                        @foreach ($order->items as $item)
                            <tr @if ($loop->first) data-progress-order="{{ $order->no_order }}" @endif
                                style="border-bottom:1px solid {{ $loop->last ? 'transparent' : '#F9FAFB' }};">
                                @if ($loop->first)
                                    <td rowspan="{{ $order->items->count() }}" style="padding:{{ $rowPad }}; vertical-align:top;">
                                        <a href="{{ route('office.orders.show', $order->no_order) }}"
                                           style="font-size:13px; font-weight:600; color:#26222f; text-decoration:none; white-space:nowrap;"
                                           onmouseover="this.style.textDecoration='underline';" onmouseout="this.style.textDecoration='none';">
                                            {{ $order->no_order }}
                                        </a>
                                        <div style="font-size:12px; color:#757575; margin-top:3px; white-space:nowrap;">{{ $order->created_at->translatedFormat('d M Y') }}</div>
                                        <x-reseller-pill :customer="$order->user?->customer" style="margin:8px 0 0;" />
                                        <a href="{{ route('office.orders.show', $order->no_order) }}"
                                           style="display:inline-flex; align-items:center; gap:4px; font-size:11px; color:#555; text-decoration:none; margin-top:8px; white-space:nowrap;">
                                            Detail <i class="bi bi-arrow-right-short"></i>
                                        </a>
                                    </td>
                                @endif
                                <td style="padding:{{ $rowPad }}; vertical-align:middle;">
                                    <input type="checkbox" form="pi-bulk" name="item_ids[]" value="{{ $item->id }}" class="pi-check pi-row-check" aria-label="Pilih item {{ $item->snapshot->product_name ?? '' }}">
                                </td>
                                <td style="padding:{{ $rowPad }};">
                                    <div style="display:flex; align-items:center; gap:10px;">
                                        @php($thumb = $item->snapshot->variant_image_path ?: ($item->snapshot->product_image_path ?? null))
                                        @if ($thumb)
                                            <img src="{{ \Illuminate\Support\Facades\Storage::url($thumb) }}" alt=""
                                                 style="width:40px; height:40px; border-radius:8px; object-fit:cover; border:1px solid #ddd; display:block; flex-shrink:0;">
                                        @else
                                            <div style="width:40px; height:40px; border-radius:8px; border:1px solid #ddd; background:#F9FAFB; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                                                <i class="bi bi-image" style="color:#757575;"></i>
                                            </div>
                                        @endif
                                        <div style="min-width:0;">
                                            <div style="font-weight:500; color:#26222f;">{{ $item->snapshot->product_name ?? 'Produk (snapshot hilang)' }}</div>
                                            @if ($item->snapshot?->variant_name)
                                                <div style="font-size:12px; color:#757575;">{{ $item->snapshot->variant_name }}</div>
                                            @endif
                                            <div style="font-size:11px; color:#757575; margin-top:2px;">
                                                @if ($item->snapshot?->store_name)
                                                    <span><i class="bi bi-shop" style="margin-right:2px;"></i>{{ $item->snapshot->store_name }}</span>
                                                    <span style="margin:0 4px;" aria-hidden="true">·</span>
                                                @endif
                                                <span>{{ $item->snapshot->product_sku ?? '—' }}@if ($item->snapshot->variant_sku && $item->snapshot->variant_sku !== $item->snapshot->product_sku) · {{ $item->snapshot->variant_sku }}@endif</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td style="padding:{{ $rowPad }}; color:#555;">{{ $item->qty }}</td>
                                <td style="padding:{{ $rowPad }};">
                                    <form method="POST" action="{{ route('office.progress-item.items.update', $item) }}">
                                        @csrf
                                        <select name="status" onchange="this.form.submit()"
                                                class="pi-input" style="width:100%; font-size:13px; color:#26222f; cursor:pointer;">
                                            @foreach ($itemStatuses as $st)
                                                <option value="{{ $st->value }}" @selected(($item->status ?? $order->status) === $st->value)>{{ $st->label() }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="4" style="padding:48px 16px; text-align:center;">
                                <i class="bi bi-{{ request('q') || request('status') ? 'search' : 'check2-circle' }}"
                                   style="font-size:40px; color:#ddd; display:block; margin-bottom:8px;"></i>
                                <p style="margin:0; font-weight:600; color:#26222f;">
                                    {{ request('q') || request('status') ? 'Tidak ada hasil yang cocok.' : 'Tidak ada item yang sedang diproses.' }}
                                </p>
                                <p style="margin:4px 0 0; font-size:13px; color:#757575;">
                                    {{ request('q') || request('status')
                                        ? 'Coba kata kunci lain atau reset filter.'
                                        : 'Semua pesanan dalam rentang ini sudah sampai gudang Indonesia.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    @if ($orders->hasPages())
        <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-top:16px; flex-wrap:wrap;">
            <span style="font-size:13px; color:#757575;">
                {{ $orders->firstItem() }}&ndash;{{ $orders->lastItem() }} dari {{ $orders->total() }} pesanan
            </span>
            <div style="display:flex; gap:8px;">
                @if ($orders->onFirstPage())
                    <span style="display:inline-flex; align-items:center; height:36px; padding:0 16px; border:1px solid #ddd; border-radius:9999px; background:#fff; color:#ddd; font-size:13px; pointer-events:none;">Sebelumnya</span>
                @else
                    <a href="{{ $orders->previousPageUrl() }}" style="display:inline-flex; align-items:center; height:36px; padding:0 16px; border:1px solid #ddd; border-radius:9999px; background:#fff; color:#555; font-size:13px; text-decoration:none;">Sebelumnya</a>
                @endif
                @if ($orders->hasMorePages())
                    <a href="{{ $orders->nextPageUrl() }}" style="display:inline-flex; align-items:center; height:36px; padding:0 16px; border:1px solid #ddd; border-radius:9999px; background:#fff; color:#555; font-size:13px; text-decoration:none;">Selanjutnya</a>
                @else
                    <span style="display:inline-flex; align-items:center; height:36px; padding:0 16px; border:1px solid #ddd; border-radius:9999px; background:#fff; color:#ddd; font-size:13px; pointer-events:none;">Selanjutnya</span>
                @endif
            </div>
        </div>
    @endif

    {{-- JS bulk: hitung terpilih, toggle pilih semua, enable/disable tombol --}}
    <script>
        (function () {
            var checks = document.querySelectorAll('.pi-row-check');
            var btn = document.getElementById('pi-bulk-btn');
            var count = document.getElementById('pi-bulk-count');
            var all = document.getElementById('pi-check-all');
            function refresh() {
                var picked = document.querySelectorAll('.pi-row-check:checked').length;
                count.textContent = picked;
                btn.disabled = picked === 0;
            }
            checks.forEach(function (c) { c.addEventListener('change', refresh); });
            if (all) {
                all.addEventListener('change', function () {
                    checks.forEach(function (c) { c.checked = all.checked; });
                    refresh();
                });
                refresh();
            }
        })();
    </script>

</div>
@endsection
