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
    /* Layout 2 kolom hanya di layar lega; di HP editor dulu, daftar tipe menyusul tanpa scroll internal. */
    @media (max-width: 960px) {
        .et-grid { grid-template-columns: minmax(0, 1fr) !important; }
        .et-list { max-height: none !important; overflow: visible !important; }
    }
</style>
<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; margin-bottom:20px;">
        <div>
            <h1 style="margin:0; font-size:24px; font-weight:700; color:#26222f;">Template Email</h1>
            <p style="margin:4px 0 0; font-size:14px; color:#757575;">Pilih tipe email di daftar, sunting subjek &amp; isinya, lalu cek pratinjau email utuh di bawah.</p>
        </div>
    </div>

    @if (session('status'))
        <div style="background:#E8F5E9; border:1px solid #C8E6C9; color:#167A3D; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13px;">
            {{ session('status') }}
        </div>
    @endif

    <div class="et-grid" style="display:grid; grid-template-columns:minmax(0,1fr) minmax(320px,400px); gap:24px; align-items:start;">

        {{-- ── Kolom kiri: editor ── --}}
        <div>
            <div style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB; display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
                    <div>
                        <h2 style="margin:0; font-size:16px; font-weight:600; color:#26222f;">
                            {{ $items[$selected]['label'] }}
                        </h2>
                        <p style="margin:2px 0 0; font-size:13px; color:#757575;">{{ $items[$selected]['description'] }}</p>
                    </div>
                    <span style="font-family:'Roboto Mono',monospace; font-size:11px; color:#757575; background:#F9FAFB; border:1px solid #F9FAFB; border-radius:9999px; padding:3px 10px;">{{ $selected }}</span>
                </div>

                <form method="POST" action="{{ $action }}" style="padding:20px;">
                    @csrf
                    @if ($template) @method('PUT') @endif
                    <input type="hidden" name="code" value="{{ $selected }}">

                    @if ($errors->any())
                        <div style="background:#FFF5F5; border:1px solid #F3C4C4; color:#991B1B; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13px;">
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <div style="display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end; margin-bottom:16px;">
                        <div style="flex:1; min-width:260px;">
                            <label for="et-subject" style="display:block; font-size:13px; font-weight:500; color:#555; margin-bottom:6px;">Subjek <span style="color:#9E2B25;">*</span></label>
                            <input id="et-subject" type="text" name="subject" value="{{ $subject }}" required
                                   placeholder="cth: Pesanan @{{no_order}} diterima"
                                   style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                        </div>
                        <label style="display:flex; align-items:center; gap:8px; font-size:14px; color:#555; padding:0 0 8px; cursor:pointer;">
                            <input type="checkbox" name="is_active" value="1" @checked($active) style="accent-color:#26222f; width:16px; height:16px;">
                            Aktif <span style="font-size:12px; color:#757575;">(nonaktif = email pakai format bawaan)</span>
                        </label>
                    </div>

                    <div style="margin-bottom:8px;">
                        <label for="et-body" style="display:block; font-size:13px; font-weight:500; color:#555; margin-bottom:6px;">Isi Email <span style="color:#9E2B25;">*</span></label>
                        <p style="margin:0 0 8px; font-size:12px; color:#757575;">
                            Bisa teks biasa (tiap baris jadi paragraf) atau HTML lengkap. Klik chip di bawah untuk menyisipkan variabel ke posisi kursor.
                        </p>
                        <div id="et-chips" style="display:flex; flex-wrap:wrap; gap:6px; margin-bottom:8px;">
                            @foreach ($allVars as $var)
                                @php $chip = '{{'.$var.'}}'; @endphp
                                <button type="button" data-insert="{{ $chip }}"
                                        style="font-family:'Roboto Mono',monospace; font-size:11px; color:#555; background:#F9FAFB; border:1px solid #ddd; border-radius:9999px; padding:3px 10px; cursor:pointer;"
                                        onmouseover="this.style.borderColor='#26222f'" onmouseout="this.style.borderColor='#ddd'">
                                    {{ $chip }}
                                </button>
                            @endforeach
                        </div>
                        <textarea id="et-body" name="body" rows="12" required
                                  style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:13px; line-height:1.6; font-family:'Roboto Mono',monospace; box-sizing:border-box; resize:vertical;">{{ $body }}</textarea>
                    </div>

                    <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-top:16px;">
                        <div style="display:flex; gap:8px; flex-wrap:wrap;">
                            <button type="submit" style="background:#26222f; color:#fff; border:none; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">
                                {{ $template ? 'Simpan Perubahan' : 'Aktifkan Kustomisasi' }}
                            </button>
                            @if ($template)
                                {{-- form attr (bukan nested form): form di dalam form diabaikan browser,
                                     tombolnya malah ikut submit form utama. --}}
                                <button type="submit" form="test-send-form" style="border:1px solid #ddd; background:#fff; color:#555; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:500; cursor:pointer;">
                                    <i class="bi bi-send"></i> Kirim Uji ke Email Kamu
                                </button>
                            @endif
                        </div>
                        @if ($template)
                            <button type="submit" form="delete-template-{{ $template->id }}"
                                    style="border:1px solid #F3C4C4; background:#FFF5F5; color:#9E2B25; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:500; cursor:pointer;">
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
            <div style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05); margin-top:24px;">
                <div style="padding:12px 20px; border-bottom:1px solid #F9FAFB; display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap;">
                    <h2 style="margin:0; font-size:14px; font-weight:600; color:#26222f;">Pratinjau — seperti yang diterima pelanggan</h2>
                    <button type="button" id="et-preview-refresh"
                            style="border:1px solid #ddd; background:#fff; color:#555; border-radius:8px; padding:5px 12px; font-size:12px; font-weight:500; cursor:pointer;">
                        <i class="bi bi-arrow-clockwise"></i> Perbarui
                    </button>
                </div>
                <div style="background:#F8F9FA; padding:16px;">
                    <iframe id="et-preview" title="Pratinjau email" style="width:100%; height:560px; border:none; background:transparent; display:block;"></iframe>
                </div>
                <p style="margin:0; padding:10px 20px; border-top:1px solid #F9FAFB; font-size:12px; color:#757575;">
                    Subjek + isi dari editor dirender dengan data contoh ({!! $noOrderChip !!} = MER-XXXX-0001, dst) tanpa perlu simpan dulu.
                </p>
            </div>
        </div>

        {{-- ── Kolom kanan: daftar tipe email (bergrup ala WooCommerce) ── --}}
        <div style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
            <div style="padding:14px 16px; border-bottom:1px solid #F9FAFB;">
                <h2 style="margin:0; font-size:14px; font-weight:600; color:#26222f;">Tipe Email</h2>
            </div>
            @php $lastGroup = null; @endphp
            <ul class="et-list" style="list-style:none; margin:0; padding:0; max-height:calc(100vh - 140px); overflow-y:auto;">
                @foreach ($items as $code => $item)
                    @if ($item['group'] !== $lastGroup)
                        @php $lastGroup = $item['group']; @endphp
                        <li style="background:#F9FAFB; padding:8px 16px 4px; position:sticky; top:0;">
                            <p style="margin:0; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:#757575;">{{ $item['group'] }}</p>
                        </li>
                    @endif
                    @php
                        $t = $item['template'];
                        $status = $t
                            ? ($t->is_active ? ['Kustom aktif', '#E8F5E9', '#167A3D'] : ['Nonaktif — default', '#F9FAFB', '#757575'])
                            : ['Pakai default', '#F9FAFB', '#757575'];
                    @endphp
                    <li style="border-bottom:1px solid #F9FAFB; {{ $code === $selected ? 'border:1px solid #26222f;' : '' }}">
                        <a href="{{ route('office.email-templates.index', ['code' => $code]) }}"
                           style="display:block; padding:12px 16px; text-decoration:none; {{ $code === $selected ? 'background:#F9FAFB;' : '' }}"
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
    var body = document.getElementById('et-body');
    if (!body) return;

    // Chip placeholder: sisip di posisi kursor.
    document.querySelectorAll('#et-chips [data-insert]').forEach(function (chip) {
        chip.addEventListener('click', function () {
            var text = chip.dataset.insert;
            var start = body.selectionStart || body.value.length;
            var end = body.selectionEnd || body.value.length;
            body.value = body.value.slice(0, start) + text + body.value.slice(end);
            body.selectionStart = body.selectionEnd = start + text.length;
            body.focus();
            schedulePreview();
        });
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
                body: body.value || ''
            })
        })
            .then(function (r) { return r.ok ? r.text() : Promise.reject(r.status); })
            .then(function (html) {
                frame.setAttribute('srcdoc', html);
            })
            .catch(function () { /* offline sementara: pratinjau lama tetap tampil */ });
    }

    var timer = null;
    function schedulePreview() {
        if (timer) clearTimeout(timer);
        timer = setTimeout(renderPreview, 600);
    }

    document.getElementById('et-preview-refresh').addEventListener('click', renderPreview);
    body.addEventListener('input', schedulePreview);
    document.getElementById('et-subject').addEventListener('input', schedulePreview);

    renderPreview();
})();
</script>
@endsection
