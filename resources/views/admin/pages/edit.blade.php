@extends('admin.layouts.admin')

@section('title', 'Edit Halaman')

@section('content')

<style>
    .pg-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; height:38px; padding:0 20px;
              border-radius:9999px; font-size:14px; font-weight:600; cursor:pointer; text-decoration:none; }
    .pg-btn-primary { background:#26222f; color:#fff; border:1px solid #26222f; }
    .pg-btn-primary:hover { background:#3F3A4A; border-color:#3F3A4A; }
    .pg-btn-ghost { background:#fff; color:#555; border:1px solid #ddd; }
    .pg-btn-ghost:hover { border-color:#757575; }
    .ql-toolbar.ql-snow { border-color: #ddd; border-radius: 8px 8px 0 0; background: #F9FAFB; }
    .ql-container.ql-snow { border-color: #ddd; border-radius: 0 0 8px 8px; font-size: 14px; color: #26222f; }
    .ql-editor { min-height: 320px; padding: 16px; }
    .ql-editor h1 { font-size: 1.5rem; font-weight: 600; margin: 0.75em 0; }
    .ql-editor h2 { font-size: 1.25rem; font-weight: 600; margin: 0.75em 0; }
    .ql-editor h3 { font-size: 1.1rem; font-weight: 600; margin: 0.75em 0; }
    .ql-editor blockquote { border-left: 3px solid #ddd; padding-left: 1em; color: #757575; margin: 1em 0; }
    .ql-editor pre { background: #F9FAFB; border-radius: 6px; padding: 12px; font-size: 13px; }
    /* Blok Q&A: pertanyaan tampil sebagai chip supaya jelas bloknya, bukan teks biasa. */
    .ql-editor h4.faq-q { display: flex; align-items: center; gap: 8px; margin: 1.25em 0 0.5em; padding: 8px 12px; border: 1px solid #C7D2FE; border-radius: 8px; background: #EEF2FF; font-size: 14px; font-weight: 600; color: #312E81; }
    .ql-editor h4.faq-q::before { content: ''; flex: 0 0 auto; width: 18px; height: 18px; background-color: #4F46E5; -webkit-mask: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 18 18'><path d='M2 3.5C2 2.7 2.7 2 3.5 2h8c.8 0 1.5.7 1.5 1.5v6c0 .8-.7 1.5-1.5 1.5H6l-3 3v-3H3.5C2.7 11 2 10.3 2 9.5v-6z' fill='none' stroke='black' stroke-width='1.4' stroke-linejoin='round'/><path d='M11.5 16.5h3c.8 0 1.5-.7 1.5-1.5V7.5' fill='none' stroke='black' stroke-width='1.4' stroke-linecap='round'/></svg>") center / contain no-repeat; mask: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 18 18'><path d='M2 3.5C2 2.7 2.7 2 3.5 2h8c.8 0 1.5.7 1.5 1.5v6c0 .8-.7 1.5-1.5 1.5H6l-3 3v-3H3.5C2.7 11 2 10.3 2 9.5v-6z' fill='none' stroke='black' stroke-width='1.4' stroke-linejoin='round'/><path d='M11.5 16.5h3c.8 0 1.5-.7 1.5-1.5V7.5' fill='none' stroke='black' stroke-width='1.4' stroke-linecap='round'/></svg>") center / contain no-repeat; }
</style>

<div class="p-4 sm:p-6 lg:p-8">
    <div style="max-width:800px; margin:0 auto;">

        {{-- Header --}}
        <div style="margin-bottom:24px;">
            <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Edit: {{ $page->title }}</h1>
            <p style="margin:4px 0 0; font-size:13px; color:#757575;">Sunting laman dengan rich text editor.</p>
        </div>

        <form method="POST" action="{{ route('office.pages.update', $page) }}" id="page-form"
              style="background:#fff; border:1px solid #ddd; border-radius:16px; padding:24px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
            @csrf @method('PUT')

            <div style="display:flex; flex-direction:column; gap:20px;">
                <div>
                    <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Judul Halaman <span style="color:#9E2B25;">*</span></label>
                    <input type="text" name="title" required maxlength="150" value="{{ old('title', $page->title) }}"
                           style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                </div>

                <div>
                    <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Slug <span style="color:#9E2B25;">*</span></label>
                    <input type="text" name="slug" required maxlength="170" value="{{ old('slug', $page->slug) }}"
                           style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                </div>

                <div>
                    <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Meta Deskripsi</label>
                    <textarea name="meta_description" rows="2" maxlength="300" placeholder="Deskripsi untuk SEO (maks 300 karakter)"
                              style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box; resize:vertical;">{{ old('meta_description', $page->meta_description) }}</textarea>
                </div>

                <div>
                    <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Konten</label>
                    <input type="hidden" name="content" id="content-field" value="{{ old('content', $page->content) }}">
                    <div id="editor" data-pages-editor data-upload-url="{{ route('office.pages.assets') }}" data-csrf="{{ csrf_token() }}"></div>
                </div>

                <div>
                    <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Status</label>
                    <select name="status" required style="border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; background:#fff;">
                        <option value="draft" @selected(old('status', $page->status) === 'draft') > Draf</option>
                        <option value="publish" @selected(old('status', $page->status) === 'publish') > Terbit</option>
                    </select>
                </div>

                <div style="display:flex; align-items:center; gap:12px; padding-top:8px;">
                    <button type="submit" class="pg-btn pg-btn-primary">
                        <i class="bi bi-check-lg"></i>Simpan Perubahan
                    </button>
                    <button type="button" onclick="previewContent()" class="pg-btn pg-btn-ghost" style="height:38px; padding:0 20px; font-size:14px; font-weight:600;">
                        <i class="bi bi-eye"></i>Preview
                    </button>
                    <a href="{{ route('office.pages.index') }}" class="pg-btn pg-btn-ghost" style="height:38px; padding:0 20px; font-size:14px; font-weight:600; margin-left:auto;">
                        <i class="bi bi-arrow-left"></i>Kembali
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<dialog id="preview-dialog" style="margin:auto; width:calc(100% - 2rem); max-width:640px; max-height:90vh; overflow-y:auto; border:1px solid #ddd; border-radius:16px; padding:0; box-shadow:0 25px 50px rgba(0,0,0,0.15);">
    <div style="padding:24px;">
        <p style="margin:0; font-size:14px; font-weight:600; color:#26222f;">Preview</p>
        <div id="preview-body" style="margin-top:16px; max-height:60vh; overflow-y:auto; border:1px solid #ddd; background:#F9FAFB; border-radius:8px; padding:20px; font-size:14px; line-height:1.6; color:#555;"></div>
        <div style="margin-top:16px; display:flex; justify-content:flex-end;">
            <button type="button" onclick="document.getElementById('preview-dialog').close()" class="pg-btn pg-btn-ghost">Tutup</button>
        </div>
    </div>
</dialog>
@endsection