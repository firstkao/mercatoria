@extends('admin.layouts.admin')

@section('title', 'Metode Pembayaran')

@section('content')
<style>
    /* Bahasa halaman Tag/Developer/Game/Merch Cat: baris label kiri + kontrol kanan, sub-blok abu */
    .dv-sub { background:#F9FAFB; border:1px solid #F9FAFB; border-radius:12px; padding:16px 20px; }
    .dv-hint { margin:4px 0 0; font-size:12px; color:#757575; }
    .dv-grid { display:grid; grid-template-columns:150px minmax(0,1fr) minmax(0,1fr); gap:20px 28px; }
    .dv-col { display:flex; flex-direction:column; gap:18px; min-width:0; }
    .dv-col > div > label, .dv-col > div > span,
    .dv-col > div > div > label, .dv-col > div > div > span { display:block; font-size:13.5px; color:#555; margin-bottom:6px; line-height:1.4; }
    .dv-grid input[type=text], .dv-grid select { width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box; background:#fff; }
    .dv-row { display:grid; grid-template-columns:minmax(140px,190px) minmax(0,1fr); gap:8px 20px; align-items:center; }
    .dv-row > label, .dv-row > span { font-size:13.5px; color:#555; line-height:1.4; }
    .dv-row input[type=text] { width:100%; max-width:300px; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box; }
    @media (max-width:900px) { .dv-grid { grid-template-columns:minmax(0,1fr); } }
    @media (max-width:640px) {
        .dv-row { grid-template-columns:minmax(0,1fr); gap:6px; }
        .dv-row input[type=text] { max-width:none; }
    }

    .pm-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; height:38px; padding:0 20px;
              border-radius:9999px; font-size:14px; font-weight:600; cursor:pointer; }
    .pm-btn-primary { background:#26222f; color:#fff; border:1px solid #26222f; }
    .pm-btn-primary:hover { background:#3F3A4A; border-color:#3F3A4A; }
    .pm-btn-primary:disabled { opacity:.5; cursor:default; }
    .pm-btn-danger { background:#FFF5F5; color:#9E2B25; border:1px solid #F3C4C4; font-size:13px; font-weight:600; }
    .pm-btn-danger:hover { border-color:#9E2B25; }

    /* Toggle status baris — desain identik dev-toggle (developers) & gm-switch (games) */
    .pm-toggle { position:relative; display:inline-flex; align-items:center; cursor:pointer; }
    .pm-toggle input { position:absolute; opacity:0; width:0; height:0; }
    .pm-toggle-track { width:40px; height:22px; border-radius:9999px; background:#ddd; transition:background .15s; display:inline-block; }
    .pm-toggle input:checked + .pm-toggle-track { background:#26222f; }
    .pm-toggle-knob { position:absolute; left:3px; top:3px; width:16px; height:16px; border-radius:50%; background:#fff; box-shadow:0 1px 2px rgba(0,0,0,0.2); transition:transform .15s; }
    .pm-toggle input:checked ~ .pm-toggle-knob { transform:translateX(18px); }
    .pm-toggle input:focus-visible + .pm-toggle-track { outline:2px solid #26222f; outline-offset:2px; }
</style>
@php
    $stats = [
        'total' => $methods->count(),
        'active' => $methods->where('is_active', true)->count(),
        'inactive' => $methods->where('is_active', false)->count(),
    ];
@endphp

<div class="p-4 sm:p-6 lg:p-8">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Metode Pembayaran</h1>
            <p style="margin:4px 0 0; font-size:13px; color:#757575;">Kelola metode pembayaran yang tersedia di checkout.</p>
        </div>
        <div style="display:flex; gap:8px;">
            <span style="background:#E8F5E9; color:#167A3D; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">{{ $stats['active'] }} Aktif</span>
            @if ($stats['inactive'] > 0)
                <span style="background:#F9FAFB; color:#757575; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">{{ $stats['inactive'] }} Nonaktif</span>
            @endif
        </div>
    </div>

    {{-- Form Tambah --}}
    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
            <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Tambah Metode Bayar</h2>
            <p style="margin:4px 0 0; font-size:12px; color:#757575;">Pilih tipe dulu — kolom detail mengikuti tipe yang dipilih.</p>
        </div>

        <form method="POST" action="{{ route('office.payment-methods.store') }}" enctype="multipart/form-data" style="padding:20px;">
            @csrf

            @if ($errors->any())
                <div style="background:#FFF5F5; border:1px solid #F3C4C4; color:#9E2B25; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13px;">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <div class="dv-sub dv-grid">
                <div class="dv-col">
                    <div>
                        <label for="pm-type-select">Tipe</label>
                        <select name="type" id="pm-type-select">
                            <option value="bank_transfer" @selected(old('type') === 'bank_transfer')>Bank Transfer</option>
                            <option value="qris" @selected(old('type') === 'qris')>QR Code</option>
                            <option value="e_wallet" @selected(old('type') === 'e_wallet')>E-Wallet</option>
                        </select>
                    </div>
                    <div>
                        <span>Status</span>
                        <div style="display:flex; align-items:center; gap:10px;">
                            <label class="pm-toggle">
                                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))>
                                <span class="pm-toggle-track"></span>
                                <span class="pm-toggle-knob"></span>
                            </label>
                            <span>Aktif</span>
                        </div>
                    </div>
                </div>
                <div class="dv-col">
                    <div>
                        <label for="pm-code-input">Kode <span style="color:#9E2B25;">*</span></label>
                        <input type="text" name="code" id="pm-code-input" required value="{{ old('code') }}" placeholder="cth: bca"
                               style="font-size:13px; font-family:'Roboto Mono',monospace;">
                    </div>
                    <div>
                        <label for="pm-name-input">Nama <span style="color:#9E2B25;">*</span></label>
                        <input type="text" name="name" id="pm-name-input" required value="{{ old('name') }}" placeholder="cth: Bank BCA">
                    </div>
                </div>
                <div class="dv-col">
                    {{-- Detail kondisional mengikuti tipe --}}
                    <div id="pm-bank-fields">
                        <div>
                            <label for="pm-bank-name-input">Nama Bank</label>
                            <input type="text" name="bank_name" id="pm-bank-name-input" value="{{ old('bank_name') }}" placeholder="cth: BCA">
                        </div>
                        <div>
                            <label for="pm-account-number-input">No. Rekening</label>
                            <input type="text" name="account_number" id="pm-account-number-input" value="{{ old('account_number') }}" placeholder="cth: 1234567890"
                                   inputmode="numeric" oninput="this.value=this.value.replace(/[^0-9]/g,'')">
                        </div>
                        <div>
                            <label for="pm-account-name-input">Nama Pemilik</label>
                            <input type="text" name="account_name" id="pm-account-name-input" value="{{ old('account_name') }}" placeholder="cth: PT Example Indonesia">
                        </div>
                    </div>
                    <div id="pm-qr-fields" style="display:none;">
                        <div>
                            <span>QR</span>
                            <div data-up data-label-new="Upload QR" data-label-change="Ganti QR">
                                <div class="pf-up-frame" data-up-frame style="width:120px; aspect-ratio:1; border:1px dashed #ddd; border-radius:12px; display:flex; align-items:center; justify-content:center; background:#fff; color:#757575; text-align:center; font-size:12px;">
                                    <span>Belum ada QR<br>Seret &amp; lepas di sini</span>
                                </div>
                                <label style="display:block; margin-top:10px; width:120px; border:1px solid #ddd; background:#fff; padding:8px; border-radius:9999px; font-size:13px; text-align:center; cursor:pointer;">
                                    <span data-up-label>Upload QR</span>
                                    <input type="file" name="qr_image_path" accept=".jpg,.jpeg,.png,.webp" data-up-input hidden>
                                </label>
                                <p data-up-err hidden style="margin:6px 0 0; max-width:160px; font-size:12px; color:#9E2B25;"></p>
                                <p class="dv-hint">JPG, PNG, atau WebP · maks 2 MB.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="dv-row" style="margin-top:14px;">
                <label for="pm-instructions-input">Instruksi</label>
                <div>
                    <input type="text" name="instructions" id="pm-instructions-input" value="{{ old('instructions') }}" placeholder="cth: Transfer sesuai nominal yang tertera."
                           style="max-width:640px;">
                </div>
            </div>

            <div style="margin-top:16px;">
                <button type="submit" class="pm-btn pm-btn-primary">
                    <i class="bi bi-plus-lg"></i>Tambah
                </button>
            </div>
        </form>
    </div>

    {{-- Tabel --}}
    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid #F9FAFB; flex-wrap:wrap; gap:12px;">
            <div style="display:flex; align-items:center; gap:12px;">
                <label style="display:flex; align-items:center; gap:6px; font-size:14px; color:#555;">
                    <input type="checkbox" id="pm-select-all" style="accent-color:#26222f; width:16px; height:16px;">
                    Pilih Semua
                </label>
                <span id="pm-selected-info" style="font-size:13px; color:#757575;">0 terpilih</span>
            </div>
            <div style="display:flex; gap:8px;">
                <button type="button" id="pm-bulk-save" class="pm-btn pm-btn-primary" style="height:36px; padding:0 16px; font-size:13px;">
                    Simpan Perubahan
                </button>
                <button type="button" id="pm-bulk-delete" class="pm-btn pm-btn-danger" style="height:36px; padding:0 16px;">
                    Hapus Terpilih
                </button>
            </div>
        </div>

        @if ($methods->isNotEmpty())
            <div style="overflow-x:auto;">
                <table style="width:100%; font-size:14px; border-collapse:collapse;">
                    <thead>
                        <tr style="background:#F9FAFB; border-bottom:1px solid #F9FAFB;">
                            <th style="padding:12px 16px; width:40px;"></th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em; width:120px;">Kode</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em; width:170px;">Nama</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em; width:140px;">Tipe</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em; width:180px;">Detail</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Instruksi</th>
                            <th style="padding:12px 16px; text-align:center; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em; width:60px;">Aktif</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($methods as $method)
                            <tr data-pm-row data-type="{{ $method->type }}" style="border-bottom:1px solid #F9FAFB;">
                                <td style="padding:12px 16px; text-align:center;">
                                    <input type="checkbox" class="pm-checkbox" data-id="{{ $method->id }}" style="accent-color:#26222f; width:16px; height:16px;">
                                </td>
                                <td style="padding:12px 16px;">
                                    <input type="text" value="{{ $method->code }}" data-field="code" data-orig="{{ $method->code }}"
                                           style="width:100%; border:1px solid #ddd; border-radius:8px; padding:6px 10px; font-size:13px; font-family:'Roboto Mono',monospace;">
                                </td>
                                <td style="padding:12px 16px;">
                                    <input type="text" value="{{ $method->name }}" data-field="name" data-orig="{{ $method->name }}"
                                           style="width:100%; border:1px solid #ddd; border-radius:8px; padding:6px 10px; font-size:14px;">
                                </td>
                                <td style="padding:12px 16px;">
                                    <select data-field="type" data-orig="{{ $method->type }}" onchange="togglePmRowFields(this)"
                                            style="border:1px solid #ddd; border-radius:8px; padding:6px 8px; font-size:13px;">
                                        <option value="bank_transfer" @selected($method->type === 'bank_transfer')>Bank Transfer</option>
                                        <option value="qris" @selected($method->type === 'qris')>QR Code</option>
                                        <option value="e_wallet" @selected($method->type === 'e_wallet')>E-Wallet</option>
                                    </select>
                                </td>
                                <td style="padding:12px 16px;" class="pm-detail-cell">
                                    @if ($method->type === 'bank_transfer')
                                        <div style="display:flex; flex-direction:column; gap:4px;">
                                            <input type="text" value="{{ $method->bank_name }}" data-field="bank_name" data-orig="{{ $method->bank_name }}" placeholder="Nama Bank"
                                                   style="width:100%; border:1px solid #ddd; border-radius:8px; padding:4px 8px; font-size:12px;">
                                            <input type="text" value="{{ $method->account_number }}" data-field="account_number" data-orig="{{ $method->account_number }}" placeholder="No. Rekening"
                                                   inputmode="numeric" oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                                                   style="width:100%; border:1px solid #ddd; border-radius:8px; padding:4px 8px; font-size:12px;">
                                            <input type="text" value="{{ $method->account_name }}" data-field="account_name" data-orig="{{ $method->account_name }}" placeholder="Nama Pemilik"
                                                   style="width:100%; border:1px solid #ddd; border-radius:8px; padding:4px 8px; font-size:12px;">
                                        </div>
                                    @else
                                        <div data-up data-label-change="Ganti QR" style="display:inline-block;">
                                            <label for="pm-qr-{{ $method->id }}" data-up-frame title="Klik atau seret gambar ke sini untuk ganti QR"
                                                   style="width:44px; height:44px; border:1px dashed #ddd; border-radius:8px; background:#F9FAFB; display:flex; align-items:center; justify-content:center; overflow:hidden; cursor:pointer;">
                                                @if ($method->qr_image_path)
                                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($method->qr_image_path) }}" alt="QR" style="width:100%; height:100%; object-fit:cover;">
                                                @else
                                                    <i class="bi bi-qr-code" style="color:#757575; font-size:18px;"></i>
                                                @endif
                                            </label>
                                            <input type="file" id="pm-qr-{{ $method->id }}" data-field="qr_image_path" accept=".jpg,.jpeg,.png,.webp" style="display:none;" class="pm-row-qr-input" data-up-input>
                                            <p data-up-err hidden style="margin:4px 0 0; max-width:44px; font-size:11px; color:#9E2B25;"></p>
                                        </div>
                                    @endif
                                </td>
                                <td style="padding:12px 16px;">
                                    <input type="text" value="{{ $method->instructions }}" data-field="instructions" data-orig="{{ $method->instructions }}" placeholder="Instruksi..."
                                           style="width:100%; border:1px solid #ddd; border-radius:8px; padding:6px 10px; font-size:13px;">
                                </td>
                                <td style="padding:12px 16px; text-align:center;">
                                    <label class="pm-toggle" title="Aktif / Nonaktif">
                                        <input type="checkbox" data-field="is_active" data-orig="{{ $method->is_active ? '1' : '0' }}"
                                               @checked($method->is_active)>
                                        <span class="pm-toggle-track"></span>
                                        <span class="pm-toggle-knob"></span>
                                    </label>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div style="padding:16px 20px; border-top:1px solid #F9FAFB; display:flex; justify-content:space-between; align-items:center;">
                <p style="margin:0; font-size:13px; color:#757575;"><strong style="color:#26222f;">{{ $methods->count() }}</strong> metode bayar</p>
                <p style="margin:0; font-size:12px; color:#757575;">Edit langsung di baris → Simpan Perubahan</p>
            </div>
        @else
            <div style="padding:48px 20px; text-align:center; color:#757575;">
                <i class="bi bi-credit-card" style="font-size:40px; display:block; margin-bottom:8px; color:#ddd;"></i>
                <p style="margin:0; font-size:14px;">Belum ada metode bayar</p>
            </div>
        @endif
    </div>

    <div style="margin-top:20px; background:#F9FAFB; border:1px solid #ddd; border-radius:12px; padding:16px; font-size:13px; color:#757575;">
        <i class="bi bi-info-circle" style="color:#26222f; margin-right:6px;"></i>
        Metode bayar tampil di halaman checkout. <strong>Bank Transfer</strong> butuh data rekening, <strong>QR Code</strong> butuh gambar QR.
    </div>

</div>

{{-- Modal --}}
<div id="pm-modal" style="position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,0.4); display:none; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:16px; padding:28px; width:380px; box-shadow:0 25px 50px rgba(0,0,0,0.15);">
        <div style="display:flex; align-items:center; gap:12px;">
            <div id="pm-modal-icon" style="width:44px; height:44px; border-radius:50%; display:flex; align-items:center; justify-content:center; background:#E8F5E9;"></div>
            <div>
                <p id="pm-modal-title" style="font-size:15px; font-weight:600; color:#26222f; margin:0;">Berhasil</p>
                <p id="pm-modal-text" style="font-size:13px; color:#757575; margin:4px 0 0;"></p>
            </div>
        </div>
        <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:8px;">
            <button id="pm-modal-cancel" style="display:none; padding:8px 18px; border-radius:9999px; border:1px solid #ddd; background:#fff; font-size:13px; font-weight:500; color:#555; cursor:pointer;">Batal</button>
            <button id="pm-modal-ok" style="padding:8px 18px; border-radius:9999px; border:none; background:#26222f; color:#fff; font-size:13px; font-weight:600; cursor:pointer;">Mengerti</button>
        </div>
    </div>
</div>

@php
    $pmCfg = ['csrf' => csrf_token(), 'baseUrl' => route('office.payment-methods.index')];
@endphp
<script type="application/json" id="pm-page-config">{!! json_encode($pmCfg) !!}</script>

<script>
(function () {
    var config = JSON.parse(document.getElementById('pm-page-config').textContent);

    var typeSelect = document.getElementById('pm-type-select');
    var bankFields = document.getElementById('pm-bank-fields');
    var qrFields = document.getElementById('pm-qr-fields');

    if (typeSelect) {
        typeSelect.addEventListener('change', function () {
            if (this.value === 'bank_transfer') {
                bankFields.style.display = '';
                qrFields.style.display = 'none';
            } else {
                bankFields.style.display = 'none';
                qrFields.style.display = '';
            }
        });
    }

    // ===== Kotak upload QR (selaras form produk) =====
    var OK_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    var MAX_BYTES = 2 * 1024 * 1024;
    function fmtSize(n) { return n >= 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB'; }

    function initUpBox(box) {
        if (box.getAttribute('data-up-init')) return;
        box.setAttribute('data-up-init', '1');
        var input = box.querySelector('[data-up-input]');
        var frame = box.querySelector('[data-up-frame]');
        var errEl = box.querySelector('[data-up-err]');
        var label = box.querySelector('[data-up-label]');
        var labelNew = box.getAttribute('data-label-new') || 'Upload QR';
        var labelChange = box.getAttribute('data-label-change') || labelNew;
        var hadImage = box.getAttribute('data-has-image') === '1';
        var original = frame.innerHTML;
        var objUrl = null;

        function showError(text) { if (errEl) { errEl.textContent = text; errEl.hidden = false; } }

        function reset() {
            input.value = '';
            if (objUrl) { URL.revokeObjectURL(objUrl); objUrl = null; }
            frame.innerHTML = original;
            if (errEl) errEl.hidden = true;
            if (label) label.textContent = hadImage ? labelChange : labelNew;
        }

        function choose(file) {
            if (errEl) errEl.hidden = true;
            if (!file) { reset(); return; }
            if (OK_TYPES.indexOf(file.type) === -1) { reset(); showError('Format harus JPG, PNG, atau WebP.'); return; }
            if (file.size > MAX_BYTES) { reset(); showError('Ukuran file ' + fmtSize(file.size) + ' melebihi batas 2 MB.'); return; }
            if (objUrl) URL.revokeObjectURL(objUrl);
            objUrl = URL.createObjectURL(file);
            frame.innerHTML = '';
            var img = document.createElement('img');
            img.src = objUrl;
            img.alt = '';
            img.style.maxWidth = '100%';
            img.style.maxHeight = '100%';
            img.style.objectFit = 'cover';
            frame.appendChild(img);
            if (label) label.textContent = labelChange;
        }

        input.addEventListener('change', function () { choose(input.files && input.files[0]); });

        ['dragenter', 'dragover'].forEach(function (ev) {
            frame.addEventListener(ev, function (e) { e.preventDefault(); frame.style.borderColor = '#26222f'; });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
            frame.addEventListener(ev, function (e) { e.preventDefault(); frame.style.borderColor = ''; });
        });
        frame.addEventListener('drop', function (e) {
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length) {
                input.files = e.dataTransfer.files;
                choose(input.files[0]);
            }
        });
    }

    document.querySelectorAll('[data-up]').forEach(initUpBox);

    window.togglePmRowFields = function (select) {
        var row = select.closest('[data-pm-row]');
        if (!row) return;
        var detailCell = row.querySelector('.pm-detail-cell');
        if (!detailCell) return;

        if (select.value === 'bank_transfer') {
            detailCell.innerHTML = '<div style="display:flex; flex-direction:column; gap:4px;">' +
                '<input type="text" data-field="bank_name" data-orig="" placeholder="Nama Bank" style="width:100%; border:1px solid #ddd; border-radius: 8px; padding:4px 8px; font-size:12px;">' +
                '<input type="text" data-field="account_number" data-orig="" placeholder="No. Rekening" style="width:100%; border:1px solid #ddd; border-radius: 8px; padding:4px 8px; font-size:12px;">' +
                '<input type="text" data-field="account_name" data-orig="" placeholder="Nama Pemilik" style="width:100%; border:1px solid #ddd; border-radius: 8px; padding:4px 8px; font-size:12px;">' +
                '</div>';
        } else {
            var cid = (row.querySelector('.pm-checkbox') || { getAttribute: function () { return ''; } }).getAttribute('data-id');
            detailCell.innerHTML = '<div data-up data-label-change="Ganti QR" style="display:inline-block;">' +
                '<label for="pm-qr-' + cid + '" data-up-frame title="Klik atau seret gambar ke sini untuk ganti QR" style="width:44px; height:44px; border:1px dashed #ddd; border-radius:8px; background:#F9FAFB; display:flex; align-items:center; justify-content:center; overflow:hidden; cursor:pointer;">' +
                '<i class="bi bi-qr-code" style="color:#757575; font-size:18px;"></i></label>' +
                '<input type="file" id="pm-qr-' + cid + '" data-field="qr_image_path" accept=".jpg,.jpeg,.png,.webp" style="display:none;" class="pm-row-qr-input" data-up-input>' +
                '<p data-up-err hidden style="margin:4px 0 0; max-width:44px; font-size:11px; color:#9E2B25;"></p>' +
                '</div>';
            var newBox = detailCell.querySelector('[data-up]');
            if (newBox) initUpBox(newBox);
        }
    };

    var modalEl = document.getElementById('pm-modal');
    var modalIcon = document.getElementById('pm-modal-icon');
    var modalTitle = document.getElementById('pm-modal-title');
    var modalText = document.getElementById('pm-modal-text');
    var modalOk = document.getElementById('pm-modal-ok');
    var modalCancel = document.getElementById('pm-modal-cancel');

    function showPmModal(type, title, text, onOk, showCancel) {
        if (type === 'success') {
            modalIcon.style.background = '#E8F5E9';
            modalIcon.innerHTML = '<i class="bi bi-check-lg" style="font-size:1.3rem;color:#167A3D;"></i>';
        } else if (type === 'error') {
            modalIcon.style.background = '#FFF5F5';
            modalIcon.innerHTML = '<i class="bi bi-x-lg" style="font-size:1.15rem;color:#9E2B25;"></i>';
        } else {
            modalIcon.style.background = '#FFFBEB';
            modalIcon.innerHTML = '<i class="bi bi-info-lg" style="font-size:1.15rem;color:#92400E;"></i>';
        }
        modalTitle.textContent = title;
        modalText.textContent = text;
        if (showCancel) {
            modalCancel.style.display = 'inline-block';
            modalOk.textContent = 'Ya, Hapus';
            modalOk.style.background = '#9E2B25';
        } else {
            modalCancel.style.display = 'none';
            modalOk.textContent = 'Mengerti';
            modalOk.style.background = '#26222f';
        }
        modalOk.onclick = function () { closePmModal(); if (onOk) onOk(); };
        modalCancel.onclick = function () { closePmModal(); };
        modalEl.style.display = 'flex';
    }
    window.closePmModal = function () { modalEl.style.display = 'none'; };

    var selectAll = document.getElementById('pm-select-all');
    var info = document.getElementById('pm-selected-info');

    function clearSelections() {
        document.querySelectorAll('.pm-checkbox').forEach(function (cb) { cb.checked = false; });
        if (selectAll) selectAll.checked = false;
        if (info) info.textContent = '0 terpilih';
    }
    function updateCounter() {
        if (!info) return;
        info.textContent = document.querySelectorAll('.pm-checkbox:checked').length + ' terpilih';
    }
    if (selectAll) {
        selectAll.addEventListener('change', function () {
            document.querySelectorAll('.pm-checkbox').forEach(function (cb) { cb.checked = selectAll.checked; });
            updateCounter();
        });
    }
    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('pm-checkbox')) updateCounter();
    });

    var saveBtn = document.getElementById('pm-bulk-save');
    if (saveBtn) {
        saveBtn.addEventListener('click', function () {
            var rows = document.querySelectorAll('[data-pm-row]');
            var pending = [];
            rows.forEach(function (row) {
                var fields = {}; var changed = false;
                row.querySelectorAll('[data-field]').forEach(function (el) {
                    if (el.type === 'file') { if (el.files && el.files.length) changed = true; return; }
                    var val = el.type === 'checkbox' ? (el.checked ? '1' : '0') : el.value;
                    if (val !== el.getAttribute('data-orig')) changed = true;
                    fields[el.getAttribute('data-field')] = val;
                });
                if (changed) {
                    pending.push({ row: row, id: row.querySelector('.pm-checkbox').getAttribute('data-id'), fields: fields });
                }
            });
            if (!pending.length) { showPmModal('info', 'Tidak ada perubahan', 'Semua data masih sama.'); return; }

            saveBtn.disabled = true;
            saveBtn.textContent = 'Menyimpan...';
            var done = 0, success = 0, fail = 0;

            pending.forEach(function (item) {
                var form = new FormData();
                form.append('_token', config.csrf);
                form.append('_method', 'PUT');
                form.append('code', item.fields.code || '');
                form.append('name', item.fields.name || '');
                form.append('type', item.fields.type || 'bank_transfer');
                form.append('bank_name', item.fields.bank_name || '');
                form.append('account_number', item.fields.account_number || '');
                form.append('account_name', item.fields.account_name || '');
                form.append('instructions', item.fields.instructions || '');
                form.append('is_active', item.fields.is_active || '0');
                var qrInput = item.row.querySelector('.pm-row-qr-input');
                if (qrInput && qrInput.files && qrInput.files.length) form.append('qr_image_path', qrInput.files[0]);

                fetch(config.baseUrl + '/' + item.id, { method: 'POST', body: form, headers: { 'X-CSRF-TOKEN': config.csrf } })
                .then(function (r) {
                    if (r.ok) {
                        success++;
                        item.row.querySelectorAll('[data-field]').forEach(function (el) {
                            if (el.type === 'file') { el.value = ''; return; }
                            el.setAttribute('data-orig', el.type === 'checkbox' ? (el.checked ? '1' : '0') : el.value);
                        });
                    } else fail++;
                })
                .catch(function () { fail++; })
                .finally(function () {
                    done++;
                    if (done === pending.length) {
                        saveBtn.disabled = false;
                        saveBtn.textContent = 'Simpan Perubahan';
                        clearSelections();
                        if (fail === 0) showPmModal('success', 'Berhasil disimpan', success + ' metode bayar berhasil diperbarui.');
                        else if (success === 0) showPmModal('error', 'Gagal menyimpan', 'Semua gagal disimpan.');
                        else showPmModal('info', 'Sebagian berhasil', success + ' berhasil, ' + fail + ' gagal.');
                    }
                });
            });
        });
    }

    var delBtn = document.getElementById('pm-bulk-delete');
    if (delBtn) {
        delBtn.addEventListener('click', function () {
            var checked = document.querySelectorAll('.pm-checkbox:checked');
            if (!checked.length) { showPmModal('info', 'Belum ada yang dipilih', 'Centang metode bayar yang mau dihapus.'); return; }

            showPmModal('info', 'Konfirmasi hapus', 'Hapus ' + checked.length + ' metode bayar terpilih?', function () {
                delBtn.disabled = true;
                var done = 0, deleted = 0, rejected = 0;
                checked.forEach(function (cb) {
                    var form = new FormData();
                    form.append('_token', config.csrf);
                    form.append('_method', 'DELETE');
                    fetch(config.baseUrl + '/' + cb.getAttribute('data-id'), { method: 'POST', body: form, headers: { 'X-CSRF-TOKEN': config.csrf } })
                    .then(function (r) {
                        if (r.ok) { deleted++; var tr = cb.closest('[data-pm-row]'); if (tr) tr.remove(); }
                        else rejected++;
                    })
                    .catch(function () { rejected++; })
                    .finally(function () {
                        done++;
                        if (done === checked.length) {
                            delBtn.disabled = false;
                            clearSelections();
                            if (rejected === 0) showPmModal('success', 'Berhasil dihapus', deleted + ' metode bayar berhasil dihapus.');
                            else if (deleted === 0) showPmModal('error', 'Gagal dihapus', 'Metode yang dipilih tidak bisa dihapus.');
                            else showPmModal('info', 'Sebagian terhapus', deleted + ' terhapus, ' + rejected + ' ditolak.');
                        }
                    });
                });
            }, true);
        });
    }
})();
</script>
@endsection