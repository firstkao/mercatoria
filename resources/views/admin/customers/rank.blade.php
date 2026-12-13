@extends('admin.layouts.admin')

@section('title', 'Rank Pelanggan')

@section('content')
@php
    $tierColors = [
        'platinum' => ['bg' => '#E8F5FA', 'fg' => '#0C6FA6'],
        'gold' => ['bg' => '#FEF3C7', 'fg' => '#92400E'],
        'silver' => ['bg' => '#ECEFF1', 'fg' => '#455A64'],
        'classic' => ['bg' => '#EEEEEE', 'fg' => '#555555'],
    ];
@endphp

    <style>
        .rk-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; height:38px; padding:0 20px;
                  border-radius:9999px; font-size:13.5px; font-weight:600; cursor:pointer; text-decoration:none; }
        .rk-btn-primary { background:#26222f; color:#fff; border:1px solid #26222f; }
        .rk-btn-primary:hover { background:#3F3A4A; border-color:#3F3A4A; }
        /* Bahasa halaman Pengaturan: baris label kiri + kontrol kanan, sub-blok abu */
        .dv-row { display:grid; grid-template-columns:minmax(110px,140px) minmax(0,1fr); gap:8px 20px; align-items:center; }
        .dv-row + .dv-row { margin-top:14px; }
        .dv-row > label { font-size:13.5px; color:#555; line-height:1.4; }
        .dv-row input[type=text], .dv-row select { width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box; background:#fff; }
        .dv-sub { background:#F9FAFB; border:1px solid #F9FAFB; border-radius:12px; padding:12px 16px; }
        .dv-mono { font-family:'Roboto Mono',monospace; }
        @media (max-width:640px) {
            .dv-row { grid-template-columns:minmax(0,1fr); gap:6px; }
        }
    </style>

<div class="p-4 sm:p-6 lg:p-8">

    {{-- Header --}}
    <div style="margin-bottom:24px; display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:16px;">
        <div>
            <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Rank Pelanggan</h1>
            <p style="margin:4px 0 0; font-size:13px; color:#757575;">Kelola data peringkat dan hadiah pelanggan.</p>
        </div>
        <a href="{{ route('office.customers.rank.export', request()->query()) }}" class="rk-btn rk-btn-primary">
            <i class="bi bi-download"></i>Ekspor CSV
        </a>
    </div>

    @if ($errors->any())
        <div style="background:#FFF5F5; border:1px solid #F3C4C4; color:#9E2B25; padding:12px 16px; border-radius:12px; margin-bottom:20px; font-size:13px;">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Filter --}}
    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
            <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Filter &amp; Urutan</h2>
            <p style="margin:4px 0 0; font-size:12px; color:#757575;">Peringkat dihitung dari belanja valid — tanpa tagihan gagal & hangus.</p>
        </div>
        <form method="GET" style="padding:20px;">
            <div class="dv-sub">
                <div class="dv-row">
                    <label for="rank-q">Pencarian</label>
                    <div>
                        <input type="text" name="q" id="rank-q" value="{{ request('q') }}" placeholder="Cari nama/email">
                    </div>
                </div>
                <div class="dv-row">
                    <label for="rank-tier">Tier</label>
                    <div>
                        <select name="tier" id="rank-tier" style="max-width:300px;">
                            <option value="">Semua tier</option>
                            @foreach (['classic', 'silver', 'gold', 'platinum'] as $tier)
                                <option value="{{ $tier }}" @selected(request('tier') === $tier)>{{ ucfirst($tier) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="dv-row">
                    <label for="rank-sort">Urutkan</label>
                    <div>
                        <select name="sort" id="rank-sort" style="max-width:300px;">
                            @foreach (['total_belanja' => 'Total Belanja', 'total_orders' => 'Total Pesanan', 'aov' => 'Rata-rata Belanja', 'name' => 'Nama'] as $key => $label)
                                <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="dv-row">
                    <label for="rank-dir">Arah</label>
                    <div>
                        <select name="dir" id="rank-dir" style="max-width:300px;">
                            <option value="desc" @selected(request('dir') !== 'asc')>Turun</option>
                            <option value="asc" @selected(request('dir') === 'asc')>Naik</option>
                        </select>
                    </div>
                </div>
            </div>

            <div style="margin-top:16px;">
                <button type="submit" class="rk-btn rk-btn-primary">
                    <i class="bi bi-funnel"></i>Terapkan
                </button>
            </div>
        </form>
    </div>

    {{-- Tabel --}}
    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="padding:12px 16px; border-bottom:1px solid #F9FAFB;">
            <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Daftar Pelanggan</h2>
            <p style="margin:4px 0 0; font-size:12px; color:#757575;">Ringkasan belanja tiap pelanggan — urutan mengikuti filter di atas.</p>
        </div>
        <div style="overflow-x:auto;">
            <table style="width:100%; font-size:14px; border-collapse:collapse;">
                <thead>
                    <tr style="background:#F9FAFB; border-bottom:1px solid #F9FAFB;">
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em; width:60px;">#</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Pelanggan</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Tier</th>
                        <th style="padding:12px 20px; text-align:right; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Total Pesanan</th>
                        <th style="padding:12px 20px; text-align:right; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Total Belanja</th>
                        <th style="padding:12px 20px; text-align:right; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Rata-rata Belanja</th>
                        <th style="padding:12px 20px; text-align:center; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em; width:100px;"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        @php
                            $tc = $tierColors[$row->tier] ?? ['bg' => '#F9FAFB', 'fg' => '#555'];
                        @endphp
                        <tr style="border-bottom:1px solid #F9FAFB;">
                            <td style="padding:12px 16px; color:#757575;" class="dv-mono">{{ $rows->firstItem() + $loop->index }}</td>
                            <td style="padding:12px 16px;">
                                <div style="font-weight:600; color:#26222f;">{{ $row->name }}</div>
                                <div style="font-size:11.5px; color:#757575;" class="dv-mono">{{ $row->email }}</div>
                            </td>
                            <td style="padding:12px 16px;">
                                <span style="font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px; background:{{ $tc['bg'] }}; color:{{ $tc['fg'] }};">
                                    {{ ucfirst($row->tier) }}
                                </span>
                            </td>
                            <td style="padding:12px 16px; text-align:right; font-weight:500; color:#555;" class="dv-mono">{{ $row->total_orders }}</td>
                            <td style="padding:12px 16px; text-align:right; font-weight:600; color:#26222f;" class="dv-mono">{{ format_rp($row->total_belanja) }}</td>
                            <td style="padding:12px 16px; text-align:right; color:#757575;" class="dv-mono">{{ format_rp((float) $row->aov) }}</td>
                            <td style="padding:12px 16px; text-align:center;">
                                @include('admin.customers._gift-modal', ['user' => $row, 'vouchers' => $vouchers])
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="padding:48px 20px; text-align:center; color:#757575;">
                                <i class="bi bi-people" style="font-size:40px; display:block; margin-bottom:8px; color:#ddd;"></i>
                                Belum ada pelanggan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="padding:12px 16px; border-top:1px solid #F9FAFB; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <p style="margin:0; font-size:13px; color:#757575;"><strong style="color:#26222f;">{{ $rows->total() }}</strong> pelanggan</p>
            <div>{{ $rows->links('pagination::admin-pager') }}</div>
        </div>
    </div>

</div>
@endsection