@extends('admin.layouts.admin')

@section('title', 'Halaman')

@section('content')
<style>
    .pg-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; height:38px; padding:0 20px;
              border-radius:9999px; font-size:14px; font-weight:600; cursor:pointer; text-decoration:none; }
    .pg-btn-primary { background:#26222f; color:#fff; border:1px solid #26222f; }
    .pg-btn-primary:hover { background:#3F3A4A; border-color:#3F3A4A; }
    .pg-btn-danger { background:#FFF5F5; color:#9E2B25; border:1px solid #F3C4C4; height:34px; padding:0 16px; font-size:13px; font-weight:500; }
    .pg-btn-danger:hover { border-color:#9E2B25; }
    .pg-btn-ghost { background:#fff; color:#555; border:1px solid #ddd; height:34px; padding:0 16px; font-size:13px; font-weight:500; }
    .pg-btn-ghost:hover { border-color:#757575; }
</style>

<div class="p-4 sm:p-6 lg:p-8">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Halaman</h1>
            <p style="margin:4px 0 0; font-size:13px; color:#757575;">Kelola halaman konten statis website.</p>
        </div>
        <a href="{{ route('office.pages.create') }}" class="pg-btn pg-btn-primary">
            <i class="bi bi-plus-lg"></i>Buat Halaman Baru
        </a>
    </div>

    {{-- Daftar Halaman --}}
    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
            <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Daftar Halaman</h2>
            <p style="margin:4px 0 0; font-size:12px; color:#757575;">Halaman berstatus Terbit langsung tampil di URL slug-nya.</p>
        </div>

        @forelse ($pages as $page)
            <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
                <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px;">
                    <div style="min-width:0;">
                        <p style="margin:0; font-size:15px; font-weight:600; color:#26222f;">{{ $page->title }}</p>
                        <p class="font-mono" style="margin:4px 0 0; font-size:12.5px; color:#757575;">/{{ $page->slug }}</p>
                        @if ($page->meta_description)
                            <p style="margin:4px 0 0; font-size:12px; color:#757575;">{{ \Illuminate\Support\Str::limit($page->meta_description, 100) }}</p>
                        @endif
                    </div>
                    <div style="display:flex; align-items:center; gap:12px;">
                        @if ($page->status === 'publish')
                            <span style="background:#E8F5E9; color:#167A3D; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">Publish</span>
                        @else
                            <span style="background:#F9FAFB; color:#555; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">Draf</span>
                        @endif
                        <a href="{{ route('office.pages.edit', $page) }}" class="pg-btn pg-btn-ghost" title="Edit halaman">
                            <i class="bi bi-pencil"></i>Edit
                        </a>
                        <button type="button" class="pg-btn pg-btn-danger"
                                onclick="document.getElementById('cms-del-{{ $page->id }}').showModal()">
                            Hapus
                        </button>
                    </div>
                </div>

                <dialog id="cms-del-{{ $page->id }}" style="margin:auto; width:calc(100% - 2rem); max-width:400px; border:1px solid #ddd; border-radius:16px; padding:0; box-shadow:0 25px 50px rgba(0,0,0,0.15);">
                    <form method="POST" action="{{ route('office.pages.destroy', $page) }}" style="padding:24px;">
                        @csrf @method('DELETE')
                        <p style="margin:0; font-size:15px; font-weight:600; color:#26222f;">Hapus halaman "{{ $page->title }}"?</p>
                        <p style="margin:8px 0 0; font-size:13px; color:#757575;">Tindakan ini tidak dapat dibatalkan.</p>
                        <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:8px;">
                            <button type="button" onclick="document.getElementById('cms-del-{{ $page->id }}').close()" class="pg-btn pg-btn-ghost">
                                Batal
                            </button>
                            <button type="submit" class="pg-btn pg-btn-danger">
                                Hapus
                            </button>
                        </div>
                    </form>
                </dialog>
            </div>
        @empty
            <div style="padding:48px 20px; text-align:center; color:#757575;">
                <i class="bi bi-file-earmark-text" style="font-size:40px; display:block; margin-bottom:8px; color:#ddd;"></i>
                <p style="margin:0; font-size:14px;">Belum ada halaman.</p>
                <p style="margin:4px 0 0; font-size:13px;">Klik "Buat Halaman Baru" untuk memulai.</p>
            </div>
        @endforelse
    </div>

</div>
@endsection
