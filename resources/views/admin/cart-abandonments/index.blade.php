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
                    <p class="text-[10px] font-semibold uppercase tracking-[0.12em] text-[#757575]">{{ $card['label'] }}</p>
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg text-[{{ $card['color'] }}]" style="background:{{ $card['bg'] }}"><i class="bi {{ $card['icon'] }}"></i></div>
                </div>
                <h3 class="mt-4 text-2xl font-bold text-[#26222f]">{{ $card['value'] }}</h3>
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
                <select name="period" required class="h-10 rounded-lg border border-[#ddd] bg-white px-3 text-sm text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    @foreach ([['all', 'Semua'], ['1', 'Hari ini'], ['3', '3 hari terakhir'], ['7', '7 hari terakhir']] as [$val, $label])
                        <option value="{{ $val }}" @selected(($filters['period'] ?? 'all') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-[12px] font-medium text-[#757575]">Status</label>
                <select name="status" required class="h-10 rounded-lg border border-[#ddd] bg-white px-3 text-sm text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    @foreach ([['all', 'Semua'], ['abandoned', 'Ditinggalkan'], ['followed_up', 'Sudah follow-up']] as [$val, $label])
                        <option value="{{ $val }}" @selected(($filters['status'] ?? 'all') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[200px] flex-1">
                <label class="mb-1.5 block text-[12px] font-medium text-[#757575]">Cari</label>
                <input type="text" name="q" required value="{{ $filters['q'] ?? '' }}" placeholder="Nama / email pengguna"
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
                                        <form method="POST" action="{{ route('office.cart-abandonments.expire', $u) }}" class="inline"
                                              data-confirm="Hapus keranjang {{ $u->name }}?">
                                            @csrf @method('DELETE')
                                            <button type="submit"
                                                    class="rounded-full border border-[#F3C4C4] bg-[#FFF5F5] px-3 py-1.5 text-xs font-semibold text-[#9E2B25] transition-colors hover:border-[#9E2B25]">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>

                                    {{-- Toggle isi cart — count di label biar admin tahu isinya sebelum buka;
                                         detail dibuka sebagai modal, bukan menumpuk di kolom sempit ini. --}}
                                    <button type="button"
                                            onclick="document.getElementById('cart-{{ $u->id }}').showModal()"
                                            class="mt-2.5 inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-[#ddd] bg-white px-3 py-1.5 text-xs font-semibold text-[#555] transition-colors hover:border-[#757575]">
                                        Lihat isi cart ({{ count($row['lines']) }} produk)
                                    </button>

                                    {{-- Modal isi cart — list lebar + total, aman untuk cart sebanyak apa pun. --}}
                                    <dialog id="cart-{{ $u->id }}"
                                            class="m-auto w-full rounded-2xl border border-[#ddd] p-0 shadow-2xl" style="max-width:640px; white-space:normal;">
                                        <div class="flex items-center justify-between border-b border-[#F9FAFB] px-5 py-4">
                                            <div>
                                                <h3 class="m-0 text-base font-bold text-[#26222f]">Isi Cart — {{ $u->name }}</h3>
                                                <p class="m-0 mt-0.5 text-xs text-[#757575]">{{ count($row['lines']) }} produk · terakhir diubah {{ $row['last_updated']->translatedFormat('d M Y H:i') }}</p>
                                            </div>
                                            <button type="button" onclick="this.closest('dialog').close()"
                                                    class="cursor-pointer border-none bg-none text-xl leading-none text-[#757575]" aria-label="Tutup">&times;</button>
                                        </div>
                                        <div class="max-h-96 overflow-y-auto px-5 py-3">
                                            @foreach ($row['lines'] as $line)
                                                @php
                                                    $thumb = $line->variant?->image_path ?: $line->product?->image_path;
                                                @endphp
                                                <div class="flex items-center gap-3 border-b border-[#F9FAFB] py-2 text-sm last:border-b-0">
                                                    @if ($thumb)
                                                        <img src="{{ asset('storage/' . $thumb) }}" alt=""
                                                             class="h-10 w-10 shrink-0 rounded-lg border border-[#ddd] object-cover">
                                                    @else
                                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-[#ddd] bg-[#F9FAFB]">
                                                            <i class="bi bi-image text-[#757575]"></i>
                                                        </div>
                                                    @endif
                                                    <div class="min-w-0 flex-1">
                                                        <p class="m-0 text-[13px] font-medium text-[#26222f]">{{ $line->product?->name ?? '—' }}</p>
                                                        @if ($line->variant)
                                                            <p class="m-0 mt-0.5 text-xs text-[#757575]">{{ $line->variant->name }}</p>
                                                        @endif
                                                    </div>
                                                    <span class="shrink-0 whitespace-nowrap text-right text-xs text-[#757575]">
                                                        {{ $line->qty }} × {{ format_rp($line->final_price) }}
                                                        <span>(sejak {{ $line->created_at->format('d/m H:i') }})</span>
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                        <div class="flex items-center justify-between border-t border-[#F9FAFB] bg-[#F9FAFB] p-4 sm:px-6">
                                            <span class="text-sm font-semibold text-[#26222f]">Total {{ format_rp($row['total']) }}</span>
                                            <button type="button" onclick="this.closest('dialog').close()"
                                                    class="inline-flex h-[38px] cursor-pointer items-center justify-center rounded-full border border-[#ddd] bg-white px-5 text-sm font-semibold text-[#555] transition-colors hover:border-[#757575]">
                                                Tutup
                                            </button>
                                        </div>
                                    </dialog>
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
