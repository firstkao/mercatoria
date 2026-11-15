@extends('admin.layouts.admin')

@section('title', 'Developer')

@section('content')
@php
    $stats = [
        'total' => $developers->count(),
        'active' => $developers->where('is_active', true)->count(),
        'inactive' => $developers->where('is_active', false)->count(),
    ];
@endphp

<style>
    .dev-toggle { position:relative; display:inline-flex; align-items:center; cursor:pointer; }
    .dev-toggle input { position:absolute; opacity:0; width:0; height:0; }
    .dev-toggle-track { width:40px; height:22px; border-radius:9999px; background:#D1D5DB; transition:background .15s; display:inline-block; }
    .dev-toggle input:checked + .dev-toggle-track { background:#4F46E5; }
    .dev-toggle-knob { position:absolute; left:3px; top:3px; width:16px; height:16px; border-radius:50%; background:#fff; box-shadow:0 1px 2px rgba(0,0,0,0.2); transition:transform .15s; }
    .dev-toggle input:checked ~ .dev-toggle-knob { transform:translateX(18px); }
</style>

<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:24px; font-weight:700; color:#111827;">Developer</h1>
            <p style="margin:4px 0 0; font-size:14px; color:#6B7280;">Kelola developer game</p>
        </div>
        <div style="display:flex; gap:8px;">
            <span style="background:#ECFDF5; color:#047857; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">
                {{ $stats['active'] }} Aktif
            </span>
            @if ($stats['inactive'] > 0)
                <span style="background:#F3F4F6; color:#6B7280; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">
                    {{ $stats['inactive'] }} Nonaktif
                </span>
            @endif
        </div>
    </div>

    {{-- Form Tambah --}}
    <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="padding:16px 20px; border-bottom:1px solid #F3F4F6;">
            <h2 style="margin:0; font-size:16px; font-weight:600; color:#111827;">Tambah Developer</h2>
        </div>

        <form method="POST" action="{{ route('office.developers.store') }}" enctype="multipart/form-data" style="padding:20px;">
            @csrf

            @if ($errors->any())
                <div style="background:#FEF2F2; border:1px solid #FECACA; color:#991B1B; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13px;">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <div style="display:flex; flex-wrap:wrap; align-items:flex-end; gap:12px;">
                <div style="display:flex; align-items:center; gap:8px;">
                    <div id="dev-add-preview" style="width:40px; height:40px; border:1px solid #E5E7EB; border-radius:8px; background:#F9FAFB; display:flex; align-items:center; justify-content:center; overflow:hidden;">
                        <i class="bi bi-code-slash" style="color:#9CA3AF;"></i>
                    </div>
                    <label style="display:inline-flex; align-items:center; gap:6px; border:1px solid #E5E7EB; background:#fff; padding:8px 12px; border-radius:8px; font-size:13px; color:#374151; cursor:pointer;">
                        <i class="bi bi-cloud-arrow-up"></i>
                        <span class="dev-add-file-label">Logo</span>
                        <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp" style="display:none;" onchange="previewDevAdd(this)">
                    </label>
                </div>

                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Nama <span style="color:#DC2626;">*</span></label>
                    <input type="text" name="name" id="dev-name-input" required value="{{ old('name') }}" placeholder="cth: miHoYo"
                           style="width:220px; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px;">
                </div>

                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Slug</label>
                    <input type="text" name="slug" id="dev-slug-input" value="{{ old('slug') }}" placeholder="mihoyo"
                           style="width:160px; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:13px; font-family:monospace;">
                </div>

                <div style="display:flex; align-items:center; height:40px;">
                    <label style="display:flex; align-items:center; gap:6px; font-size:14px; color:#374151;">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) style="accent-color:#4F46E5; width:16px; height:16px;">
                        Aktif
                    </label>
                </div>

                <button type="submit" style="align-self:flex-end; height:40px; padding:0 20px; display:inline-flex; align-items:center; background:#4F46E5; color:#fff; border:none; border-radius:8px; font-size:14px; font-weight:600; cursor:pointer;">
                    + Tambah
                </button>
            </div>

            <p style="margin:12px 0 0; font-size:12px; color:#9CA3AF;">
                JPG, PNG, WebP — Maks 5 MB · Developer otomatis tampil di navigasi & katalog
            </p>
        </form>
    </div>

    {{-- Tabel + Bulk --}}
    <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid #F3F4F6; flex-wrap:wrap; gap:12px;">
            <div style="display:flex; align-items:center; gap:12px;">
                <label style="display:flex; align-items:center; gap:6px; font-size:14px; color:#374151;">
                    <input type="checkbox" id="dev-select-all" style="accent-color:#4F46E5; width:16px; height:16px;">
                    Pilih Semua
                </label>
                <span id="dev-selected-info" style="font-size:13px; color:#6B7280;">0 terpilih</span>
            </div>
            <div style="display:flex; gap:8px;">
                <button type="button" id="dev-bulk-save"
                        style="background:#4F46E5; color:#fff; border:none; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">
                    Simpan Perubahan
                </button>
                <button type="button" id="dev-bulk-delete"
                        style="border:1px solid #FECACA; background:#FEF2F2; color:#DC2626; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">
                    Hapus Terpilih
                </button>
            </div>
        </div>

        @if ($developers->isNotEmpty())
            <div style="overflow-x:auto;">
                <table style="width:100%; font-size:14px; border-collapse:collapse;">
                    <thead>
                        <tr style="background:#F9FAFB; border-bottom:1px solid #F3F4F6;">
                            <th style="padding:12px 16px; width:40px;"></th>
                            <th style="padding:12px 16px; width:50px;"></th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase; width:26%;">Nama</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase; width:22%;">Slug</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase; width:160px;">Logo</th>
                            <th style="padding:12px 16px; text-align:center; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase; width:90px;">Aktif</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($developers as $developer)
                            <tr data-dev-row style="border-bottom:1px solid #F3F4F6;">
                                <td style="padding:12px 16px; text-align:center;">
                                    <input type="checkbox" class="dev-checkbox" data-id="{{ $developer->id }}" style="accent-color:#4F46E5; width:16px; height:16px;">
                                </td>
                                <td style="padding:12px 16px;">
                                    <div style="width:36px; height:36px; border-radius:8px; overflow:hidden; border:1px solid #E5E7EB; background:#F9FAFB; display:flex; align-items:center; justify-content:center;">
                                        @if ($developer->logo_path)
                                            <img src="{{ \Illuminate\Support\Facades\Storage::url($developer->logo_path) }}" alt="" style="width:100%; height:100%; object-fit:cover;">
                                        @else
                                            <i class="bi bi-code-slash" style="color:#9CA3AF;"></i>
                                        @endif
                                    </div>
                                </td>
                                <td style="padding:12px 16px;">
                                    <input type="text" value="{{ $developer->name }}" data-field="name" data-orig="{{ $developer->name }}"
                                           style="width:100%; max-width:320px; border:1px solid #E5E7EB; border-radius:6px; padding:6px 10px; font-size:14px;">
                                </td>
                                <td style="padding:12px 16px;">
                                    <input type="text" value="{{ $developer->slug }}" data-field="slug" data-orig="{{ $developer->slug }}"
                                           style="width:100%; max-width:240px; border:1px solid #E5E7EB; border-radius:6px; padding:6px 10px; font-size:13px; font-family:monospace;">
                                </td>
                                <td style="padding:12px 16px;">
                                    <div style="display:flex; align-items:center; gap:8px;">
                                        <div class="dev-row-preview" style="width:28px; height:28px; border-radius:6px; overflow:hidden; border:1px solid #E5E7EB; background:#F9FAFB; display:flex; align-items:center; justify-content:center;">
                                            @if ($developer->logo_path)
                                                <img src="{{ \Illuminate\Support\Facades\Storage::url($developer->logo_path) }}" alt="" style="width:100%; height:100%; object-fit:cover;">
                                            @else
                                                <i class="bi bi-image" style="color:#9CA3AF; font-size:12px;"></i>
                                            @endif
                                        </div>
                                        <label style="display:inline-flex; align-items:center; gap:4px; border:1px solid #E5E7EB; background:#fff; padding:4px 8px; border-radius:6px; font-size:11px; color:#6B7280; cursor:pointer;">
                                            <i class="bi bi-cloud-arrow-up"></i>
                                            <span class="dev-row-file-label">Ganti</span>
                                            <input type="file" data-field="logo" accept=".jpg,.jpeg,.png,.webp" class="dev-row-file-input" style="display:none;">
                                        </label>
                                    </div>
                                </td>
                                <td style="padding:12px 16px; text-align:center;">
                                    <label class="dev-toggle">
                                        <input type="checkbox" data-field="is_active" data-orig="{{ $developer->is_active ? '1' : '0' }}" @checked($developer->is_active)>
                                        <span class="dev-toggle-track"></span>
                                        <span class="dev-toggle-knob"></span>
                                    </label>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="padding:16px 20px; border-top:1px solid #F3F4F6; display:flex; justify-content:space-between; align-items:center;">
                <p style="margin:0; font-size:13px; color:#6B7280;"><strong style="color:#111827;">{{ $developers->count() }}</strong> developer</p>
                <p style="margin:0; font-size:12px; color:#9CA3AF;">Edit langsung di baris → Simpan Perubahan</p>
            </div>
        @else
            <div style="padding:48px 20px; text-align:center; color:#6B7280;">
                <i class="bi bi-code-slash" style="font-size:40px; display:block; margin-bottom:8px; color:#D1D5DB;"></i>
                <p style="margin:0; font-size:14px;">Belum ada developer</p>
            </div>
        @endif
    </div>

    <div style="margin-top:20px; background:#F9FAFB; border:1px solid #F3F4F6; border-radius:12px; padding:16px; font-size:13px; color:#6B7280;">
        <i class="bi bi-info-circle" style="color:#4F46E5; margin-right:6px;"></i>
        Developer terhubung ke <strong>products.developer_id</strong> dan <strong>developer_game</strong> pivot.
        Developer yang masih terpakai tidak bisa dihapus.
    </div>

</div>

{{-- Modal --}}
<div id="dev-modal" style="position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,0.4); display:none; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:16px; padding:28px; width:380px; box-shadow:0 25px 50px rgba(0,0,0,0.15);">
        <div style="display:flex; align-items:center; gap:12px;">
            <div id="dev-modal-icon" style="width:44px; height:44px; border-radius:50%; display:flex; align-items:center; justify-content:center; background:#F0FDF4;"></div>
            <div>
                <p id="dev-modal-title" style="font-size:15px; font-weight:600; color:#111827; margin:0;">Berhasil</p>
                <p id="dev-modal-text" style="font-size:13px; color:#6B7280; margin:4px 0 0;"></p>
            </div>
        </div>
        <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:8px;">
            <button id="dev-modal-cancel" style="display:none; padding:8px 16px; border-radius:8px; border:1px solid #E5E7EB; background:#fff; font-size:13px; font-weight:500; color:#374151; cursor:pointer;">Batal</button>
            <button id="dev-modal-ok" style="padding:8px 20px; border-radius:8px; border:none; background:#4F46E5; color:#fff; font-size:13px; font-weight:600; cursor:pointer;">Mengerti</button>
        </div>
    </div>
</div>

@php
    $devConfig = ['csrf' => csrf_token(), 'baseUrl' => route('office.developers.index')];
@endphp
<script type="application/json" id="dev-page-config">{!! json_encode($devConfig) !!}</script>

<script>
(function () {
    var config = JSON.parse(document.getElementById('dev-page-config').textContent);

    // Auto-slug form tambah
    var nameInput = document.getElementById('dev-name-input');
    var slugInput = document.getElementById('dev-slug-input');
    if (nameInput && slugInput) {
        nameInput.addEventListener('input', function () {
            slugInput.value = this.value.toLowerCase().replace(/[^a-z0-9\s-]/g, '').replace(/\s+/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
        });
    }

    // Preview logo form tambah
    window.previewDevAdd = function (input) {
        var preview = document.getElementById('dev-add-preview');
        var label = input.closest('label').querySelector('.dev-add-file-label');
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function (e) { preview.innerHTML = '<img src="' + e.target.result + '" style="width:100%;height:100%;object-fit:cover;">'; };
            reader.readAsDataURL(input.files[0]);
            if (label) label.textContent = input.files[0].name.substring(0, 10) + '..';
        } else {
            preview.innerHTML = '<i class="bi bi-code-slash" style="color:#9CA3AF;"></i>';
            if (label) label.textContent = 'Logo';
        }
    };

    // Auto-slug per row
    document.querySelectorAll('[data-dev-row]').forEach(function (row) {
        var nameEl = row.querySelector('[data-field="name"]');
        var slugEl = row.querySelector('[data-field="slug"]');
        if (nameEl && slugEl) {
            nameEl.addEventListener('input', function () {
                slugEl.value = this.value.toLowerCase().replace(/[^a-z0-9\s-]/g, '').replace(/\s+/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
            });
        }
    });

    // Instant upload logo
    document.querySelectorAll('.dev-row-file-input').forEach(function (input) {
        input.addEventListener('change', function () {
            var row = this.closest('[data-dev-row]');
            if (!row) return;
            var preview = row.querySelector('.dev-row-preview');
            var label = row.querySelector('.dev-row-file-label');
            var checkbox = row.querySelector('.dev-checkbox');
            var id = checkbox ? checkbox.dataset.id : null;
            var file = this.files[0];
            if (!file || !id) return;

            var reader = new FileReader();
            reader.onload = function (e) {
                preview.innerHTML = '<img src="' + e.target.result + '" style="width:100%;height:100%;object-fit:cover;">';
            };
            reader.readAsDataURL(file);
            if (label) label.textContent = file.name.substring(0, 8) + '..';

            var fd = new FormData();
            fd.append('_method', 'PUT');
            fd.append('_token', config.csrf);
            fd.append('name', row.querySelector('[data-field="name"]').value || 'temp');
            fd.append('is_active', row.querySelector('[data-field="is_active"]').checked ? '1' : '0');
            fd.append('logo', file);

            fetch(config.baseUrl + '/' + id, {
                method: 'POST', body: fd,
                headers: { 'X-CSRF-TOKEN': config.csrf, 'Accept': 'application/json' }
            })
            .then(function (r) {
                if (r.ok && label) label.textContent = '✓ Logo';
                else if (label) label.textContent = '✗ Gagal';
            })
            .catch(function () {
                if (label) label.textContent = '✗ Gagal';
            });
        });
    });

    // Modal
    var modalEl = document.getElementById('dev-modal');
    var modalIcon = document.getElementById('dev-modal-icon');
    var modalTitle = document.getElementById('dev-modal-title');
    var modalText = document.getElementById('dev-modal-text');
    var modalOk = document.getElementById('dev-modal-ok');
    var modalCancel = document.getElementById('dev-modal-cancel');

    function showDevModal(type, title, text, onOk, showCancel) {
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
            modalOk.style.background = '#4F46E5';
        }

        modalOk.onclick = function () {
            closeDevModal();
            if (onOk) onOk();
        };
        modalCancel.onclick = function () {
            closeDevModal();
        };

        modalEl.style.display = 'flex';
    }

    window.closeDevModal = function () {
        modalEl.style.display = 'none';
    };

    var selectAll = document.getElementById('dev-select-all');
    var info = document.getElementById('dev-selected-info');

    function clearSelections() {
        document.querySelectorAll('.dev-checkbox').forEach(function (cb) { cb.checked = false; });
        if (selectAll) selectAll.checked = false;
        if (info) info.textContent = '0 terpilih';
    }

    function updateCounter() {
        if (!info) return;
        info.textContent = document.querySelectorAll('.dev-checkbox:checked').length + ' terpilih';
    }

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            document.querySelectorAll('.dev-checkbox').forEach(function (cb) { cb.checked = selectAll.checked; });
            updateCounter();
        });
    }
    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('dev-checkbox')) updateCounter();
    });

    // Bulk save
    var saveBtn = document.getElementById('dev-bulk-save');
    if (saveBtn) {
        saveBtn.addEventListener('click', function () {
            var rows = document.querySelectorAll('[data-dev-row]');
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
                    pending.push({ row: row, id: row.querySelector('.dev-checkbox').getAttribute('data-id'), fields: fields });
                }
            });

            if (!pending.length) {
                showDevModal('info', 'Tidak ada perubahan', 'Semua data masih sama.');
                return;
            }

            saveBtn.disabled = true;
            saveBtn.textContent = 'Menyimpan...';
            var done = 0, success = 0, fail = 0;

            pending.forEach(function (item) {
                var form = new FormData();
                form.append('_token', config.csrf);
                form.append('_method', 'PUT');
                form.append('name', item.fields.name);
                form.append('slug', item.fields.slug || '');
                form.append('is_active', item.fields.is_active);

                var logoInput = item.row.querySelector('input[data-field="logo"]');
                if (logoInput && logoInput.files && logoInput.files.length) form.append('logo', logoInput.files[0]);

                fetch(config.baseUrl + '/' + item.id, {
                    method: 'POST', body: form, headers: { 'X-CSRF-TOKEN': config.csrf }
                })
                .then(function (r) {
                    if (r.ok) {
                        success++;
                        item.row.querySelectorAll('[data-field]').forEach(function (el) {
                            if (el.type === 'file') { el.value = ''; return; }
                            el.setAttribute('data-orig', el.type === 'checkbox' ? (el.checked ? '1' : '0') : el.value);
                        });
                    } else {
                        fail++;
                    }
                })
                .catch(function () { fail++; })
                .finally(function () {
                    done++;
                    if (done === pending.length) {
                        saveBtn.disabled = false;
                        saveBtn.textContent = 'Simpan Perubahan';
                        clearSelections();

                        if (fail === 0) {
                            showDevModal('success', 'Berhasil disimpan', success + ' developer berhasil diperbarui.');
                        } else if (success === 0) {
                            showDevModal('error', 'Gagal menyimpan', 'Semua gagal disimpan.');
                        } else {
                            showDevModal('info', 'Sebagian berhasil', success + ' berhasil, ' + fail + ' gagal.');
                        }
                    }
                });
            });
        });
    }

    // Bulk delete
    var delBtn = document.getElementById('dev-bulk-delete');
    if (delBtn) {
        delBtn.addEventListener('click', function () {
            var checked = document.querySelectorAll('.dev-checkbox:checked');
            if (!checked.length) {
                showDevModal('info', 'Belum ada yang dipilih', 'Centang developer yang mau dihapus.');
                return;
            }

            showDevModal('info', 'Konfirmasi hapus', 'Hapus ' + checked.length + ' developer terpilih?', function () {
                delBtn.disabled = true;
                var done = 0, deleted = 0, rejected = 0;

                checked.forEach(function (cb) {
                    var form = new FormData();
                    form.append('_token', config.csrf);
                    form.append('_method', 'DELETE');

                    fetch(config.baseUrl + '/' + cb.getAttribute('data-id'), {
                        method: 'POST', body: form, headers: { 'X-CSRF-TOKEN': config.csrf }
                    })
                    .then(function (r) {
                        if (r.ok) {
                            deleted++;
                            var tr = cb.closest('[data-dev-row]');
                            if (tr) tr.remove();
                        } else {
                            rejected++;
                        }
                    })
                    .catch(function () { rejected++; })
                    .finally(function () {
                        done++;
                        if (done === checked.length) {
                            delBtn.disabled = false;
                            clearSelections();

                            if (rejected === 0) {
                                showDevModal('success', 'Berhasil dihapus', deleted + ' developer berhasil dihapus.');
                            } else if (deleted === 0) {
                                showDevModal('error', 'Gagal dihapus', 'Developer yang dipilih tidak bisa dihapus.');
                            } else {
                                showDevModal('info', 'Sebagian terhapus', deleted + ' terhapus, ' + rejected + ' ditolak.');
                            }
                        }
                    });
                });
            }, true);
        });
    }
})();
</script>
@endsection