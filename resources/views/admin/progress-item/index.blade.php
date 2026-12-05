@extends('admin.layouts.admin')

@section('title', 'Progress Item')

@section('content')
<div class="p-4 sm:p-6 lg:p-8">

    {{-- Header --}}
    <div style="margin-bottom:20px;">
        <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Progress Item</h1>
        <p style="margin:4px 0 0; font-size:13px; color:#757575;">Geser status per item — status order mengikuti item paling telat. Order keluar otomatis begitu semua itemnya sampai gudang Indonesia.</p>
    </div>

    {{-- Tab status global --}}
    <div style="display:flex; gap:4px; flex-wrap:wrap; margin-bottom:16px; border-bottom:1px solid #ddd;">
        @foreach ($statusTabs as $tab)
            @php
                $isActive = (string) request('status') === (string) $tab['key'];
                $tabUrl = route('office.progress-item.index', array_filter(
                    array_merge(request()->except(['status', 'page']), ['status' => $tab['key']]),
                    fn ($v) => $v !== null && $v !== ''
                ));
            @endphp
            <a href="{{ $tabUrl }}"
               style="display:inline-flex; align-items:center; gap:6px; padding:10px 14px; font-size:13px; text-decoration:none; border-bottom:2px solid {{ $isActive ? '#26222f' : 'transparent' }}; color:{{ $isActive ? '#26222f' : '#757575' }}; font-weight:{{ $isActive ? '600' : '500' }}; margin-bottom:-1px;">
                {{ $tab['label'] }}
                <span style="font-family:'IBM Plex Mono',monospace; font-size:11px; background:#F1F0F4; color:#555; border-radius:9999px; padding:1px 7px;">{{ $tab['count'] }}</span>
            </a>
        @endforeach
    </div>

    {{-- Pencarian --}}
    <form method="GET" action="{{ route('office.progress-item.index') }}"
          style="display:flex; flex-wrap:wrap; align-items:center; gap:12px; margin-bottom:16px;">
        @if (request('status'))
            <input type="hidden" name="status" value="{{ request('status') }}">
        @endif
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari no. order, produk, SKU, toko…"
               style="border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; width:260px;">
        <button type="submit"
                style="background:#26222f; color:#fff; border:none; border-radius:9999px; height:36px; padding:0 18px; font-size:13px; font-weight:600; cursor:pointer;">
            Cari
        </button>
        @if (request('q'))
            <a href="{{ route('office.progress-item.index', request('status') ? ['status' => request('status')] : []) }}"
               style="display:inline-flex; align-items:center; height:36px; padding:0 14px; border:1px solid #ddd; border-radius:9999px; background:#fff; color:#555; font-size:13px; text-decoration:none;">
                Reset
            </a>
        @endif
    </form>

    {{-- Antrian item: satu baris per item, dikelompokkan per pesanan --}}
    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="overflow-x:auto;">
            <table style="width:100%; font-size:13px; border-collapse:collapse;">
                <thead>
                    <tr style="background:#F9FAFB; border-bottom:1px solid #ddd;">
                        <th style="padding:10px 14px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em; white-space:nowrap;">Pesanan</th>
                        <th style="padding:10px 14px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Item</th>
                        <th style="padding:10px 14px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em; width:56px;">Qty</th>
                        <th style="padding:10px 14px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em; width:230px;">Status Item</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        @foreach ($order->items as $item)
                            <tr @if ($loop->first) data-progress-order="{{ $order->no_order }}" @endif
                                style="border-bottom:1px solid {{ $loop->parent->last ? 'transparent' : '#F9FAFB' }}; {{ $loop->first && ! $loop->parent->first ? 'border-top:1px solid #ddd;' : '' }}">
                                @if ($loop->first)
                                    <td rowspan="{{ $order->items->count() }}" style="padding:12px 14px; vertical-align:top; border-bottom:1px solid #F9FAFB;">
                                        <a href="{{ route('office.orders.show', $order->no_order) }}"
                                           style="font-family:'IBM Plex Mono',monospace; font-size:13px; font-weight:700; color:#0C6FA6; text-decoration:none; white-space:nowrap;">
                                            {{ $order->no_order }}
                                        </a>
                                        <div style="font-size:11px; color:#757575; margin-top:3px; white-space:nowrap;">{{ $order->created_at->translatedFormat('d M Y') }}</div>
                                        <a href="{{ route('office.orders.show', $order->no_order) }}"
                                           style="display:inline-flex; align-items:center; gap:4px; font-size:11px; color:#555; text-decoration:none; margin-top:8px; white-space:nowrap;">
                                            Detail <i class="bi bi-arrow-right-short"></i>
                                        </a>
                                    </td>
                                @endif
                                <td style="padding:10px 14px;">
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
                                                <div style="font-size:11.5px; color:#757575;">{{ $item->snapshot->variant_name }}</div>
                                            @endif
                                            <div style="font-size:11px; color:#757575; margin-top:2px;">
                                                @if ($item->snapshot?->store_name)
                                                    <span><i class="bi bi-shop" style="margin-right:2px;"></i>{{ $item->snapshot->store_name }}</span>
                                                    <span style="margin:0 4px;" aria-hidden="true">·</span>
                                                @endif
                                                <span style="font-family:'IBM Plex Mono',monospace;">{{ $item->snapshot->variant_sku ?: ($item->snapshot->product_sku ?? '—') }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td style="padding:10px 14px; color:#555;">{{ $item->qty }}</td>
                                <td style="padding:10px 14px;">
                                    <form method="POST" action="{{ route('office.progress-item.items.update', $item) }}">
                                        @csrf
                                        <select name="status" onchange="this.form.submit()"
                                                style="width:100%; border:1px solid #ddd; border-radius:8px; padding:7px 10px; font-size:13px; color:#26222f; background:#fff; cursor:pointer;">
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
                                   style="font-size:40px; color:{{ request('q') || request('status') ? '#757575' : '#167A3D' }}; display:block; margin-bottom:8px;"></i>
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

</div>
@endsection
