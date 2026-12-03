@extends('admin.layouts.admin')

@php($isEditing = isset($preorderPage))

@section('title', $isEditing ? 'Edit Halaman Pre-order' : 'Buat Halaman Pre-order')

@section('content')
    <div id="preorder-editor" data-upload-url="{{ route('office.preorder.assets') }}" data-csrf="{{ csrf_token() }}" data-storage-prefix="{{ Storage::url('') }}">
    <div class="mx-auto max-w-5xl">
        <h1 style="margin:8px 0 0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Pre-order Builder</h1>
        <p class="mt-1 text-[13px] text-ink/55">Halaman galeri: 1 banner besar + baris foto 1–5 kolom. Halaman tetap: <span class="font-mono text-ink/70">/preorder-baru</span></p>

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

            {{-- Kartu baris foto --}}
            <div style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid #F9FAFB; flex-wrap:wrap; gap:12px;">
                    <div>
                        <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Baris Foto</h2>
                        <p style="margin:4px 0 0; font-size:12px; color:#757575;">Tiap baris pilih jumlah foto (1–5). Urutan baris = urutan tampil di halaman.</p>
                    </div>
                    <button type="button" id="pe-add-row"
                            style="background:#26222f; color:#fff; border:none; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">
                        + Tambah Baris
                    </button>
                </div>
                <div style="padding:20px;">
                    <div>
                        <label for="pe-title" style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Judul kecil di atas banner (opsional)</label>
                        <input type="text" id="pe-title" value="{{ old('pe-title', $peTitle ?? '') }}" maxlength="120" placeholder="cth: PREORDER AKTIF"
                               style="width:100%; max-width:420px; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px;">
                    </div>
                    <div id="pe-rows" style="margin-top:16px; display:flex; flex-direction:column; gap:16px;"></div>
                </div>
            </div>

            {{-- Meta & status --}}
            <div style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
                    <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Publikasi</h2>
                </div>
                <div style="padding:20px; display:flex; gap:20px; flex-wrap:wrap; align-items:flex-end;">
                    <div style="flex:1; min-width:260px;">
                        <label for="field-meta" style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Meta Deskripsi (SEO)</label>
                        <textarea name="meta_description" id="field-meta" rows="2" maxlength="300"
                                  style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">{{ old('meta_description', $preorderPage->meta_description ?? '') }}</textarea>
                    </div>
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
