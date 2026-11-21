@extends('admin.layouts.admin')

@section('title', 'Template Email')

@section('content')
<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- Header --}}
    <div style="margin-bottom:24px;">
        <h1 style="margin:0; font-size:24px; font-weight:700; color:#111827;">Template Email</h1>
        <p style="margin:4px 0 0; font-size:14px; color:#6B7280;">Kelola template email untuk notifikasi sistem</p>
    </div>

    {{-- Placeholder Info --}}
    <div style="background:#F9FAFB; border:1px solid #F3F4F6; border-radius:12px; padding:16px; margin-bottom:20px;">
        <p style="margin:0; font-size:13px; color:#6B7280;">
            <strong style="color:#374151;">Placeholder tersedia:</strong> 
            @{{nama_user}} · @{{email_user}} · @{{no_order}} · @{{kode_otp}} · @{{link_verifikasi}} · @{{judul}}
        </p>
    </div>

    {{-- Form Tambah --}}
    <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; padding:20px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <h2 style="margin:0 0 16px; font-size:16px; font-weight:600; color:#111827;">Tambah Template</h2>
        
        <form method="POST" action="{{ route('office.email-templates.store') }}">
            @csrf
            <div style="display:flex; flex-wrap:wrap; gap:12px; align-items:flex-end; margin-bottom:12px;">
                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Code</label>
                    <input type="text" name="code" placeholder="order-created" required 
                           style="width:180px; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                </div>
                <div style="flex:1; min-width:200px;">
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Subjek</label>
                    <input type="text" name="subject" placeholder="Subjek email" required 
                           style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                </div>
                <label style="display:flex; align-items:center; gap:6px; font-size:14px; color:#374151; padding-bottom:8px;">
                    <input type="checkbox" name="is_active" value="1" checked style="accent-color:#4F46E5; width:16px; height:16px;"> Aktif
                </label>
            </div>
            <div style="margin-bottom:16px;">
                <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Isi Email</label>
                <textarea name="body" rows="4" placeholder="Isi email (HTML atau plain text)" 
                          style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box; resize:vertical;"></textarea>
            </div>
            <button type="submit" style="background:#4F46E5; color:#fff; border:none; border-radius:8px; padding:10px 20px; font-size:14px; font-weight:600; cursor:pointer;">
                + Tambah
            </button>
        </form>
    </div>

    {{-- Daftar Template --}}
    <div style="display:flex; flex-direction:column; gap:16px;">
        @forelse ($templates as $template)
            <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; padding:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                <form method="POST" action="{{ route('office.email-templates.update', $template) }}">
                    @csrf @method('PUT')
                    <div style="display:flex; flex-wrap:wrap; gap:12px; align-items:flex-end; margin-bottom:12px;">
                        <div>
                            <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Code</label>
                            <input type="text" name="code" value="{{ $template->code }}" required 
                                   style="width:180px; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                        </div>
                        <div style="flex:1; min-width:200px;">
                            <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Subjek</label>
                            <input type="text" name="subject" value="{{ $template->subject }}" required 
                                   style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                        </div>
                        <label style="display:flex; align-items:center; gap:6px; font-size:14px; color:#374151; padding-bottom:8px;">
                            <input type="checkbox" name="is_active" value="1" @checked($template->is_active) style="accent-color:#4F46E5; width:16px; height:16px;"> Aktif
                        </label>
                    </div>
                    <div style="margin-bottom:16px;">
                        <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Isi Email</label>
                        <textarea name="body" rows="4" 
                                  style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box; resize:vertical;">{{ $template->body }}</textarea>
                    </div>
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                        <div style="display:flex; gap:8px;">
                            <button type="submit" style="background:#4F46E5; color:#fff; border:none; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">
                                Simpan
                            </button>
                            <a href="{{ route('office.email-templates.preview', $template) }}" target="_blank"
                               style="border:1px solid #E5E7EB; background:#fff; color:#374151; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:500; text-decoration:none;">
                                Preview
                            </a>
                            <form method="POST" action="{{ route('office.email-templates.test-send', $template) }}" style="display:inline;">
                                @csrf
                                <button type="submit" style="border:1px solid #E5E7EB; background:#fff; color:#374151; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:500; cursor:pointer;">
                                    Kirim Test
                                </button>
                            </form>
                        </div>
                        <button type="submit" form="delete-template-{{ $template->id }}" 
                                style="border:1px solid #FECACA; background:#FEF2F2; color:#DC2626; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:500; cursor:pointer;">
                            Hapus
                        </button>
                    </div>
                </form>
                <form id="delete-template-{{ $template->id }}" method="POST" action="{{ route('office.email-templates.destroy', $template) }}" style="display:none;">
                    @csrf @method('DELETE')
                </form>
            </div>
        @empty
            <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; padding:48px 20px; text-align:center; color:#6B7280;">
                <i class="bi bi-envelope" style="font-size:40px; display:block; margin-bottom:8px; color:#D1D5DB;"></i>
                <p style="margin:0; font-size:14px;">Belum ada template email.</p>
            </div>
        @endforelse
    </div>

</div>
@endsection