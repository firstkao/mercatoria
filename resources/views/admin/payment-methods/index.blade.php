@extends('admin.layouts.admin')

@section('title', 'Metode Bayar')

@section('content')
@php
    $stats = [
        'total' => $methods->count(),
        'active' => $methods->where('is_active', true)->count(),
        'inactive' => $methods->where('is_active', false)->count(),
    ];
@endphp

<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:24px; font-weight:700; color:#111827;">Metode Bayar</h1>
            <p style="margin:4px 0 0; font-size:14px; color:#6B7280;">Kelola metode pembayaran yang tersedia di checkout</p>
        </div>
        <div style="display:flex; gap:8px;">
            <span style="background:#ECFDF5; color:#047857; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">{{ $stats['active'] }} Aktif</span>
            @if ($stats['inactive'] > 0)
                <span style="background:#F3F4F6; color:#6B7280; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">{{ $stats['inactive'] }} Nonaktif</span>
            @endif
        </div>
    </div>

    {{-- Form Tambah --}}
    <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="padding:16px 20px; border-bottom:1px solid #F3F4F6;">
            <h2 style="margin:0; font-size:16px; font-weight:600; color:#111827;">Tambah Metode Bayar</h2>
        </div>

        <form method="POST" action="{{ route('office.payment-methods.store') }}" enctype="multipart/form-data" style="padding:20px;">
            @csrf

            @if ($errors->any())
                <div style="background:#FEF2F2; border:1px solid #FECACA; color:#991B1B; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13px;">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <div style="display:flex; flex-wrap:wrap; align-items:flex-end; gap:12px; margin-bottom:16px;">
                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Code <span style="color:#DC2626;">*</span></label>
                    <input type="text" name="code" required value="{{ old('code') }}" placeholder="bca"
                           style="width:120px; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:13px; font-family:monospace;">
                </div>
                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Nama <span style="color:#DC2626;">*</span></label>
                    <input type="text" name="name" required value="{{ old('name') }}" placeholder="Bank BCA"
                           style="width:180px; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px;">
                </div>
                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Tipe</label>
                    <select name="type" id="pm-type-select" style="border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; background:#fff;">
                        <option value="bank_transfer" @selected(old('type') === 'bank_transfer')>Bank Transfer</option>
                        <option value="qris" @selected(old('type') === 'qris')>QR Code</option>
                        <option value="e_wallet" @selected(old('type') === 'e_wallet')>E-Wallet</option>
                    </select>
                </div>
                <label style="display:flex; align-items:center; gap:6px; font-size:14px; color:#374151; padding-bottom:8px;">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) style="accent-color:#4F46E5; width:16px; height:16px;"> Aktif
                </label>
                <button type="submit" style="background:#4F46E5; color:#fff; border:none; border-radius:8px; padding:10px 20px; font-size:14px; font-weight:600; cursor:pointer;">
                    + Tambah
                </button>
            </div>

            {{-- Bank Transfer fields --}}
            <div id="pm-bank-fields" style="display:flex; flex-wrap:wrap; gap:12px; margin-bottom:12px;">
                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Nama Bank</label>
                    <input type="text" name="bank_name" value="{{ old('bank_name') }}" placeholder="BCA"
                           style="width:160px; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px;">
                </div>
                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">No. Rekening</label>
                    <input type="text" name="account_number" value="{{ old('account_number') }}" placeholder="1234567890"
                           inputmode="numeric" oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                           style="width:180px; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px;">
                </div>
                <div style="flex:1; min-width:180px;">
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Nama Pemilik</label>
                    <input type="text" name="account_name" value="{{ old('account_name') }}" placeholder="PT Example Indonesia"
                           style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px;">
                </div>
                <div style="flex:1; min-width:180px;">
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Instruksi</label>
                    <input type="text" name="instructions" value="{{ old('instructions') }}" placeholder="Transfer sesuai nominal..."
                           style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px;">
                </div>
            </div>

            {{-- QR fields --}}
            <div id="pm-qr-fields" style="display:none; gap:12px; margin-bottom:12px;">
                <div style="display:flex; align-items:center; gap:12px;">
                    <div id="pm-add-qr-preview" style="width:72px; height:72px; border:1px dashed #D1D5DB; border-radius:8px; background:#F9FAFB; display:flex; align-items:center; justify-content:center; overflow:hidden;">
                        <i class="bi bi-qr-code" style="color:#9CA3AF; font-size:24px;"></i>
                    </div>
                    <label style="display:inline-flex; align-items:center; gap:6px; border:1px solid #E5E7EB; background:#fff; color:#374151; border-radius:8px; padding:8px 14px; font-size:13px; font-weight:500; cursor:pointer;">
                        <i class="bi bi-upload"></i>
                        <span class="pm-add-qr-label">Upload QR</span>
                        <input type="file" name="qr_image_path" accept=".jpg,.jpeg,.png,.webp" style="display:none;" onchange="previewPmQr(this)">
                    </label>
                </div>
                <div style="flex:1; min-width:200px;">
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Instruksi</label>
                    <input type="text" name="instructions" value="{{ old('instructions') }}" placeholder="Scan QR di atas untuk bayar..."
                           style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px;">
                </div>
            </div>

            <p style="margin:0; font-size:12px; color:#9CA3AF;">
                Bank Transfer: isi data rekening · QR Code: upload gambar QR
            </p>
        </form>
    </div>

    {{-- Tabel --}}
    <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid #F3F4F6; flex-wrap:wrap; gap:12px;">
            <div style="display:flex; align-items:center; gap:12px;">
                <label style="display:flex; align-items:center; gap:6px; font-size:14px; color:#374151;">
                    <input type="checkbox" id="pm-select-all" style="accent-color:#4F46E5; width:16px; height:16px;">
                    Pilih Semua
                </label>
                <span id="pm-selected-info" style="font-size:13px; color:#6B7280;">0 terpilih</span>
            </div>
            <div style="display:flex; gap:8px;">
                <button type="button" id="pm-bulk-save" style="background:#4F46E5; color:#fff; border:none; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">
                    Simpan Perubahan
                </button>
                <button type="button" id="pm-bulk-delete" style="border:1px solid #FECACA; background:#FEF2F2; color:#DC2626; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">
                    Hapus Terpilih
                </button>
            </div>
        </div>

        @if ($methods->isNotEmpty())
            <div style="overflow-x:auto;">
                <table style="width:100%; font-size:14px; border-collapse:collapse;">
                    <thead>
                        <tr style="background:#F9FAFB; border-bottom:1px solid #F3F4F6;">
                            <th style="padding:12px 16px; width:40px;"></th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Code</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Nama</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Tipe</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Detail</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Instruksi</th>
                            <th style="padding:12px 16px; text-align:center; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase; width:60px;">Aktif</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($methods as $method)
                            <tr data-pm-row data-type="{{ $method->type }}" style="border-bottom:1px solid #F3F4F6;">
                                <td style="padding:12px 16px; text-align:center;">
                                    <input type="checkbox" class="pm-checkbox" data-id="{{ $method->id }}" style="accent-color:#4F46E5; width:16px; height:16px;">
                                </td>
                                <td style="padding:12px 16px;">
                                    <input type="text" value="{{ $method->code }}" data-field="code" data-orig="{{ $method->code }}"
                                           style="width:100%; border:1px solid #E5E7EB; border-radius:6px; padding:6px 10px; font-size:13px; font-family:monospace;">
                                </td>
                                <td style="padding:12px 16px;">
                                    <input type="text" value="{{ $method->name }}" data-field="name" data-orig="{{ $method->name }}"
                                           style="width:100%; border:1px solid #E5E7EB; border-radius:6px; padding:6px 10px; font-size:14px;">
                                </td>
                                <td style="padding:12px 16px;">
                                    <select data-field="type" data-orig="{{ $method->type }}" onchange="togglePmRowFields(this)"
                                            style="border:1px solid #E5E7EB; border-radius:6px; padding:6px 8px; font-size:13px;">
                                        <option value="bank_transfer" @selected($method->type === 'bank_transfer')>Bank Transfer</option>
                                        <option value="qris" @selected($method->type === 'qris')>QR Code</option>
                                        <option value="e_wallet" @selected($method->type === 'e_wallet')>E-Wallet</option>
                                    </select>
                                </td>
                                <td style="padding:12px 16px;" class="pm-detail-cell">
                                    @if ($method->type === 'bank_transfer')
                                        <div style="display:flex; flex-direction:column; gap:4px;">
                                            <input type="text" value="{{ $method->bank_name }}" data-field="bank_name" data-orig="{{ $method->bank_name }}" placeholder="Nama Bank"
                                                   style="width:100%; border:1px solid #E5E7EB; border-radius:4px; padding:4px 8px; font-size:12px;">
                                            <input type="text" value="{{ $method->account_number }}" data-field="account_number" data-orig="{{ $method->account_number }}" placeholder="No. Rekening"
                                                   inputmode="numeric" oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                                                   style="width:100%; border:1px solid #E5E7EB; border-radius:4px; padding:4px 8px; font-size:12px;">
                                            <input type="text" value="{{ $method->account_name }}" data-field="account_name" data-orig="{{ $method->account_name }}" placeholder="Nama Pemilik"
                                                   style="width:100%; border:1px solid #E5E7EB; border-radius:4px; padding:4px 8px; font-size:12px;">
                                        </div>
                                    @else
                                        <div style="display:flex; align-items:center; gap:8px;">
                                            <div style="width:40px; height:40px; border:1px solid #E5E7EB; border-radius:6px; background:#F9FAFB; display:flex; align-items:center; justify-content:center; overflow:hidden;">
                                                @if ($method->qr_image_path)
                                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($method->qr_image_path) }}" alt="QR" style="width:100%; height:100%; object-fit:cover;">
                                                @else
                                                    <i class="bi bi-qr-code" style="color:#9CA3AF; font-size:16px;"></i>
                                                @endif
                                            </div>
                                            <label style="display:inline-flex; align-items:center; gap:4px; border:1px solid #E5E7EB; background:#fff; color:#6B7280; border-radius:6px; padding:4px 8px; font-size:11px; cursor:pointer;">
                                                <i class="bi bi-upload"></i> Ganti QR
                                                <input type="file" data-field="qr_image_path" accept=".jpg,.jpeg,.png,.webp" style="display:none;" class="pm-row-qr-input">
                                            </label>
                                        </div>
                                    @endif
                                </td>
                                <td style="padding:12px 16px;">
                                    <input type="text" value="{{ $method->instructions }}" data-field="instructions" data-orig="{{ $method->instructions }}" placeholder="Instruksi..."
                                           style="width:100%; border:1px solid #E5E7EB; border-radius:6px; padding:6px 10px; font-size:13px;">
                                </td>
                                <td style="padding:12px 16px; text-align:center;">
                                    <input type="checkbox" data-field="is_active" data-orig="{{ $method->is_active ? '1' : '0' }}"
                                           @checked($method->is_active) style="accent-color:#4F46E5; width:16px; height:16px;">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div style="padding:16px 20px; border-top:1px solid #F3F4F6; display:flex; justify-content:space-between; align-items:center;">
                <p style="margin:0; font-size:13px; color:#6B7280;"><strong style="color:#111827;">{{ $methods->count() }}</strong> metode bayar</p>
                <p style="margin:0; font-size:12px; color:#9CA3AF;">Edit langsung di baris → Simpan Perubahan</p>
            </div>
        @else
            <div style="padding:48px 20px; text-align:center; color:#6B7280;">
                <i class="bi bi-credit-card" style="font-size:40px; display:block; margin-bottom:8px; color:#D1D5DB;"></i>
                <p style="margin:0; font-size:14px;">Belum ada metode bayar</p>
            </div>
        @endif
    </div>

    <div style="margin-top:20px; background:#F9FAFB; border:1px solid #F3F4F6; border-radius:12px; padding:16px; font-size:13px; color:#6B7280;">
        <i class="bi bi-info-circle" style="color:#4F46E5; margin-right:6px;"></i>
        Metode bayar tampil di halaman checkout. <strong>Bank Transfer</strong> butuh data rekening, <strong>QR Code</strong> butuh gambar QR.
    </div>

