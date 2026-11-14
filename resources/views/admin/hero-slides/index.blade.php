@extends('admin.layouts.admin')

@section('title', 'Hero Slides')

@section('content')
    <p class="font-mono text-[10px] uppercase tracking-[0.22em] text-ink/45">Konten</p>
    <h1 class="mt-2 font-display text-[1.5rem] font-semibold text-ink">Hero Slides</h1>
    <p class="mt-1 text-sm text-ink/55">Slider yang tampil di beranda. Urutan kecil tampil lebih dulu.</p>

    {{-- ═══ Tambah slide ═══ --}}
    <form method="POST" action="{{ route('office.hero-slides.store') }}" enctype="multipart/form-data"
          class="mt-5 rounded-xl border border-rule bg-white p-4 shadow-sm">
        @csrf
        <h2 class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink/70">Tambah Slide</h2>

        <div class="mt-4 grid gap-4 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] md:items-start">
            <div data-up>
                <label for="hero-image-new" class="block font-mono text-[10px] font-medium uppercase tracking-[0.14em] text-ink/70">Gambar</label>
                <label for="hero-image-new" data-up-frame
                       class="mt-2 flex min-h-[140px] cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-[#D1D5DB] bg-[#F9FAFB] px-4 py-5 text-center text-[#6B7280] transition-colors hover:border-ink/40">
                    <img data-up-preview alt="" hidden class="max-h-32 w-auto rounded-lg border border-rule object-contain">
                    <span class="flex items-center gap-1.5 text-sm font-medium">
                        <i class="bi bi-cloud-arrow-up" style="font-size:1rem;"></i>
                        <span data-up-label>Pilih Gambar</span>
                    </span>
                    <span class="text-[11px] text-ink/40">JPG, PNG, atau WebP &middot; maks 5 MB</span>
                </label>
                <input type="file" name="image" id="hero-image-new" accept=".jpg,.jpeg,.png,.webp" required
                       data-up-input class="sr-only">
                <p data-up-name hidden class="mt-2 break-all text-[11px] text-ink/55"></p>
                @error('image')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
            </div>

            <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-1">
                <div>
                    <label for="hero-sort-new" class="block font-mono text-[10px] font-medium uppercase tracking-[0.14em] text-ink/70">Urutan</label>
                    <input type="number" name="sort_order" id="hero-sort-new" min="0" value="0"
                           class="mt-2 w-full rounded-lg border border-rule px-3 py-2 font-mono text-sm text-ink focus:border-ink focus:ring-1 focus:ring-accent/45">
                </div>
                <div class="flex items-center">
                    <label class="flex items-center gap-2 text-sm text-ink/80">
                        <input type="checkbox" name="is_active" value="1" checked class="rounded border-rule"> Aktif
                    </label>
                </div>
            </div>
        </div>

        <div class="mt-4 flex justify-end border-t border-rule/60 pt-4">
            <button type="submit" class="rounded-lg bg-ink px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-ink/90">
                + Tambah Slide
            </button>
        </div>
    </form>

    {{-- ═══ Daftar slide ═══ --}}
    <div class="mt-4 space-y-3">
        @forelse ($slides as $slide)
            @php($updateFormId = 'hero-update-'.$slide->id)
            <div class="rounded-xl border border-rule bg-white p-4 shadow-sm">
                <form id="{{ $updateFormId }}" method="POST" action="{{ route('office.hero-slides.update', $slide) }}"
                      enctype="multipart/form-data"
                      class="grid gap-4 md:grid-cols-[200px_minmax(0,1fr)_auto] md:items-start">
                    @csrf
                    @method('PUT')

                    {{-- Kiri: gambar --}}
                    <div data-up>
                        <label for="hero-image-{{ $slide->id }}" data-up-frame
                               class="flex min-h-[112px] cursor-pointer flex-col items-center justify-center gap-1.5 rounded-xl border border-dashed border-[#D1D5DB] bg-[#F9FAFB] p-3 text-center text-[#6B7280] transition-colors hover:border-ink/40">
                            @if ($slide->image)
                                <img src="{{ \Illuminate\Support\Facades\Storage::url($slide->image) }}" alt="Slide {{ $slide->id }}"
                                     data-up-preview class="aspect-video w-full rounded-lg border border-rule object-cover">
                            @else
                                <img data-up-preview alt="" hidden class="aspect-video w-full rounded-lg border border-rule object-cover">
                                <i class="bi bi-image" style="font-size:1.25rem;"></i>
                            @endif
                            <span class="text-[11px] font-medium" data-up-label>Ganti</span>
                        </label>
                        <input type="file" name="image" id="hero-image-{{ $slide->id }}" accept=".jpg,.jpeg,.png,.webp"
                               data-up-input class="sr-only">
                        <p data-up-name hidden class="mt-1.5 break-all text-[10px] text-ink/50"></p>
                        @error('image')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                    </div>

                    {{-- Tengah: pengaturan --}}
                    <div class="grid gap-3 sm:grid-cols-2 md:items-start">
                        <div>
                            <label for="hero-sort-{{ $slide->id }}" class="block font-mono text-[10px] font-medium uppercase tracking-[0.14em] text-ink/70">Urutan</label>
                            <input type="number" name="sort_order" id="hero-sort-{{ $slide->id }}" min="0" value="{{ $slide->sort_order }}"
                                   class="mt-2 w-full rounded-lg border border-rule px-3 py-2 font-mono text-sm text-ink focus:border-ink focus:ring-1 focus:ring-accent/45 sm:w-24">
                        </div>
                        <div class="flex flex-col gap-2">
                            <span class="block font-mono text-[10px] font-medium uppercase tracking-[0.14em] text-ink/70">Status</span>
                            <label class="flex items-center gap-2 text-sm text-ink/80">
                                <input type="checkbox" name="is_active" value="1" @checked($slide->is_active) class="rounded border-rule"> Aktif
                            </label>
                        </div>
                        <p class="font-mono text-[10px] uppercase tracking-[0.12em] text-ink/45 sm:col-span-2">
                            #{{ $slide->id }} &middot; {{ $slide->is_active ? 'Aktif' : 'Nonaktif' }}
                        </p>
                    </div>

                    {{-- Kanan: aksi --}}
                    <div class="flex flex-col gap-2 md:items-end">
                        <button type="submit"
                                class="w-full rounded-lg border border-rule px-4 py-2 text-sm font-semibold text-ink transition-colors hover:border-ink md:w-auto">
                            Simpan
                        </button>
                        <button type="submit" form="hero-delete-{{ $slide->id }}"
                                class="w-full rounded-lg border border-danger/40 px-4 py-2 text-xs font-semibold text-danger transition-colors hover:border-danger md:w-auto"
                                data-confirm="Hapus hero slide ini?" data-confirm-title="Hapus Hero Slide"
                                data-confirm-text="Hapus" data-confirm-danger="1">
                            Hapus
                        </button>
                    </div>
                </form>

                <form id="hero-delete-{{ $slide->id }}" method="POST" action="{{ route('office.hero-slides.destroy', $slide) }}" class="hidden">
                    @csrf
                    @method('DELETE')
                </form>
            </div>
        @empty
            <div class="rounded-xl border border-rule bg-white p-8 text-center text-sm text-ink/45 shadow-sm">
                Belum ada hero slide.
            </div>
        @endforelse
    </div>

    <script>
        (function () {
            document.querySelectorAll('[data-up]').forEach(function (box) {
                var input = box.querySelector('[data-up-input]');
                var frame = box.querySelector('[data-up-frame]');
                var preview = box.querySelector('[data-up-preview]');
                var label = box.querySelector('[data-up-label]');
                var name = box.querySelector('[data-up-name]');
                if (!input || !preview) return;

                var objUrl = null;

                input.addEventListener('change', function () {
                    var file = this.files && this.files[0];
                    if (!file) return;

                    if (objUrl) URL.revokeObjectURL(objUrl);
                    objUrl = URL.createObjectURL(file);

                    preview.src = objUrl;
                    preview.hidden = false;
                    if (name) { name.textContent = file.name; name.hidden = false; }
                    if (label) label.textContent = 'Ganti';

                    preview.onload = function () {
                        if (objUrl) { URL.revokeObjectURL(objUrl); objUrl = null; }
                    };
                });

                if (frame) {
                    frame.addEventListener('dragover', function (e) {
                        e.preventDefault();
                        frame.classList.add('border-ink');
                    });
                    frame.addEventListener('dragleave', function () {
                        frame.classList.remove('border-ink');
                    });
                    frame.addEventListener('drop', function (e) {
                        e.preventDefault();
                        frame.classList.remove('border-ink');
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
