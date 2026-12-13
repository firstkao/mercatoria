@extends('admin.layouts.admin')

@section('title', 'Kategori Merch')

@section('content')
    <style>
        /* Bahasa halaman Pengaturan: baris label kiri + kontrol kanan, sub-blok abu */
        .dv-row { display:grid; grid-template-columns:minmax(140px,190px) minmax(0,1fr); gap:8px 20px; align-items:center; }
        .dv-row + .dv-row { margin-top:14px; }
        .dv-row > label, .dv-row > span { font-size:13.5px; color:#555; line-height:1.4; }
        .dv-row input[type=text], .dv-row input[type=number], .dv-row select { width:100%; max-width:300px; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box; }
        .dv-row input[type=text].dv-mono { max-width:220px; font-size:13px; font-family:'Roboto Mono',monospace; }
        .dv-row .dv-checklist { display:flex; flex-wrap:wrap; gap:12px; }
        .dv-row .dv-checklist label { display:inline-flex; align-items:center; gap:6px; font-size:14px; color:#555; }
        .dv-hint { margin:4px 0 0; font-size:12px; color:#757575; }
        .dv-sub { background:#F9FAFB; border:1px solid #F9FAFB; border-radius:12px; padding:16px 20px; }
        .dv-avatar { width:36px; height:36px; border-radius:10px; background:#F1F0F4; color:#26222f; display:inline-flex; align-items:center; justify-content:center; font-size:14px; font-weight:600; flex:0 0 auto; }
        /* Toggle switch 40x22 (paritas baris) */
        .dv-toggle { position:relative; display:inline-flex; align-items:center; cursor:pointer; }
        .dv-toggle input { position:absolute; opacity:0; width:0; height:0; }
        .dv-toggle-track { width:40px; height:22px; border-radius:9999px; background:#ddd; transition:background .15s; display:inline-block; }
        .dv-toggle input:checked + .dv-toggle-track { background:#26222f; }
        .dv-toggle-knob { position:absolute; left:3px; top:3px; width:16px; height:16px; border-radius:50%; background:#fff; box-shadow:0 1px 2px rgba(0,0,0,0.2); transition:transform .15s; }
        .dv-toggle input:checked ~ .dv-toggle-knob { transform:translateX(18px); }
        .dv-toggle input:focus-visible + .dv-toggle-track { outline:2px solid #26222f; outline-offset:2px; }
        @media (max-width:640px) {
            .dv-row { grid-template-columns:minmax(0,1fr); gap:6px; }
            .dv-row input[type=text], .dv-row input[type=number], .dv-row select { max-width:none; }
        }
    </style>

@php
    $stats = [
        'total' => $categories->total(),
    ];
@endphp

<style>
    .mc-input:focus { border-color:#26222f !important; box-shadow:0 0 0 2px rgba(38,34,47,0.12) !important; outline:none !important; }
</style>

<div class="p-4 sm:p-6 lg:p-8">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Kategori Merch</h1>
            <p style="margin:4px 0 0; font-size:13px; color:#757575;">Kategori produk yang dikelompokkan otomatis.</p>
        </div>
        <span style="background:#E8F5E9; color:#167A3D; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">
            {{ $stats['total'] }} Kategori
        </span>
    </div>

    {{-- Form Tambah --}}
    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
            <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Tambah Kategori</h2>
        </div>

        <form method="POST" action="{{ route('office.merch-categories.store') }}" style="padding:20px;" data-validate data-err-class="fv-err">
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
                    <label for="mc-name-input">Nama <span style="color:#9E2B25;">*</span></label>
                    <div>
                        <input type="text" name="name" id="mc-name-input" required value="{{ old('name') }}" placeholder="cth: Hoodie">
                    </div>
                </div>
                <div class="dv-row">
                    <label for="mc-priority-input">Prioritas <span style="color:#9E2B25;">*</span></label>
                    <div>
                        <input type="number" name="priority" id="mc-priority-input" required value="{{ old('priority') }}" placeholder="1"
                               style="max-width:140px; font-family:'Roboto Mono',monospace; font-size:13px;">
                        <p class="dv-hint">Angka kecil tampil lebih dulu di katalog.</p>
                    </div>
                </div>
                <div class="dv-row">
                    <label for="mc-keywords-input">Kata Kunci</label>
                    <div>
                        <input type="text" name="keywords" id="mc-keywords-input" value="{{ old('keywords') }}" placeholder="hoodie, sweater, jacket">
                        <p class="dv-hint">Pisahkan dengan koma · Produk otomatis dikelompokkan berdasarkan kata kuncinya.</p>
                    </div>
                </div>
            </div>

            <div style="margin-top:16px;">
                <button type="submit" style="background:#26222f; color:#fff; border:none; border-radius:9999px; padding:10px 20px; font-size:13.5px; font-weight:600; cursor:pointer;">
                    + Tambah Kategori
                </button>
            </div>
        </form>
    </div>

    {{-- Tabel --}}
    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
            <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Daftar Kategori</h2>
            <p style="margin:2px 0 0; font-size:12.5px; color:#757575;">Sunting langsung di baris, lalu Simpan Perubahan.</p>
        </div>
        <div style="display:flex; justify-content:space-between; align-items:center; padding:12px 20px; border-bottom:1px solid #F9FAFB; flex-wrap:wrap; gap:12px;">
            <div style="display:flex; align-items:center; gap:12px;">
                <label style="display:flex; align-items:center; gap:6px; font-size:14px; color:#555;">
                    <input type="checkbox" id="mc-select-all" style="accent-color:#26222f; width:16px; height:16px;">
                    Pilih Semua
                </label>
                <span id="mc-selected-info" style="font-size:13px; color:#757575;">0 terpilih</span>
            </div>
            <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                <form method="POST" action="{{ route('office.merch-categories.auto-generate') }}" style="margin-right:6px;">
                    @csrf
                    <button type="submit" title="Match keyword, bikin kategori baru dari kata bersama, sisanya masuk Other"
                            style="border:1px solid #ddd; background:#fff; color:#555; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:500; cursor:pointer;">
                        Sinkronkan Kategori
                    </button>
                </form>
                <button type="button" id="mc-bulk-save"
                        style="background:#26222f; color:#fff; border:none; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">
                    Simpan Perubahan
                </button>
                <button type="button" id="mc-bulk-delete"
                        style="border:1px solid #F3C4C4; background:#FFF5F5; color:#9E2B25; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">
                    Hapus Terpilih
                </button>
            </div>
        </div>

        @if ($categories->isNotEmpty())
            <div style="overflow-x:auto;">
                <table style="width:100%; font-size:14px; border-collapse:collapse;">
                    <thead>
                        <tr style="background:#F9FAFB; border-bottom:1px solid #F9FAFB;">
                            <th style="padding:12px 16px; width:40px;"></th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em; width:28%;">Nama</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em; width:90px;">Prioritas</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Kata Kunci</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr data-mc-row style="border-bottom:1px solid #F9FAFB;">
                                <td style="padding:12px 16px; text-align:center;">
                                    <input type="checkbox" class="mc-checkbox" data-id="{{ $category->id }}" style="accent-color:#26222f; width:16px; height:16px;">
                                </td>
                                <td style="padding:12px 16px;">
                                    <div style="display:flex; align-items:center; gap:10px;">
                                        <span class="dv-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($category->name, 0, 1)) }}</span>
                                        <input type="text" value="{{ $category->name }}" data-field="name" data-orig="{{ $category->name }}" class="mc-input"
                                               style="flex:1; min-width:0; border:1px solid #ddd; border-radius:8px; padding:6px 10px; font-size:14px;">
                                    </div>
                                </td>
                                <td style="padding:12px 16px; width:90px;">
                                    <input type="number" value="{{ $category->priority }}" data-field="priority" data-orig="{{ $category->priority }}" class="mc-input"
                                           style="width:64px; max-width:100%; border:1px solid #ddd; border-radius:8px; padding:6px 10px; font-size:13px; font-family:'Roboto Mono',monospace;">
                                </td>
                                <td style="padding:12px 16px;">
                                    <input type="text" value="{{ implode(', ', $category->keywords ?? []) }}" data-field="keywords" data-orig="{{ implode(', ', $category->keywords ?? []) }}" placeholder="cth: hoodie, sweater" class="mc-input"
                                           style="width:100%; border:1px solid #ddd; border-radius:8px; padding:6px 10px; font-size:14px;">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="padding:16px 20px; border-top:1px solid #F9FAFB;">
                <p style="margin:0 0 12px; font-size:13px; color:#757575;"><strong style="color:#26222f;">{{ $categories->total() }}</strong> kategori — halaman {{ $categories->currentPage() }} dari {{ $categories->lastPage() }}</p>
                {!! $categories->links('pagination::admin-pager') !!}
            </div>
        @else
            <div style="padding:48px 20px; text-align:center; color:#757575;">
                <i class="bi bi-collection" style="font-size:40px; display:block; margin-bottom:8px; color:#ddd;"></i>
                <p style="margin:0; font-size:14px;">Belum ada kategori</p>
            </div>
        @endif
    </div>

    <div style="margin-top:20px; background:#F9FAFB; border:1px solid #ddd; border-radius:12px; padding:16px; font-size:13px; color:#757575;">
        <i class="bi bi-info-circle" style="color:#26222f; margin-right:6px;"></i>
        Kategori dikelompokkan otomatis dari kata kunci yang cocok dengan nama produk.
        Prioritas menentukan urutan tampil di katalog.
    </div>

</div>

{{-- Modal --}}
<div id="mc-modal" style="position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,0.4); display:none; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:16px; padding:28px; width:380px; box-shadow:0 25px 50px rgba(0,0,0,0.15);">
        <div style="display:flex; align-items:center; gap:12px;">
            <div id="mc-modal-icon" style="width:44px; height:44px; border-radius:50%; display:flex; align-items:center; justify-content:center; background:#E8F5E9;"></div>
            <div>
                <p id="mc-modal-title" style="font-size:15px; font-weight:600; color:#26222f; margin:0;">Berhasil</p>
                <p id="mc-modal-text" style="font-size:13px; color:#757575; margin:4px 0 0;"></p>
            </div>
        </div>
        <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:8px;">
            <button id="mc-modal-cancel" style="display:none; padding:8px 16px; border-radius:8px; border:1px solid #ddd; background:#fff; font-size:13px; font-weight:500; color:#555; cursor:pointer;">Batal</button>
            <button id="mc-modal-ok" style="padding:8px 16px; border-radius:8px; border:none; background:#26222f; color:#fff; font-size:13px; font-weight:600; cursor:pointer;">Mengerti</button>
        </div>
    </div>
</div>

@php
    $mcConfig = ['csrf' => csrf_token(), 'baseUrl' => route('office.merch-categories.index')];
@endphp
<script type="application/json" id="mc-page-config">{!! json_encode($mcConfig) !!}</script>

<script>
(function () {
    var config = JSON.parse(document.getElementById('mc-page-config').textContent);

    var modalEl = document.getElementById('mc-modal');
    var modalIcon = document.getElementById('mc-modal-icon');
    var modalTitle = document.getElementById('mc-modal-title');
    var modalText = document.getElementById('mc-modal-text');
    var modalOk = document.getElementById('mc-modal-ok');
    var modalCancel = document.getElementById('mc-modal-cancel');

    function showMcModal(type, title, text, onOk, showCancel) {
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

        modalOk.onclick = function () { closeMcModal(); if (onOk) onOk(); };
        modalCancel.onclick = function () { closeMcModal(); };
        modalEl.style.display = 'flex';
    }

    window.closeMcModal = function () { modalEl.style.display = 'none'; };

    var selectAll = document.getElementById('mc-select-all');
    var info = document.getElementById('mc-selected-info');

    function clearSelections() {
        document.querySelectorAll('.mc-checkbox').forEach(function (cb) { cb.checked = false; });
        if (selectAll) selectAll.checked = false;
        if (info) info.textContent = '0 terpilih';
    }

    function updateCounter() {
        if (!info) return;
        info.textContent = document.querySelectorAll('.mc-checkbox:checked').length + ' terpilih';
    }

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            document.querySelectorAll('.mc-checkbox').forEach(function (cb) { cb.checked = selectAll.checked; });
            updateCounter();
        });
    }
    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('mc-checkbox')) updateCounter();
    });

    var saveBtn = document.getElementById('mc-bulk-save');
    if (saveBtn) {
        saveBtn.addEventListener('click', function () {
            var rows = document.querySelectorAll('[data-mc-row]');
            var pending = [];

            rows.forEach(function (row) {
                var fields = {}; var changed = false;
                row.querySelectorAll('[data-field]').forEach(function (el) {
                    var val = el.value;
                    if (val !== el.getAttribute('data-orig')) changed = true;
                    fields[el.getAttribute('data-field')] = val;
                });
                if (changed) {
                    pending.push({ row: row, id: row.querySelector('.mc-checkbox').getAttribute('data-id'), fields: fields });
                }
            });

            if (!pending.length) {
                showMcModal('info', 'Tidak ada perubahan', 'Semua data masih sama.');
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
                form.append('priority', item.fields.priority);
                form.append('keywords', item.fields.keywords);

                fetch(config.baseUrl + '/' + item.id, {
                    method: 'POST', body: form, headers: { 'X-CSRF-TOKEN': config.csrf }
                })
                .then(function (r) {
                    if (r.ok) {
                        success++;
                        item.row.querySelectorAll('[data-field]').forEach(function (el) {
                            el.setAttribute('data-orig', el.value);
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
                            showMcModal('success', 'Berhasil disimpan', success + ' kategori berhasil diperbarui.');
                        } else if (success === 0) {
                            showMcModal('error', 'Gagal menyimpan', 'Semua gagal disimpan.');
                        } else {
                            showMcModal('info', 'Sebagian berhasil', success + ' berhasil, ' + fail + ' gagal.');
                        }
                    }
                });
            });
        });
    }

    var delBtn = document.getElementById('mc-bulk-delete');
    if (delBtn) {
        delBtn.addEventListener('click', function () {
            var checked = document.querySelectorAll('.mc-checkbox:checked');
            if (!checked.length) {
                showMcModal('info', 'Belum ada yang dipilih', 'Centang kategori yang mau dihapus.');
                return;
            }

            showMcModal('info', 'Konfirmasi hapus', 'Hapus ' + checked.length + ' kategori terpilih?', function () {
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
                            var tr = cb.closest('[data-mc-row]');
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
                                showMcModal('success', 'Berhasil dihapus', deleted + ' kategori berhasil dihapus.');
                            } else if (deleted === 0) {
                                showMcModal('error', 'Gagal dihapus', 'Kategori yang dipilih tidak bisa dihapus.');
                            } else {
                                showMcModal('info', 'Sebagian terhapus', deleted + ' terhapus, ' + rejected + ' ditolak.');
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