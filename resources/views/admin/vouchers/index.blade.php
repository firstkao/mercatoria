@extends('admin.layouts.admin')

@section('title', 'Vouchers')

@section('content')
<div style="background:#F8F9FA; min-height:calc(100vh - 64px); padding:28px 32px;">
    @php
        $stats = [
            'total' => $vouchers->count(),
            'active' => $vouchers->where('is_active', true)->count(),
        ];
    @endphp

    {{-- PAGE HEADER --}}
    <div style="display:flex; flex-wrap:wrap; align-items:flex-end; justify-content:space-between; gap:16px; margin-bottom:24px;">
        <div>
            <p style="margin:0 0 4px; font-family:monospace; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:0.14em; color:#757575;">Promosi</p>
            <h1 style="margin:0; font-size:24px; font-weight:700; color:#26222f; line-height:1.2;">Vouchers</h1>
            <p style="margin:6px 0 0; font-size:14px; color:#757575;">Template kode diskon. Terbitkan ke user lewat tombol "Issue" — masa berlaku dihitung dari valid_days.</p>
        </div>
        <div style="display:flex; align-items:center; gap:8px;">
            <span style="display:inline-flex; align-items:center; border-radius:9999px; border:1px solid #CDE8D4; background:#E8F5E9; padding:4px 12px; font-size:12px; font-weight:600; color:#167A3D;">
                {{ $stats['active'] }} Aktif
            </span>
            <span style="display:inline-flex; align-items:center; border-radius:9999px; border:1px solid #ddd; background:#FFFFFF; padding:4px 12px; font-size:12px; font-weight:600; color:#555; box-shadow:0 1px 2px rgba(0,0,0,0.04);">
                {{ $stats['total'] }} Total
            </span>
        </div>
    </div>

    {{-- ═══ FORM TAMBAH VOUCHER ═══ --}}
    <div style="background:#FFFFFF; border:1px solid #ddd; border-radius:16px; box-shadow:0 1px 3px rgba(0,0,0,0.04); margin-bottom:24px; overflow:hidden;">
        <div style="border-bottom:1px solid #F9FAFB; background:#F9FAFB; padding:14px 24px;">
            <h2 style="margin:0; font-family:monospace; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.12em; color:#555;">Buat Voucher Baru</h2>
        </div>

        <form method="POST" action="{{ route('office.vouchers.store') }}">
            @csrf
            <div style="padding:24px;">
                @if ($errors->any())
                    <div style="margin-bottom:20px; border-radius:12px; border:1px solid #F3C4C4; background:#FFF5F5; padding:14px 16px;">
                        <p style="margin:0; display:flex; align-items:center; gap:6px; font-size:12px; font-weight:700; color:#9E2B25;">
                            <i class="bi bi-exclamation-circle"></i> Gagal menyimpan:
                        </p>
                        <ul style="margin:6px 0 0; padding-left:18px; font-size:12px; color:#9E2B25;">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Grid Input 3 Kolom Proporsional --}}
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:16px;">
                    <div>
                        <label style="display:block; margin-bottom:6px; font-size:12px; font-weight:600; color:#555;">Kode Voucher <span style="color:#9E2B25;">*</span></label>
                        <input type="text" name="code" required value="{{ old('code') }}" placeholder="cth: MERCH10"
                               style="height:40px; width:100%; border-radius:8px; border:1px solid #ddd; padding:0 12px; font-size:13px; color:#26222f; background:#FFFFFF; box-sizing:border-box;">
                    </div>

                    <div>
                        <label style="display:block; margin-bottom:6px; font-size:12px; font-weight:600; color:#555;">Nama Voucher</label>
                        <input type="text" name="name" value="{{ old('name') }}" placeholder="cth: Diskon Merch 10rb"
                               style="height:40px; width:100%; border-radius:8px; border:1px solid #ddd; padding:0 12px; font-size:13px; color:#26222f; background:#FFFFFF; box-sizing:border-box;">
                    </div>

                    <div>
                        <label style="display:block; margin-bottom:6px; font-size:12px; font-weight:600; color:#555;">Tipe Diskon</label>
                        <select name="type" style="height:40px; width:100%; border-radius:8px; border:1px solid #ddd; padding:0 12px; font-size:13px; color:#26222f; background:#FFFFFF; box-sizing:border-box;">
                            <option value="nominal" @selected(old('type', 'nominal') === 'nominal')>Nominal (Rp)</option>
                        </select>
                    </div>

                    <div>
                        <label style="display:block; margin-bottom:6px; font-size:12px; font-weight:600; color:#555;">Nominal (Rp) <span style="color:#9E2B25;">*</span></label>
                        <input type="number" step="1" min="0" name="nominal" required value="{{ old('nominal') }}" placeholder="25000"
                               style="height:40px; width:100%; border-radius:8px; border:1px solid #ddd; padding:0 12px; font-size:13px; color:#26222f; background:#FFFFFF; box-sizing:border-box;">
                    </div>

                    <div>
                        <label style="display:block; margin-bottom:6px; font-size:12px; font-weight:600; color:#555;">Min Belanja (Rp)</label>
                        <input type="number" step="1" min="0" name="min_belanja" value="{{ old('min_belanja', 0) }}" placeholder="0"
                               style="height:40px; width:100%; border-radius:8px; border:1px solid #ddd; padding:0 12px; font-size:13px; color:#26222f; background:#FFFFFF; box-sizing:border-box;">
                    </div>

                    <div>
                        <label style="display:block; margin-bottom:6px; font-size:12px; font-weight:600; color:#555;">Masa Berlaku (Hari)</label>
                        <input type="number" step="1" min="1" max="3650" name="valid_days" value="{{ old('valid_days') }}" placeholder="Kosong = tanpa batas"
                               style="height:40px; width:100%; border-radius:8px; border:1px solid #ddd; padding:0 12px; font-size:13px; color:#26222f; background:#FFFFFF; box-sizing:border-box;">
                    </div>
                </div>

                {{-- Baris Opsi Checkbox & Tombol Simpan --}}
                <div style="margin-top:20px; padding-top:16px; border-top:1px solid #F9FAFB; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:16px;">
                    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:20px;">
                        <label style="display:inline-flex; align-items:center; gap:8px; font-size:13px; font-weight:500; color:#555; cursor:pointer;">
                            <input type="checkbox" name="is_active" value="1" checked style="width:16px; height:16px; accent-color:#26222f; cursor:pointer;">
                            Aktif
                        </label>

                        <label style="display:inline-flex; align-items:center; gap:8px; font-size:13px; font-weight:500; color:#555; cursor:pointer;">
                            <input type="checkbox" name="is_public" value="1" @checked(old('is_public')) style="width:16px; height:16px; accent-color:#26222f; cursor:pointer;">
                            Bisa diklaim user
                        </label>

                        <span style="display:inline-flex; align-items:center; gap:5px; font-size:12px; color:#757575;">
                            <i class="bi bi-info-circle"></i>
                            Masa (hari) dihitung sejak diterbitkan ke user.
                        </span>
                    </div>

                    <button type="submit"
                            style="display:inline-flex; height:40px; align-items:center; justify-content:center; gap:6px; border-radius:8px; background:#26222f; padding:0 20px; font-size:13px; font-weight:600; color:#FFFFFF; border:none; cursor:pointer; box-shadow:0 1px 2px rgba(38,34,47,0.25);"
                            onmouseover="this.style.background='#3F3A4A'"
                            onmouseout="this.style.background='#26222f'">
                        <i class="bi bi-plus-lg"></i> Tambah Voucher
                    </button>
                </div>
            </div>
        </form>
    </div>

    {{-- ═══ TABEL DAFTAR VOUCHER ═══ --}}
    <div style="background:#FFFFFF; border:1px solid #ddd; border-radius:16px; box-shadow:0 1px 3px rgba(0,0,0,0.04); overflow:hidden;">
        <div style="border-bottom:1px solid #F9FAFB; background:#F9FAFB; padding:14px 24px;">
            <h2 style="margin:0; font-family:monospace; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.12em; color:#555;">Daftar Voucher</h2>
        </div>

        @if ($vouchers->isEmpty())
            <div style="padding:56px 24px; text-align:center;">
                <div style="display:inline-flex; align-items:center; justify-content:center; width:48px; height:48px; border-radius:12px; background:#F9FAFB; color:#757575; margin-bottom:12px;">
                    <i class="bi bi-ticket-perforated" style="font-size:22px;"></i>
                </div>
                <p style="margin:0; font-size:14px; font-weight:600; color:#555;">Belum ada voucher</p>
                <p style="margin:4px 0 0; font-size:13px; color:#757575;">Silakan buat template voucher baru melalui form di atas.</p>
            </div>
        @else
            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse:collapse; text-align:left; font-size:13px; white-space:nowrap;">
                    <thead>
                        <tr style="border-bottom:1px solid #ddd; background:#F9FAFB;">
                            <th style="padding:12px 20px; font-family:monospace; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.12em; color:#757575;">Kode</th>
                            <th style="padding:12px 20px; font-family:monospace; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.12em; color:#757575;">Nama</th>
                            <th style="padding:12px 20px; font-family:monospace; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.12em; color:#757575;">Tipe</th>
                            <th style="padding:12px 20px; font-family:monospace; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.12em; color:#757575;">Nominal</th>
                            <th style="padding:12px 20px; font-family:monospace; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.12em; color:#757575;">Min Belanja</th>
                            <th style="padding:12px 20px; font-family:monospace; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.12em; color:#757575;">Masa</th>
                            <th style="padding:12px 20px; font-family:monospace; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.12em; color:#757575;">Status</th>
                            <th style="padding:12px 20px; font-family:monospace; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.12em; color:#757575;">Terbit</th>
                            <th style="padding:12px 20px; text-align:right; font-family:monospace; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.12em; color:#757575;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($vouchers as $voucher)
                            <tr style="border-bottom:1px solid #F9FAFB;" onmouseover="this.style.background='#F9FAFB'" onmouseout="this.style.background='transparent'">
                                <td style="padding:14px 20px;">
                                    <div style="font-family:monospace; font-size:13px; font-weight:700; color:#26222f;">{{ $voucher->code }}</div>
                                    @if ($voucher->is_public)
                                        <span style="margin-top:4px; display:inline-flex; align-items:center; border-radius:9999px; border:1px solid #F0DCC0; background:#FEF3C7; padding:1px 8px; font-size:10px; font-weight:600; color:#92400E;">Publik</span>
                                    @endif
                                </td>
                                <td style="padding:14px 20px; color:#555;">{{ $voucher->name ?: '—' }}</td>
                                <td style="padding:14px 20px; color:#757575;">{{ $voucher->type === 'persen' ? 'Persen' : 'Nominal' }}</td>
                                <td style="padding:14px 20px; font-weight:600; color:#26222f;">{{ format_rp($voucher->nominal) }}</td>
                                <td style="padding:14px 20px; color:#757575;">{{ $voucher->min_belanja > 0 ? format_rp($voucher->min_belanja) : '—' }}</td>
                                <td style="padding:14px 20px; color:#757575;">{{ $voucher->valid_days ? $voucher->valid_days.' hari' : '—' }}</td>
                                <td style="padding:14px 20px;">
                                    @if ($voucher->is_active)
                                        <span style="display:inline-flex; align-items:center; border-radius:9999px; border:1px solid #CDE8D4; background:#E8F5E9; padding:2px 10px; font-size:11px; font-weight:600; color:#167A3D;">Aktif</span>
                                    @else
                                        <span style="display:inline-flex; align-items:center; border-radius:9999px; border:1px solid #ddd; background:#F9FAFB; padding:2px 10px; font-size:11px; font-weight:600; color:#757575;">Nonaktif</span>
                                    @endif
                                </td>
                                <td style="padding:14px 20px; color:#757575;">{{ $voucher->user_vouchers_count }}</td>
                                <td style="padding:14px 20px; text-align:right;">
                                    <div style="display:inline-flex; align-items:center; justify-content:flex-end; gap:8px;">
                                        <button type="button"
                                                onclick="document.getElementById('voucher-edit-{{ $voucher->id }}').showModal()"
                                                style="border-radius:8px; border:1px solid #ddd; background:#FFFFFF; padding:6px 12px; font-size:12px; font-weight:600; color:#555; cursor:pointer;"
                                                onmouseover="this.style.background='#F9FAFB'" onmouseout="this.style.background='#FFFFFF'">
                                            Edit
                                        </button>
                                        <button type="button"
                                                onclick="document.getElementById('voucher-issue-{{ $voucher->id }}').showModal()"
                                                style="border-radius:8px; border:1px solid #CDE8D4; background:#E8F5E9; padding:6px 12px; font-size:12px; font-weight:600; color:#167A3D; cursor:pointer;"
                                                onmouseover="this.style.background='#CDE8D4'" onmouseout="this.style.background='#E8F5E9'">
                                            Issue
                                        </button>
                                        <form method="POST" action="{{ route('office.vouchers.destroy', $voucher) }}" style="display:inline;"
                                              data-confirm="Hapus voucher {{ $voucher->code }}?">
                                            @csrf @method('DELETE')
                                            <button type="submit"
                                                    style="border-radius:8px; border:1px solid #F3C4C4; background:#FFF5F5; padding:6px 12px; font-size:12px; font-weight:600; color:#9E2B25; cursor:pointer;"
                                                    onmouseover="this.style.background='#FEE2E2'" onmouseout="this.style.background='#FFF5F5'">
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
        <dialog id="voucher-edit-{{ $voucher->id }}" style="width:100%; max-width:520px; border-radius:16px; border:1px solid #ddd; padding:0; box-shadow:0 20px 25px -5px rgba(0,0,0,0.1);">
            <form method="POST" action="{{ route('office.vouchers.update', $voucher) }}">
                @csrf @method('PUT')
                <div style="display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #F9FAFB; padding:16px 24px;">
                    <h3 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Edit Voucher — {{ $voucher->code }}</h3>
                    <button type="button" onclick="this.closest('dialog').close()" style="border:none; background:none; font-size:20px; color:#757575; cursor:pointer;" aria-label="Tutup">&times;</button>
                </div>

                <div style="display:grid; grid-template-columns:repeat(2, 1fr); gap:16px; padding:24px;">
                    <div>
                        <label style="display:block; margin-bottom:6px; font-size:12px; font-weight:600; color:#555;">Kode <span style="color:#9E2B25;">*</span></label>
                        <input type="text" name="code" required value="{{ $voucher->code }}" style="height:40px; width:100%; border-radius:8px; border:1px solid #ddd; padding:0 12px; font-size:13px; color:#26222f; box-sizing:border-box;">
                    </div>
                    <div>
                        <label style="display:block; margin-bottom:6px; font-size:12px; font-weight:600; color:#555;">Nama</label>
                        <input type="text" name="name" value="{{ $voucher->name }}" style="height:40px; width:100%; border-radius:8px; border:1px solid #ddd; padding:0 12px; font-size:13px; color:#26222f; box-sizing:border-box;">
                    </div>
                    <div>
                        <label style="display:block; margin-bottom:6px; font-size:12px; font-weight:600; color:#555;">Tipe</label>
                        <select name="type" style="height:40px; width:100%; border-radius:8px; border:1px solid #ddd; padding:0 12px; font-size:13px; color:#26222f; background:#FFFFFF; box-sizing:border-box;">
                            <option value="nominal" @selected($voucher->type === 'nominal')>Nominal (Rp)</option>
                        </select>
                    </div>
                    <div>
                        <label style="display:block; margin-bottom:6px; font-size:12px; font-weight:600; color:#555;">Nominal (Rp) <span style="color:#9E2B25;">*</span></label>
                        <input type="number" step="1" min="0" name="nominal" required value="{{ format_rmb($voucher->nominal) }}" style="height:40px; width:100%; border-radius:8px; border:1px solid #ddd; padding:0 12px; font-size:13px; color:#26222f; box-sizing:border-box;">
                    </div>
                    <div>
                        <label style="display:block; margin-bottom:6px; font-size:12px; font-weight:600; color:#555;">Min Belanja (Rp)</label>
                        <input type="number" step="1" min="0" name="min_belanja" value="{{ format_rmb($voucher->min_belanja) }}" style="height:40px; width:100%; border-radius:8px; border:1px solid #ddd; padding:0 12px; font-size:13px; color:#26222f; box-sizing:border-box;">
                    </div>
                    <div>
                        <label style="display:block; margin-bottom:6px; font-size:12px; font-weight:600; color:#555;">Masa (hari)</label>
                        <input type="number" step="1" min="1" max="3650" name="valid_days" value="{{ $voucher->valid_days }}" style="height:40px; width:100%; border-radius:8px; border:1px solid #ddd; padding:0 12px; font-size:13px; color:#26222f; box-sizing:border-box;">
                    </div>
                </div>

                <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; border-top:1px solid #F9FAFB; background:#F9FAFB; padding:16px 24px;">
                    <div style="display:flex; align-items:center; gap:16px;">
                        <label style="display:inline-flex; align-items:center; gap:8px; font-size:13px; color:#555; cursor:pointer;">
                            <input type="checkbox" name="is_active" value="1" @checked($voucher->is_active) style="width:16px; height:16px; accent-color:#26222f;">
                            Aktif
                        </label>
                        <label style="display:inline-flex; align-items:center; gap:8px; font-size:13px; color:#555; cursor:pointer;">
                            <input type="checkbox" name="is_public" value="1" @checked($voucher->is_public) style="width:16px; height:16px; accent-color:#26222f;">
                            Bisa diklaim user
                        </label>
                    </div>
                    <button type="submit" style="border-radius:8px; background:#26222f; padding:8px 16px; font-size:13px; font-weight:600; color:#FFFFFF; border:none; cursor:pointer;">Simpan</button>
                </div>
            </form>
        </dialog>

        <dialog id="voucher-issue-{{ $voucher->id }}" style="width:100%; max-width:400px; border-radius:16px; border:1px solid #ddd; padding:0; box-shadow:0 20px 25px -5px rgba(0,0,0,0.1);">
            <form method="POST" action="{{ route('office.vouchers.issue', $voucher) }}">
                @csrf
                <div style="display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #F9FAFB; padding:16px 24px;">
                    <h3 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Issue — {{ $voucher->code }}</h3>
                    <button type="button" onclick="this.closest('dialog').close()" style="border:none; background:none; font-size:20px; color:#757575; cursor:pointer;" aria-label="Tutup">&times;</button>
                </div>

                <div style="padding:24px;">
                    <label style="display:block; margin-bottom:6px; font-size:12px; font-weight:600; color:#555;">User ID <span style="color:#9E2B25;">*</span></label>
                    <input type="number" step="1" min="1" name="user_id" required placeholder="ID user penerima"
                           style="height:40px; width:100%; border-radius:8px; border:1px solid #ddd; padding:0 12px; font-size:13px; color:#26222f; box-sizing:border-box;">
                    <p style="margin:10px 0 0; font-size:12px; color:#757575;">
                        Voucher aktif selama {{ $voucher->valid_days ? $voucher->valid_days.' hari' : 'tanpa batas' }} setelah diterbitkan.
                    </p>
                </div>

                <div style="display:flex; justify-content:flex-end; border-top:1px solid #F9FAFB; background:#F9FAFB; padding:16px 24px;">
                    <button type="submit" style="border-radius:8px; background:#167A3D; padding:8px 20px; font-size:13px; font-weight:600; color:#FFFFFF; border:none; cursor:pointer;">Terbitkan</button>
                </div>
            </form>
        </dialog>
    @endforeach
</div>
@endsection