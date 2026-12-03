@extends('admin.layouts.admin')

@section('title', 'Keranjang Ditinggalkan')

@section('content')
<div class="w-full min-h-screen bg-[#F8F9FA] p-4 sm:p-6 lg:p-8">

    {{-- ─── HEADER ─── --}}
    <div class="mb-6">
        <h1 class="text-xl font-bold tracking-[-0.02em] text-[#26222f]">Keranjang Ditinggalkan</h1>
        <p class="mt-1 text-[13px] text-[#757575]">Keranjang berisi produk, tapi belum checkout lebih dari {{ $hours }} jam.</p>
    </div>

    {{-- ─── KARTU STAT (ala Dashboard & Laporan) ─── --}}
    @php
        $statCards = [
            ['label' => 'Potensi Omzet Hilang', 'value' => format_rp($summary['value']), 'sub' => 'Nilai semua keranjang yang belum checkout', 'icon' => 'bi-cash-stack', 'bg' => '#FEF3C7', 'color' => '#92400E'],
            ['label' => 'Minggu Ini', 'value' => number_format($summary['week']), 'sub' => 'Keranjang ditinggalkan 7 hari terakhir', 'icon' => 'bi-cart-x', 'bg' => '#E8F5FA', 'color' => '#0C6FA6'],
            ['label' => 'Total Semua', 'value' => number_format($summary['total']), 'sub' => 'Seluruh keranjang yang tercatat', 'icon' => 'bi-cart', 'bg' => '#F1F0F4', 'color' => '#26222f'],
        ];
    @endphp
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        @foreach ($statCards as $card)
            <div class="flex flex-col rounded-2xl border border-[#ddd] bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#757575]">{{ $card['label'] }}</p>
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg text-[{{ $card['color'] }}]" style="background:{{ $card['bg'] }}"><i class="bi {{ $card['icon'] }}"></i></div>
                </div>
                <h3 class="mt-4 font-mono text-2xl font-bold text-[#26222f]">{{ $card['value'] }}</h3>
                <p class="mt-1 text-xs text-[#757575]">{{ $card['sub'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- ─── FILTER (ala Laporan & Log Sistem) ─── --}}
    <form method="GET" action="{{ route('office.cart-abandonments.index') }}" class="mb-6 rounded-2xl border border-[#ddd] bg-white p-5 shadow-sm">
        <div class="mb-4">
            <h2 class="text-base font-bold text-[#26222f]">Filter &amp; Pencarian</h2>
            <p class="mt-1 text-xs text-[#757575]">Saring daftar keranjang dengan periode, status, dan kata kunci.</p>
        </div>
        <div class="flex flex-wrap items-end gap-4">
            <div>
                <label class="mb-1.5 block text-[12px] font-medium text-[#757575]">Periode</label>
                <select name="period" class="h-10 rounded-lg border border-[#ddd] bg-white px-3 text-sm text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    @foreach ([['all', 'Semua'], ['1', 'Hari ini'], ['3', '3 hari terakhir'], ['7', '7 hari terakhir']] as [$val, $label])
                        <option value="{{ $val }}" @selected(($filters['period'] ?? 'all') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-[12px] font-medium text-[#757575]">Status</label>
                <select name="status" class="h-10 rounded-lg border border-[#ddd] bg-white px-3 text-sm text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    @foreach ([['all', 'Semua'], ['abandoned', 'Ditinggalkan'], ['followed_up', 'Sudah follow-up']] as [$val, $label])
                        <option value="{{ $val }}" @selected(($filters['status'] ?? 'all') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[200px] flex-1">
                <label class="mb-1.5 block text-[12px] font-medium text-[#757575]">Cari</label>
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nama / email pengguna"
                       class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-sm text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
            </div>
            <button type="submit"
                    class="inline-flex h-[38px] items-center justify-center rounded-full bg-[#26222f] px-5 text-sm font-semibold text-white transition-colors hover:bg-[#3F3A4A]">
                Filter
            </button>
        </div>
    </form>

    {{-- ─── TABEL (ala kartu "Pesanan Terbaru" & tabel Log Sistem) ─── --}}
    <div class="rounded-2xl border border-[#ddd] bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-[#ddd] px-5 py-3">
            <div>
                <h2 class="text-base font-bold text-[#26222f]">Daftar Keranjang</h2>
                <p class="mt-1 text-xs text-[#757575]">Dikelompokkan per pengguna — yang paling baru ditinggalkan di atas.</p>
            </div>
            <span class="rounded-full border border-[#ddd] bg-[#F9FAFB] px-3 py-1 text-xs font-semibold text-[#555]">{{ $summary['total'] }} keranjang</span>
        </div>

        @if ($rows->isEmpty())
            <p class="px-4 py-12 text-center text-[#757575]">
                <i class="bi bi-cart-x mx-auto mb-2 block text-[40px] text-[#ddd]"></i>
                Tidak ada keranjang yang ditinggalkan — semua sudah diproses atau masih dalam batas waktu.
            </p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full whitespace-nowrap text-left text-sm">
                    <thead class="border-b border-[#F9FAFB] bg-[#F9FAFB]">
                        <tr>
                            <th class="px-4 py-3 text-[11px] font-semibold uppercase tracking-[0.08em] text-[#555]">Pengguna</th>
                            <th class="px-4 py-3 text-[11px] font-semibold uppercase tracking-[0.08em] text-[#555]">Item</th>
                            <th class="px-4 py-3 text-[11px] font-semibold uppercase tracking-[0.08em] text-[#555]">Total</th>
                            <th class="px-4 py-3 text-[11px] font-semibold uppercase tracking-[0.08em] text-[#555]">Terakhir</th>
                            <th class="px-4 py-3 text-[11px] font-semibold uppercase tracking-[0.08em] text-[#555]">Status</th>
                            <th class="px-4 py-3 text-[11px] font-semibold uppercase tracking-[0.08em] text-[#555]">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F9FAFB]">
                        @foreach ($rows as $row)
                            @php $u = $row['user']; @endphp
                            <tr class="align-top transition-colors hover:bg-[#F9FAFB]/50">
                                <td class="px-4 py-3">
                                    <p class="m-0 text-sm font-medium text-[#26222f]">{{ $u->name }}</p>
                                    <p class="m-0 mt-0.5 text-xs text-[#757575]">{{ $u->email }}</p>
                                    @if ($u->no_hp)
                                        <p class="m-0 mt-0.5 text-xs text-[#757575]">{{ $u->no_hp }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-[#555]">{{ $row['item_count'] }}</td>
                                <td class="px-4 py-3 font-medium text-[#26222f]">{{ format_rp($row['total']) }}</td>
                                <td class="px-4 py-3">
                                    <p class="m-0 text-[#555]">{{ $row['last_updated']->diffForHumans() }}</p>
                                    <p class="m-0 mt-0.5 text-xs text-[#757575]">{{ $row['last_updated']->translatedFormat('d M Y H:i') }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($row['followed_up'])
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#E8F5FA] px-2.5 py-1 text-xs font-medium text-[#0C6FA6]">
                                            <i class="bi bi-check2-circle"></i> Sudah follow-up
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FEF3C7] px-2.5 py-1 text-xs font-medium text-[#92400E]">
                                            <i class="bi bi-hourglass-split"></i> Ditinggalkan
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <form method="POST" action="{{ route('office.cart-abandonments.remind', $u) }}" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="rounded-full border border-[#ddd] bg-white px-3 py-1.5 text-xs font-semibold text-[#555] transition-colors hover:border-[#757575]">
                                                Ingatkan
                                            </button>
                                        </form>
                                        @if (! $row['followed_up'])
                                            <form method="POST" action="{{ route('office.cart-abandonments.follow-up', $u) }}" class="inline">
                                                @csrf
                                                <button type="submit"
                                                        class="rounded-full bg-[#E8F5E9] px-3 py-1.5 text-xs font-semibold text-[#167A3D] transition-colors hover:bg-[#CDE8D4]">
                                                    Follow-up
                                                </button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('office.cart-abandonments.expire', $u) }}" class="inline"
                                              data-confirm="Hapus keranjang {{ $u->name }}?">
                                            @csrf @method('DELETE')
                                            <button type="submit"
                                                    class="rounded-full border border-[#F3C4C4] bg-[#FFF5F5] px-3 py-1.5 text-xs font-semibold text-[#9E2B25] transition-colors hover:border-[#9E2B25]">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>

                                    {{-- Detail Isi Cart --}}
                                    <details class="mt-2.5">
                                        <summary class="cursor-pointer text-xs font-semibold text-[#555] transition-colors hover:text-[#26222f]">Lihat isi cart</summary>
                                        <div class="mt-2 rounded-lg border border-[#ddd] bg-[#F9FAFB] px-3 py-2">
                                            @foreach ($row['lines'] as $line)
                                                <div class="flex items-center justify-between gap-3 border-b border-[#F9FAFB] py-1 text-xs last:border-b-0">
                                                    <span class="text-[#555]">{{ $line->product->name }}@if ($line->variant) <span class="text-[#757575]">· {{ $line->variant->name }}</span>@endif</span>
                                                    <span class="whitespace-nowrap text-[#757575]">
                                                        {{ $line->qty }} × {{ format_rp($line->final_price) }}
                                                        <span class="text-[#757575]">(sejak {{ $line->created_at->format('d/m H:i') }})</span>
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
</div>
@endsection
