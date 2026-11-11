@extends('admin.layouts.admin')

@section('title', 'Vouchers')

@section('content')
    @php
        $stats = [
            'total' => $vouchers->count(),
            'active' => $vouchers->where('is_active', true)->count(),
        ];
    @endphp

    {{-- PAGE HEADER --}}
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p style="font-size:14px;color:#6B7280;">Kelola voucher dan promo</p>
            <h1 class="mt-2 text-[24px] font-bold text-[#111827]">Vouchers</h1>
            <p class="mt-1 text-sm text-ink/60">Template kode diskon. Terbitkan ke user lewat tombol "Issue" — masa berlaku dihitung dari valid_days.</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="rounded-full bg-[#43A047] px-2.5 py-1 text-[10px] font-bold text-white">{{ $stats['active'] }} Aktif</span>
            <span class="rounded-full bg-ink px-2.5 py-1 text-[10px] font-bold text-white">{{ $stats['total'] }} Total</span>
        </div>
    </div>

    {{-- ═══ FORM TAMBAH ═══ --}}
    <div class="mt-4 rounded-xl border border-[#E5E7EB] bg-white">
        <div class="border-b border-[#E5E7EB] px-5 py-2">
            <h2 class="font-mono text-[10px] font-medium uppercase tracking-[0.16em] text-ink/70">Buat Voucher</h2>
        </div>

        <form method="POST" action="{{ route('office.vouchers.store') }}">
            @csrf
            <div class="px-5 py-4">
                @if ($errors->any())
                    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3">
                        <p class="flex items-center gap-2 text-xs font-semibold text-red-700">
                            <i class="bi bi-exclamation-circle"></i> Gagal menyimpan:
                        </p>
                        <ul class="mt-1.5 space-y-0.5 text-xs text-red-600">
                            @foreach ($errors->all() as $error)
                                <li>&bull; {{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="flex flex-wrap items-end gap-3">
                    <div class="w-[140px] shrink-0">
                        <label class="mb-1 block text-xs font-medium text-ink/70">Kode <span class="text-danger">*</span></label>
                        <input type="text" name="code" required value="{{ old('code') }}" placeholder="cth: MERCH10"
                               class="h-10 w-full rounded-lg border border-[#E5E7EB] px-3 text-sm text-ink">
                    </div>

                    <div class="w-[180px] shrink-0">
                        <label class="mb-1 block text-xs font-medium text-ink/70">Nama</label>
                        <input type="text" name="name" value="{{ old('name') }}" placeholder="cth: Diskon Merch 10rb"
                               class="h-10 w-full rounded-lg border border-[#E5E7EB] px-3 text-sm text-ink">
                    </div>

                    <div class="w-[150px] shrink-0">
                        <label class="mb-1 block text-xs font-medium text-ink/70">Tipe</label>
                        <select name="type" class="h-10 w-full rounded-lg border border-[#E5E7EB] px-3 text-sm text-ink">
                            <option value="nominal" @selected(old('type', 'nominal') === 'nominal')>Nominal (Rp)</option>
                        </select>
                    </div>

                    <div class="w-[150px] shrink-0">
                        <label class="mb-1 block text-xs font-medium text-ink/70">Nominal (Rp) <span class="text-danger">*</span></label>
                        <input type="number" step="1" min="0" name="nominal" required value="{{ old('nominal') }}" placeholder="25000"
                               class="h-10 w-full rounded-lg border border-[#E5E7EB] px-3 text-sm text-ink">
                    </div>

                    <div class="w-[150px] shrink-0">
                        <label class="mb-1 block text-xs font-medium text-ink/70">Min Belanja (Rp)</label>
                        <input type="number" step="1" min="0" name="min_belanja" value="{{ old('min_belanja', 0) }}" placeholder="0"
                               class="h-10 w-full rounded-lg border border-[#E5E7EB] px-3 text-sm text-ink">
                    </div>

                    <div class="w-[120px] shrink-0">
                        <label class="mb-1 block text-xs font-medium text-ink/70">Masa (hari)</label>
                        <input type="number" step="1" min="1" max="3650" name="valid_days" value="{{ old('valid_days') }}" placeholder="Kosong = tanpa batas"
                               class="h-10 w-full rounded-lg border border-[#E5E7EB] px-3 text-sm text-ink">
                    </div>

                    <label class="flex h-10 shrink-0 items-center gap-2 text-sm text-ink/70">
                        <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded border-[#E5E7EB]" style="accent-color:#000">
                        Aktif
                    </label>

                    <label class="flex h-10 shrink-0 items-center gap-2 text-sm text-ink/70">
                        <input type="checkbox" name="is_public" value="1" @checked(old('is_public')) class="h-4 w-4 rounded border-[#E5E7EB]" style="accent-color:#000">
                        Bisa diklaim user
                    </label>

                    <button class="h-10 shrink-0 rounded-lg bg-[#4F46E5] px-5 text-sm font-semibold tracking-[0.12em] text-white transition-colors hover:bg-[#4338CA]">
                        + Tambah
                    </button>
                </div>

                <p class="mt-2 flex items-center gap-1 text-[10px] text-ink/40">
                    <i class="bi bi-info-circle" style="font-size:0.7rem;"></i>
                    Masa (hari) = berlaku N hari sejak diterbitkan ke user; kosong = tidak kedaluwarsa.
                </p>
            </div>
        </form>
    </div>

    {{-- ═══ TABEL ═══ --}}
    <div class="mt-4 rounded-xl border border-[#E5E7EB] bg-white">
        <div class="border-b border-[#E5E7EB] px-5 py-2.5">
            <h2 class="font-mono text-[10px] font-medium uppercase tracking-[0.16em] text-ink/70">Daftar Voucher</h2>
        </div>

        @if ($vouchers->isEmpty())
            <div class="p-10 text-center text-sm text-ink/45">Belum ada voucher. Buat dulu di atas.</div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full table-fixed">
                    <colgroup>
                        <col class="w-[130px]">
                        <col class="w-[180px]">
                        <col class="w-[100px]">
                        <col class="w-[130px]">
                        <col class="w-[130px]">
                        <col class="w-[110px]">
                        <col class="w-[90px]">
                        <col class="w-[90px]">
                        <col class="w-[220px]">
                    </colgroup>
                    <thead style="background:#F9FAFB;">
                        <tr class="border-b border-[#E5E7EB] bg-[#F8F9FA] text-left">
                            <th class="px-4 py-2.5 font-mono text-[10px] uppercase tracking-[0.14em] text-ink/55">Kode</th>
                            <th class="px-4 py-2.5 font-mono text-[10px] uppercase tracking-[0.14em] text-ink/55">Nama</th>
                            <th class="px-4 py-2.5 font-mono text-[10px] uppercase tracking-[0.14em] text-ink/55">Tipe</th>
                            <th class="px-4 py-2.5 font-mono text-[10px] uppercase tracking-[0.14em] text-ink/55">Nominal</th>
                            <th class="px-4 py-2.5 font-mono text-[10px] uppercase tracking-[0.14em] text-ink/55">Min Belanja</th>
                            <th class="px-4 py-2.5 font-mono text-[10px] uppercase tracking-[0.14em] text-ink/55">Masa</th>
                            <th class="px-4 py-2.5 font-mono text-[10px] uppercase tracking-[0.14em] text-ink/55">Status</th>
                            <th class="px-4 py-2.5 font-mono text-[10px] uppercase tracking-[0.14em] text-ink/55">Terbit</th>
                            <th class="px-4 py-2.5 font-mono text-[10px] uppercase tracking-[0.14em] text-ink/55">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($vouchers as $voucher)
                            <tr class="border-b border-[#E5E7EB]/50 align-middle">
                                <td class="px-5 py-4">
                                    <div class="font-mono text-[13px] font-semibold text-ink">{{ $voucher->code }}</div>
                                    @if ($voucher->is_public)
                                        <span class="mt-1 inline-block rounded-full bg-[#FFF3E0] px-2 py-0.5 text-[9px] font-bold uppercase text-[#EF6C00]">Publik</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-sm text-ink/80">{{ $voucher->name ?: '—' }}</td>
                                <td class="px-5 py-4 text-sm text-ink/70">{{ $voucher->type === 'persen' ? 'Persen' : 'Nominal' }}</td>
                                <td class="px-5 py-4 text-sm font-semibold text-ink">{{ format_rp($voucher->nominal) }}</td>
                                <td class="px-5 py-4 text-sm text-ink/70">{{ $voucher->min_belanja > 0 ? format_rp($voucher->min_belanja) : '—' }}</td>
                                <td class="px-5 py-4 text-sm text-ink/70">{{ $voucher->valid_days ? $voucher->valid_days.' hari' : '—' }}</td>
                                <td class="px-5 py-4">
                                    @if ($voucher->is_active)
                                        <span class="rounded-full bg-[#E3F2FD] px-2 py-0.5 text-[10px] font-bold text-[#1565C0]">Aktif</span>
                                    @else
                                        <span class="rounded-full bg-ink/10 px-2 py-0.5 text-[10px] font-bold text-ink/50">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-sm text-ink/70">{{ $voucher->user_vouchers_count }}</td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2">
                                        <button type="button"
                                                onclick="document.getElementById('voucher-edit-{{ $voucher->id }}').showModal()"
                                                class="rounded-lg border border-[#E5E7EB] px-3 py-1.5 text-xs font-semibold text-ink/70 transition-colors hover:border-ink hover:text-ink">
                                            Edit
                                        </button>
                                        <button type="button"
                                                onclick="document.getElementById('voucher-issue-{{ $voucher->id }}').showModal()"
                                                class="rounded-lg border border-[#43A047]/30 px-3 py-1.5 text-xs font-semibold text-[#43A047] transition-colors hover:bg-green-50">
                                            Issue
                                        </button>
                                        <form method="POST" action="{{ route('office.vouchers.destroy', $voucher) }}"
                                              onsubmit="return confirm('Hapus voucher {{ $voucher->code }}?')">
                                            @csrf @method('DELETE')
                                            <button class="rounded-lg border border-danger/30 px-3 py-1.5 text-xs font-semibold text-danger transition-colors hover:bg-red-50">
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
        @endif
    </div>

    {{-- ═══ DIALOG EDIT + ISSUE ═══ --}}
    @foreach ($vouchers as $voucher)
        <dialog id="voucher-edit-{{ $voucher->id }}" class="w-full max-w-lg rounded-xl p-0">
            <form method="POST" action="{{ route('office.vouchers.update', $voucher) }}">
                @csrf @method('PUT')
                <div class="flex items-center justify-between border-b border-[#E5E7EB] px-5 py-3">
                    <h3 class="font-display text-base font-semibold text-ink">Edit Voucher — {{ $voucher->code }}</h3>
                    <button type="button" onclick="this.closest('dialog').close()" class="text-ink/50 hover:text-ink" aria-label="Tutup">&times;</button>
                </div>

                <div class="grid grid-cols-2 gap-4 px-5 py-4">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-ink/70">Kode <span class="text-danger">*</span></label>
                        <input type="text" name="code" required value="{{ $voucher->code }}" class="h-10 w-full rounded-lg border border-[#E5E7EB] px-3 text-sm text-ink">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-ink/70">Nama</label>
                        <input type="text" name="name" value="{{ $voucher->name }}" class="h-10 w-full rounded-lg border border-[#E5E7EB] px-3 text-sm text-ink">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-ink/70">Tipe</label>
                        <select name="type" class="h-10 w-full rounded-lg border border-[#E5E7EB] px-3 text-sm text-ink">
                            <option value="nominal" @selected($voucher->type === 'nominal')>Nominal (Rp)</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-ink/70">Nominal (Rp) <span class="text-danger">*</span></label>
                        <input type="number" step="1" min="0" name="nominal" required value="{{ format_rmb($voucher->nominal) }}" class="h-10 w-full rounded-lg border border-[#E5E7EB] px-3 text-sm text-ink">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-ink/70">Min Belanja (Rp)</label>
                        <input type="number" step="1" min="0" name="min_belanja" value="{{ format_rmb($voucher->min_belanja) }}" class="h-10 w-full rounded-lg border border-[#E5E7EB] px-3 text-sm text-ink">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-ink/70">Masa (hari)</label>
                        <input type="number" step="1" min="1" max="3650" name="valid_days" value="{{ $voucher->valid_days }}" class="h-10 w-full rounded-lg border border-[#E5E7EB] px-3 text-sm text-ink">
                    </div>
                </div>

                <div class="flex items-center justify-between border-t border-[#E5E7EB] px-5 py-3">
                    <div class="flex items-center gap-4">
                        <label class="flex items-center gap-2 text-sm text-ink/70">
                            <input type="checkbox" name="is_active" value="1" @checked($voucher->is_active) class="h-4 w-4 rounded border-[#E5E7EB]" style="accent-color:#000">
                            Aktif
                        </label>
                        <label class="flex items-center gap-2 text-sm text-ink/70">
                            <input type="checkbox" name="is_public" value="1" @checked($voucher->is_public) class="h-4 w-4 rounded border-[#E5E7EB]" style="accent-color:#000">
                            Bisa diklaim user
                        </label>
                    </div>
                    <button class="rounded-lg bg-[#4F46E5] px-5 py-2 text-sm font-semibold text-white transition-colors hover:bg-[#4338CA]">Simpan</button>
                </div>
            </form>
        </dialog>

        <dialog id="voucher-issue-{{ $voucher->id }}" class="w-full max-w-sm rounded-xl p-0">
            <form method="POST" action="{{ route('office.vouchers.issue', $voucher) }}">
                @csrf
                <div class="flex items-center justify-between border-b border-[#E5E7EB] px-5 py-3">
                    <h3 class="font-display text-base font-semibold text-ink">Issue — {{ $voucher->code }}</h3>
                    <button type="button" onclick="this.closest('dialog').close()" class="text-ink/50 hover:text-ink" aria-label="Tutup">&times;</button>
                </div>

                <div class="px-5 py-4">
                    <label class="mb-1 block text-xs font-medium text-ink/70">User ID <span class="text-danger">*</span></label>
                    <input type="number" step="1" min="1" name="user_id" required placeholder="ID user penerima"
                           class="h-10 w-full rounded-lg border border-[#E5E7EB] px-3 text-sm text-ink">
                    <p class="mt-2 text-[10px] text-ink/40">
                        Voucher aktif selama {{ $voucher->valid_days ? $voucher->valid_days.' hari' : 'tanpa batas' }} setelah diterbitkan.
                    </p>
                </div>

                <div class="flex justify-end border-t border-[#E5E7EB] px-5 py-3">
                    <button class="rounded-lg bg-[#43A047] px-5 py-2 text-sm font-semibold text-white transition-colors hover:bg-[#388E3C]">Terbitkan</button>
                </div>
            </form>
        </dialog>
    @endforeach
@endsection
