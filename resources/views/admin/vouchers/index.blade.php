@extends('admin.layouts.admin')

@section('title', 'Voucher')

@section('content')
<div class="w-full min-h-screen bg-[#F8F9FA] p-4 sm:p-6 lg:p-8">

    {{-- ─── HEADER (jarak ke kartu lebih lega atas permintaan pemilik) ─── --}}
    <div class="mb-10">
        <h1 class="text-xl font-bold tracking-[-0.02em] text-[#26222f]">Voucher</h1>
        <p class="mt-1 text-[13px] text-[#757575]">Buat kode diskon, atur periode berlakunya, terbitkan ke pelanggan.</p>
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
            // Kartu hasil: cerita lengkap voucher = diterbitkan → terpakai → segera berakhir → hangus.
            ['label' => 'Terpakai', 'value' => number_format($voucherTerpakai), 'sub' => $terbitTotal > 0 ? round($voucherTerpakai / $terbitTotal * 100).'% dari '.number_format($terbitTotal).' diterbitkan' : 'Belum ada voucher yang diterbitkan', 'icon' => 'bi-check2-circle', 'bg' => '#E8F5E9', 'color' => '#167A3D'],
            ['label' => 'Segera Berakhir', 'value' => number_format($voucherSegeraBerakhir), 'sub' => 'Klaim aktif dengan masa berlaku ≤ 7 hari', 'icon' => 'bi-alarm', 'bg' => '#FFF5F5', 'color' => '#9E2B25'],
            ['label' => 'Kedaluwarsa', 'value' => number_format($voucherKedaluwarsa), 'sub' => 'Klaim hangus, gak bisa dipakai lagi', 'icon' => 'bi-x-circle', 'bg' => '#F1F0F4', 'color' => '#26222f'],
        ];
    @endphp
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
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
                <p class="text-xs text-[#757575]">Isi detail voucher — kalau mau, langsung terbitkan ke pelanggan tertentu.</p>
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
                        <label class="mb-1.5 block text-xs font-medium text-[#757575]">Berlaku Mulai</label>
                        <input type="date" name="valid_from" value="{{ old('valid_from') }}"
                               class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-sm text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#757575]">Berakhir</label>
                        <input type="date" name="valid_until" value="{{ old('valid_until') }}"
                               class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-sm text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    </div>
                </div>

                <div class="mt-4">
                    <label class="mb-1.5 block text-xs font-medium text-[#757575]">Distribusi</label>
                    <div class="flex flex-wrap gap-x-6 gap-y-2">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-[13px] font-medium text-[#555]">
                            <input type="radio" name="distribusi" value="pelanggan" @checked(old('distribusi', 'pelanggan') === 'pelanggan') class="h-4 w-4 cursor-pointer accent-[#26222f]">
                            Terbitkan ke pelanggan
                        </label>
                        <label class="inline-flex cursor-pointer items-center gap-2 text-[13px] font-medium text-[#555]">
                            <input type="radio" name="distribusi" value="publik" @checked(old('distribusi') === 'publik') class="h-4 w-4 cursor-pointer accent-[#26222f]">
                            Pasang di rak klaim (publik)
                        </label>
                        <label class="inline-flex cursor-pointer items-center gap-2 text-[13px] font-medium text-[#555]">
                            <input type="radio" name="distribusi" value="nanti" @checked(old('distribusi') === 'nanti') class="h-4 w-4 cursor-pointer accent-[#26222f]">
                            Template aja, nanti diterbitkan
                        </label>
                    </div>
                    <div class="voc-distribusi-pelanggan mt-3">
                        <label class="mb-1.5 block text-xs font-medium text-[#757575]">Pelanggan Penerima</label>
                        <div class="voc-issue-scope">
                            <div style="position:relative">
                                <div class="voc-issue" data-lookup="{{ route('office.vouchers.recipients') }}">
                                    <div class="voc-issue-chips"></div>
                                    <input type="text" class="voc-issue-input" placeholder="Ketik nama atau email pelanggan…" autocomplete="off">
                                </div>
                                <div class="voc-issue-list" hidden></div>
                            </div>
                            <input type="hidden" name="email" class="voc-issue-hidden">
                        </div>
                    </div>
                    <p class="voc-distribusi-publik mt-1.5 hidden text-xs text-[#757575]">Voucher nongol di rak klaim — pelanggan ambil sendiri dari Wallet.</p>
                </div>

                <div class="mt-5 flex flex-wrap items-center justify-between gap-4 border-t border-[#F9FAFB] pt-4">
                    <div class="flex flex-wrap items-center gap-5">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-[13px] font-medium text-[#555]">
                            <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 cursor-pointer accent-[#26222f]">
                            Aktif
                        </label>
                        <span class="inline-flex items-center gap-1.5 text-xs text-[#757575]">
                            <i class="bi bi-info-circle"></i> Voucher bisa dipakai mulai tanggal “Berlaku Mulai” sampai tanggal “Berakhir”.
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
                                            <span class="mt-1 inline-flex items-center rounded-full bg-[#FEF3C7] px-2 py-0.5 text-[10px] font-semibold text-[#92400E]">Publik</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 font-medium text-[#26222f]">{{ format_rp($voucher->nominal) }}</td>
                                    <td class="px-4 py-3 text-[#555]">{{ $voucher->min_belanja > 0 ? format_rp($voucher->min_belanja) : '—' }}</td>
                                    <td class="px-4 py-3 text-[#555]">
                                        @if ($voucher->valid_until || $voucher->valid_from)
                                            {{ $voucher->valid_from?->format('d/m/Y') ?? '—' }} – {{ $voucher->valid_until?->format('d/m/Y') ?? '—' }}
                                        @else
                                            {{ $voucher->valid_days ? $voucher->valid_days.' hari' : '—' }}
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($voucher->is_active)
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#E8F5E9] px-2.5 py-1 text-xs font-semibold text-[#167A3D]">
                                                <span class="h-1.5 w-1.5 rounded-full bg-current"></span> Aktif
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#F9FAFB] px-2.5 py-1 text-xs font-semibold text-[#555]">
                                                <span class="h-1.5 w-1.5 rounded-full bg-current"></span> Nonaktif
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
                    <i class="bi bi-info-circle"></i> Masa berlaku voucher mengikuti tanggal mulai–berakhir di template voucher.
                </p>
            @endif
        </div>

    </div>

    {{-- ─── DIALOG SUNTING + TERBITKAN ─── --}}
    @foreach ($vouchers as $voucher)
        <dialog id="voucher-edit-{{ $voucher->id }}"
                class="m-auto w-full max-w-[calc(100vw-2rem)] sm:max-w-[520px] rounded-2xl border border-[#ddd] p-0 shadow-2xl">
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
                        <label class="mb-1.5 block text-xs font-medium text-[#757575]">Berlaku Mulai</label>
                        <input type="date" name="valid_from" value="{{ $voucher->valid_from?->format('Y-m-d') }}"
                               class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-sm text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-[#757575]">Berakhir</label>
                        <input type="date" name="valid_until" value="{{ $voucher->valid_until?->format('Y-m-d') }}"
                               class="h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-sm text-[#26222f] outline-none focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]">
                    </div>
                    @if ($voucher->valid_days)
                        <p class="sm:col-span-2 m-0 text-xs text-[#757575]">
                            <i class="bi bi-info-circle"></i> Voucher lama ini aktif {{ $voucher->valid_days }} hari sejak diterbitkan — hitungan ini dipakai kalau “Berakhir” dibiarkan kosong.
                        </p>
                    @endif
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
                class="voc-issue-scope m-auto w-full max-w-[calc(100vw-2rem)] rounded-2xl border border-[#ddd] p-0 shadow-2xl">
            <form method="POST" action="{{ route('office.vouchers.issue', $voucher) }}">
                @csrf
                <div class="flex items-center justify-between border-b border-[#F9FAFB] p-4 sm:px-6">
                    <h3 class="m-0 text-base font-bold text-[#26222f]">Terbitkan — <span class="font-mono">{{ $voucher->code }}</span></h3>
                    <button type="button" onclick="this.closest('dialog').close()"
                            class="cursor-pointer border-none bg-none text-xl leading-none text-[#757575] hover:text-[#26222f]" aria-label="Tutup">&times;</button>
                </div>

                <div class="p-4 sm:p-6">
                    {{-- Umpan pemilik 5 Des: picker penerima — dropdown bisa diketik nama/email,
                         bisa pilih beberapa pelanggan (chips). --}}
                    <label class="mb-1.5 block text-xs font-medium text-[#757575]">Pelanggan Penerima <span class="text-[#9E2B25]">*</span></label>
                    <div style="position:relative">
                        <div class="voc-issue" data-lookup="{{ route('office.vouchers.recipients') }}">
                            <div class="voc-issue-chips"></div>
                            <input type="text" class="voc-issue-input" placeholder="Ketik nama atau email pelanggan…" autocomplete="off">
                        </div>
                        <div class="voc-issue-list" hidden></div>
                    </div>
                    <input type="hidden" name="email" class="voc-issue-hidden">
                    <p class="mt-2.5 text-xs text-[#757575]">
                        Bisa pilih beberapa pelanggan.
                        @if ($voucher->valid_until)
                            Voucher bisa dipakai sampai {{ $voucher->valid_until->format('d/m/Y') }}.
                        @elseif ($voucher->valid_from)
                            Voucher mulai berlaku {{ $voucher->valid_from->format('d/m/Y') }}.
                        @elseif ($voucher->valid_days)
                            Voucher aktif selama {{ $voucher->valid_days }} hari setelah diterbitkan.
                        @else
                            Voucher aktif tanpa batas waktu.
                        @endif
                    </p>
                </div>

                <div class="flex justify-end border-t border-[#F9FAFB] bg-[#F9FAFB] p-4 sm:px-6">
                    <button type="submit" class="inline-flex h-[38px] items-center justify-center rounded-full bg-[#167A3D] px-5 text-sm font-semibold text-white transition-colors hover:bg-[#126431]">Terbitkan</button>
                </div>
            </form>
        </dialog>
    @endforeach
</div>

<style>
    /* Picker penerima voucher — ala input admin: radius 8, fokus border ink. */
    .voc-issue { border: 1px solid #ddd; border-radius: 8px; background: #fff; padding: 6px 8px; cursor: text;
                 display: flex; flex-wrap: wrap; gap: 6px; align-items: center; min-height: 44px;
                 transition: border-color .15s ease; }
    .voc-issue:focus-within { border-color: #26222f; }
    .voc-issue-input { flex: 1; min-width: 160px; border: none; outline: none; font-size: 13px;
                       padding: 2px 4px; background: transparent; color: #26222f; }
    .voc-issue-input::placeholder { color: #9a99a3; }
    .voc-issue-list { position: absolute; left: 0; right: 0; top: calc(100% + 4px); z-index: 50;
                      background: #fff; border: 1px solid #ddd; border-radius: 12px;
                      box-shadow: 0 8px 24px rgba(38,34,47,.14); max-height: 220px; overflow-y: auto; }
    .voc-issue-opt { display: flex; width: 100%; gap: 8px; align-items: center; padding: 8px 10px;
                     border: none; background: none; text-align: left; cursor: pointer; font-size: 13px; }
    .voc-issue-opt:hover, .voc-issue-opt.is-active { background: #F9FAFB; }
    .voc-issue-chip { display: inline-flex; align-items: center; gap: 6px; padding: 4px 6px 4px 10px;
                      border-radius: 9999px; background: #F1F0F4; font-size: 12px; color: #26222f; max-width: 100%; }
    .voc-issue-chip span { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .voc-issue-chip button { flex: none; border: none; background: #fff; color: #757575; width: 18px; height: 18px;
                             border-radius: 9999px; cursor: pointer; font-size: 12px; line-height: 1; }
    .voc-issue-chip button:hover { background: #e9e7ef; color: #26222f; }
</style>
<script>
(function () {
    // Picker penerima voucher: dropdown bisa diketik nama/email, pilih beberapa
    // pelanggan (chips). Event delegation — aman untuk dialog per voucher.
    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function dialogOf(el) { return el.closest('.voc-issue-scope'); }

    function addChip(dialog, user) {
        var chips = dialog.querySelector('.voc-issue-chips');
        var hidden = dialog.querySelector('.voc-issue-hidden');
        var email = String(user.email || '').toLowerCase();

        if (!email || chips.querySelector('[data-email="' + CSS.escape(email) + '"]')) return;

        var chip = document.createElement('span');
        chip.className = 'voc-issue-chip';
        chip.setAttribute('data-email', email);

        var label = document.createElement('span');
        label.textContent = user.name + ' (' + user.email + ')';

        var x = document.createElement('button');
        x.type = 'button';
        x.textContent = '×';
        x.setAttribute('aria-label', 'Hapus');
        x.addEventListener('click', function () {
            chip.remove();
            sync(hidden, chips);
        });

        chip.appendChild(label);
        chip.appendChild(x);
        chips.appendChild(chip);
        sync(hidden, chips);
    }

    function sync(hidden, chips) {
        var emails = Array.prototype.map.call(chips.querySelectorAll('[data-email]'), function (el) {
            return el.getAttribute('data-email');
        });
        hidden.value = emails.join(',');
    }

    // Distribusi (umpan pemilik 5 Des): picker cuma muncul untuk "Terbitkan ke
    // pelanggan" — publik/nanti sembunyikan.
    function updateDistribusi(form) {
        var pilih = form.querySelector('input[name="distribusi"]:checked');
        var mode = pilih ? pilih.value : 'pelanggan';
        var picker = form.querySelector('.voc-distribusi-pelanggan');
        var note = form.querySelector('.voc-distribusi-publik');
        if (picker) picker.hidden = mode !== 'pelanggan';
        if (note) note.hidden = mode !== 'publik';
    }

    document.addEventListener('change', function (e) {
        if (e.target.name === 'distribusi' && e.target.form) updateDistribusi(e.target.form);
    });

    document.querySelectorAll('form').forEach(updateDistribusi);

    document.addEventListener('input', function (e) {
        var input = e.target.closest('.voc-issue-input');
        if (!input) return;
        var wrap = input.closest('.voc-issue');
        var list = dialogOf(input).querySelector('.voc-issue-list');
        var q = input.value.trim();

        if (q.length < 2) {
            list.hidden = true;
            list.innerHTML = '';
            return;
        }

        clearTimeout(input._t);
        input._t = setTimeout(function () {
            fetch(wrap.getAttribute('data-lookup') + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    list.innerHTML = '';
                    (d.users || []).forEach(function (u) {
                        var btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'voc-issue-opt';
                        btn.innerHTML =
                            '<div style="flex:none; width:28px; height:28px; border-radius:9999px; background:#F1F0F4; color:#26222f; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:11px;">' + esc((u.name || '?').charAt(0)) + '</div>'
                            + '<div style="min-width:0;"><div style="font-weight:600; color:#26222f; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">' + esc(u.name) + '</div>'
                            + '<div style="font-size:11px; color:#757575;">' + esc(u.email) + '</div></div>';
                        btn.addEventListener('click', function () {
                            addChip(dialogOf(input), u);
                            input.value = '';
                            list.hidden = true;
                            list.innerHTML = '';
                            input.focus();
                        });
                        list.appendChild(btn);
                    });

                    if (!(d.users || []).length) {
                        list.innerHTML = '<p style="margin:0; padding:10px; font-size:12px; color:#757575;">Tidak ada pelanggan cocok.</p>';
                    }
                    list.hidden = false;
                })
                .catch(function () { list.hidden = true; });
        }, 200);
    });

    // Tutup dropdown saat klik di luar
    document.addEventListener('click', function (e) {
        document.querySelectorAll('.voc-issue-list:not([hidden])').forEach(function (list) {
            if (!list.contains(e.target) && !e.target.closest('.voc-issue')) list.hidden = true;
        });
    });

    // Navigasi keyboard: ↓/↑ pilih opsi, Enter pilih opsi terpilih (default: pertama);
    // Backspace di input kosong = hapus chip terakhir.
    document.addEventListener('keydown', function (e) {
        var input = e.target.closest('.voc-issue-input');
        if (!input) return;
        var scope = dialogOf(input);
        if (!scope) return;
        var list = scope.querySelector('.voc-issue-list');
        var opts = list && !list.hidden ? list.querySelectorAll('.voc-issue-opt') : [];

        function mark(index) {
            Array.prototype.forEach.call(opts, function (o, i) { o.classList.toggle('is-active', i === index); });
        }

        if (e.key === 'ArrowDown' && opts.length) {
            e.preventDefault();
            var cur = Array.prototype.indexOf.call(opts, list.querySelector('.is-active'));
            mark((cur + 1) % opts.length);
        } else if (e.key === 'ArrowUp' && opts.length) {
            e.preventDefault();
            var curUp = Array.prototype.indexOf.call(opts, list.querySelector('.is-active'));
            mark(curUp < 0 ? opts.length - 1 : (curUp - 1 + opts.length) % opts.length);
        } else if (e.key === 'Enter' && opts.length) {
            e.preventDefault();
            (list.querySelector('.is-active') || opts[0]).click();
        } else if (e.key === 'Backspace' && input.value === '') {
            var chips = scope.querySelectorAll('.voc-issue-chips [data-email]');
            if (chips.length) {
                chips[chips.length - 1].remove();
                sync(scope.querySelector('.voc-issue-hidden'), scope.querySelector('.voc-issue-chips'));
            }
        }
    });
})();
</script>
@endsection
