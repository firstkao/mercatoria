@extends('admin.layouts.admin')

@section('title', 'Voucher')

@section('content')
<div class="w-full min-h-screen bg-[#F8F9FA] p-4 sm:p-6 lg:p-8">

    {{-- ─── HEADER (jarak ke kartu lebih lega atas permintaan pemilik) ─── --}}
    <div class="mb-10">
        <h1 class="text-xl font-bold tracking-[-0.02em] text-[#26222f]">Voucher</h1>
        <p class="mt-1 text-[13px] text-[#757575]">Kode diskon untuk diterbitkan ke pelanggan — masa berlakunya dihitung sejak diterbitkan.</p>
    </div>

    {{-- ─── BARIS 1: STAT KARTU (ala Dashboard & Laporan) ─── --}}
    @php
        $totalVoucher = $vouchers->count();
        $aktifVoucher = $vouchers->where('is_active', true)->count();
        $terbitTotal = $vouchers->sum('user_vouchers_count');
        $statCards = [
            ['label' => 'Total Template', 'value' => number_format($totalVoucher), 'sub' => $aktifVoucher.' aktif, '.($totalVoucher - $aktifVoucher).' nonaktif', 'icon' => 'bi-ticket-perforated', 'bg' => '#F1F0F4', 'color' => '#26222f'],
            ['label' => 'Sudah Diterbitkan', 'value' => number_format($terbitTotal), 'sub' => 'Jumlah voucher yang diterima pelanggan', 'icon' => 'bi-send', 'bg' => '#E8F5E9', 'color' => '#167A3D'],
            ['label' => 'Bisa Diklaim (Publik)', 'value' => number_format($vouchers->where('is_public', true)->count()), 'sub' => 'Template yang bisa diambil sendiri oleh pelanggan', 'icon' => 'bi-gift', 'bg' => '#FEF3C7', 'color' => '#92400E'],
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

    <div class="space-y-6">

        {{-- ─── KARTU: BUAT VOUCHER BARU ─── --}}
        <div class="rounded-2xl border border-[#ddd] bg-white p-5 shadow-sm">
            <div class="mb-4">
                <h2 class="text-base font-bold text-[#26222f]">Buat Voucher Baru</h2>
                <p class="text-xs text-[#757575]">Template voucher belum punya penerima — kelak diterbitkan per pelanggan.</p>
            </div>

            <form method="POST" action="{{ route('office.vouchers.store') }}">
                @csrf
                @if ($errors->any())
                    <div class="mb-4 rounded-xl border border-[#F3C4C4] bg-[#FFF5F5] p-4">
                        <p class="m-0 flex items-center gap-1.5 text-xs font-bold text-[#9E2B25]">
                            <i class="bi bi-exclamation-circle"></i> Gagal menyimpan:
                        </p>
                        <ul class="mt-1.5 list-disc pl-5 text-xs text-[#9E2B25]">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#757575]">Kode Voucher <span class="text-[#9E2B25]">*</span></label>
                        <input type="text" name="code" required value="{{ old('code') }}" placeholder="cth: MERCH10"
                               class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-sm text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#757575]">Nama Voucher</label>
                        <input type="text" name="name" value="{{ old('name') }}" placeholder="cth: Diskon Merch 10rb"
                               class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-sm text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#757575]">Tipe Diskon</label>
                        <select name="type" class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-sm text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                            <option value="nominal" @selected(old('type', 'nominal') === 'nominal')>Nominal (Rp)</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#757575]">Nominal (Rp) <span class="text-[#9E2B25]">*</span></label>
                        <input type="number" step="1" min="0" name="nominal" required value="{{ old('nominal') }}" placeholder="25000"
                               class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-sm text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#757575]">Min Belanja (Rp)</label>
                        <input type="number" step="1" min="0" name="min_belanja" value="{{ old('min_belanja', 0) }}" placeholder="0"
                               class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-sm text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#757575]">Masa Berlaku (Hari)</label>
                        <input type="number" step="1" min="1" max="3650" name="valid_days" value="{{ old('valid_days') }}" placeholder="Kosong = tanpa batas"
                               class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-sm text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    </div>
                </div>

                <div class="mt-5 flex flex-wrap items-center justify-between gap-4 border-t border-[#F9FAFB] pt-4">
                    <div class="flex flex-wrap items-center gap-5">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-[13px] font-medium text-[#555]">
                            <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 cursor-pointer accent-[#26222f]">
                            Aktif
                        </label>
                        <label class="inline-flex cursor-pointer items-center gap-2 text-[13px] font-medium text-[#555]">
                            <input type="checkbox" name="is_public" value="1" @checked(old('is_public')) class="h-4 w-4 cursor-pointer accent-[#26222f]">
                            Bisa diklaim pelanggan
                        </label>
                        <span class="inline-flex items-center gap-1.5 text-xs text-[#757575]">
                            <i class="bi bi-info-circle"></i> Masa (hari) dihitung sejak diterbitkan ke pelanggan.
                        </span>
                    </div>
                    <button type="submit"
                            class="inline-flex h-[38px] items-center justify-center gap-2 rounded-full bg-[#26222f] px-5 text-sm font-semibold text-white transition-colors hover:bg-[#3F3A4A]">
                        <i class="bi bi-plus-lg"></i> Tambah Voucher
                    </button>
                </div>
            </form>
        </div>

        {{-- ─── KARTU: DAFTAR VOUCHER (ala kartu "Pesanan Terbaru" Dashboard) ─── --}}
        <div class="rounded-2xl border border-[#ddd] bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-[#ddd] px-5 py-3">
                <div>
                    <h2 class="text-base font-bold text-[#26222f]">Daftar Voucher</h2>
                    <p class="text-xs text-[#757575]">Sunting template, terbitkan ke pelanggan tertentu, atau hapus.</p>
                </div>
                <span class="rounded-full border border-[#ddd] bg-[#F9FAFB] px-3 py-1 text-xs font-semibold text-[#555]">{{ $totalVoucher }} template</span>
            </div>

            @if ($vouchers->isEmpty())
                <p class="px-4 py-12 text-center text-[#757575]">
                    <i class="bi bi-ticket-perforated mx-auto mb-2 block text-[40px] text-[#ddd]"></i>
                    Belum ada voucher. Buat template lewat formulir di atas.
                </p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full whitespace-nowrap text-left text-sm">
                        <thead class="border-b border-[#F9FAFB] bg-[#F9FAFB]">
                            <tr>
                                <th class="px-4 py-3 text-[11px] font-semibold uppercase tracking-[0.08em] text-[#555]">Kode</th>
                                <th class="px-4 py-3 text-[11px] font-semibold uppercase tracking-[0.08em] text-[#555]">Nama</th>
                                <th class="px-4 py-3 text-[11px] font-semibold uppercase tracking-[0.08em] text-[#555]">Nominal</th>
                                <th class="px-4 py-3 text-[11px] font-semibold uppercase tracking-[0.08em] text-[#555]">Min Belanja</th>
                                <th class="px-4 py-3 text-[11px] font-semibold uppercase tracking-[0.08em] text-[#555]">Masa</th>
                                <th class="px-4 py-3 text-[11px] font-semibold uppercase tracking-[0.08em] text-[#555]">Status</th>
                                <th class="px-4 py-3 text-[11px] font-semibold uppercase tracking-[0.08em] text-[#555]">Terbit</th>
                                <th class="px-4 py-3 text-right text-[11px] font-semibold uppercase tracking-[0.08em] text-[#555]">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F9FAFB]">
                            @foreach ($vouchers as $voucher)
                                <tr class="transition-colors hover:bg-[#F9FAFB]/50">
                                    <td class="px-4 py-3">
                                        <span class="font-mono font-semibold text-[#26222f]">{{ $voucher->code }}</span>
                                        @if ($voucher->is_public)
                                            <span class="mt-1 inline-flex items-center rounded-full border border-[#F0DCC0] bg-[#FEF3C7] px-2 py-0.5 text-[10px] font-semibold text-[#92400E]">Publik</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-[#555]">{{ $voucher->name ?: '—' }}</td>
                                    <td class="px-4 py-3 font-medium text-[#26222f]">{{ format_rp($voucher->nominal) }}</td>
                                    <td class="px-4 py-3 text-[#555]">{{ $voucher->min_belanja > 0 ? format_rp($voucher->min_belanja) : '—' }}</td>
                                    <td class="px-4 py-3 text-[#555]">{{ $voucher->valid_days ? $voucher->valid_days.' hari' : '—' }}</td>
                                    <td class="px-4 py-3">
                                        @if ($voucher->is_active)
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#E8F5E9] px-2.5 py-1 text-xs font-medium text-[#167A3D]">
                                                <i class="bi bi-check-circle"></i> Aktif
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#F9FAFB] px-2.5 py-1 text-xs font-medium text-[#757575]">
                                                <i class="bi bi-slash-circle"></i> Nonaktif
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 font-mono text-[#555]">{{ $voucher->user_vouchers_count }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <button type="button"
                                                    onclick="document.getElementById('voucher-edit-{{ $voucher->id }}').showModal()"
                                                    class="rounded-full border border-[#ddd] bg-white px-3 py-1.5 text-xs font-semibold text-[#555] transition-colors hover:border-[#757575]">
                                                Sunting
                                            </button>
                                            <button type="button"
                                                    onclick="document.getElementById('voucher-issue-{{ $voucher->id }}').showModal()"
                                                    class="rounded-full border border-[#CDE8D4] bg-[#E8F5E9] px-3 py-1.5 text-xs font-semibold text-[#167A3D] transition-colors hover:bg-[#CDE8D4]">
                                                Terbitkan
                                            </button>
                                            <form method="POST" action="{{ route('office.vouchers.destroy', $voucher) }}"
                                                  data-confirm="Hapus voucher {{ $voucher->code }}?">
                                                @csrf @method('DELETE')
                                                <button type="submit"
                                                        class="rounded-full border border-[#F3C4C4] bg-[#FFF5F5] px-3 py-1.5 text-xs font-semibold text-[#9E2B25] transition-colors hover:border-[#9E2B25]">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="mt-3 border-t border-[#F9FAFB] px-4 py-3 text-xs text-[#757575]">
                    <i class="bi bi-info-circle"></i> Voucher diterbitkan per pelanggan — masa berlakunya dihitung sejak diterbitkan.
                </p>
            @endif
        </div>

    </div>

    {{-- ─── DIALOG SUNTING + TERBITKAN ─── --}}
    @foreach ($vouchers as $voucher)
        <dialog id="voucher-edit-{{ $voucher->id }}"
                class="w-full max-w-[520px] rounded-2xl border border-[#ddd] p-0 shadow-2xl">
            <form method="POST" action="{{ route('office.vouchers.update', $voucher) }}">
                @csrf @method('PUT')
                <div class="flex items-center justify-between border-b border-[#F9FAFB] p-4 sm:px-6">
                    <h3 class="m-0 text-base font-bold text-[#26222f]">Sunting Voucher — <span class="font-mono">{{ $voucher->code }}</span></h3>
                    <button type="button" onclick="this.closest('dialog').close()"
                            class="cursor-pointer border-none bg-none text-xl leading-none text-[#757575] hover:text-[#26222f]" aria-label="Tutup">&times;</button>
                </div>

                <div class="grid grid-cols-1 gap-4 p-4 sm:grid-cols-2 sm:p-6">
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#757575]">Kode <span class="text-[#9E2B25]">*</span></label>
                        <input type="text" name="code" required autofocus value="{{ $voucher->code }}"
                               class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-sm text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#757575]">Nama</label>
                        <input type="text" name="name" value="{{ $voucher->name }}"
                               class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-sm text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#757575]">Tipe</label>
                        <select name="type" class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-sm text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                            <option value="nominal" @selected($voucher->type === 'nominal')>Nominal (Rp)</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#757575]">Nominal (Rp) <span class="text-[#9E2B25]">*</span></label>
                        <input type="number" step="1" min="0" name="nominal" required value="{{ format_rmb($voucher->nominal) }}"
                               class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-sm text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#757575]">Min Belanja (Rp)</label>
                        <input type="number" step="1" min="0" name="min_belanja" value="{{ format_rmb($voucher->min_belanja) }}"
                               class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-sm text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#757575]">Masa (hari)</label>
                        <input type="number" step="1" min="1" max="3650" name="valid_days" value="{{ $voucher->valid_days }}"
                               class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-sm text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#F9FAFB] bg-[#F9FAFB] p-4 sm:px-6">
                    <div class="flex items-center gap-4">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-[13px] text-[#555]">
                            <input type="checkbox" name="is_active" value="1" @checked($voucher->is_active) class="h-4 w-4 cursor-pointer accent-[#26222f]">
                            Aktif
                        </label>
                        <label class="inline-flex cursor-pointer items-center gap-2 text-[13px] text-[#555]">
                            <input type="checkbox" name="is_public" value="1" @checked($voucher->is_public) class="h-4 w-4 cursor-pointer accent-[#26222f]">
                            Bisa diklaim pelanggan
                        </label>
                    </div>
                    <button type="submit" class="inline-flex h-[38px] items-center justify-center rounded-full bg-[#26222f] px-5 text-sm font-semibold text-white transition-colors hover:bg-[#3F3A4A]">Simpan</button>
                </div>
            </form>
        </dialog>

        <dialog id="voucher-issue-{{ $voucher->id }}"
                class="w-full max-w-[400px] rounded-2xl border border-[#ddd] p-0 shadow-2xl">
            <form method="POST" action="{{ route('office.vouchers.issue', $voucher) }}">
                @csrf
                <div class="flex items-center justify-between border-b border-[#F9FAFB] p-4 sm:px-6">
                    <h3 class="m-0 text-base font-bold text-[#26222f]">Terbitkan — <span class="font-mono">{{ $voucher->code }}</span></h3>
                    <button type="button" onclick="this.closest('dialog').close()"
                            class="cursor-pointer border-none bg-none text-xl leading-none text-[#757575] hover:text-[#26222f]" aria-label="Tutup">&times;</button>
                </div>

                <div class="p-4 sm:p-6">
                    <label class="mb-1.5 block text-xs font-medium text-[#757575]">ID Pengguna <span class="text-[#9E2B25]">*</span></label>
                    <input type="number" step="1" min="1" name="user_id" required autofocus placeholder="ID user penerima"
                           class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-sm text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    <p class="mt-2.5 text-xs text-[#757575]">
                        Voucher aktif selama {{ $voucher->valid_days ? $voucher->valid_days.' hari' : 'tanpa batas' }} setelah diterbitkan.
                    </p>
                </div>

                <div class="flex justify-end border-t border-[#F9FAFB] bg-[#F9FAFB] p-4 sm:px-6">
                    <button type="submit" class="inline-flex h-[38px] items-center justify-center rounded-full bg-[#167A3D] px-5 text-sm font-semibold text-white transition-colors hover:bg-[#126431]">Terbitkan</button>
                </div>
            </form>
        </dialog>
    @endforeach
</div>
@endsection
