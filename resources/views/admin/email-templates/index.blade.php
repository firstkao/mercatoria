@extends('admin.layouts.admin')

@section('title', 'Template Email')

@php
    $template = $items[$selected]['template'] ?? null;
    $isCustomNew = ! $template;
    $action = $template
        ? route('office.email-templates.update', $template)
        : route('office.email-templates.store');
    $subject = old('subject', $template->subject ?? '');
    $body = old('body', $template->body ?? '');
    $active = old('is_active', $template->is_active ?? false);
    $noOrderChip = '{{no_order}}';
@endphp

@section('content')
<style>
    /* Bahasa halaman Pengaturan: baris label kiri + kontrol kanan, sub-blok abu */
    .dv-row { display:grid; grid-template-columns:minmax(110px,140px) minmax(0,1fr); gap:8px 20px; align-items:center; }
    .dv-row + .dv-row { margin-top:14px; }
    .dv-row > label { font-size:13.5px; color:#555; line-height:1.4; }
    .dv-row input[type=text] { width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box; }
    .dv-hint { margin:4px 0 0; font-size:12px; color:#757575; }
    .dv-sub { background:#F9FAFB; border:1px solid #F9FAFB; border-radius:12px; padding:16px 20px; }
    .dv-toggle { position:relative; display:inline-flex; align-items:center; cursor:pointer; }
    .dv-toggle input { position:absolute; opacity:0; width:0; height:0; }
    .dv-toggle-track { width:40px; height:22px; border-radius:9999px; background:#ddd; transition:background .15s; display:inline-block; }
    .dv-toggle input:checked + .dv-toggle-track { background:#26222f; }
    .dv-toggle-knob { position:absolute; left:3px; top:3px; width:16px; height:16px; border-radius:50%; background:#fff; box-shadow:0 1px 2px rgba(0,0,0,0.2); transition:transform .15s; }
    .dv-toggle input:checked ~ .dv-toggle-knob { transform:translateX(18px); }
    .dv-toggle input:focus-visible + .dv-toggle-track { outline:2px solid #26222f; outline-offset:2px; }
    @media (max-width:640px) {
        .dv-row { grid-template-columns:minmax(0,1fr); gap:6px; }
    }

    /* Layout 2 kolom hanya di layar lega; di HP editor dulu, daftar tipe menyusul tanpa scroll internal. */
    .et-list a:focus-visible { outline:2px solid #26222f; outline-offset:-2px; }
    .et-side { max-height:calc(100vh - 48px); }
    /* Editor isi email lega: area ketik minimal 320px (mobile) / 380px (desktop), tetap bisa tumbuh. */
    #et-body-editor { display:flex; flex-direction:column; }
    #et-body-editor .ql-editor { min-height:320px; }
    @media (min-width:961px) { #et-body-editor .ql-editor { min-height:380px; } }
    @media (max-width: 960px) {
        .et-grid { grid-template-columns: minmax(0, 1fr) !important; }
        .et-list { max-height: none !important; overflow: visible !important; }
        .et-side { position: static !important; max-height: none !important; }
    }
</style>
<div class="p-4 sm:p-6 lg:p-8">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; margin-bottom:24px;">
        <div>
            <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Template Email</h1>
            <p style="margin:4px 0 0; font-size:13px; color:#757575;">Pilih tipe email di daftar, sunting subjek &amp; isinya, lalu cek pratinjau email utuh di bawah.</p>
        </div>
        <span style="background:#F1F0F4; color:#555; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">
            {{ count($items) }} Tipe Email
        </span>
    </div>

    @if (session('status'))
        <div style="background:#E8F5E9; border:1px solid #C8E6C9; color:#167A3D; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13px;">
            {{ session('status') }}
        </div>
    @endif

    <div class="et-grid" style="display:grid; grid-template-columns:minmax(0,1fr) minmax(320px,400px); gap:24px; align-items:start;">

        {{-- ── Kolom kiri: editor ── --}}
        <div id="et-left">
            <div style="background:#fff; border:1px solid #ddd; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB; display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
                    <div>
                        <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">
                            {{ $items[$selected]['label'] }}
                        </h2>
                        <p style="margin:2px 0 0; font-size:13px; color:#757575;">{{ $items[$selected]['description'] }}</p>
                    </div>
                    <span title="Kode template: {{ $selected }}" style="font-size:11px; color:#757575; background:#F9FAFB; border:1px solid #F9FAFB; border-radius:9999px; padding:3px 10px;">{{ $selected }}</span>
                </div>

                <form method="POST" action="{{ $action }}" style="padding:20px;">
                    @csrf
                    @if ($template) @method('PUT') @endif
                    <input type="hidden" name="code" value="{{ $selected }}">

                    @if ($errors->any())
                        <div style="background:#FFF5F5; border:1px solid #F3C4C4; color:#9E2B25; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13px;">
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <div class="dv-sub">
                        <div class="dv-row">
                            <label for="et-subject">Subjek <span style="color:#9E2B25;">*</span></label>
                            <div>
                                <input id="et-subject" type="text" name="subject" value="{{ $subject }}" required
                                       placeholder="cth: Pesanan @{{no_order}} diterima">
                            </div>
                        </div>
                        <div class="dv-row">
                            <label>Status</label>
                            <div>
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <label class="dv-toggle">
                                        <input type="checkbox" name="is_active" value="1" @checked($active)>
                                        <span class="dv-toggle-track"></span>
                                        <span class="dv-toggle-knob"></span>
                                    </label>
                                    <span style="font-size:14px; color:#555;">Aktif</span>
                                </div>
                                <p class="dv-hint">Nonaktif = email memakai format bawaan.</p>
                            </div>
                        </div>
                        <div class="dv-row" style="align-items:start;">
                            <label for="et-body">Isi Email <span style="color:#9E2B25;">*</span></label>
                            <div>
                                <p class="dv-hint" style="margin:0 0 8px;">
                                    Klik chip untuk menyisipkan variabel di posisi kursor. Format tersedia: tebal, miring, garis bawah, warna teks/tanda, tautan, dan heading — semuanya aman untuk email.
                                </p>
                                <div id="et-chips" style="display:flex; flex-wrap:wrap; gap:6px; margin-bottom:8px;">
                                    @foreach ($allVars as $var)
                                        @php $chip = '{{'.$var.'}}'; @endphp
                                        <button type="button" data-insert="{{ $chip }}"
                                                style="font-size:11px; color:#555; background:#F9FAFB; border:1px solid #ddd; border-radius:9999px; padding:3px 10px; cursor:pointer;"
                                                onmouseover="this.style.borderColor='#26222f'" onmouseout="this.style.borderColor='#ddd'">
                                            {{ $chip }}
                                        </button>
                                    @endforeach
                                </div>
                                {{-- Rich text editor (Quill) — format terbatas ke yang lolos
                                     sanitasi clean_html; nilai asli dikirim via textarea tersembunyi. --}}
                                <div id="et-body-editor" data-email-editor
                                     style="border:1px solid #ddd; border-radius:8px; background:#fff;"></div>
                                <textarea id="et-body" name="body" hidden>{{ $body }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-top:16px;">
                        <div style="display:flex; gap:8px; flex-wrap:wrap;">
                            <button type="submit" style="background:#26222f; color:#fff; border:none; border-radius:9999px; padding:10px 20px; font-size:13.5px; font-weight:600; cursor:pointer;">
                                {{ $template ? 'Simpan Perubahan' : 'Aktifkan Kustomisasi' }}
                            </button>
                            @if ($template)
                                {{-- form attr (bukan nested form): form di dalam form diabaikan browser,
                                     tombolnya malah ikut submit form utama. --}}
                                <button type="submit" form="test-send-form" style="border:1px solid #ddd; background:#fff; color:#555; border-radius:9999px; padding:10px 20px; font-size:13.5px; font-weight:500; cursor:pointer;">
                                    <i class="bi bi-send"></i> Kirim Uji ke Email Kamu
                                </button>
                            @endif
                        </div>
                        @if ($template)
                            <button type="submit" form="delete-template-{{ $template->id }}"
                                    style="border:1px solid #F3C4C4; background:#FFF5F5; color:#9E2B25; border-radius:9999px; padding:10px 20px; font-size:13.5px; font-weight:500; cursor:pointer;">
                                Hapus Kustomisasi
                            </button>
                        @endif
                    </div>
                </form>
                @if ($template)
                    <form id="test-send-form" method="POST" action="{{ route('office.email-templates.test-send', $template) }}" style="display:none;">
                        @csrf
                    </form>
                    <form id="delete-template-{{ $template->id }}" method="POST" action="{{ route('office.email-templates.destroy', $template) }}" style="display:none;">
                        @csrf @method('DELETE')
                    </form>
                @endif
            </div>

            {{-- ── Preview email utuh ── --}}
            <div style="background:#fff; border:1px solid #ddd; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05); margin-top:24px;">
                <div style="padding:12px 20px; border-bottom:1px solid #F9FAFB; display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap;">
                    <div>
                        <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Pratinjau</h2>
                        <p style="margin:2px 0 0; font-size:12.5px; color:#757575;">Seperti yang diterima pelanggan — diperbarui otomatis saat kamu mengetik.</p>
                    </div>
                    <button type="button" id="et-preview-refresh"
                            style="border:1px solid #ddd; background:#fff; color:#555; border-radius:9999px; padding:5px 14px; font-size:12px; font-weight:500; cursor:pointer;">
                        <i class="bi bi-arrow-clockwise"></i> Perbarui
                    </button>
                </div>
                <div style="background:#F9FAFB; padding:16px; position:relative;">
                    <div style="background:#fff; border:1px solid #ddd; border-radius:12px; overflow:hidden; max-width:640px; margin:0 auto;">
                        <iframe id="et-preview" title="Pratinjau email" style="width:100%; height:560px; border:none; background:#fff; display:block;"></iframe>
                    </div>
                    <span id="et-preview-loading" style="position:absolute; inset:16px; display:flex; align-items:center; justify-content:center; font-size:13px; color:#757575; background:#F9FAFB; pointer-events:none;">
                        Merender pratinjau…
                    </span>
                </div>
                <p style="margin:0; padding:10px 20px; border-top:1px solid #F9FAFB; font-size:12px; color:#757575;">
                    Subjek + isi dari editor dirender dengan data contoh ({!! $noOrderChip !!} = MER-XXXX-0001, dst) tanpa perlu simpan dulu.
                </p>
            </div>
        </div>

        {{-- ── Kolom kanan: daftar tipe email (bergrup ala WooCommerce) — tingginya menyamai batas bawah kartu kiri ── --}}
        <div id="et-side" class="et-side" style="display:flex; flex-direction:column; min-height:0; background:#fff; border:1px solid #ddd; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
            <div style="padding:14px 16px; border-bottom:1px solid #F9FAFB;">
                <h2 style="margin:0; font-size:14px; font-weight:600; color:#26222f;">Tipe Email</h2>
                <p style="margin:2px 0 0; font-size:12.5px; color:#757575;">Klik tipe untuk menyunting.</p>
            </div>
            @php $lastGroup = null; @endphp
            <ul class="et-list" style="list-style:none; margin:0; padding:0; flex:1; min-height:0; overflow-y:auto;">
                @foreach ($items as $code => $item)
                    @if ($item['group'] !== $lastGroup)
                        @php $lastGroup = $item['group']; @endphp
                        <li style="background:#F9FAFB; padding:8px 16px 4px; position:sticky; top:0;">
                            <p style="margin:0; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.08em; color:#757575;">{{ $item['group'] }}</p>
                        </li>
                    @endif
                    @php
                        $t = $item['template'];
                        $status = $t
                            ? ($t->is_active ? ['Kustom aktif', '#E8F5E9', '#167A3D'] : ['Kustom nonaktif', '#F9FAFB', '#757575'])
                            : ['Pakai bawaan', '#F9FAFB', '#757575'];
                    @endphp
                    <li style="border-bottom:1px solid #F9FAFB; {{ $code === $selected ? 'box-shadow:inset 3px 0 0 #26222f; background:#F9FAFB;' : '' }}">
                        <a href="{{ route('office.email-templates.index', ['code' => $code]) }}"
                           style="display:block; padding:12px 16px; text-decoration:none;"
                           {{ $code === $selected ? '' : 'onmouseover="this.style.background=\'#F9FAFB\'" onmouseout="this.style.background=\'transparent\'"' }}>
                            <span style="display:block; font-size:13px; font-weight:600; color:{{ $code === $selected ? '#26222f' : '#555' }};">
                                {{ $item['label'] }}
                            </span>
                            <span style="display:block; margin-top:4px; font-size:11.5px; color:#757575; line-height:1.45;">
                                {{ $item['description'] }}
                            </span>
                            <span style="display:inline-block; margin-top:6px; font-size:11px; font-weight:600; background:{{ $status[1] }}; color:{{ $status[2] }}; border-radius:9999px; padding:2px 8px;">
                                {{ $status[0] }}
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>

    </div>
</div>

<script>
(function () {
    // Isi email kini dirender Quill (#et-body-editor); nilai tetap dibaca dari
    // textarea #et-body yang disinkron modul email-editor.js.
    var body = document.getElementById('et-body');
    if (!body) return;

    // Kartu Tipe Email: tingginya disamakan dengan kolom kiri (editor + pratinjau).
    var leftCol = document.getElementById('et-left');
    var sideCard = document.getElementById('et-side');
    function fitSide() {
        if (!leftCol || !sideCard) return;
        sideCard.style.maxHeight = window.innerWidth <= 960 ? '' : leftCol.offsetHeight + 'px';
    }
    fitSide();
    window.addEventListener('resize', fitSide);
    window.addEventListener('load', fitSide);

    // Chip placeholder: penanganannya di modul email-editor.js (insert di
    // posisi kursor Quill). Blok ini hanya memicu pratinjau ulang.
    document.querySelectorAll('#et-chips [data-insert]').forEach(function (chip) {
        chip.addEventListener('click', function () { schedulePreview(); });
    });

    var frame = document.getElementById('et-preview');
    var token = '{{ csrf_token() }}';

    function renderPreview() {
        fetch('{{ route('office.email-templates.preview-live') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'text/html',
                'X-CSRF-TOKEN': token
            },
            body: JSON.stringify({
                subject: document.getElementById('et-subject').value || '(tanpa subjek)',
                body: body.value || '',
                code: '{{ $selected }}'
            })
        })
            .then(function (r) { return r.ok ? r.text() : Promise.reject(r.status); })
            .then(function (html) {
                frame.setAttribute('srcdoc', html);
                var loading = document.getElementById('et-preview-loading');
                if (loading) loading.style.display = 'none';
            })
            .catch(function (status) {
                // Jangan diamkan loader selamanya (umpan pemilik 11 Des: "kenapa
                // ngerender mulu"): kalau endpoint gagal, tunjukkan pesan jelas.
                var loading = document.getElementById('et-preview-loading');
                if (loading) loading.textContent = status === 419
                    ? 'Pratinjau kedaluwarsa — muat ulang halaman (F5).'
                    : 'Pratinjau gagal dirender — cek log aplikasi.';
            });
    }

    var timer = null;
    function schedulePreview() {
        if (timer) clearTimeout(timer);
        timer = setTimeout(renderPreview, 600);
    }

    document.getElementById('et-preview-refresh').addEventListener('click', renderPreview);
    // Modul email-editor.js men-dispatch 'input' di textarea setiap Quill berubah.
    body.addEventListener('input', schedulePreview);
    document.getElementById('et-subject').addEventListener('input', schedulePreview);

    renderPreview();
})();
</script>
@endsection
