@extends('admin.layouts.admin')

@section('title', 'Users')

@section('content')
@php
    $stats = [
        'total' => $users->total(),
        'admin' => $users->whereIn('role', ['admin', 'super_admin'])->count(),
        'customer' => $users->where('role', 'customer')->count(),
    ];
@endphp

<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:24px; font-weight:700; color:#111827;">Users</h1>
            <p style="margin:4px 0 0; font-size:14px; color:#6B7280;">Kelola pengguna sistem</p>
        </div>
        <div style="display:flex; align-items:center; gap:8px;">
            <span style="background:#ECFDF5; color:#047857; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">{{ $stats['admin'] }} Admin</span>
            <span style="background:#F3F4F6; color:#6B7280; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">{{ $stats['customer'] }} Customer</span>
            <a href="{{ route('office.users.create') }}" style="background:#4F46E5; color:#fff; padding:8px 16px; border-radius:8px; font-size:14px; font-weight:600; text-decoration:none;">
                + Tambah User
            </a>
        </div>
    </div>

    {{-- Search --}}
    <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; padding:20px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <form method="GET" style="display:flex; flex-wrap:wrap; align-items:flex-end; gap:12px;">
            <div style="flex:1; min-width:200px;">
                <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Kata Kunci</label>
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama / email / HP"
                       style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
            </div>
            <button type="submit" style="background:#4F46E5; color:#fff; border:none; border-radius:8px; padding:10px 20px; font-size:14px; font-weight:600; cursor:pointer;">
                Cari
            </button>
            @if($q)
                <a href="{{ route('office.users.index') }}" style="border:1px solid #E5E7EB; background:#fff; color:#374151; border-radius:8px; padding:10px 16px; font-size:14px; font-weight:500; text-decoration:none;">
                    Reset
                </a>
            @endif
        </form>
    </div>

    {{-- Tabel --}}
    <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid #F3F4F6; flex-wrap:wrap; gap:12px;">
            <div style="display:flex; align-items:center; gap:12px;">
                <label style="display:flex; align-items:center; gap:6px; font-size:14px; color:#374151;">
                    <input type="checkbox" id="user-select-all" style="accent-color:#4F46E5; width:16px; height:16px;">
                    Pilih Semua
                </label>
                <span id="user-selected-info" style="font-size:13px; color:#6B7280;">0 terpilih</span>
            </div>
            <button type="button" id="user-bulk-save" style="background:#4F46E5; color:#fff; border:none; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">
                Simpan Perubahan
            </button>
        </div>

        @if ($users->isNotEmpty())
            <div style="overflow-x:auto;">
                <table style="width:100%; font-size:14px; border-collapse:collapse;">
                    <thead>
                        <tr style="background:#F9FAFB; border-bottom:1px solid #F3F4F6;">
                            <th style="padding:12px 16px; width:40px;"></th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Nama</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Email</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">No HP</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Role</th>
                            <th style="padding:12px 16px; text-align:right; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="user-list">
                        @foreach ($users as $user)
                            <tr data-user-row style="border-bottom:1px solid #F3F4F6;">
                                <td style="padding:12px 16px; text-align:center;">
                                    <input type="checkbox" class="user-checkbox" data-id="{{ $user->id }}" style="accent-color:#4F46E5; width:16px; height:16px;">
                                </td>
                                <td style="padding:12px 16px;">
                                    <input type="text" value="{{ $user->name }}" data-field="name" data-orig="{{ $user->name }}"
                                           style="width:100%; border:1px solid #E5E7EB; border-radius:6px; padding:6px 10px; font-size:14px;">
                                </td>
                                <td style="padding:12px 16px;">
                                    <input type="text" value="{{ $user->email }}" data-field="email" data-orig="{{ $user->email }}"
                                           style="width:100%; border:1px solid #E5E7EB; border-radius:6px; padding:6px 10px; font-size:14px;">
                                </td>
                                <td style="padding:12px 16px; font-size:13px; color:#6B7280;">{{ $user->no_hp ?? '—' }}</td>
                                <td style="padding:12px 16px;">
                                    @if (auth()->user()->can('changeRole', $user))
                                        <select data-field="role" data-orig="{{ $user->role }}"
                                                style="border:1px solid #E5E7EB; border-radius:6px; padding:6px 8px; font-size:13px;">
                                            <option value="crush" @selected($user->role === 'crush')>crush</option>
                                            <option value="customer" @selected($user->role === 'customer')>customer</option>
                                            <option value="admin" @selected($user->role === 'admin')>admin</option>
                                            <option value="super_admin" @selected($user->role === 'super_admin')>super_admin</option>
                                        </select>
                                    @else
                                        <span style="background:#F3F4F6; color:#6B7280; font-size:11px; font-weight:600; padding:4px 10px; border-radius:9999px;">{{ $user->role }}</span>
                                    @endif
                                </td>
                                <td style="padding:12px 16px; text-align:right;">
                                    <div style="display:flex; align-items:center; justify-content:flex-end; gap:6px;">
                                        <a href="{{ route('office.users.edit', $user) }}"
                                           style="border:1px solid #E5E7EB; background:#fff; color:#374151; border-radius:6px; padding:4px 10px; font-size:12px; text-decoration:none;">
                                            Edit
                                        </a>
                                        @if (\Illuminate\Support\Facades\Route::has('office.users.notify'))
                                            <button type="button" onclick="document.getElementById('notify-{{ $user->id }}').showModal()"
                                                    style="border:1px solid #E5E7EB; background:#fff; color:#374151; border-radius:6px; padding:4px 10px; font-size:12px; cursor:pointer;">
                                                Notif
                                            </button>
                                        @endif
                                        @if (in_array($user->id, $blockedUserIds, true))
                                            <button type="button" onclick="document.getElementById('del-{{ $user->id }}').showModal()"
                                                    style="border:1px solid #FECACA; background:#FEF2F2; color:#DC2626; border-radius:6px; padding:4px 10px; font-size:12px; cursor:pointer;">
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
            <div style="padding:16px 20px; border-top:1px solid #F3F4F6; display:flex; justify-content:space-between; align-items:center;">
                <p style="margin:0; font-size:13px; color:#6B7280;"><strong style="color:#111827;">{{ $users->count() }}</strong> user di halaman ini</p>
                <p style="margin:0; font-size:12px; color:#9CA3AF;">Edit langsung di baris → Simpan Perubahan</p>
            </div>
        @else
            <div style="padding:48px 20px; text-align:center; color:#6B7280;">
                <i class="bi bi-people" style="font-size:40px; display:block; margin-bottom:8px; color:#D1D5DB;"></i>
                <p style="margin:0; font-size:14px;">Tidak ada user ditemukan</p>
            </div>
        @endif
    </div>

    @if($users->hasPages())
        <div style="margin-top:20px;">{{ $users->links() }}</div>
    @endif

    <div style="margin-top:20px; background:#F9FAFB; border:1px solid #F3F4F6; border-radius:12px; padding:16px; font-size:13px; color:#6B7280;">
        <i class="bi bi-info-circle" style="color:#4F46E5; margin-right:6px;"></i>
        Edit nama, email, dan role langsung di tabel lalu klik Simpan Perubahan.
    </div>

