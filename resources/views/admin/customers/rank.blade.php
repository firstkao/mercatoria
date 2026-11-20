@extends('admin.layouts.admin')

@section('title', 'Rank Pelanggan')

@section('content')
<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- Header --}}
    <div style="margin-bottom:24px; display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:16px;">
        <div>
            <h1 style="margin:0; font-size:24px; font-weight:700; color:#111827;">Rank Pelanggan</h1>
            <p style="margin:4px 0 0; font-size:14px; color:#6B7280;">Kelola data peringkat dan hadiah pelanggan</p>
        </div>
        <a href="{{ route('office.customers.rank.export', request()->query()) }}"
           style="background:#4F46E5; color:#fff; padding:10px 16px; border-radius:12px; font-size:14px; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
            <i class="bi bi-download"></i> Export CSV
        </a>
    </div>

    @if ($errors->any())
        <div style="background:#FEF2F2; border:1px solid #FECACA; color:#991B1B; padding:12px 16px; border-radius:12px; margin-bottom:20px; font-size:14px;">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Filter Card --}}
    <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; padding:20px; margin-bottom:24px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <form method="GET" style="display:flex; flex-wrap:wrap; gap:12px; align-items:flex-end;">
            
            <div style="flex:1; min-width:200px;">
                <label style="display:block; font-size:12px; font-weight:600; color:#374151; margin-bottom:6px;">Pencarian</label>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama/email" 
                       style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; outline:none; box-sizing:border-box;">
            </div>

            <div style="width:140px;">
                <label style="display:block; font-size:12px; font-weight:600; color:#374151; margin-bottom:6px;">State</label>
                <select name="state" style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; outline:none; background:#fff; box-sizing:border-box;">
                    <option value="">Semua state</option>
                    @foreach (['MVP', 'Ex', 'ONS', 'Blocked', 'Grace'] as $state)
                        <option value="{{ $state }}" @selected(request('state') === $state)>{{ $state }}</option>
                    @endforeach
                </select>
            </div>

            <div style="width:140px;">
                <label style="display:block; font-size:12px; font-weight:600; color:#374151; margin-bottom:6px;">Tier</label>
                <select name="tier" style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; outline:none; background:#fff; box-sizing:border-box;">
                    <option value="">Semua tier</option>
                    @foreach (['silver', 'gold', 'platinum'] as $tier)
                        <option value="{{ $tier }}" @selected(request('tier') === $tier)>{{ ucfirst($tier) }}</option>
                    @endforeach
                </select>
            </div>

            <div style="width:140px;">
                <label style="display:block; font-size:12px; font-weight:600; color:#374151; margin-bottom:6px;">Urutkan</label>
                <select name="sort" style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; outline:none; background:#fff; box-sizing:border-box;">
                    @foreach (['total_belanja' => 'Total Belanja', 'total_orders' => 'Total Order', 'aov' => 'AOV', 'name' => 'Nama'] as $key => $label)
                        <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div style="width:100px;">
                <label style="display:block; font-size:12px; font-weight:600; color:#374151; margin-bottom:6px;">Arah</label>
                <select name="dir" style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; outline:none; background:#fff; box-sizing:border-box;">
                    <option value="desc" @selected(request('dir') !== 'asc')>Turun</option>
                    <option value="asc" @selected(request('dir') === 'asc')>Naik</option>
                </select>
            </div>

            <div>
                <button type="submit" style="background:#4F46E5; color:#fff; border:none; border-radius:8px; padding:8px 20px; font-size:14px; font-weight:600; cursor:pointer; height:38px;">
                    Terapkan
                </button>
            </div>
        </form>
    </div>

    {{-- Table Card --}}
    <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="overflow-x:auto;">
            <table style="width:100%; text-align:left; border-collapse:collapse; font-size:14px;">
                <thead style="background:#F9FAFB; border-bottom:1px solid #F3F4F6;">
                    <tr>
                        <th style="padding:16px 20px; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase; letter-spacing:0.05em;">#</th>
                        <th style="padding:16px 20px; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase; letter-spacing:0.05em;">Pelanggan</th>
                        <th style="padding:16px 20px; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase; letter-spacing:0.05em;">Badge</th>
                        <th style="padding:16px 20px; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase; letter-spacing:0.05em; text-align:right;">Total Order</th>
                        <th style="padding:16px 20px; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase; letter-spacing:0.05em; text-align:right;">Total Belanja</th>
                        <th style="padding:16px 20px; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase; letter-spacing:0.05em; text-align:right;">AOV</th>
                        <th style="padding:16px 20px; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase; letter-spacing:0.05em;"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr style="border-bottom:1px solid #F3F4F6; transition: background-color 0.15s;" onmouseover="this.style.backgroundColor='#F9FAFB'" onmouseout="this.style.backgroundColor='transparent'">
                            <td style="padding:16px 20px; color:#6B7280;">{{ $rows->firstItem() + $loop->index }}</td>
                            <td style="padding:16px 20px;">
                                <div style="font-weight:600; color:#111827;">{{ $row->name }}</div>
                                <div style="font-size:12px; color:#6B7280;">{{ $row->email }}</div>
                            </td>
                            <td style="padding:16px 20px;">
                                @php
                                    $stateColor = match($row->current_state) {
                                        'MVP' => 'bg-green-100 text-green-700 border-green-200',
                                        'Ex' => 'bg-gray-100 text-gray-700 border-gray-200',
                                        'ONS' => 'bg-blue-100 text-blue-700 border-blue-200',
                                        'Blocked' => 'bg-red-100 text-red-700 border-red-200',
                                        default => 'bg-yellow-100 text-yellow-700 border-yellow-200',
                                    };
                                    $tierColor = match($row->tier) {
                                        'platinum' => 'bg-indigo-100 text-indigo-700 border-indigo-200',
                                        'gold' => 'bg-amber-100 text-amber-700 border-amber-200',
                                        default => 'bg-gray-100 text-gray-700 border-gray-200',
                                    };
                                @endphp
                                <div style="display:flex; gap:4px; flex-wrap:wrap;">
                                    <span style="font-size:11px; font-weight:600; padding:2px 8px; border-radius:12px; border:1px solid;" class="{{ $stateColor }}">{{ $row->current_state }}</span>
                                    <span style="font-size:11px; font-weight:600; padding:2px 8px; border-radius:12px; border:1px solid;" class="{{ $tierColor }}">{{ ucfirst($row->tier) }}</span>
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
                            <td colspan="7" style="padding:32px; text-align:center; color:#9CA3AF; font-size:14px;">
                                Belum ada data pelanggan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    
    {{-- Pagination --}}
    <div style="margin-top:24px;">
        {{ $rows->links() }}
    </div>

</div>
@endsection