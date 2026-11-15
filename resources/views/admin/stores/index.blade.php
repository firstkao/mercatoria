@extends('admin.layouts.admin')

@section('title', 'Stores')

@section('content')
@php
    $stats = ['total' => $stores->count()];
@endphp

<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:24px; font-weight:700; color:#111827;">Stores</h1>
            <p style="margin:4px 0 0; font-size:14px; color:#6B7280;">Kelola toko dan tier ongkir</p>
        </div>
        <span style="background:#ECFDF5; color:#047857; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">
            {{ $stats['total'] }} Store
        </span>
    </div>

    {{-- Form Tambah --}}
    <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="padding:16px 20px; border-bottom:1px solid #F3F4F6;">
            <h2 style="margin:0; font-size:16px; font-weight:600; color:#111827;">Tambah Store</h2>
        </div>

        <form method="POST" action="{{ route('office.stores.store') }}" style="padding:20px;">
            @csrf

            @if ($errors->any())
                <div style="background:#FEF2F2; border:1px solid #FECACA; color:#991B1B; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13px;">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <div style="display:flex; flex-wrap:wrap; align-items:flex-end; gap:12px;">
                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Nama <span style="color:#DC2626;">*</span></label>
                    <input type="text" name="name" required value="{{ old('name') }}" placeholder="cth: Official Store"
                           style="width:220px; height:38px; border:1px solid #E5E7EB; border-radius:8px; padding:0 12px; font-size:14px; box-sizing:border-box;">
                </div>

                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Min Belanja (RMB) <span style="color:#DC2626;">*</span></label>
                    <input type="text" name="min_belanja_rmb" required value="{{ old('min_belanja_rmb') }}" placeholder="100"
                           inputmode="numeric" oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                           style="width:160px; height:38px; border:1px solid #E5E7EB; border-radius:8px; padding:0 12px; font-size:14px; box-sizing:border-box;">
                </div>

                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Ongkir Lokal (RMB) <span style="color:#DC2626;">*</span></label>
                    <input type="number" name="ongkir_rmb" required min="0" step="0.01" value="{{ old('ongkir_rmb', '0') }}" placeholder="7"
                           style="width:160px; height:38px; border:1px solid #E5E7EB; border-radius:8px; padding:0 12px; font-size:14px; box-sizing:border-box;">
                </div>

                <button type="submit" style="display:inline-flex; align-items:center; justify-content:center; height:38px; padding:0 20px; background:#4F46E5; color:#fff; border:none; border-radius:8px; font-size:14px; font-weight:600; cursor:pointer;">
                    + Tambah
                </button>
            </div>

            <p style="margin:12px 0 0; font-size:12px; color:#9CA3AF;">
                Store digunakan sebagai tier ongkir di produk & game
            </p>
        </form>
    </div>

    {{-- Tabel --}}
    <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid #F3F4F6; flex-wrap:wrap; gap:12px;">
            <div style="display:flex; align-items:center; gap:12px;">
                <label style="display:flex; align-items:center; gap:6px; font-size:14px; color:#374151;">
                    <input type="checkbox" id="store-select-all" style="accent-color:#4F46E5; width:16px; height:16px;">
                    Pilih Semua
                </label>
                <span id="store-selected-info" style="font-size:13px; color:#6B7280;">0 terpilih</span>
            </div>
            <div style="display:flex; gap:8px;">
                <button type="button" id="bulk-save"
                        style="background:#4F46E5; color:#fff; border:none; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">
                    Simpan Perubahan
                </button>
                <button type="button" id="bulk-delete"
                        style="border:1px solid #FECACA; background:#FEF2F2; color:#DC2626; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">
                    Hapus Terpilih
                </button>
            </div>
        </div>

        @if ($stores->isNotEmpty())
            <div style="overflow-x:auto;">
                <table style="width:100%; font-size:14px; border-collapse:collapse;">
                    <thead>
                        <tr style="background:#F9FAFB; border-bottom:1px solid #F3F4F6;">
                            <th style="padding:12px 16px; width:40px;"></th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Nama</th>
                            <th style="padding:12px 16px; text-align:left; width:160px; white-space:nowrap; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Min Belanja (RMB)</th>
                            <th style="padding:12px 16px; text-align:left; width:160px; white-space:nowrap; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Ongkir Lokal</th>
                            <th style="padding:12px 16px; text-align:right; white-space:nowrap; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Info</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($stores as $store)
                            <tr data-store-row style="border-bottom:1px solid #F3F4F6;">
                                <td style="padding:12px 16px; text-align:center;">
                                    <input type="checkbox" class="store-checkbox" data-id="{{ $store->id }}" style="accent-color:#4F46E5; width:16px; height:16px;">
                                </td>
                                <td style="padding:12px 16px;">
                                    <input type="text" value="{{ $store->name }}" data-field="name" data-orig="{{ $store->name }}"
                                           style="width:100%; max-width:320px; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px;">
                                </td>
                                <td style="padding:12px 16px;">
                                    <input type="text" value="{{ (int) $store->min_belanja_rmb }}" data-field="min_belanja_rmb" data-orig="{{ (int) $store->min_belanja_rmb }}"
                                           inputmode="numeric" oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                                           style="width:150px; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px;">
                                </td>
                                <td style="padding:12px 16px;">
                                    <input type="number" min="0" step="0.01" value="{{ format_rmb($store->ongkir_rmb) }}" data-field="ongkir_rmb" data-orig="{{ format_rmb($store->ongkir_rmb) }}"
                                           style="width:150px; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px;">
                                </td>
                                <td style="padding:12px 16px; font-size:13px; color:#6B7280; text-align:right; white-space:nowrap;">
                                    {{ $store->products_count }} produk · {{ $store->games_count }} game
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="padding:16px 20px; border-top:1px solid #F3F4F6; display:flex; justify-content:space-between; align-items:center;">
                <p style="margin:0; font-size:13px; color:#6B7280;"><strong style="color:#111827;">{{ $stores->count() }}</strong> store</p>
                <p style="margin:0; font-size:12px; color:#9CA3AF;">Edit langsung di baris → Simpan Perubahan</p>
            </div>
        @else
            <div style="padding:48px 20px; text-align:center; color:#6B7280;">
                <i class="bi bi-shop" style="font-size:40px; display:block; margin-bottom:8px; color:#D1D5DB;"></i>
                <p style="margin:0; font-size:14px;">Belum ada store</p>
            </div>
        @endif
    </div>

    <div style="margin-top:20px; background:#F9FAFB; border:1px solid #F3F4F6; border-radius:12px; padding:16px; font-size:13px; color:#6B7280;">
        <i class="bi bi-info-circle" style="color:#4F46E5; margin-right:6px;"></i>
        Store digunakan sebagai <strong>tier ongkir</strong> di produk & game.
        Store yang masih punya produk/game tidak bisa dihapus.
    </div>

