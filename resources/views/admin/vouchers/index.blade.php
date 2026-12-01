@extends('admin.layouts.admin')

@section('title', 'Voucher')

@section('content')
<div class="w-full min-h-screen bg-[#F8F9FA] p-4 sm:p-6 lg:p-8">

    {{-- ─── HEADER ─── --}}
    <div class="mb-6">
        <h1 class="text-xl font-bold tracking-[-0.02em] text-[#26222f]">Voucher</h1>
        <p class="mt-0.5 text-[13px] text-[#757575]">Kode diskon untuk diterbitkan ke pelanggan — masa berlakunya dihitung sejak diterbitkan.</p>
    </div>

    {{-- ─── BARIS 1: STAT KARTU (ala Dashboard) ─── --}}
    @php
        $totalVoucher = $vouchers->count();
        $aktifVoucher = $vouchers->where('is_active', true)->count();
        $terbitTotal = $vouchers->sum('user_vouchers_count');
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="rounded-2xl border border-[#F9FAFB] bg-white p-5 shadow-sm">
            <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#757575]">Total Template</p>
            <p class="mt-3 font-mono text-2xl font-semibold tracking-tight text-[#26222f]">{{ number_format($totalVoucher) }}</p>
            <p class="mt-1 text-xs text-[#757575]">{{ $aktifVoucher }} aktif, {{ $totalVoucher - $aktifVoucher }} nonaktif</p>
        </div>
        <div class="rounded-2xl border border-[#F9FAFB] bg-white p-5 shadow-sm">
            <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#757575]">Sudah Diterbitkan</p>
            <p class="mt-3 font-mono text-2xl font-semibold tracking-tight text-[#26222f]">{{ number_format($terbitTotal) }}</p>
            <p class="mt-1 text-xs text-[#757575]">Jumlah voucher yang diterima pelanggan</p>
        </div>
        <div class="rounded-2xl border border-[#F9FAFB] bg-white p-5 shadow-sm">
            <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#757575]">Bisa Diklaim (Publik)</p>
            <p class="mt-3 font-mono text-2xl font-semibold tracking-tight text-[#26222f]">{{ number_format($vouchers->where('is_public', true)->count()) }}</p>
            <p class="mt-1 text-xs text-[#757575]">Template yang bisa diambil sendiri oleh pelanggan</p>
        </div>
    </div>

    <div class="mt-6 space-y-6">

        {{-- ─── KARTU: BUAT VOUCHER BARU ─── --}}
        <div class="rounded-2xl border border-[#F9FAFB] bg-white p-5 shadow-sm">
            <div class="mb-4">
                <h2 class="text-base font-semibold text-[#26222f]">Buat Voucher Baru</h2>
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
                        <label class="mb-1.5 block text-xs font-medium text-[#555]">Kode Voucher <span class="text-[#9E2B25]">*</span></label>
                        <input type="text" name="code" required value="{{ old('code') }}" placeholder="cth: MERCH10"
                               class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-[13px] text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#555]">Nama Voucher</label>
                        <input type="text" name="name" value="{{ old('name') }}" placeholder="cth: Diskon Merch 10rb"
                               class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-[13px] text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#555]">Tipe Diskon</label>
                        <select name="type" class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-[13px] text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                            <option value="nominal" @selected(old('type', 'nominal') === 'nominal')>Nominal (Rp)</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#555]">Nominal (Rp) <span class="text-[#9E2B25]">*</span></label>
                        <input type="number" step="1" min="0" name="nominal" required value="{{ old('nominal') }}" placeholder="25000"
                               class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-[13px] text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#555]">Min Belanja (Rp)</label>
                        <input type="number" step="1" min="0" name="min_belanja" value="{{ old('min_belanja', 0) }}" placeholder="0"
                               class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-[13px] text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#555]">Masa Berlaku (Hari)</label>
                        <input type="number" step="1" min="1" max="3650" name="valid_days" value="{{ old('valid_days') }}" placeholder="Kosong = tanpa batas"
                               class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-[13px] text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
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
                            class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg bg-[#26222f] px-5 text-[13px] font-semibold text-white transition-colors hover:bg-[#3F3A4A]">
                        <i class="bi bi-plus-lg"></i> Tambah Voucher
                    </button>
                </div>
            </form>
        </div>

        {{-- ─── KARTU: DAFTAR VOUCHER ─── --}}
        <div class="rounded-2xl border border-[#F9FAFB] bg-white p-5 shadow-sm">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold text-[#26222f]">Daftar Voucher</h2>
                    <p class="text-xs text-[#757575]">Sunting template, terbitkan ke pelanggan tertentu, atau hapus.</p>
                </div>
                <span class="rounded-full border border-[#ddd] bg-[#F9FAFB] px-3 py-1 font-mono text-xs font-semibold text-[#555]">{{ $totalVoucher }} template</span>
            </div>

            @if ($vouchers->isEmpty())
                <x-empty message="Belum ada voucher. Buat template lewat formulir di atas.">
                    <div class="flex justify-center py-6 text-[#ddd]"><i class="bi bi-ticket-perforated text-3xl"></i></div>
                </x-empty>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full whitespace-nowrap text-left text-[13px]">
                        <thead>
                            <tr class="border-b border-[#ddd] bg-[#F9FAFB]">
                                <th class="p-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-[#757575]">Kode</th>
                                <th class="p-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-[#757575]">Nama</th>
                                <th class="p-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-[#757575]">Nominal</th>
                                <th class="p-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-[#757575]">Min Belanja</th>
                                <th class="p-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-[#757575]">Masa</th>
                                <th class="p-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-[#757575]">Status</th>
                                <th class="p-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-[#757575]">Terbit</th>
                                <th class="p-3 text-right text-[11px] font-semibold uppercase tracking-[0.08em] text-[#757575]">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($vouchers as $voucher)
                                <tr class="border-b border-[#F9FAFB] transition-colors last:border-b-0 hover:bg-[#F9FAFB]">
                                    <td class="px-3 py-3.5">
                                        <span class="font-mono text-[13px] font-bold text-[#26222f]">{{ $voucher->code }}</span>
                                        @if ($voucher->is_public)
                                            <span class="mt-1 inline-flex items-center rounded-full border border-[#F0DCC0] bg-[#FEF3C7] px-2 py-0.5 text-[10px] font-semibold text-[#92400E]">Publik</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3.5 text-[#555]">{{ $voucher->name ?: '—' }}</td>
                                    <td class="px-3 py-3.5 font-semibold text-[#26222f]">{{ format_rp($voucher->nominal) }}</td>
                                    <td class="px-3 py-3.5 text-[#757575]">{{ $voucher->min_belanja > 0 ? format_rp($voucher->min_belanja) : '—' }}</td>
                                    <td class="px-3 py-3.5 text-[#757575]">{{ $voucher->valid_days ? $voucher->valid_days.' hari' : '—' }}</td>
                                    <td class="px-3 py-3.5">
                                        @if ($voucher->is_active)
                                            <span class="inline-flex items-center rounded-full border border-[#CDE8D4] bg-[#E8F5E9] px-2.5 py-0.5 text-[11px] font-semibold text-[#167A3D]">Aktif</span>
                                        @else
                                            <span class="inline-flex items-center rounded-full border border-[#ddd] bg-[#F9FAFB] px-2.5 py-0.5 text-[11px] font-semibold text-[#757575]">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3.5 font-mono text-[#555]">{{ $voucher->user_vouchers_count }}</td>
                                    <td class="px-3 py-3.5 text-right">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <button type="button"
                                                    onclick="document.getElementById('voucher-edit-{{ $voucher->id }}').showModal()"
                                                    class="rounded-lg border border-[#ddd] bg-white px-3 py-1.5 text-xs font-semibold text-[#555] transition-colors hover:bg-[#F9FAFB]">
                                                Sunting
                                            </button>
                                            <button type="button"
                                                    onclick="document.getElementById('voucher-issue-{{ $voucher->id }}').showModal()"
                                                    class="rounded-lg border border-[#CDE8D4] bg-[#E8F5E9] px-3 py-1.5 text-xs font-semibold text-[#167A3D] transition-colors hover:bg-[#CDE8D4]">
                                                Terbitkan
                                            </button>
                                            <form method="POST" action="{{ route('office.vouchers.destroy', $voucher) }}"
                                                  data-confirm="Hapus voucher {{ $voucher->code }}?">
                                                @csrf @method('DELETE')
                                                <button type="submit"
                                                        class="rounded-lg border border-[#F3C4C4] bg-[#FFF5F5] px-3 py-1.5 text-xs font-semibold text-[#9E2B25] transition-colors hover:bg-[#FEE2E2]">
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
                <p class="mt-3 border-t border-[#F9FAFB] pt-3 text-xs text-[#757575]">
                    Kolom "Tipe" dihapus karena seluruh voucher memakai satu jenis (Nominal Rp).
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
                    <h3 class="m-0 text-base font-semibold text-[#26222f]">Sunting Voucher — <span class="font-mono">{{ $voucher->code }}</span></h3>
                    <button type="button" onclick="this.closest('dialog').close()"
                            class="cursor-pointer border-none bg-none text-xl leading-none text-[#757575] hover:text-[#26222f]" aria-label="Tutup">&times;</button>
                </div>

                <div class="grid grid-cols-1 gap-4 p-4 sm:grid-cols-2 sm:p-6">
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#555]">Kode <span class="text-[#9E2B25]">*</span></label>
                        <input type="text" name="code" required value="{{ $voucher->code }}"
                               class="h-10 w-full rounded-lg border border-[#ddd] px-3 text-[13px] text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#555]">Nama</label>
                        <input type="text" name="name" value="{{ $voucher->name }}"
                               class="h-10 w-full rounded-lg border border-[#ddd] px-3 text-[13px] text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#555]">Tipe</label>
                        <select name="type" class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-[13px] text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                            <option value="nominal" @selected($voucher->type === 'nominal')>Nominal (Rp)</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#555]">Nominal (Rp) <span class="text-[#9E2B25]">*</span></label>
                        <input type="number" step="1" min="0" name="nominal" required value="{{ format_rmb($voucher->nominal) }}"
                               class="h-10 w-full rounded-lg border border-[#ddd] px-3 text-[13px] text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#555]">Min Belanja (Rp)</label>
                        <input type="number" step="1" min="0" name="min_belanja" value="{{ format_rmb($voucher->min_belanja) }}"
                               class="h-10 w-full rounded-lg border border-[#ddd] px-3 text-[13px] text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#555]">Masa (hari)</label>
                        <input type="number" step="1" min="1" max="3650" name="valid_days" value="{{ $voucher->valid_days }}"
                               class="h-10 w-full rounded-lg border border-[#ddd] px-3 text-[13px] text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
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
                    <button type="submit" class="rounded-lg bg-[#26222f] px-4 py-2 text-[13px] font-semibold text-white transition-colors hover:bg-[#3F3A4A]">Simpan</button>
                </div>
            </form>
        </dialog>

        <dialog id="voucher-issue-{{ $voucher->id }}"
                class="w-full max-w-[400px] rounded-2xl border border-[#ddd] p-0 shadow-2xl">
            <form method="POST" action="{{ route('office.vouchers.issue', $voucher) }}">
                @csrf
                <div class="flex items-center justify-between border-b border-[#F9FAFB] p-4 sm:px-6">
                    <h3 class="m-0 text-base font-semibold text-[#26222f]">Terbitkan — <span class="font-mono">{{ $voucher->code }}</span></h3>
                    <button type="button" onclick="this.closest('dialog').close()"
                            class="cursor-pointer border-none bg-none text-xl leading-none text-[#757575] hover:text-[#26222f]" aria-label="Tutup">&times;</button>
                </div>

                <div class="p-4 sm:p-6">
                    <label class="mb-1.5 block text-xs font-medium text-[#555]">ID Pengguna <span class="text-[#9E2B25]">*</span></label>
                    <input type="number" step="1" min="1" name="user_id" required placeholder="ID user penerima"
                           class="h-10 w-full rounded-lg border border-[#ddd] px-3 text-[13px] text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    <p class="mt-2.5 text-xs text-[#757575]">
                        Voucher aktif selama {{ $voucher->valid_days ? $voucher->valid_days.' hari' : 'tanpa batas' }} setelah diterbitkan.
                    </p>
                </div>

                <div class="flex justify-end border-t border-[#F9FAFB] bg-[#F9FAFB] p-4 sm:px-6">
                    <button type="submit" class="rounded-lg bg-[#167A3D] px-5 py-2 text-[13px] font-semibold text-white transition-colors hover:bg-[#126431]">Terbitkan</button>
                </div>
            </form>
        </dialog>
    @endforeach
</div>
@endsection
