@extends('admin.layouts.admin')

@section('title', 'Keranjang Ditinggalkan')

@section('content')
    @php
        $filters = $filters ?? [];
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="font-mono text-[10px] uppercase tracking-[0.22em] text-ink/45">Transaksi</p>
            <h1 class="mt-2 font-display text-[1.5rem] font-semibold text-ink">Keranjang Ditinggalkan</h1>
            <p class="mt-1 text-sm text-ink/60">Cart punya isi tapi gak checkout &gt; {{ $hours }} jam.</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="rounded-full bg-[#43A047] px-2.5 py-1 text-[10px] font-bold text-white">{{ $summary['week'] }} minggu ini</span>
            <span class="rounded-full bg-ink px-2.5 py-1 text-[10px] font-bold text-white">{{ $summary['total'] }} Total</span>
        </div>
    </div>

    <div class="mt-4 grid grid-cols-3 gap-4">
        <div class="rounded-xl border border-rule bg-white px-5 py-4">
            <p class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink/50">Potensi Omzet Hilang</p>
            <p class="mt-1 font-display text-xl font-semibold text-ink">{{ format_rp($summary['value']) }}</p>
        </div>
        <div class="rounded-xl border border-rule bg-white px-5 py-4">
            <p class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink/50">Cart Abandoned (Minggu Ini)</p>
            <p class="mt-1 font-display text-xl font-semibold text-ink">{{ $summary['week'] }}</p>
        </div>
        <div class="rounded-xl border border-rule bg-white px-5 py-4">
            <p class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink/50">Cart Abandoned (Semua)</p>
            <p class="mt-1 font-display text-xl font-semibold text-ink">{{ $summary['total'] }}</p>
        </div>
    </div>

    <form method="GET" action="{{ route('office.cart-abandonments.index') }}" class="mt-4 flex flex-wrap items-end gap-3">
        <div>
            <label class="mb-1 block text-xs font-medium text-ink/70">Periode</label>
            <select name="period" class="h-10 rounded-lg border border-rule bg-white px-3 text-sm text-ink">
                @foreach ([['all', 'Semua'], ['1', 'Hari ini'], ['3', '3 hari terakhir'], ['7', '7 hari terakhir']] as [$val, $label])
                    <option value="{{ $val }}" @selected(($filters['period'] ?? 'all') === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-ink/70">Status</label>
            <select name="status" class="h-10 rounded-lg border border-rule bg-white px-3 text-sm text-ink">
                @foreach ([['all', 'Semua'], ['abandoned', 'Abandoned'], ['followed_up', 'Follow-up']] as [$val, $label])
                    <option value="{{ $val }}" @selected(($filters['status'] ?? 'all') === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex-1">
            <label class="mb-1 block text-xs font-medium text-ink/70">Cari</label>
            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nama / email user"
                   class="h-10 w-full max-w-xs rounded-lg border border-rule px-3 text-sm text-ink">
        </div>
        <button class="h-10 rounded-lg bg-black px-5 text-sm font-semibold text-white transition-colors hover:bg-ink">Filter</button>
    </form>

    <div class="mt-4 rounded-xl border border-rule bg-white">
        <div class="border-b border-rule px-5 py-2.5">
            <h2 class="font-mono text-[10px] font-medium uppercase tracking-[0.16em] text-ink/70">Daftar Cart</h2>
        </div>

        @if ($rows->isEmpty())
            <div class="p-10 text-center text-sm text-ink/45">Tidak ada keranjang yang ditinggalkan.</div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full table-fixed">
                    <colgroup>
                        <col class="w-[220px]">
                        <col class="w-[80px]">
                        <col class="w-[130px]">
                        <col class="w-[150px]">
                        <col class="w-[110px]">
                        <col class="w-[240px]">
                    </colgroup>
                    <thead style="background:#F9FAFB;">
                        <tr class="border-b border-rule bg-[#F8F9FA] text-left">
                            <th class="px-4 py-2.5 font-mono text-[10px] uppercase tracking-[0.14em] text-ink/55">User</th>
                            <th class="px-4 py-2.5 font-mono text-[10px] uppercase tracking-[0.14em] text-ink/55">Item</th>
                            <th class="px-4 py-2.5 font-mono text-[10px] uppercase tracking-[0.14em] text-ink/55">Total</th>
                            <th class="px-4 py-2.5 font-mono text-[10px] uppercase tracking-[0.14em] text-ink/55">Terakhir</th>
                            <th class="px-4 py-2.5 font-mono text-[10px] uppercase tracking-[0.14em] text-ink/55">Status</th>
                            <th class="px-4 py-2.5 font-mono text-[10px] uppercase tracking-[0.14em] text-ink/55">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php $u = $row['user']; @endphp
                            <tr class="border-b border-rule/50 align-top">
                                <td class="px-5 py-4">
                                    <p class="text-sm font-semibold text-ink">{{ $u->name }}</p>
                                    <p class="text-xs text-ink/55">{{ $u->email }}</p>
                                    @if ($u->no_hp)
                                        <p class="text-xs text-ink/45">{{ $u->no_hp }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-sm text-ink/80">{{ $row['item_count'] }}</td>
                                <td class="px-5 py-4 text-sm font-semibold text-ink">{{ format_rp($row['total']) }}</td>
                                <td class="px-5 py-4">
                                    <p class="text-sm text-ink/80">{{ $row['last_updated']->diffForHumans() }}</p>
                                    <p class="text-xs text-ink/45">{{ $row['last_updated']->format('d M Y H:i') }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    @if ($row['followed_up'])
                                        <span class="rounded-full bg-[#E3F2FD] px-2 py-0.5 text-[10px] font-bold text-[#1565C0]">Follow-up</span>
                                    @else
                                        <span class="rounded-full bg-[#FFF3E0] px-2 py-0.5 text-[10px] font-bold text-[#EF6C00]">Abandoned</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <form method="POST" action="{{ route('office.cart-abandonments.remind', $u) }}">
                                            @csrf
                                            <button class="rounded-lg border border-rule px-3 py-1.5 text-xs font-semibold text-ink/70 transition-colors hover:border-ink hover:text-ink">Reminder</button>
                                        </form>
                                        @if (! $row['followed_up'])
                                            <form method="POST" action="{{ route('office.cart-abandonments.follow-up', $u) }}">
                                                @csrf
                                                <button class="rounded-lg border border-[#43A047]/30 px-3 py-1.5 text-xs font-semibold text-[#43A047] transition-colors hover:bg-green-50">Follow-up</button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('office.cart-abandonments.expire', $u) }}"
                                              onsubmit="return confirm('Hapus keranjang {{ $u->name }}?')">
                                            @csrf @method('DELETE')
                                            <button class="rounded-lg border border-danger/30 px-3 py-1.5 text-xs font-semibold text-danger transition-colors hover:bg-red-50">Hapus</button>
                                        </form>
                                    </div>

                                    <details class="mt-2">
                                        <summary class="cursor-pointer text-xs font-semibold text-link">Lihat isi cart</summary>
                                        <div class="mt-2 rounded-lg border border-rule/60 bg-[#F8F9FA] p-3">
                                            @foreach ($row['lines'] as $line)
                                                <div class="flex items-center justify-between gap-2 border-b border-rule/40 py-1 text-xs last:border-0">
                                                    <span class="text-ink/80">{{ $line->product->name }}@if ($line->variant) <span class="text-ink/50">· {{ $line->variant->name }}</span>@endif</span>
                                                    <span class="whitespace-nowrap text-ink/70">
                                                        {{ $line->qty }} × {{ format_rp($line->final_price) }}
                                                        <span class="text-ink/40">(sejak {{ $line->created_at->format('d/m H:i') }})</span>
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