</div>

{{-- Dialogs --}}
@foreach ($users as $user)
    @if (in_array($user->id, $blockedUserIds, true))
        <dialog id="del-{{ $user->id }}" style="margin:auto; width:calc(100% - 2rem); max-width:400px; border:1px solid #E5E7EB; border-radius:16px; padding:0; box-shadow:0 25px 50px rgba(0,0,0,0.15);">
            <form method="POST" action="{{ route('office.users.destroy', $user) }}" style="padding:24px;">
                @csrf @method('DELETE')
                <p style="margin:0; font-size:15px; font-weight:600; color:#111827;">Hard Delete "{{ $user->name }}"?</p>
                <p style="margin:8px 0 0; font-size:13px; color:#6B7280;">Ketik email persis untuk konfirmasi.</p>
                <input type="text" name="confirm_email" placeholder="{{ $user->email }}" required
                       oninput="this.form.querySelector('[type=submit]').disabled = this.value !== '{{ $user->email }}'"
                       style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:10px 12px; font-size:14px; margin-top:12px; box-sizing:border-box;">
                <div style="margin-top:16px; display:flex; justify-content:flex-end; gap:8px;">
                    <button type="button" onclick="document.getElementById('del-{{ $user->id }}').close()" style="border:1px solid #E5E7EB; background:#fff; color:#374151; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:500; cursor:pointer;">Batal</button>
                    <button type="submit" disabled style="background:#DC2626; color:#fff; border:none; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">Hapus</button>
                </div>
            </form>
        </dialog>
    @endif

    @if (\Illuminate\Support\Facades\Route::has('office.users.notify'))
        <dialog id="notify-{{ $user->id }}" style="margin:auto; width:calc(100% - 2rem); max-width:400px; border:1px solid #E5E7EB; border-radius:16px; padding:0; box-shadow:0 25px 50px rgba(0,0,0,0.15);">
            <form method="POST" action="{{ route('office.users.notify', $user) }}" style="padding:24px;">
                @csrf
                <p style="margin:0; font-size:15px; font-weight:600; color:#111827;">Kirim Notifikasi</p>
                <p style="margin:4px 0 0; font-size:13px; color:#6B7280;">ke {{ $user->name }}</p>
                <input type="text" name="title" placeholder="Judul notifikasi" required maxlength="255"
                       style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:10px 12px; font-size:14px; margin-top:12px; box-sizing:border-box;">
                <textarea name="message" rows="3" required maxlength="1000" placeholder="Pesan..."
                          style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:10px 12px; font-size:14px; margin-top:8px; box-sizing:border-box; resize:vertical;"></textarea>
                <input type="text" name="link" placeholder="Link (opsional)" maxlength="255"
                       style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:10px 12px; font-size:14px; margin-top:8px; box-sizing:border-box;">
                <div style="margin-top:16px; display:flex; justify-content:flex-end; gap:8px;">
                    <button type="button" onclick="document.getElementById('notify-{{ $user->id }}').close()" style="border:1px solid #E5E7EB; background:#fff; color:#374151; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:500; cursor:pointer;">Batal</button>
                    <button type="submit" style="background:#4F46E5; color:#fff; border:none; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">Kirim</button>
                </div>
            </form>
        </dialog>
    @endif
