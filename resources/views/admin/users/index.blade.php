@extends('admin.layouts.admin')

@section('title', 'Pengguna')

@section('content')
<style>
    .usr-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; height:38px; padding:0 20px;
               border-radius:9999px; font-size:14px; font-weight:600; cursor:pointer; text-decoration:none; }
    .usr-btn-primary { background:#26222f; color:#fff; border:1px solid #26222f; }
    .usr-btn-primary:hover { background:#3F3A4A; border-color:#3F3A4A; }
    .usr-btn-ghost { background:#fff; color:#555; border:1px solid #ddd; height:34px; padding:0 16px; font-size:14px; font-weight:500; }
    .usr-btn-ghost:hover { border-color:#757575; }
    .usr-btn-danger { background:#FFF5F5; color:#9E2B25; border:1px solid #F3C4C4; height:34px; padding:0 16px; font-size:14px; font-weight:500; }
    .usr-btn-danger:hover { border-color:#9E2B25; }
    .usr-badge { display:inline-block; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px; }
</style>
@php
    $stats = [
        'total' => $users->total(),
        'admin' => $users->whereIn('role', ['admin', 'super_admin'])->count(),
        'customer' => $users->where('role', 'customer')->count(),
    ];
@endphp

<div class="p-4 sm:p-6 lg:p-8">
        {{-- BREADCRUMB --
        <nav class="flex flex-col sm:flex-row items-center sm:items-start justify-between mb-6 gap-4 sm:gap-0" aria-label="Breadcrumb">
            <ol class="flex flex-col sm:flex-row gap-2 text-sm sm:text-lg" style="color:#6b7280;">
                <li class="flex items-center gap-1 sm:gap-2">
                    <a href="{{ route("office.dashboard") }}" class="underline underline-offset-2 hover:underline-opacity-50" style="color:#6b7280;">Dashboard</a>
                </li>
                <li class="flex items-center gap-1 sm:gap-2">
                    <span class="font-medium" style="color:#26222f;">Pengguna</span>
                </li>
            </ol>
        </nav>
        {{-- AKHIR BREADCRUMB --}}

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Pengguna</h1>
            <p style="margin:4px 0 0; font-size:14px; color:#757575;">Kelola pengguna sistem — akun admin & pelanggan.</p>
        </div>
        <div style="display:flex; align-items:center; gap:8px;">
            <span style="background:#E8F5E9; color:#167A3D; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">{{ $stats['admin'] }} Admin</span>
            <span style="background:#F9FAFB; color:#555; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">{{ $stats['customer'] }} Pelanggan</span>
            {{-- Impor arsip customer (CSV export WooCommerce) — idempoten by email,
                 tanpa menghapus siapa pun: pilih berkas, langsung diproses. --}}
            <button type="button" class="usr-btn usr-btn-ghost" onclick="document.getElementById('users-import-input').click();">
                <i class="bi bi-upload"></i>Impor CSV
            </button>
            {{-- Ekspor arsip customer — ikut kata kunci pencarian aktif, unduh langsung. --}}
            <a href="{{ route('office.users.export', request()->only('q')) }}" class="usr-btn usr-btn-ghost">
                <i class="bi bi-download"></i>Ekspor CSV
            </a>
            <a href="{{ route('office.users.create') }}" class="usr-btn usr-btn-primary" style="height:38px;">
                <i class="bi bi-plus-lg"></i>Tambah Pengguna
            </a>
        </div>
    </div>

    {{-- Form impor tersembunyi — di luar form search (anti nested form).
         Logika & aturannya sama dengan perintah `users:import` (UsersImportService). --}}
    <form id="users-import-form" method="POST" action="{{ route('office.users.import') }}" enctype="multipart/form-data" style="display:none;">
        @csrf
        <input type="file" name="file" id="users-import-input" accept=".csv,text/csv" required onchange="if (this.files.length) this.form.submit();">
    </form>

    {{-- Search --}}
    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; padding:20px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <form method="GET" style="display:flex; flex-wrap:wrap; align-items:flex-end; gap:12px;">
            <div style="flex:1; min-width:200px;">
                <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Kata Kunci</label>
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama / email / HP"
                       style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
            </div>
            <button type="submit" class="usr-btn usr-btn-primary">
                <i class="bi bi-search"></i>Cari
            </button>
            @if($q)
                <a href="{{ route('office.users.index') }}" class="usr-btn usr-btn-ghost" style="height:38px;">
                    Reset
                </a>
            @endif
        </form>
    </div>

    {{-- Tabel --}}
    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
            <h2 style="margin:0; font-size:14px; font-weight:700; color:#26222f;">Daftar Pengguna</h2>
            <p style="margin:4px 0 0; font-size:12px; color:#757575;">Pilih baris lalu Hapus Terpilih untuk hapus massal. Semua pengeditan data lewat tombol Sunting.</p>
        </div>
        <div style="display:flex; justify-content:space-between; align-items:center; padding:12px 20px; border-bottom:1px solid #F9FAFB; flex-wrap:wrap; gap:12px;">
            <div style="display:flex; align-items:center; gap:12px;">
                <label style="display:flex; align-items:center; gap:6px; font-size:14px; color:#555;">
                    <input type="checkbox" id="user-select-all" style="accent-color:#26222f; width:16px; height:16px;">
                    Pilih Semua
                </label>
                <span id="user-selected-info" style="font-size:14px; color:#757575;">0 terpilih</span>
            </div>
            <button type="button" id="user-bulk-delete" class="usr-btn usr-btn-danger" style="height:36px; padding:0 16px; font-size:14px;" disabled>
                <i class="bi bi-trash3"></i>Hapus Terpilih
            </button>
        </div>

        @if ($users->isNotEmpty())
            <div style="overflow-x:auto;">
                <table style="width:100%; font-size:14px; border-collapse:collapse;">
                    <thead>
                        <tr style="background:#F9FAFB; border-bottom:1px solid #F9FAFB;">
                            <th style="padding:12px 16px; width:40px;"></th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Nama</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Email</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">No HP</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Peran</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Status</th>
                            <th style="padding:12px 16px; text-align:right; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="user-list">
                        @foreach ($users as $user)
                            <tr data-user-row data-name="{{ $user->name }}" data-email="{{ $user->email }}" style="border-bottom:1px solid #F9FAFB;">
                                <td style="padding:12px 16px; text-align:center;">
                                    <input type="checkbox" class="user-checkbox" data-id="{{ $user->id }}" style="accent-color:#26222f; width:16px; height:16px;">
                                </td>
                                <td style="padding:12px 16px; font-size:14px; font-weight:500; color:#26222f;">{{ $user->name }}</td>
                                <td style="padding:12px 16px; font-size:14px; color:#757575;">{{ $user->email }}</td>
                                <td style="padding:12px 16px; font-size:14px; color:#757575;">{{ $user->no_hp ?? '—' }}</td>
                                <td style="padding:12px 16px;">
                                    @php
                                        // Warna per level peran — makin tinggi makin gelap.
                                        $roleStyle = [
                                            'crush' => 'background:#FDF2F8; color:#BE185D;',
                                            'customer' => 'background:#EFF6FF; color:#1D4ED8;',
                                            'admin' => 'background:#EDE9FE; color:#6D28D9;',
                                            'super_admin' => 'background:#26222f; color:#fff;',
                                        ];
                                        $roleLabel = ['crush' => 'Crush', 'customer' => 'Pelanggan', 'admin' => 'Admin', 'super_admin' => 'Super Admin'][$user->role] ?? $user->role;
                                    @endphp
                                    <span class="usr-badge" style="{{ $roleStyle[$user->role] ?? 'background:#F9FAFB; color:#555;' }}">{{ $roleLabel }}</span>
                                </td>
                                @php
                                    $stateBg = ['mvp' => '#E8F5E9', 'ex' => '#F9FAFB', 'ons' => '#E8F5FA', 'blocked' => '#FFF5F5', 'grace' => '#FEF3C7'];
                                    $stateFg = ['mvp' => '#167A3D', 'ex' => '#555', 'ons' => '#0C6FA6', 'blocked' => '#9E2B25', 'grace' => '#92400E'];
                                    $cs = $user->customer?->current_state;
                                    $csKey = $cs !== null ? strtolower((string) $cs) : null;
                                    // Tier 4 level (AMANDEMEN v4.19): badge MVP diperkaya levelnya
                                    // supaya admin tidak perlu buka Peringkat Pelanggan untuk tahu tier.
                                    $csTier = $user->customer?->tier;
                                    $csLabel = $cs !== null && $cs !== '' && $csKey === 'mvp' && $csTier
                                        ? $cs.' · '.ucfirst($csTier)
                                        : $cs;
                                @endphp
                                <td style="padding:12px 16px;">
                                    @if (in_array($user->role, ['admin', 'super_admin', 'assistant'], true))
                                        <span style="color:#ddd;">—</span>
                                    @elseif ($cs !== null && $cs !== '')
                                        <span class="usr-badge" style="background:{{ $stateBg[$csKey] ?? '#F9FAFB' }}; color:{{ $stateFg[$csKey] ?? '#555' }};"><span style="display:inline-block; width:6px; height:6px; border-radius:9999px; background:currentColor; margin-right:6px; vertical-align:1px;"></span>{{ $csLabel }}</span>
                                    @else
                                        <span style="color:#ddd;">—</span>
                                    @endif
                                </td>
                                <td style="padding:12px 16px; text-align:right;">
                                    <div style="display:flex; align-items:center; justify-content:flex-end; gap:6px;">
                                        <a href="{{ route('office.users.edit', $user) }}" class="usr-btn usr-btn-ghost" style="height:30px; padding:0 12px; font-size:12px;">
                                            Sunting
                                        </a>
                                        @if (in_array($user->id, $blockedUserIds, true))
                                            <button type="button" class="usr-btn usr-btn-danger" style="height:30px; padding:0 12px; font-size:12px;"
                                                    onclick="document.getElementById('del-{{ $user->id }}').showModal()">
                                                Hapus
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div style="padding:16px 20px; border-top:1px solid #F9FAFB; display:flex; justify-content:space-between; align-items:center;">
                <p style="margin:0; font-size:14px; color:#757575;"><strong style="color:#26222f;">{{ $users->count() }}</strong> pengguna di halaman ini</p>
            </div>
        @else
            <div style="padding:48px 20px; text-align:center; color:#757575;">
                <i class="bi bi-people" style="font-size:40px; display:block; margin-bottom:8px; color:#ddd;"></i>
                <p style="margin:0; font-size:14px;">Tidak ada pengguna ditemukan</p>
            </div>
        @endif
    </div>

    @if($users->hasPages())
        <div style="margin-top:20px;">{{ $users->links('pagination::admin-pager') }}</div>
    @endif

    <div style="margin-top:20px; background:#F9FAFB; border:1px solid #ddd; border-radius:12px; padding:16px; font-size:14px; color:#757575;">
        <i class="bi bi-info-circle" style="color:#26222f; margin-right:6px;"></i>
        Semua pengeditan data lewat tombol Sunting. Centang baris lalu klik Hapus Terpilih — user berriwayat order otomatis dilewati.
    </div>

</div>

{{-- Dialogs --}}
@foreach ($users as $user)
    @if (in_array($user->id, $blockedUserIds, true))
        <dialog id="del-{{ $user->id }}" style="margin:auto; width:calc(100% - 2rem); max-width:400px; border:1px solid #ddd; border-radius:16px; padding:0; box-shadow:0 25px 50px rgba(0,0,0,0.15);">
            <form method="POST" action="{{ route('office.users.destroy', $user) }}" style="padding:24px;">
                @csrf @method('DELETE')
                <p style="margin:0; font-size:15px; font-weight:600; color:#26222f;">Hard Delete "{{ $user->name }}"?</p>
                <p style="margin:8px 0 0; font-size:14px; color:#757575;">Ketik email persis untuk konfirmasi.</p>
                <input type="text" name="confirm_email" placeholder="{{ $user->email }}" required
                       oninput="this.form.querySelector('[type=submit]').disabled = this.value !== '{{ $user->email }}'"
                       style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; margin-top:12px; box-sizing:border-box;">
                <div style="margin-top:16px; display:flex; justify-content:flex-end; gap:8px;">
                    <button type="button" onclick="document.getElementById('del-{{ $user->id }}').close()" class="usr-btn usr-btn-ghost">Batal</button>
                    <button type="submit" disabled class="usr-btn usr-btn-danger">Hapus</button>
                </div>
            </form>
        </dialog>
    @endif

@endforeach

{{-- Dialog hapus massal --}}
<dialog id="bulk-del" style="margin:auto; width:calc(100% - 2rem); max-width:440px; border:1px solid #ddd; border-radius:16px; padding:0; box-shadow:0 25px 50px rgba(0,0,0,0.15);">
    <form id="user-bulk-form" style="padding:24px;">
        <p style="margin:0; font-size:15px; font-weight:600; color:#26222f;">Hapus <span id="bulk-del-count">0</span> pengguna?</p>
        <p style="margin:8px 0 0; font-size:14px; color:#757575;">Penghapusan permanen — user berriwayat order, akun sendiri, dan super_admin otomatis dilewati.</p>
        <ul id="bulk-del-names" style="margin:12px 0 0; padding:12px 16px; background:#FFF5F5; border-radius:10px; font-size:14px; color:#9E2B25; max-height:140px; overflow-y:auto;"></ul>
        <input type="text" id="bulk-del-confirm" placeholder="Ketik HAPUS untuk konfirmasi" autocomplete="off"
               oninput="this.form.querySelector('[type=submit]').disabled = this.value !== 'HAPUS'"
               style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; margin-top:12px; box-sizing:border-box;">
        <div style="margin-top:16px; display:flex; justify-content:flex-end; gap:8px;">
            <button type="button" onclick="document.getElementById('bulk-del').close()" class="usr-btn usr-btn-ghost">Batal</button>
            <button type="submit" disabled class="usr-btn usr-btn-danger">Hapus Permanen</button>
        </div>
    </form>
</dialog>

{{-- Modal --}}
<div id="user-modal" style="position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,0.4); display:none; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:16px; padding:28px; width:380px; box-shadow:0 25px 50px rgba(0,0,0,0.15);">
        <div style="display:flex; align-items:center; gap:12px;">
            <div id="user-modal-icon" style="width:44px; height:44px; border-radius:50%; display:flex; align-items:center; justify-content:center; background:#E8F5E9;"></div>
            <div>
                <p id="user-modal-title" style="font-size:15px; font-weight:600; color:#26222f; margin:0;">Berhasil</p>
                <p id="user-modal-text" style="font-size:14px; color:#757575; margin:4px 0 0;"></p>
            </div>
        </div>
        <div style="margin-top:20px; display:flex; justify-content:flex-end;">
            <button id="user-modal-ok" style="padding:8px 18px; border-radius:9999px; border:none; background:#26222f; color:#fff; font-size:14px; font-weight:600; cursor:pointer;">Mengerti</button>
        </div>
    </div>
</div>

@php
    $userCfg = ['csrf' => csrf_token(), 'baseUrl' => route('office.users.index'), 'bulkUrl' => route('office.users.bulk-destroy')];
@endphp
<script type="application/json" id="user-page-config">{!! json_encode($userCfg) !!}</script>

<script>
(function () {
    var config = JSON.parse(document.getElementById('user-page-config').textContent);
    var list = document.getElementById('user-list');

    var modalEl = document.getElementById('user-modal');
    var modalIcon = document.getElementById('user-modal-icon');
    var modalTitle = document.getElementById('user-modal-title');
    var modalText = document.getElementById('user-modal-text');
    var modalOk = document.getElementById('user-modal-ok');

    function showUserModal(type, title, text) {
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
        modalOk.onclick = function () { modalEl.style.display = 'none'; };
        modalEl.style.display = 'flex';
    }

    var selectAll = document.getElementById('user-select-all');
    var info = document.getElementById('user-selected-info');

    function clearSelections() {
        document.querySelectorAll('.user-checkbox').forEach(function (cb) { cb.checked = false; });
        if (selectAll) selectAll.checked = false;
        if (info) info.textContent = '0 terpilih';
    }
    function updateCounter() {
        if (!info) return;
        info.textContent = document.querySelectorAll('.user-checkbox:checked').length + ' terpilih';
    }
    if (selectAll) {
        selectAll.addEventListener('change', function () {
            document.querySelectorAll('.user-checkbox').forEach(function (cb) { cb.checked = selectAll.checked; });
            updateCounter();
        });
    }
    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('user-checkbox')) updateCounter();
    });

    // Hapus massal: kumpulkan baris tercentang, konfirmasi ketik HAPUS, kirim ke bulk-destroy.
    var bulkBtn = document.getElementById('user-bulk-delete');
    var bulkDlg = document.getElementById('bulk-del');
    var bulkCount = document.getElementById('bulk-del-count');
    var bulkNames = document.getElementById('bulk-del-names');
    var bulkForm = document.getElementById('user-bulk-form');

    function updateBulkButton() {
        var n = document.querySelectorAll('.user-checkbox:checked').length;
        if (bulkBtn) bulkBtn.disabled = n === 0;
    }
    document.addEventListener('change', function (e) {
        if (e.target.classList && e.target.classList.contains('user-checkbox')) updateBulkButton();
    });
    if (selectAll) {
        selectAll.addEventListener('change', updateBulkButton);
    }

    if (bulkBtn && bulkDlg) {
        bulkBtn.addEventListener('click', function () {
            var names = [];
            document.querySelectorAll('.user-checkbox:checked').forEach(function (cb) {
                var row = cb.closest('[data-user-row]');
                if (row) names.push(row.getAttribute('data-name'));
            });
            if (!names.length) { showUserModal('info', 'Belum ada yang dipilih', 'Centang baris yang mau dihapus dulu.'); return; }
            bulkCount.textContent = names.length;
            bulkNames.innerHTML = names.map(function (n) { return '<li>' + n.replace(/</g, '&lt;') + '</li>'; }).join('');
            bulkForm.reset();
            bulkForm.querySelector('[type=submit]').disabled = true;
            bulkDlg.showModal();
        });

        bulkForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var ids = [];
            document.querySelectorAll('.user-checkbox:checked').forEach(function (cb) { ids.push(cb.getAttribute('data-id')); });
            if (!ids.length) { bulkDlg.close(); return; }

            var submit = bulkForm.querySelector('[type=submit]');
            submit.disabled = true;
            submit.textContent = 'Menghapus...';

            fetch(config.bulkUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ ids: ids })
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                bulkDlg.close();
                var text = data.deleted + ' pengguna dihapus permanen.';
                if (data.skipped && data.skipped.length) {
                    text += ' Dilewati: ' + data.skipped.map(function (s) { return s.name + ' (' + s.reason + ')'; }).join(', ') + '.';
                }
                showUserModal(data.deleted ? 'success' : 'error', data.deleted ? 'Berhasil dihapus' : 'Tidak ada yang terhapus', text);
                clearSelections();
                updateBulkButton();
                if (data.deleted) {
                    modalOk.onclick = function () { modalEl.style.display = 'none'; window.location.reload(); };
                }
            })
            .catch(function () {
                bulkDlg.close();
                showUserModal('error', 'Gagal menghapus', 'Terjadi kesalahan saat menghapus. Coba lagi.');
            })
            .finally(function () {
                submit.disabled = false;
                submit.textContent = 'Hapus Permanen';
            });
        });
    }
})();
</script>
@endsection