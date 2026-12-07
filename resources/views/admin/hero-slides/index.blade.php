@extends('admin.layouts.admin')

@section('title', 'Banner Slider')

@section('content')
    <style>
        /* Bahasa halaman Tag/Developer/Game/Merch Cat: sub-blok abu + kolom dv */
        .hs-sub { background:#F9FAFB; border:1px solid #F9FAFB; border-radius:12px; padding:16px 20px; }
        .hs-hint { margin:4px 0 0; font-size:12px; color:#757575; }
        .hs-grid { display:grid; grid-template-columns:minmax(0,2fr) 150px; gap:20px 28px; align-items:start; }
        .hs-col { display:flex; flex-direction:column; gap:18px; min-width:0; }
        .hs-col > div > label, .hs-col > div > span { display:block; font-size:13.5px; color:#555; margin-bottom:6px; line-height:1.4; }
        .hs-col input[type=number] { width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box; background:#fff; }
        .hs-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; height:38px; padding:0 20px;
                  border-radius:9999px; font-size:14px; font-weight:600; cursor:pointer; }
        .hs-btn-primary { background:#26222f; color:#fff; border:1px solid #26222f; }
        .hs-btn-primary:hover { background:#3F3A4A; border-color:#3F3A4A; }
        .hs-btn-ghost { background:#fff; color:#555; border:1px solid #ddd; font-size:13px; font-weight:500; height:34px; padding:0 16px; }
        .hs-btn-ghost:hover { border-color:#757575; }
        .hs-btn-danger { background:#FFF5F5; color:#9E2B25; border:1px solid #F3C4C4; font-size:13px; font-weight:500; height:34px; padding:0 16px; }
        .hs-btn-danger:hover { border-color:#9E2B25; }
        /* Toggle switch 40x22 (paritas baris) */
        .hs-toggle { position:relative; display:inline-flex; align-items:center; cursor:pointer; }
        .hs-toggle input { position:absolute; opacity:0; width:0; height:0; }
        .hs-toggle-track { width:40px; height:22px; border-radius:9999px; background:#ddd; transition:background .15s; display:inline-block; }
        .hs-toggle input:checked + .hs-toggle-track { background:#26222f; }
        .hs-toggle-knob { position:absolute; left:3px; top:3px; width:16px; height:16px; border-radius:50%; background:#fff; box-shadow:0 1px 2px rgba(0,0,0,0.2); transition:transform .15s; }
        .hs-toggle input:checked ~ .hs-toggle-knob { transform:translateX(18px); }
        .hs-toggle input:focus-visible + .hs-toggle-track { outline:2px solid #26222f; outline-offset:2px; }
        @media (max-width:640px) {
            .hs-grid { grid-template-columns:minmax(0,1fr); }
        }
    </style>
@php
    $stats = [
        'total' => $slides->count(),
        'active' => $slides->where('is_active', true)->count(),
        'inactive' => $slides->where('is_active', false)->count(),
    ];
@endphp

<div class="p-4 sm:p-6 lg:p-8">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Banner Slider</h1>
            <p style="margin:4px 0 0; font-size:13px; color:#757575;">Slider yang tampil di beranda — urutan kecil tampil lebih dulu.</p>
        </div>
        <div style="display:flex; gap:8px;">
            <span style="background:#E8F5E9; color:#167A3D; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">{{ $stats['active'] }} Aktif</span>
            @if ($stats['inactive'] > 0)
                <span style="background:#F9FAFB; color:#757575; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">{{ $stats['inactive'] }} Nonaktif</span>
            @endif
        </div>
    </div>

    {{-- Tambah Slide --}}
    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
            <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Tambah Slide</h2>
            <p style="margin:4px 0 0; font-size:12px; color:#757575;">Gambar banner rasio 16:9 — dipotong otomatis di beranda.</p>
        </div>

        <form method="POST" action="{{ route('office.hero-slides.store') }}" enctype="multipart/form-data" style="padding:20px;" data-validate data-err-class="fv-err">
            @csrf

            @if ($errors->any())
                <div style="background:#FFF5F5; border:1px solid #F3C4C4; color:#9E2B25; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13px;">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <div class="hs-sub hs-grid">
                {{-- Gambar --}}
                <div data-up>
                    <span>Gambar <span style="color:#9E2B25;">*</span></span>
                    <label for="hero-image-new" data-up-frame
                           style="display:flex; min-height:140px; cursor:pointer; flex-direction:column; align-items:center; justify-content:center; gap:8px; border:1px dashed #ddd; border-radius:12px; background:#fff; padding:20px; text-align:center; color:#757575;">
                        <img data-up-preview alt="" hidden style="max-height:120px; width:auto; border-radius:8px; object-fit:contain;">
                        <span data-up-ph style="display:flex; align-items:center; gap:6px; font-size:14px; font-weight:500;">
                            <i class="bi bi-cloud-arrow-up"></i>
                            <span>Seret &amp; lepas di sini</span>
                        </span>
                    </label>
                    <label style="display:block; margin-top:10px; border:1px solid #ddd; background:#fff; padding:8px; border-radius:9999px; font-size:13px; text-align:center; cursor:pointer;">
                        <span data-up-label>Pilih Gambar</span>
                        <input type="file" name="image" id="hero-image-new" accept=".jpg,.jpeg,.png,.webp" required data-up-input style="display:none;">
                    </label>
                    @error('image')<p style="margin-top:4px; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                    <p data-up-err hidden style="margin:6px 0 0; font-size:12px; color:#9E2B25;"></p>
                    <p class="hs-hint">JPG, PNG, atau WebP · maks 5 MB.</p>
                </div>

                {{-- Pengaturan --}}
                <div class="hs-col">
                    <div>
                        <label for="hero-sort-new">Urutan</label>
                        <input type="number" name="sort_order" id="hero-sort-new" min="0" value="0">
                        <p class="hs-hint">Urutan kecil tampil lebih dulu.</p>
                    </div>
                    <div>
                        <span>Status</span>
                        <div style="display:flex; align-items:center; gap:10px;">
                            <label class="hs-toggle">
                                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))>
                                <span class="hs-toggle-track"></span>
                                <span class="hs-toggle-knob"></span>
                            </label>
                            <span>Aktif</span>
                        </div>
                    </div>
                </div>
            </div>

            <div style="margin-top:16px;">
                <button type="submit" class="hs-btn hs-btn-primary">
                    <i class="bi bi-plus-lg"></i>Tambah Slide
                </button>
            </div>
        </form>
    </div>

    {{-- Daftar Slide --}}
    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
            <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Daftar Slide</h2>
            <p style="margin:4px 0 0; font-size:12px; color:#757575;">Sunting langsung, lalu Simpan.</p>
        </div>

        @forelse ($slides as $slide)
            <div style="padding:20px; border-bottom:1px solid #F9FAFB;">
                <form method="POST" action="{{ route('office.hero-slides.update', $slide) }}" enctype="multipart/form-data" data-validate data-err-class="fv-err"
                      style="display:grid; grid-template-columns:200px minmax(0,1fr) auto; gap:20px; align-items:start;">
                    @csrf
                    @method('PUT')

                    {{-- Gambar --}}
                    <div data-up>
                        <label for="hero-image-{{ $slide->id }}" data-up-frame
                               style="display:flex; min-height:110px; cursor:pointer; flex-direction:column; align-items:center; justify-content:center; gap:6px; border:1px dashed #ddd; border-radius:12px; background:#F9FAFB; padding:12px; text-align:center; color:#757575;">
                            @if ($slide->image)
                                <img src="{{ \Illuminate\Support\Facades\Storage::url($slide->image) }}" alt="Slide"
                                     data-up-preview style="width:100%; aspect-ratio:16/9; border-radius:8px; object-fit:cover;">
                            @else
                                <img data-up-preview alt="" hidden style="width:100%; aspect-ratio:16/9; border-radius:8px; object-fit:cover;">
                                <i class="bi bi-image" data-up-ph style="font-size:1.4rem;"></i>
                            @endif
                            <span style="font-size:11px; font-weight:500;" data-up-label>Ganti</span>
                        </label>
                        <input type="file" name="image" id="hero-image-{{ $slide->id }}" accept=".jpg,.jpeg,.png,.webp" data-up-input style="display:none;">
                        <p data-up-err hidden style="margin:6px 0 0; font-size:12px; color:#9E2B25;"></p>
                    </div>

                    {{-- Pengaturan --}}
                    <div style="display:grid; gap:12px; align-content:start;">
                        <div>
                            <label for="hero-sort-{{ $slide->id }}" style="display:block; font-size:13.5px; color:#555; margin-bottom:6px;">Urutan</label>
                            <input type="number" name="sort_order" id="hero-sort-{{ $slide->id }}" min="0" value="{{ $slide->sort_order }}"
                                   style="width:100px; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px;">
                        </div>
                        <div>
                            <span style="display:block; font-size:13.5px; color:#555; margin-bottom:6px;">Status</span>
                            <div style="display:flex; align-items:center; gap:10px;">
                                <label class="hs-toggle">
                                    <input type="checkbox" name="is_active" value="1" @checked($slide->is_active)>
                                    <span class="hs-toggle-track"></span>
                                    <span class="hs-toggle-knob"></span>
                                </label>
                                <span>Aktif</span>
                            </div>
                        </div>
                        <p class="hs-hint" style="margin:0;">#{{ $slide->id }}</p>
                    </div>

                    {{-- Aksi --}}
                    <div style="display:flex; flex-direction:column; gap:8px;">
                        <button type="submit" class="hs-btn hs-btn-ghost">
                            Simpan
                        </button>
                        <button type="submit" form="hero-delete-{{ $slide->id }}" class="hs-btn hs-btn-danger">
                            Hapus
                        </button>
                    </div>
                </form>

                <form id="hero-delete-{{ $slide->id }}" method="POST" action="{{ route('office.hero-slides.destroy', $slide) }}"
                      data-confirm="Hapus hero slide ini?" style="display:none;">
                    @csrf
                    @method('DELETE')
                </form>
            </div>
        @empty
            <div style="padding:48px 20px; text-align:center; color:#757575;">
                <i class="bi bi-image" style="font-size:40px; display:block; margin-bottom:8px; color:#ddd;"></i>
                Belum ada hero slide.
            </div>
        @endforelse
    </div>

</div>

<script>
(function () {
    // Validasi selaras form produk: tipe & ukuran (server: maks 5 MB).
    var OK_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    var MAX_BYTES = 5 * 1024 * 1024;
    function fmtSize(n) { return n >= 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB'; }

    document.querySelectorAll('[data-up]').forEach(function (box) {
        var input = box.querySelector('[data-up-input]');
        var frame = box.querySelector('[data-up-frame]');
        var preview = box.querySelector('[data-up-preview]');
        var label = box.querySelector('[data-up-label]');
        var errEl = box.querySelector('[data-up-err]');
        var phEls = box.querySelectorAll('[data-up-ph]');
        if (!input || !preview) return;

        var objUrl = null;

        input.addEventListener('change', function () {
            var file = this.files && this.files[0];
            if (!file) return;

            if (errEl) errEl.hidden = true;
            if (OK_TYPES.indexOf(file.type) === -1) {
                this.value = '';
                if (errEl) { errEl.textContent = 'Format harus JPG, PNG, atau WebP.'; errEl.hidden = false; }
                return;
            }
            if (file.size > MAX_BYTES) {
                this.value = '';
                if (errEl) { errEl.textContent = 'Ukuran file ' + fmtSize(file.size) + ' melebihi batas 5 MB. Perkecil dulu, lalu coba lagi.'; errEl.hidden = false; }
                return;
            }

            if (objUrl) URL.revokeObjectURL(objUrl);
            objUrl = URL.createObjectURL(file);

            preview.src = objUrl;
            preview.hidden = false;
            phEls.forEach(function (el) { el.hidden = true; });
            if (label) label.textContent = 'Ganti';
        });

        if (frame) {
            frame.addEventListener('dragover', function (e) {
                e.preventDefault();
                frame.style.borderColor = '#26222f';
            });
            frame.addEventListener('dragleave', function () {
                frame.style.borderColor = '#ddd';
            });
            frame.addEventListener('drop', function (e) {
                e.preventDefault();
                frame.style.borderColor = '#ddd';
                if (e.dataTransfer && e.dataTransfer.files.length) {
                    input.files = e.dataTransfer.files;
                    input.dispatchEvent(new Event('change'));
                }
            });
        }
    });
})();
</script>
@endsection
