@extends('admin.layouts.admin')

@section('title', 'Banner Slider')

@section('content')
<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:24px; font-weight:700; color:#26222f;">Banner Slider</h1>
            <p style="margin:4px 0 0; font-size:14px; color:#757575;">Slider yang tampil di beranda. Urutan kecil tampil lebih dulu.</p>
        </div>
    </div>

    {{-- Tambah Slide --}}
    <form method="POST" action="{{ route('office.hero-slides.store') }}" enctype="multipart/form-data"
          style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; padding:20px; margin-bottom:24px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        @csrf
        <h2 style="margin:0 0 16px; font-size:16px; font-weight:600; color:#26222f;">Tambah Slide</h2>

        <div style="display:grid; grid-template-columns:minmax(0,2fr) minmax(0,1fr); gap:20px; align-items:start;">
            <div data-up>
                <label style="display:block; font-size:13px; font-weight:500; color:#555; margin-bottom:6px;">Gambar</label>
                <label for="hero-image-new" data-up-frame
                       style="display:flex; min-height:140px; cursor:pointer; flex-direction:column; align-items:center; justify-content:center; gap:8px; border:1px dashed #ddd; border-radius:12px; background:#F9FAFB; padding:20px; text-align:center; color:#757575;">
                    <img data-up-preview alt="" hidden style="max-height:120px; width:auto; border-radius:8px; object-fit:contain;">
                    <span data-up-ph style="display:flex; align-items:center; gap:6px; font-size:14px; font-weight:500;">
                        <i class="bi bi-cloud-arrow-up"></i>
                        <span>Seret &amp; lepas di sini</span>
                    </span>
                </label>
                <label style="display:block; margin-top:10px; border:1px solid #ddd; background:#fff; padding:8px; border-radius:8px; font-size:13px; text-align:center; cursor:pointer;">
                    <span data-up-label>Pilih Gambar</span>
                    <input type="file" name="image" id="hero-image-new" accept=".jpg,.jpeg,.png,.webp" required data-up-input style="display:none;">
                </label>
                @error('image')<p style="margin-top:4px; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                <p data-up-err hidden style="margin:6px 0 0; font-size:12px; color:#9E2B25;"></p>
                <p style="margin:6px 0 0; font-size:12px; color:#757575;">JPG, PNG, atau WebP · maks 5 MB</p>
            </div>

            <div style="display:grid; gap:12px;">
                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#555; margin-bottom:6px;">Urutan</label>
                    <input type="number" name="sort_order" min="0" value="0"
                           style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                </div>
                <div>
                    <label style="display:flex; align-items:center; gap:8px; font-size:14px; color:#555; margin-top:8px;">
                        <input type="checkbox" name="is_active" value="1" checked style="accent-color:#26222f; width:16px; height:16px;">
                        Aktif
                    </label>
                </div>
            </div>
        </div>

        <div style="margin-top:20px; display:flex; justify-content:flex-end; border-top:1px solid #F9FAFB; padding-top:16px;">
            <button type="submit" style="background:#26222f; color:#fff; border:none; border-radius:8px; padding:10px 20px; font-size:14px; font-weight:600; cursor:pointer;">
                + Tambah Slide
            </button>
        </div>
    </form>

    {{-- Daftar Slide --}}
    <div style="display:flex; flex-direction:column; gap:16px;">
        @forelse ($slides as $slide)
            <div style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; padding:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                <form method="POST" action="{{ route('office.hero-slides.update', $slide) }}" enctype="multipart/form-data"
                      style="display:grid; grid-template-columns:200px 1fr auto; gap:20px; align-items:start;">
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
                            <label style="display:block; font-size:13px; font-weight:500; color:#555; margin-bottom:6px;">Urutan</label>
                            <input type="number" name="sort_order" min="0" value="{{ $slide->sort_order }}"
                                   style="width:100px; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px;">
                        </div>
                        <div>
                            <label style="display:flex; align-items:center; gap:8px; font-size:14px; color:#555;">
                                <input type="checkbox" name="is_active" value="1" @checked($slide->is_active) style="accent-color:#26222f; width:16px; height:16px;">
                                Aktif
                            </label>
                        </div>
                        <p style="margin:0; font-size:12px; color:#757575;">
                            #{{ $slide->id }} · {{ $slide->is_active ? 'Aktif' : 'Nonaktif' }}
                        </p>
                    </div>

                    {{-- Aksi --}}
                    <div style="display:flex; flex-direction:column; gap:8px;">
                        <button type="submit"
                                style="border:1px solid #ddd; background:#fff; color:#555; border-radius:8px; padding:8px 16px; font-size:14px; font-weight:500; cursor:pointer; white-space:nowrap;">
                            Simpan
                        </button>
                        <button type="submit" form="hero-delete-{{ $slide->id }}"
                                style="border:1px solid #F3C4C4; background:#FFF5F5; color:#9E2B25; border-radius:8px; padding:8px 16px; font-size:14px; font-weight:500; cursor:pointer; white-space:nowrap;"
                                data-confirm="Hapus hero slide ini?">
                            Hapus
                        </button>
                    </div>
                </form>

                <form id="hero-delete-{{ $slide->id }}" method="POST" action="{{ route('office.hero-slides.destroy', $slide) }}" style="display:none;">
                    @csrf
                    @method('DELETE')
                </form>
            </div>
        @empty
            <div style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; padding:48px 20px; text-align:center; color:#757575; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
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
