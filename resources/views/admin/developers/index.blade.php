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
    .dev-toggle-track { width:40px; height:22px; border-radius:9999px; background:#ddd; transition:background .15s; display:inline-block; }
    .dev-toggle input:checked + .dev-toggle-track { background:#26222f; }
    .dev-toggle-knob { position:absolute; left:3px; top:3px; width:16px; height:16px; border-radius:50%; background:#fff; box-shadow:0 1px 2px rgba(0,0,0,0.2); transition:transform .15s; }
    .dev-toggle input:checked ~ .dev-toggle-knob { transform:translateX(18px); }
    .dev-toggle input:focus-visible + .dev-toggle-track { outline:2px solid #26222f; outline-offset:2px; }

    /* Bahasa halaman Pengaturan: baris label kiri + kontrol kanan, sub-blok abu */
    .dv-row { display:grid; grid-template-columns:minmax(140px,190px) minmax(0,1fr); gap:8px 20px; align-items:center; }
    .dv-row + .dv-row { margin-top:14px; }
    .dv-row > label { font-size:13.5px; color:#555; line-height:1.4; }
    .dv-row input[type=text] { width:100%; max-width:300px; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box; }
    .dv-row input[type=text].dv-mono { max-width:220px; font-size:13px; font-family:'Roboto Mono',monospace; }
    .dv-hint { margin:4px 0 0; font-size:12px; color:#757575; }
    .dv-sub { background:#F9FAFB; border:1px solid #F9FAFB; border-radius:12px; padding:16px 20px; }
    .dv-avatar { width:36px; height:36px; border-radius:10px; background:#F1F0F4; color:#26222f; display:inline-flex; align-items:center; justify-content:center; font-size:14px; font-weight:600; flex:0 0 auto; }
    @media (max-width:640px) {
        .dv-row { grid-template-columns:minmax(0,1fr); gap:6px; }
        .dv-row input[type=text], .dv-row input[type=text].dv-mono { max-width:none; }
    }
</style>

<div class="p-4 sm:p-6 lg:p-8">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Developer</h1>
            <p style="margin:4px 0 0; font-size:13px; color:#757575;">Kelola developer game.</p>
        </div>
        <div style="display:flex; gap:8px;">
            <span style="background:#E8F5E9; color:#167A3D; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">
                {{ $stats['active'] }} Aktif
            </span>
            @if ($stats['inactive'] > 0)
                <span style="background:#F9FAFB; color:#757575; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">
                    {{ $stats['inactive'] }} Nonaktif
                </span>
            @endif
        </div>
    </div>

    {{-- Form Tambah --}}
    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
            <h2 style="margin:0; font-size:16px; font-weight:600; color:#26222f;">Tambah Developer</h2>
        </div>

        <form method="POST" action="{{ route('office.developers.store') }}" style="padding:20px;">
            @csrf

            @if ($errors->any())
                <div style="background:#FFF5F5; border:1px solid #F3C4C4; color:#9E2B25; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13px;">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <div class="dv-sub">
                <div class="dv-row">
                    <label for="dev-name-input">Nama <span style="color:#9E2B25;">*</span></label>
                    <div>
                        <input type="text" name="name" id="dev-name-input" required value="{{ old('name') }}" placeholder="cth: miHoYo">
                    </div>
                </div>
                <div class="dv-row">
                    <label for="dev-slug-input">Slug</label>
                    <div>
                        <input type="text" name="slug" id="dev-slug-input" value="{{ old('slug') }}" placeholder="mihoyo" class="dv-mono">
                        <p class="dv-hint">Otomatis dibuat dari nama — boleh diubah.</p>
                    </div>
                </div>
                <div class="dv-row">
                    <label>Status</label>
                    <div>
                        <label class="dev-toggle" style="vertical-align:middle;">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))>
                            <span class="dev-toggle-track"></span>
                            <span class="dev-toggle-knob"></span>
                        </label>
                        <span style="margin-left:10px; font-size:13px; color:#555;">Aktif</span>
                    </div>
                </div>
            </div>

            <div style="margin-top:16px;">
                <button type="submit" style="background:#26222f; color:#fff; border:none; border-radius:9999px; padding:10px 20px; font-size:13.5px; font-weight:600; cursor:pointer;">
                    + Tambah Developer
                </button>
            </div>
        </form>
    </div>

    {{-- Tabel + Bulk --}}
    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
            <h2 style="margin:0; font-size:16px; font-weight:600; color:#26222f;">Daftar Developer</h2>
            <p style="margin:2px 0 0; font-size:12.5px; color:#757575;">Sunting langsung di baris, lalu Simpan Perubahan.</p>
        </div>
        <div style="display:flex; justify-content:space-between; align-items:center; padding:12px 20px; border-bottom:1px solid #F9FAFB; flex-wrap:wrap; gap:12px;">
            <div style="display:flex; align-items:center; gap:12px;">
                <label style="display:flex; align-items:center; gap:6px; font-size:14px; color:#555;">
                    <input type="checkbox" id="dev-select-all" style="accent-color:#26222f; width:16px; height:16px;">
                    Pilih Semua
                </label>
                <span id="dev-selected-info" style="font-size:13px; color:#757575;">0 terpilih</span>
            </div>
            <div style="display:flex; gap:8px;">
                <button type="button" id="dev-bulk-save"
                        style="background:#26222f; color:#fff; border:none; border-radius:9999px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">
                    Simpan Perubahan
                </button>
                <button type="button" id="dev-bulk-delete"
                        style="border:1px solid #F3C4C4; background:#FFF5F5; color:#9E2B25; border-radius:9999px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">
                    Hapus Terpilih
                </button>
            </div>
        </div>

        @if ($developers->isNotEmpty())
            <div style="overflow-x:auto;">
                <table style="width:100%; font-size:14px; border-collapse:collapse;">
                    <thead>
                        <tr style="background:#F9FAFB; border-bottom:1px solid #F9FAFB;">
                            {{-- Sisa kolom Logo (fitur logo developer sudah dihapus) dibuang: header 5 kolom
                                 vs body 4 kolom membuat toggle Aktif nyasar ke kolom Logo. --}}
                            <th style="padding:12px 16px; width:40px;" aria-label="Pilih baris"></th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em; width:38%;">Nama</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em; width:34%;">Slug</th>
                            <th style="padding:12px 16px; text-align:center; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em; width:90px;">Aktif</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($developers as $developer)
                            <tr data-dev-row style="border-bottom:1px solid #F9FAFB;">
                                <td style="padding:12px 16px; text-align:center;">
                                    <input type="checkbox" class="dev-checkbox" data-id="{{ $developer->id }}" aria-label="Pilih developer {{ $developer->name }}"
                                           style="accent-color:#26222f; width:16px; height:16px;">
                                </td>
                                <td style="padding:12px 16px;">
                                    <div style="display:flex; align-items:center; gap:10px;">
                                        <span class="dv-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($developer->name, 0, 1)) }}</span>
                                        <input type="text" value="{{ $developer->name }}" data-field="name" data-orig="{{ $developer->name }}"
                                               aria-label="Nama developer"
                                               style="flex:1; min-width:0; max-width:300px; border:1px solid #ddd; border-radius:8px; padding:6px 10px; font-size:14px;">
                                    </div>
                                </td>
                                <td style="padding:12px 16px;">
                                    <input type="text" value="{{ $developer->slug }}" data-field="slug" data-orig="{{ $developer->slug }}"
                                           aria-label="Slug developer"
                                           style="width:100%; max-width:240px; border:1px solid #ddd; border-radius:8px; padding:6px 10px; font-size:13px; font-family:'Roboto Mono',monospace;">
                                </td>
                                <td style="padding:12px 16px; text-align:center;">
                                    <label class="dev-toggle">
                                        <input type="checkbox" data-field="is_active" data-orig="{{ $developer->is_active ? '1' : '0' }}" @checked($developer->is_active)
                                               aria-label="Aktifkan {{ $developer->name }}">
                                        <span class="dev-toggle-track"></span>
                                        <span class="dev-toggle-knob"></span>
                                    </label>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="padding:16px 20px; border-top:1px solid #F9FAFB;">
                <p style="margin:0; font-size:13px; color:#757575;"><strong style="color:#26222f;">{{ $developers->count() }}</strong> developer</p>
            </div>
        @else
            <div style="padding:48px 20px; text-align:center; color:#757575;">
                <i class="bi bi-code-slash" style="font-size:40px; display:block; margin-bottom:8px; color:#ddd;"></i>
                <p style="margin:0; font-size:14px;">Belum ada developer</p>
            </div>
        @endif
    </div>

    <div style="margin-top:20px; background:#F9FAFB; border:1px solid #F9FAFB; border-radius:12px; padding:16px; font-size:13px; color:#757575;">
        <i class="bi bi-info-circle" style="color:#26222f; margin-right:6px;"></i>
        Nonaktif hanya menyembunyikan developer dari form produk — yang sudah dipakai produk tidak bisa dihapus.
    </div>

</div>

{{-- Modal --}}
<div id="dev-modal" role="dialog" aria-modal="true" aria-labelledby="dev-modal-title"
     style="position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,0.4); display:none; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:16px; padding:28px; width:380px; box-shadow:0 25px 50px rgba(0,0,0,0.15);">
        <div style="display:flex; align-items:center; gap:12px;">
            <div id="dev-modal-icon" style="width:44px; height:44px; border-radius:50%; display:flex; align-items:center; justify-content:center; background:#E8F5E9;"></div>
            <div>
                <p id="dev-modal-title" style="font-size:15px; font-weight:600; color:#26222f; margin:0;">Berhasil</p>
                <p id="dev-modal-text" style="font-size:13px; color:#757575; margin:4px 0 0;"></p>
            </div>
        </div>
        <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:8px;">
            <button id="dev-modal-cancel" style="display:none; padding:8px 16px; border-radius:8px; border:1px solid #ddd; background:#fff; font-size:13px; font-weight:500; color:#555; cursor:pointer;">Batal</button>
            <button id="dev-modal-ok" style="padding:8px 16px; border-radius:8px; border:none; background:#26222f; color:#fff; font-size:13px; font-weight:600; cursor:pointer;">Mengerti</button>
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

    // Modal
    var modalEl = document.getElementById('dev-modal');
    var modalIcon = document.getElementById('dev-modal-icon');
    var modalTitle = document.getElementById('dev-modal-title');
    var modalText = document.getElementById('dev-modal-text');
    var modalOk = document.getElementById('dev-modal-ok');
    var modalCancel = document.getElementById('dev-modal-cancel');

    function showDevModal(type, title, text, onOk, showCancel) {
        if (type === 'success') {
            modalIcon.style.background = '#E8F5E9';
            modalIcon.innerHTML = '<i class="bi bi-check-lg" style="font-size:1.3rem;color:#167A3D;"></i>';
        } else if (type === 'error') {
            modalIcon.style.background = '#FFF5F5';
            modalIcon.innerHTML = '<i class="bi bi-x-lg" style="font-size:1.15rem;color:#9E2B25;"></i>';
        } else {
            modalIcon.style.background = '#FEF3C7';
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

    // Escape menutup dialog (membatalkan konfirmasi hapus bila sedang terbuka).
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modalEl.style.display === 'flex') {
            modalCancel.onclick();
        }
    });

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

                fetch(config.baseUrl + '/' + item.id, {
                    method: 'POST', body: form, headers: { 'X-CSRF-TOKEN': config.csrf }
                })
                .then(function (r) {
                    if (r.ok) {
                        success++;
                        item.row.querySelectorAll('[data-field]').forEach(function (el) {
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