</div>

{{-- Modal --}}
<div id="pm-modal" style="position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,0.4); display:none; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:16px; padding:28px; width:380px; box-shadow:0 25px 50px rgba(0,0,0,0.15);">
        <div style="display:flex; align-items:center; gap:12px;">
            <div id="pm-modal-icon" style="width:44px; height:44px; border-radius:50%; display:flex; align-items:center; justify-content:center; background:#F0FDF4;"></div>
            <div>
                <p id="pm-modal-title" style="font-size:15px; font-weight:600; color:#111827; margin:0;">Berhasil</p>
                <p id="pm-modal-text" style="font-size:13px; color:#6B7280; margin:4px 0 0;"></p>
            </div>
        </div>
        <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:8px;">
            <button id="pm-modal-cancel" style="display:none; padding:8px 16px; border-radius:8px; border:1px solid #E5E7EB; background:#fff; font-size:13px; font-weight:500; color:#374151; cursor:pointer;">Batal</button>
            <button id="pm-modal-ok" style="padding:8px 20px; border-radius:8px; border:none; background:#111827; color:#fff; font-size:13px; font-weight:600; cursor:pointer;">Mengerti</button>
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
                bankFields.style.display = 'flex';
                qrFields.style.display = 'none';
            } else {
                bankFields.style.display = 'none';
                qrFields.style.display = 'flex';
            }
        });
    }

    window.previewPmQr = function (input) {
        var preview = document.getElementById('pm-add-qr-preview');
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function (e) {
                preview.innerHTML = '<img src="' + e.target.result + '" style="width:100%; height:100%; object-fit:cover;">';
            };
            reader.readAsDataURL(input.files[0]);
        }
    };

    window.togglePmRowFields = function (select) {
        var row = select.closest('[data-pm-row]');
        if (!row) return;
        var detailCell = row.querySelector('.pm-detail-cell');
        if (!detailCell) return;

        if (select.value === 'bank_transfer') {
            detailCell.innerHTML = '<div style="display:flex; flex-direction:column; gap:4px;">' +
                '<input type="text" data-field="bank_name" data-orig="" placeholder="Nama Bank" style="width:100%; border:1px solid #E5E7EB; border-radius:4px; padding:4px 8px; font-size:12px;">' +
                '<input type="text" data-field="account_number" data-orig="" placeholder="No. Rekening" style="width:100%; border:1px solid #E5E7EB; border-radius:4px; padding:4px 8px; font-size:12px;">' +
                '<input type="text" data-field="account_name" data-orig="" placeholder="Nama Pemilik" style="width:100%; border:1px solid #E5E7EB; border-radius:4px; padding:4px 8px; font-size:12px;">' +
                '</div>';
        } else {
            detailCell.innerHTML = '<div style="display:flex; align-items:center; gap:8px;">' +
                '<div style="width:40px; height:40px; border:1px solid #E5E7EB; border-radius:6px; background:#F9FAFB; display:flex; align-items:center; justify-content:center;"><i class="bi bi-qr-code" style="color:#9CA3AF; font-size:16px;"></i></div>' +
                '<label style="display:inline-flex; align-items:center; gap:4px; border:1px solid #E5E7EB; background:#fff; color:#6B7280; border-radius:6px; padding:4px 8px; font-size:11px; cursor:pointer;">' +
                '<i class="bi bi-upload"></i> Ganti QR' +
                '<input type="file" data-field="qr_image_path" accept=".jpg,.jpeg,.png,.webp" style="display:none;" class="pm-row-qr-input">' +
                '</label></div>';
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
            modalIcon.style.background = '#F0FDF4';
            modalIcon.innerHTML = '<i class="bi bi-check-lg" style="font-size:1.3rem;color:#16A34A;"></i>';
        } else if (type === 'error') {
            modalIcon.style.background = '#FEF2F2';
            modalIcon.innerHTML = '<i class="bi bi-x-lg" style="font-size:1.15rem;color:#DC2626;"></i>';
        } else {
            modalIcon.style.background = '#FFFBEB';
            modalIcon.innerHTML = '<i class="bi bi-info-lg" style="font-size:1.15rem;color:#D97706;"></i>';
        }
        modalTitle.textContent = title;
        modalText.textContent = text;
        if (showCancel) {
            modalCancel.style.display = 'inline-block';
            modalOk.textContent = 'Ya, Hapus';
            modalOk.style.background = '#DC2626';
        } else {
            modalCancel.style.display = 'none';
            modalOk.textContent = 'Mengerti';
            modalOk.style.background = '#111827';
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