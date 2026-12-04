@extends('admin.layouts.admin')

@php($isEditing = isset($preorderPage))

@section('title', $isEditing ? 'Edit Halaman Pre-order' : 'Buat Halaman Pre-order')

@section('content')
    <div id="preorder-editor" data-upload-url="{{ route('office.preorder.assets') }}" data-csrf="{{ csrf_token() }}" data-storage-prefix="{{ Storage::url('') }}">
    <div class="mx-auto max-w-5xl">
        <h1 style="margin:8px 0 0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Pre-order Builder</h1>
        <p class="mt-1 text-[13px] text-ink/55">Banner + ketentuan bonus + tahap minimum pembelian (foto bonus + catatan). Halaman tetap: <span class="font-mono text-ink/70">/preorder-baru</span>. Lewat tanggal selesai, halaman otomatis dihapus beserta fotonya.</p>

        <form method="POST" action="{{ $isEditing ? route('office.preorder.update', $preorderPage) : route('office.preorder.store') }}" id="preorder-form" class="mt-6" novalidate>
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

            {{-- Kartu banner --}}
            <div style="background:#fff; border:1px solid #ddd; border-radius:16px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
                    <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Banner Besar</h2>
                    <p style="margin:4px 0 0; font-size:12px; color:#757575;">Satu foto lebar penuh di bagian atas halaman.</p>
                </div>
                <div style="padding:20px;">
                    <div id="pe-banner"></div>
                </div>
            </div>

            {{-- Kartu ketentuan bonus --}}
            <div style="background:#fff; border:1px solid #ddd; border-radius:16px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
                    <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Ketentuan Bonus</h2>
                    <p style="margin:4px 0 0; font-size:12px; color:#757575;">Kalimat pengantar dibentuk otomatis dari 4 nilai ini — termasuk tanggal mulai–selesai.</p>
                </div>
                <div style="padding:20px; display:flex; gap:16px; flex-wrap:wrap;">
                    <div>
                        <label for="pe-bonus-nominal" style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Bonus maksimal (¥)</label>
                        <input type="number" id="pe-bonus-nominal" min="0" max="9999999" step="1" placeholder="cth: 1340"
                               style="width:160px; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px;">
                    </div>
                    <div>
                        <label for="pe-bonus-items" style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Maks item bonus</label>
                        <input type="number" id="pe-bonus-items" min="0" max="99" step="1" placeholder="cth: 5"
                               style="width:140px; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px;">
                    </div>
                    <div>
                        <label for="pe-bonus-start" style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Mulai</label>
                        <input type="date" id="pe-bonus-start"
                               style="border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px;">
                    </div>
                    <div>
                        <label for="pe-bonus-end" style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Selesai</label>
                        <input type="date" id="pe-bonus-end"
                               style="border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px;">
                    </div>
                </div>
            </div>

            {{-- Kartu tahap minimum pembelian --}}
            <div style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid #F9FAFB; flex-wrap:wrap; gap:12px;">
                    <div>
                        <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Minimum Pembelian</h2>
                        <p style="margin:4px 0 0; font-size:12px; color:#757575;">Bisa dibuat berkali-kali: tiap tahap = nominal minimum ¥ + 1–5 foto bonus + catatan kecil per foto (opsional).</p>
                    </div>
                    <button type="button" id="pe-add-row"
                            style="background:#26222f; color:#fff; border:none; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">
                        + Tambah Tahap
                    </button>
                </div>
                <div style="padding:20px;">
                    <div id="pe-rows" style="display:flex; flex-direction:column; gap:16px;"></div>
                </div>
            </div>

            {{-- Status publikasi — meta/SEO diisi sistem --}}
            <div style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
                    <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Publikasi</h2>
                </div>
                <div style="padding:20px; display:flex; gap:20px; flex-wrap:wrap; align-items:flex-end;">
                    <div>
                        <label for="field-status" style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Status</label>
                        <select name="status" id="field-status" style="border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px;">
                            <option value="draft" @selected(old('status', $preorderPage->status ?? 'draft') === 'draft')Draf</option>
                            <option value="publish" @selected(old('status', $preorderPage->status ?? 'publish') === 'publish')Terbit</option>
                        </select>
                    </div>
                    <button type="submit"
                            style="background:#26222f; color:#fff; border:none; border-radius:8px; padding:10px 24px; font-size:14px; font-weight:600; cursor:pointer;">
                        Simpan Halaman
                    </button>
                </div>
            </div>

            <input type="hidden" name="content" id="content-field" value="{{ old('content', $preorderPage->content ?? '') }}">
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
        .pe-row-card { border:1px solid #F9FAFB; border-radius:12px; background:#FDFDFD; padding:12px; }
        .pe-row-bar { display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:10px; }
        .pe-row-label { font-size:13px; font-weight:600; color:#26222f; min-width:64px; }
        .pe-cols { display:flex; gap:4px; }
        .pe-min-wrap { display:inline-flex; align-items:center; gap:4px; font-size:12px; font-weight:600; color:#757575; }
        .pe-min-input { width:110px; border:1px solid #ddd; border-radius:8px; padding:5px 8px; font-size:13px; }
        .pe-note { width:100%; margin-top:6px; border:1px solid #eee; border-radius:6px; padding:5px 8px; font-size:11px; color:#555; box-sizing:border-box; }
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
    </style>

    @vite('resources/js/cms-editor.js')
@endsection