@endforeach

{{-- Modal --}}
<div id="user-modal" style="position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,0.4); display:none; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:16px; padding:28px; width:380px; box-shadow:0 25px 50px rgba(0,0,0,0.15);">
        <div style="display:flex; align-items:center; gap:12px;">
            <div id="user-modal-icon" style="width:44px; height:44px; border-radius:50%; display:flex; align-items:center; justify-content:center; background:#F0FDF4;"></div>
            <div>
                <p id="user-modal-title" style="font-size:15px; font-weight:600; color:#111827; margin:0;">Berhasil</p>
                <p id="user-modal-text" style="font-size:13px; color:#6B7280; margin:4px 0 0;"></p>
            </div>
        </div>
        <div style="margin-top:20px; display:flex; justify-content:flex-end;">
            <button id="user-modal-ok" style="padding:8px 20px; border-radius:8px; border:none; background:#111827; color:#fff; font-size:13px; font-weight:600; cursor:pointer;">Mengerti</button>
        </div>
    </div>
</div>

@php
    $userCfg = ['csrf' => csrf_token(), 'baseUrl' => route('office.users.index')];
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

    var saveBtn = document.getElementById('user-bulk-save');
    if (saveBtn && list) {
        saveBtn.addEventListener('click', function () {
            var rows = list.querySelectorAll('[data-user-row]');
            var pending = [];
            rows.forEach(function (row) {
                var fields = {}; var changed = false;
                row.querySelectorAll('[data-field]').forEach(function (el) {
                    var val = el.value;
                    if (val !== el.getAttribute('data-orig')) changed = true;
                    fields[el.getAttribute('data-field')] = val;
                });
                if (changed) {
                    pending.push({ row: row, id: row.querySelector('.user-checkbox').getAttribute('data-id'), fields: fields });
                }
            });
            if (!pending.length) { showUserModal('info', 'Tidak ada perubahan', 'Semua data masih sama.'); return; }

            saveBtn.disabled = true;
            saveBtn.textContent = 'Menyimpan...';
            var done = 0, success = 0, fail = 0;

            pending.forEach(function (item) {
                var form = new FormData();
                form.append('_token', config.csrf);
                form.append('_method', 'PUT');
                form.append('name', item.fields.name);
                form.append('email', item.fields.email);
                if (item.fields.role !== undefined) form.append('role', item.fields.role);

                fetch(config.baseUrl + '/' + item.id, { method: 'POST', body: form, headers: { 'X-CSRF-TOKEN': config.csrf } })
                .then(function (r) {
                    if (r.ok) {
                        success++;
                        item.row.querySelectorAll('[data-field]').forEach(function (el) { el.setAttribute('data-orig', el.value); });
                    } else fail++;
                })
                .catch(function () { fail++; })
                .finally(function () {
                    done++;
                    if (done === pending.length) {
                        saveBtn.disabled = false;
                        saveBtn.textContent = 'Simpan Perubahan';
                        clearSelections();
                        if (fail === 0) showUserModal('success', 'Berhasil disimpan', success + ' user berhasil diperbarui.');
                        else if (success === 0) showUserModal('error', 'Gagal menyimpan', 'Semua gagal disimpan.');
                        else showUserModal('info', 'Sebagian berhasil', success + ' berhasil, ' + fail + ' gagal.');
                    }
                });
            });
        });
    }
})();
</script>
@endsection