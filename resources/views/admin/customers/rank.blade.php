@extends('admin.layouts.admin')

@section('title', 'Rank Pelanggan')

@section('content')
@php
    $stateColors = [
        'MVP' => ['bg' => '#D1FAE5', 'fg' => '#065F46'],
        'Ex' => ['bg' => '#F3F4F6', 'fg' => '#374151'],
        'ONS' => ['bg' => '#DBEAFE', 'fg' => '#1E40AF'],
        'Blocked' => ['bg' => '#FEE2E2', 'fg' => '#991B1B'],
        'Grace' => ['bg' => '#FEF3C7', 'fg' => '#92400E'],
    ];
    $tierColors = [
        'platinum' => ['bg' => '#E0E7FF', 'fg' => '#3730A3'],
        'gold' => ['bg' => '#FEF3C7', 'fg' => '#92400E'],
        'silver' => ['bg' => '#F3F4F6', 'fg' => '#374151'],
    ];
@endphp

<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- Header --}}
    <div style="margin-bottom:24px; display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:16px;">
        <div>
            <h1 style="margin:0; font-size:24px; font-weight:700; color:#111827;">Rank Pelanggan</h1>
            <p style="margin:4px 0 0; font-size:14px; color:#6B7280;">Kelola data peringkat dan hadiah pelanggan</p>
        </div>
        <a href="{{ route('office.customers.rank.export', request()->query()) }}"
           style="background:#4F46E5; color:#fff; padding:10px 16px; border-radius:8px; font-size:14px; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
            <i class="bi bi-download"></i> Export CSV
        </a>
    </div>

    @if ($errors->any())
        <div style="background:#FEF2F2; border:1px solid #FECACA; color:#991B1B; padding:12px 16px; border-radius:12px; margin-bottom:20px; font-size:14px;">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Filter --}}
    <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; padding:20px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <form method="GET" style="display:flex; flex-wrap:wrap; gap:12px; align-items:flex-end;">
            <div style="flex:1; min-width:200px;">
                <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Pencarian</label>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama/email" 
                       style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
            </div>

            <div style="width:140px;">
                <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">State</label>
                <select name="state" style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; background:#fff; box-sizing:border-box;">
                    <option value="">Semua state</option>
                    @foreach (['MVP', 'Ex', 'ONS', 'Blocked', 'Grace'] as $state)
                        <option value="{{ $state }}" @selected(request('state') === $state)>{{ $state }}</option>
                    @endforeach
                </select>
            </div>

            <div style="width:140px;">
                <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Tier</label>
                <select name="tier" style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; background:#fff; box-sizing:border-box;">
                    <option value="">Semua tier</option>
                    @foreach (['silver', 'gold', 'platinum'] as $tier)
                        <option value="{{ $tier }}" @selected(request('tier') === $tier)>{{ ucfirst($tier) }}</option>
                    @endforeach
                </select>
            </div>

            <div style="width:150px;">
                <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Urutkan</label>
                <select name="sort" style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; background:#fff; box-sizing:border-box;">
                    @foreach (['total_belanja' => 'Total Belanja', 'total_orders' => 'Total Order', 'aov' => 'AOV', 'name' => 'Nama'] as $key => $label)
                        <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div style="width:110px;">
                <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Arah</label>
                <select name="dir" style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; background:#fff; box-sizing:border-box;">
                    <option value="desc" @selected(request('dir') !== 'asc')>Turun</option>
                    <option value="asc" @selected(request('dir') === 'asc')>Naik</option>
                </select>
            </div>

            <div>
                <button type="submit" style="background:#4F46E5; color:#fff; border:none; border-radius:8px; padding:8px 20px; font-size:14px; font-weight:600; cursor:pointer;">
                    Terapkan
                </button>
            </div>
        </form>
    </div>

    {{-- Tabel --}}
    <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="overflow-x:auto;">
            <table style="width:100%; font-size:14px; border-collapse:collapse;">
                <thead>
                    <tr style="background:#F9FAFB; border-bottom:1px solid #F3F4F6;">
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase; width:60px;">#</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Pelanggan</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Badge</th>
                        <th style="padding:12px 20px; text-align:right; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Total Order</th>
                        <th style="padding:12px 20px; text-align:right; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Total Belanja</th>
                        <th style="padding:12px 20px; text-align:right; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">AOV</th>
                        <th style="padding:12px 20px; text-align:center; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase; width:100px;"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        @php
                            $sc = $stateColors[$row->current_state] ?? ['bg' => '#F3F4F6', 'fg' => '#374151'];
                            $tc = $tierColors[$row->tier] ?? ['bg' => '#F3F4F6', 'fg' => '#374151'];
                        @endphp
                        <tr style="border-bottom:1px solid #F3F4F6;">
                            <td style="padding:16px 20px; color:#6B7280;">{{ $rows->firstItem() + $loop->index }}</td>
                            <td style="padding:16px 20px;">
                                <div style="font-weight:600; color:#111827;">{{ $row->name }}</div>
                                <div style="font-size:12px; color:#6B7280;">{{ $row->email }}</div>
                            </td>
                            <td style="padding:16px 20px;">
                                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                    <span style="font-size:11px; font-weight:600; padding:4px 10px; border-radius:9999px; background:{{ $sc['bg'] }}; color:{{ $sc['fg'] }};">
                                        {{ $row->current_state }}
                                    </span>
                                    <span style="font-size:11px; font-weight:600; padding:4px 10px; border-radius:9999px; background:{{ $tc['bg'] }}; color:{{ $tc['fg'] }};">
                                        {{ ucfirst($row->tier) }}
                                    </span>
                                </div>
                            </td>
                            <td style="padding:16px 20px; text-align:right; font-weight:500; color:#374151;">{{ $row->total_orders }}</td>
                            <td style="padding:16px 20px; text-align:right; font-weight:600; color:#111827;">{{ format_rp($row->total_belanja) }}</td>
                            <td style="padding:16px 20px; text-align:right; color:#6B7280;">{{ format_rp((float) $row->aov) }}</td>
                            <td style="padding:16px 20px; text-align:center;">
                                @include('admin.customers._gift-modal', ['user' => $row, 'vouchers' => $vouchers])
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="padding:48px 20px; text-align:center; color:#6B7280;">
                                Belum ada data pelanggan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div style="margin-top:20px;">
        {{ $rows->links() }}
    </div>

</div>
@endsection