</div>

{{-- Modal --}}
<div id="store-modal" style="position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,0.4); display:none; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:16px; padding:28px; width:380px; box-shadow:0 25px 50px rgba(0,0,0,0.15);">
        <div style="display:flex; align-items:center; gap:12px;">
            <div id="store-modal-icon" style="width:44px; height:44px; border-radius:50%; display:flex; align-items:center; justify-content:center; background:#F0FDF4;"></div>
            <div>
                <p id="store-modal-title" style="font-size:15px; font-weight:600; color:#111827; margin:0;">Berhasil</p>
                <p id="store-modal-text" style="font-size:13px; color:#6B7280; margin:4px 0 0;"></p>
            </div>
        </div>
        <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:8px;">
            <button id="store-modal-cancel" style="display:none; padding:8px 16px; border-radius:8px; border:1px solid #E5E7EB; background:#fff; font-size:13px; font-weight:500; color:#374151; cursor:pointer;">Batal</button>
            <button id="store-modal-ok" style="padding:8px 20px; border-radius:8px; border:none; background:#111827; color:#fff; font-size:13px; font-weight:600; cursor:pointer;">Mengerti</button>
        </div>
    </div>
</div>

@php
    $storeCfg = ['csrf' => csrf_token(), 'baseUrl' => route('office.stores.index')];
