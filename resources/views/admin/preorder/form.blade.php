@extends('admin.layouts.admin')

@php($isEditing = isset($preorderPage))

@section('title', $isEditing ? 'Sunting Banner Pre-order' : 'Tambah Banner Pre-order')

@section('content')
    <div id="preorder-editor" data-upload-url="{{ route('office.preorder.assets') }}" data-csrf="{{ csrf_token() }}" data-storage-prefix="{{ Storage::url('') }}">
    <div class="p-4 sm:p-6 lg:p-8">

        {{-- Header --}}
        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; margin-bottom:24px;">
            <div>
                <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">{{ $isEditing ? 'Sunting Banner Pre-order' : 'Tambah Banner Pre-order' }}</h1>
                <p class="mt-1 text-[13px] text-ink/55">Satu banner = satu paket: banner + periode mulai–selesai + ketentuan bonus + tahap minimum pembelian. Tersimpan sebagai entri sendiri; semua banner aktif tampil gabung di <span class="font-mono text-ink/70">/preorder-baru</span>. Lewat tanggal selesai, banner otomatis hilang beserta fotonya.</p>
            </div>
            <a href="{{ route('office.preorder.index') }}"
               style="display:inline-flex; align-items:center; gap:6px; border:1px solid #ddd; background:#fff; color:#555; border-radius:9999px; padding:0 16px; height:38px; font-size:13px; font-weight:500; text-decoration:none;">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>

        <form method="POST" action="{{ $isEditing ? route('office.preorder.update', $preorderPage) : route('office.preorder.store') }}" id="preorder-form" novalidate>
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif

            @if ($errors->any())
                <div style="background:#FFF5F5; border:1px solid #F3C4C4; color:#9E2B25; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13px;">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            {{-- Banner + periode --}}
            <div style="background:#fff; border:1px solid #ddd; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05); overflow:hidden;">
                <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
                    <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Banner & Periode</h2>
                    <p style="margin:4px 0 0; font-size:12px; color:#757575;">Foto lebar penuh di bagian atas blok + masa preorder banner ini.</p>
                </div>
                <div style="padding:20px;">
                    <div id="pe-banner"></div>
                    <div style="display:flex; gap:16px; flex-wrap:wrap; margin-top:14px;">
                        <label class="pe-date-wrap"><span>Mulai</span>
                            <input type="date" id="pe-start" required class="pe-date-input">
                        </label>
                        <label class="pe-date-wrap"><span>Selesai</span>
                            <input type="date" id="pe-end" required class="pe-date-input">
                        </label>
                    </div>
                </div>
            </div>

            {{-- Ketentuan bonus --}}
            <div style="background:#fff; border:1px solid #ddd; border-radius:16px; margin-top:24px; box-shadow:0 1px 2px rgba(0,0,0,0.05); overflow:hidden;">
                <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
                    <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Ketentuan Bonus</h2>
                    <p style="margin:4px 0 0; font-size:12px; color:#757575;">Kalimat pengantar dibentuk otomatis dari 2 nilai ini + tanggal periode di atas.</p>
                </div>
                <div style="padding:20px; display:flex; gap:16px; flex-wrap:wrap;">
                    <div>
                        <label for="pe-bonus-nominal" class="pe-field-label">Bonus maksimal (¥)</label>
                        <input type="number" id="pe-bonus-nominal" required min="0" max="9999999" step="1" placeholder="cth: 1340" class="pe-num-input">
                    </div>
                    <div>
                        <label for="pe-bonus-items" class="pe-field-label">Maks item bonus</label>
                        <input type="number" id="pe-bonus-items" required min="0" max="99" step="1" placeholder="cth: 5" class="pe-num-input">
                    </div>
                </div>
            </div>

            {{-- Tahap minimum pembelian --}}
            <div style="background:#fff; border:1px solid #ddd; border-radius:16px; margin-top:24px; box-shadow:0 1px 2px rgba(0,0,0,0.05); overflow:hidden;">
                <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
                    <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Minimum Pembelian</h2>
                    <p style="margin:4px 0 0; font-size:12px; color:#757575;">Bisa dibuat berkali-kali: tiap tahap = nominal minimum ¥ + 1–5 foto bonus + catatan kecil per foto (opsional).</p>
                </div>
                <div style="padding:20px;">
                    <div id="pe-rows" style="display:flex; flex-direction:column; gap:16px;"></div>
                    <button type="button" id="pe-add-row"
                            style="margin-top:12px; background:#26222f; color:#fff; border:1px solid #26222f; border-radius:9999px; padding:0 16px; height:38px; font-size:13px; font-weight:600; cursor:pointer;">
                        + Tambah Tahap
                    </button>
                </div>
            </div>

            {{-- Status publikasi — meta/SEO diisi sistem --}}
            <div style="background:#fff; border:1px solid #ddd; border-radius:16px; margin-top:24px; box-shadow:0 1px 2px rgba(0,0,0,0.05); overflow:hidden;">
                <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
                    <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Publikasi</h2>
                    <p style="margin:4px 0 0; font-size:12px; color:#757575;">Banner hanya tampil di /preorder-baru selama periode mulai–selesai di atas.</p>
                </div>
                <div style="padding:20px; display:flex; gap:20px; flex-wrap:wrap; align-items:center;">
                    <div>
                        <label for="field-status" class="pe-field-label">Status</label>
                        <select name="status" required id="field-status" style="height:38px; border:1px solid #ddd; border-radius:8px; padding:0 12px; font-size:14px; color:#26222f; background:#fff;">
                            <option value="draft" @selected(old('status', $preorderPage?->status ?? 'draft') === 'draft') >Draf</option>
                            <option value="publish" @selected(old('status', $preorderPage?->status ?? 'draft') === 'publish') >Terbit</option>
                        </select>
                    </div>
                    @if ($isEditing)
                        <p style="margin:0; font-size:12px; color:#757575;">Status saat ini:
                            @if ($preorderPage->status === 'publish')
                                <strong style="color:#167A3D;">Terbit</strong>
                            @else
                                <strong style="color:#92400E;">Draf</strong>
                            @endif
                        </p>
                    @endif
                    <button type="submit"
                            style="background:#26222f; color:#fff; border:1px solid #26222f; border-radius:9999px; padding:0 24px; height:38px; font-size:14px; font-weight:600; cursor:pointer;">
                        {{ $isEditing ? 'Simpan Banner' : 'Simpan Banner' }}
                    </button>
                </div>
            </div>

            <input type="hidden" name="content" id="content-field" value="{{ old('content', $preorderPage?->content ?? '') }}">
        </form>
    </div>
    </div>

    <style>
        .pe-frame { border:1px dashed #ddd; border-radius:10px; background:#F9FAFB; color:#757575;
                    display:flex; align-items:center; justify-content:center; text-align:center;
                    min-height:64px; padding:8px; font-size:12px; overflow:hidden; }
        .pe-frame img { max-width:100%; max-height:180px; object-fit:contain; }
        .pe-banner-frame { min-height:120px; }
        .pe-banner-frame img { max-height:260px; }
        .pe-row-card { border:1px solid #F9FAFB; border-radius:12px; background:#F9FAFB; padding:12px; }
        .pe-row-bar { display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:10px; }
        .pe-row-label { font-size:13px; font-weight:600; color:#26222f; min-width:64px; }
        .pe-cols { display:flex; gap:4px; }
        .pe-min-wrap { display:inline-flex; align-items:center; gap:4px; font-size:12px; font-weight:600; color:#757575; }
        .pe-min-input { width:110px; border:1px solid #ddd; border-radius:8px; padding:5px 8px; font-size:13px; }
        .pe-note { width:100%; margin-top:6px; border:1px solid #ddd; border-radius:8px; padding:5px 8px; font-size:11px; color:#555; box-sizing:border-box; background:#fff; }
        .pe-note::placeholder { color:#B0B0B8; }
        .pe-col-btn { border:1px solid #ddd; background:#fff; border-radius:9999px; width:30px; height:28px;
                      font-size:12px; cursor:pointer; color:#555; }
        .pe-col-btn.is-on { background:#26222f; color:#fff; border-color:#26222f; }
        .pe-row-actions { display:flex; gap:6px; margin-left:auto; flex-wrap:wrap; }
        .pe-btn { border:1px solid #ddd; background:#fff; color:#555; border-radius:9999px;
                  padding:5px 10px; font-size:12px; cursor:pointer; }
        .pe-btn-dark { background:#26222f; color:#fff; border-color:#26222f; font-weight:600; }
        .pe-btn-danger { border-color:#F3C4C4; background:#FFF5F5; color:#9E2B25; }
        .pe-btn-small { padding:4px 10px; font-size:11px; }
        .pe-btn-tiny { padding:2px 7px; font-size:11px; }
        .pe-grid { display:grid; gap:10px; }
        .pe-cell { min-width:0; }
        .pe-cell .pe-frame { min-height:88px; }
        .pe-slot-actions { display:flex; gap:4px; margin-top:6px; }
        #pe-rows .pe-frame img { cursor:default; }
        .pe-date-wrap { display:inline-flex; align-items:center; gap:6px; font-size:12px; font-weight:600; color:#757575; }
        .pe-date-input { border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; }
        .pe-num-input { width:160px; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; }
        .pe-field-label { display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px; }
    </style>

    @vite('resources/js/cms-editor.js')
@endsection
