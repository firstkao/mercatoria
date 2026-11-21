@extends('admin.layouts.admin')

@section('title', 'Halaman CMS')

@section('content')
<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:24px; font-weight:700; color:#111827;">Halaman CMS</h1>
            <p style="margin:4px 0 0; font-size:14px; color:#6B7280;">Kelola halaman konten website</p>
        </div>
        <a href="{{ route('office.pages.create') }}" 
           style="background:#4F46E5; color:#fff; padding:10px 16px; border-radius:8px; font-size:14px; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
            + Buat Halaman Baru
        </a>
    </div>

    {{-- Daftar Halaman --}}
    <div style="display:flex; flex-direction:column; gap:12px;">
        @forelse ($pages as $page)
            <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; padding:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px;">
                    <div>
                        <p style="margin:0; font-size:15px; font-weight:600; color:#111827;">{{ $page->title }}</p>
                        <p style="margin:4px 0 0; font-size:13px; color:#6B7280;">/{{ $page->slug }}</p>
                        @if ($page->meta_description)
                            <p style="margin:4px 0 0; font-size:12px; color:#9CA3AF;">{{ \Illuminate\Support\Str::limit($page->meta_description, 100) }}</p>
                        @endif
                    </div>
                    <div style="display:flex; align-items:center; gap:12px;">
                        @if ($page->status === 'publish')
                            <span style="background:#D1FAE5; color:#065F46; font-size:11px; font-weight:600; padding:4px 10px; border-radius:9999px;">PUBLISH</span>
                        @else
                            <span style="background:#F3F4F6; color:#6B7280; font-size:11px; font-weight:600; padding:4px 10px; border-radius:9999px;">DRAFT</span>
                        @endif
                        <a href="{{ route('office.pages.edit', $page) }}" 
                           style="display:inline-flex; align-items:center; justify-content:center; width:32px; height:32px; border-radius:8px; color:#6B7280; text-decoration:none;"
                           onmouseover="this.style.background='#EEF2FF'; this.style.color='#4F46E5';"
                           onmouseout="this.style.background='transparent'; this.style.color='#6B7280';">
                            <i class="bi bi-pencil" style="font-size:16px;"></i>
                        </a>
                        <button type="button" onclick="document.getElementById('cms-del-{{ $page->id }}').showModal()"
                                style="border:1px solid #FECACA; background:#FEF2F2; color:#DC2626; border-radius:8px; padding:6px 12px; font-size:13px; font-weight:500; cursor:pointer;">
                            Hapus
                        </button>
                    </div>
                </div>

                <dialog id="cms-del-{{ $page->id }}" style="margin:auto; width:calc(100% - 2rem); max-width:400px; border:1px solid #E5E7EB; border-radius:16px; padding:0; box-shadow:0 25px 50px rgba(0,0,0,0.15);">
                    <form method="POST" action="{{ route('office.pages.destroy', $page) }}" style="padding:24px;">
                        @csrf @method('DELETE')
                        <p style="margin:0; font-size:15px; font-weight:600; color:#111827;">Hapus halaman "{{ $page->title }}"?</p>
                        <p style="margin:8px 0 0; font-size:13px; color:#6B7280;">Tindakan ini tidak dapat dibatalkan.</p>
                        <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:8px;">
                            <button type="button" onclick="document.getElementById('cms-del-{{ $page->id }}').close()" 
                                    style="border:1px solid #E5E7EB; background:#fff; color:#374151; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:500; cursor:pointer;">
                                Batal
                            </button>
                            <button type="submit" style="background:#DC2626; color:#fff; border:none; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">
                                Hapus
                            </button>
                        </div>
                    </form>
                </dialog>
            </div>
        @empty
            <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; padding:48px 20px; text-align:center; color:#6B7280;">
                <i class="bi bi-file-earmark-text" style="font-size:40px; display:block; margin-bottom:8px; color:#D1D5DB;"></i>
                <p style="margin:0; font-size:14px;">Belum ada halaman CMS.</p>
                <p style="margin:4px 0 0; font-size:13px;">Klik "+ Buat Halaman Baru" untuk memulai.</p>
            </div>
        @endforelse
    </div>

</div>
@endsection