@endphp
<script type="application/json" id="store-page-config">{!! json_encode($storeCfg) !!}</script>

<script>
(function () {
    var config = JSON.parse(document.getElementById('store-page-config').textContent);

    var modalEl = document.getElementById('store-modal');
    var modalIcon = document.getElementById('store-modal-icon');
    var modalTitle = document.getElementById('store-modal-title');
    var modalText = document.getElementById('store-modal-text');
    var modalOk = document.getElementById('store-modal-ok');
    var modalCancel = document.getElementById('store-modal-cancel');

    function showStoreModal(type, title, text, onOk, showCancel) {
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

        modalOk.onclick = function () { closeStoreModal(); if (onOk) onOk(); };
        modalCancel.onclick = function () { closeStoreModal(); };
        modalEl.style.display = 'flex';
    }

    window.closeStoreModal = function () { modalEl.style.display = 'none'; };

    var selectAll = document.getElementById('store-select-all');
    var info = document.getElementById('store-selected-info');

    function clearSelections() {
        document.querySelectorAll('.store-checkbox').forEach(function (cb) { cb.checked = false; });
        if (selectAll) selectAll.checked = false;
        if (info) info.textContent = '0 terpilih';
    }

    function updateCounter() {
        if (!info) return;
        info.textContent = document.querySelectorAll('.store-checkbox:checked').length + ' terpilih';
    }

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            document.querySelectorAll('.store-checkbox').forEach(function (cb) { cb.checked = selectAll.checked; });
            updateCounter();
        });
    }
    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('store-checkbox')) updateCounter();
    });

    var saveBtn = document.getElementById('bulk-save');
    if (saveBtn) {
        saveBtn.addEventListener('click', function () {
            var rows = document.querySelectorAll('[data-store-row]');
            var pending = [];

            rows.forEach(function (row) {
                var fields = {}; var changed = false;
                row.querySelectorAll('[data-field]').forEach(function (el) {
                    var val = el.value;
                    if (val !== el.getAttribute('data-orig')) changed = true;
                    fields[el.getAttribute('data-field')] = val;
                });
                if (changed) {
                    pending.push({ row: row, id: row.querySelector('.store-checkbox').getAttribute('data-id'), fields: fields });
                }
            });

            if (!pending.length) {
                showStoreModal('info', 'Tidak ada perubahan', 'Semua data masih sama.');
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
                form.append('min_belanja_rmb', item.fields.min_belanja_rmb);
                form.append('ongkir_rmb', item.fields.ongkir_rmb);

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
                            showStoreModal('success', 'Berhasil disimpan', success + ' store berhasil diperbarui.');
                        } else if (success === 0) {
                            showStoreModal('error', 'Gagal menyimpan', 'Semua gagal disimpan.');
                        } else {
                            showStoreModal('info', 'Sebagian berhasil', success + ' berhasil, ' + fail + ' gagal.');
                        }
                    }
                });
            });
        });
    }

    var delBtn = document.getElementById('bulk-delete');
    if (delBtn) {
        delBtn.addEventListener('click', function () {
            var checked = document.querySelectorAll('.store-checkbox:checked');
            if (!checked.length) {
                showStoreModal('info', 'Belum ada yang dipilih', 'Centang store yang mau dihapus.');
                return;
            }

            showStoreModal('info', 'Konfirmasi hapus', 'Hapus ' + checked.length + ' store terpilih?', function () {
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
                            var tr = cb.closest('[data-store-row]');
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
                                showStoreModal('success', 'Berhasil dihapus', deleted + ' store berhasil dihapus.');
                            } else if (deleted === 0) {
                                showStoreModal('error', 'Gagal dihapus', 'Store yang dipilih tidak bisa dihapus.');
                            } else {
                                showStoreModal('info', 'Sebagian terhapus', deleted + ' terhapus, ' + rejected + ' ditolak.');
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