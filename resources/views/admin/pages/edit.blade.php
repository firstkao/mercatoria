@extends('admin.layouts.admin')

@section('title', 'Edit Halaman')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<style>
    .ql-toolbar.ql-snow { border-color: #E5E7EB; border-radius: 8px 8px 0 0; background: #F9FAFB; }
    .ql-container.ql-snow { border-color: #E5E7EB; border-radius: 0 0 8px 8px; font-size: 14px; color: #111827; }
    .ql-editor { min-height: 320px; padding: 16px; }
    .ql-editor h1 { font-size: 1.5rem; font-weight: 600; margin: 0.75em 0; }
    .ql-editor h2 { font-size: 1.25rem; font-weight: 600; margin: 0.75em 0; }
    .ql-editor h3 { font-size: 1.1rem; font-weight: 600; margin: 0.75em 0; }
    .ql-editor blockquote { border-left: 3px solid #E5E7EB; padding-left: 1em; color: #6B7280; margin: 1em 0; }
    .ql-editor pre { background: #F3F4F6; border-radius: 6px; padding: 12px; font-size: 13px; }
</style>

<div style="background:#F8F9FA; min-height:100vh; padding:24px;">
    <div style="max-width:800px; margin:0 auto;">

        {{-- Header --}}
        <div style="margin-bottom:24px;">
            <h1 style="margin:0; font-size:24px; font-weight:700; color:#111827;">Edit: {{ $page->title }}</h1>
            <p style="margin:4px 0 0; font-size:14px; color:#6B7280;">/{{ $page->slug }}</p>
        </div>

        <form method="POST" action="{{ route('office.pages.update', $page) }}" id="page-form"
              style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; padding:24px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
            @csrf @method('PUT')

            <div style="display:flex; flex-direction:column; gap:20px;">
                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Judul Halaman <span style="color:#DC2626;">*</span></label>
                    <input type="text" name="title" required maxlength="150" value="{{ old('title', $page->title) }}"
                           style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                </div>

                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Slug <span style="color:#DC2626;">*</span></label>
                    <input type="text" name="slug" required maxlength="170" value="{{ old('slug', $page->slug) }}"
                           style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                </div>

                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Meta Deskripsi</label>
                    <textarea name="meta_description" rows="2" maxlength="300" placeholder="Deskripsi untuk SEO (maks 300 karakter)"
                              style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box; resize:vertical;">{{ old('meta_description', $page->meta_description) }}</textarea>
                </div>

                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Konten</label>
                    <input type="hidden" name="content" id="content-field" value="{{ old('content', $page->content) }}">
                    <div id="editor"></div>
                </div>

                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Status</label>
                    <select name="status" required style="border:1px solid #E5E7EB; border-radius:8px; padding:10px 12px; font-size:14px; background:#fff;">
                        <option value="draft" @selected(old('status', $page->status) === 'draft')>Draft</option>
                        <option value="publish" @selected(old('status', $page->status) === 'publish')>Publish</option>
                    </select>
                </div>

                <div style="display:flex; align-items:center; gap:12px; padding-top:8px;">
                    <button type="submit" style="background:#4F46E5; color:#fff; border:none; border-radius:8px; padding:10px 24px; font-size:14px; font-weight:600; cursor:pointer;">
                        Simpan Perubahan
                    </button>
                    <button type="button" onclick="previewContent()" style="border:1px solid #E5E7EB; background:#fff; color:#374151; border-radius:8px; padding:10px 24px; font-size:14px; font-weight:500; cursor:pointer;">
                        Preview
                    </button>
                    <a href="{{ route('office.pages.index') }}" style="margin-left:auto; font-size:14px; color:#4F46E5; text-decoration:underline;">
                        Kembali ke daftar
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<dialog id="preview-dialog" style="margin:auto; width:calc(100% - 2rem); max-width:640px; max-height:90vh; overflow-y:auto; border:1px solid #E5E7EB; border-radius:16px; padding:0; box-shadow:0 25px 50px rgba(0,0,0,0.15);">
    <div style="padding:24px;">
        <p style="margin:0; font-size:14px; font-weight:600; color:#111827;">Preview</p>
        <div id="preview-body" style="margin-top:16px; max-height:60vh; overflow-y:auto; border:1px solid #F3F4F6; background:#F9FAFB; border-radius:8px; padding:20px; font-size:14px; line-height:1.6; color:#374151;"></div>
        <div style="margin-top:16px; display:flex; justify-content:flex-end;">
            <button type="button" onclick="document.getElementById('preview-dialog').close()" style="border:1px solid #E5E7EB; background:#fff; color:#374151; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:500; cursor:pointer;">Tutup</button>
        </div>
    </div>
</dialog>

<script>
(function () {
    window._quill = new Quill('#editor', {
        theme: 'snow',
        modules: {
            toolbar: [
                [{ header: [1, 2, 3, 4, false] }],
                ['bold', 'italic', 'underline', 'strike'],
                ['blockquote', 'code-block'],
                [{ list: 'ordered' }, { list: 'bullet' }],
                ['link', 'image'],
                [{ align: [] }],
                ['clean']
            ]
        }
    });
    window._quill.root.innerHTML = document.getElementById('content-field').value;
    document.getElementById('page-form').addEventListener('submit', function () {
        document.getElementById('content-field').value = window._quill.root.innerHTML;
    });
    window.previewContent = function () {
        document.getElementById('preview-body').innerHTML = window._quill.root.innerHTML;
        document.getElementById('preview-dialog').showModal();
    };
})();
</script>
@endsection