@extends('admin.layouts.admin')

@section('title', 'Game')

@section('content')
    <style>
        .gm-switch { position:relative; display:inline-flex; width:40px; height:22px; vertical-align:middle; }
        .gm-switch input { position:absolute; opacity:0; width:0; height:0; }
        .gm-slider { position:absolute; inset:0; background:#E5E7EB; border-radius:9999px; transition:background .2s; cursor:pointer; }
        .gm-slider::before { content:''; position:absolute; height:18px; width:18px; left:2px; top:2px; background:#fff; border-radius:50%;
                             box-shadow:0 1px 2px rgba(0,0,0,.2); transition:transform .2s; }
        .gm-switch input:checked + .gm-slider { background:#4F46E5; }
        .gm-switch input:checked + .gm-slider::before { transform:translateX(18px); }
        .gm-switch input:focus-visible + .gm-slider { outline:2px solid #4338CA; outline-offset:2px; }
    </style>
@php
    $stats = [
        'total' => $games->count(),
        'active' => $games->where('is_active', true)->count(),
        'inactive' => $games->where('is_active', false)->count(),
    ];
@endphp

<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:24px; font-weight:700; color:#111827;">Game</h1>
            <p style="margin:4px 0 0; font-size:14px; color:#6B7280;">Kelola game dan katalog</p>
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
            <h2 style="margin:0; font-size:16px; font-weight:600; color:#111827;">Tambah Game</h2>
        </div>

        <form method="POST" action="{{ route('office.games.store') }}" enctype="multipart/form-data" style="padding:20px;">
            @csrf

            @if ($errors->any())
                <div style="background:#FEF2F2; border:1px solid #FECACA; color:#991B1B; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13px;">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <div style="display:flex; flex-wrap:wrap; align-items:flex-end; gap:12px; margin-bottom:16px;">
                <div style="display:flex; align-items:center; gap:8px;">
                    <div id="game-add-preview" style="width:40px; height:40px; border:1px solid #E5E7EB; border-radius:8px; background:#F9FAFB; display:flex; align-items:center; justify-content:center; overflow:hidden;">
                        <i class="bi bi-controller" style="color:#9CA3AF;"></i>
                    </div>
                    <label style="display:inline-flex; align-items:center; gap:6px; border:1px solid #E5E7EB; background:#fff; padding:8px 12px; border-radius:8px; font-size:13px; color:#374151; cursor:pointer;">
                        <i class="bi bi-cloud-arrow-up"></i>
                        <span class="game-add-file-label">Logo</span>
                        <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp" style="display:none;" onchange="previewGameAdd(this)">
                    </label>
                </div>

                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Nama <span style="color:#DC2626;">*</span></label>
                    <input type="text" name="name" id="game-name-input" required value="{{ old('name') }}" placeholder="cth: Genshin Impact"
                           style="width:220px; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px;">
                </div>

                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Slug</label>
                    <input type="text" name="slug" id="game-slug-input" value="{{ old('slug') }}" placeholder="genshin-impact"
                           style="width:160px; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:13px; font-family:monospace;">
                </div>

                <div style="display:flex; align-items:center; height:40px;">
                    <label style="display:flex; align-items:center; gap:6px; font-size:14px; color:#374151;">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) style="accent-color:#4F46E5; width:16px; height:16px;">
                        Aktif
                    </label>
                </div>

                <button type="submit" style="background:#4F46E5; color:#fff; border:none; border-radius:8px; padding:10px 20px; font-size:14px; font-weight:600; cursor:pointer;">
                    + Tambah
                </button>
            </div>

            <div style="display:flex; flex-wrap:wrap; gap:16px; align-items:flex-end;">
                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Default Store</label>
                    <select name="default_store_id" style="border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; min-width:180px;">
                        <option value="">— ikut game —</option>
                        @foreach ($stores as $store)
                            <option value="{{ $store->id }}" @selected(old('default_store_id') == $store->id)>{{ $store->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <span style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Developer</span>
                    <div style="display:flex; flex-wrap:wrap; gap:12px;">
                        @foreach ($developers as $dev)
                            <label style="display:flex; align-items:center; gap:6px; font-size:14px; color:#374151;">
                                <input type="checkbox" name="developers[]" value="{{ $dev->id }}"
                                       @checked(in_array($dev->id, old('developers', []))) style="accent-color:#4F46E5;">
                                {{ $dev->name }}
                            </label>
                        @endforeach
                        @if ($developers->isEmpty())
                            <span style="font-size:13px; color:#9CA3AF;">Belum ada developer.</span>
                        @endif
                    </div>
                </div>
            </div>

            <p style="margin:12px 0 0; font-size:12px; color:#9CA3AF;">
                JPG, PNG, WebP — Maks 5 MB · Game otomatis tampil di navigasi & katalog
            </p>
        </form>
    </div>

    {{-- Tabel --}}
    <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid #F3F4F6; flex-wrap:wrap; gap:12px;">
            <div style="display:flex; align-items:center; gap:12px;">
                <label style="display:flex; align-items:center; gap:6px; font-size:14px; color:#374151;">
                    <input type="checkbox" id="game-select-all" style="accent-color:#4F46E5; width:16px; height:16px;">
                    Pilih Semua
                </label>
                <span id="game-selected-info" style="font-size:13px; color:#6B7280;">0 terpilih</span>
            </div>
            <div style="display:flex; gap:8px;">
                <button type="button" id="game-bulk-save"
                        style="background:#4F46E5; color:#fff; border:none; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">
                    Simpan Perubahan
                </button>
                <button type="button" id="game-bulk-delete"
                        style="border:1px solid #FECACA; background:#FEF2F2; color:#DC2626; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">
                    Hapus Terpilih
                </button>
            </div>
        </div>

        @if ($games->isNotEmpty())
            <div style="overflow-x:auto;">
                <table style="width:100%; font-size:14px; border-collapse:collapse;">
                    <thead>
                        <tr style="background:#F9FAFB; border-bottom:1px solid #F3F4F6;">
                            <th style="padding:12px 16px; width:40px;"></th>
                            <th style="padding:12px 16px; width:50px;"></th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Nama</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Slug</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Store</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Developer</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Logo</th>
                            <th style="padding:12px 16px; text-align:center; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Aktif</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($games as $game)
                            <tr data-game-row style="border-bottom:1px solid #F3F4F6;">
                                <td style="padding:12px 16px; text-align:center;">
                                    <input type="checkbox" class="game-checkbox" data-id="{{ $game->id }}" style="accent-color:#4F46E5; width:16px; height:16px;">
                                </td>
                                <td style="padding:12px 16px;">
                                    <div style="width:36px; height:36px; border-radius:8px; overflow:hidden; border:1px solid #E5E7EB; background:#F9FAFB; display:flex; align-items:center; justify-content:center;">
                                        @if ($game->logo_path)
                                            <img src="{{ \Illuminate\Support\Facades\Storage::url($game->logo_path) }}" alt="" style="width:100%; height:100%; object-fit:cover;">
                                        @else
                                            <i class="bi bi-controller" style="color:#9CA3AF;"></i>
                                        @endif
                                    </div>
                                </td>
                                <td style="padding:12px 16px;">
                                    <input type="text" value="{{ $game->name }}" data-field="name" data-orig="{{ $game->name }}"
                                           style="width:100%; min-width:150px; max-width:240px; border:1px solid #E5E7EB; border-radius:6px; padding:6px 10px; font-size:14px;">
                                </td>
                                <td style="padding:12px 16px;">
                                    <input type="text" value="{{ $game->slug }}" data-field="slug" data-orig="{{ $game->slug }}"
                                           style="width:100%; min-width:130px; max-width:200px; border:1px solid #E5E7EB; border-radius:6px; padding:6px 10px; font-size:13px; font-family:monospace;">
                                </td>
                                <td style="padding:12px 16px;">
                                    <select data-field="default_store_id" data-orig="{{ $game->default_store_id }}"
                                            style="width:100%; min-width:170px; border:1px solid #E5E7EB; border-radius:6px; padding:6px 10px; font-size:13px;">
                                        <option value="">—</option>
                                        @foreach ($stores as $store)
                                            <option value="{{ $store->id }}" @selected($game->default_store_id == $store->id)>{{ $store->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td style="padding:12px 16px; position:relative;">
                                    <details class="dev-dropdown" data-orig-devs="{{ $game->developers->pluck('id')->implode(',') }}">
                                        <summary style="cursor:pointer; list-style:none; min-width:190px; border:1px solid #E5E7EB; border-radius:6px; padding:6px 10px; font-size:13px; display:flex; justify-content:space-between; align-items:center; gap:8px;">
                                            <span class="dev-badges" style="display:flex; gap:4px; flex-wrap:wrap;">
                                                @forelse ($game->developers as $dev)
                                                    <span style="background:#F3F4F6; color:#374151; font-size:11px; padding:2px 8px; border-radius:9999px;">{{ $dev->name }}</span>
                                                @empty
                                                    <span style="color:#9CA3AF; font-size:12px;">Pilih...</span>
                                                @endforelse
                                            </span>
                                            <i class="bi bi-chevron-down" style="font-size:12px; color:#9CA3AF;"></i>
                                        </summary>
                                        <div style="position:absolute; left:0; top:100%; z-index:50; margin-top:4px; width:200px; background:#fff; border:1px solid #E5E7EB; border-radius:8px; padding:8px 0; box-shadow:0 4px 12px rgba(0,0,0,0.1);">
                                            @foreach ($developers as $dev)
                                                <label style="display:flex; align-items:center; gap:8px; padding:6px 12px; font-size:13px; cursor:pointer;">
                                                    <input type="checkbox" class="dev-check" value="{{ $dev->id }}" data-dev-name="{{ $dev->name }}"
                                                           @checked($game->developers->pluck('id')->contains($dev->id)) style="accent-color:#4F46E5;">
                                                    {{ $dev->name }}
                                                </label>
                                            @endforeach
                                        </div>
                                    </details>
                                </td>
                                <td style="padding:12px 16px;">
                                    <div style="display:flex; align-items:center; gap:8px;">
                                        <div class="game-row-preview" style="width:32px; height:32px; border-radius:8px; overflow:hidden; border:1px solid #E5E7EB; background:#F9FAFB; display:flex; align-items:center; justify-content:center;">
                                            @if ($game->logo_path)
                                                <img src="{{ \Illuminate\Support\Facades\Storage::url($game->logo_path) }}" alt="" style="width:100%; height:100%; object-fit:cover;">
                                            @else
                                                <i class="bi bi-image" style="color:#9CA3AF; font-size:12px;"></i>
                                            @endif
                                        </div>
                                        <label style="display:inline-flex; align-items:center; gap:4px; border:1px solid #E5E7EB; background:#fff; padding:4px 8px; border-radius:6px; font-size:11px; color:#6B7280; cursor:pointer;">
                                            <i class="bi bi-cloud-arrow-up"></i>
                                            <span class="game-row-file-label">Ganti</span>
                                            <input type="file" data-field="logo" accept=".jpg,.jpeg,.png,.webp" class="game-row-file-input" style="display:none;">
                                        </label>
                                    </div>
                                </td>
                                <td style="padding:12px 16px; text-align:center;">
                                    <label class="gm-switch" title="Aktif / Nonaktif">
                                        <input type="checkbox" data-field="is_active" data-orig="{{ $game->is_active ? '1' : '0' }}" @checked($game->is_active)>
                                        <span class="gm-slider"></span>
                                    </label>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="padding:16px 20px; border-top:1px solid #F3F4F6; display:flex; justify-content:space-between; align-items:center;">
                <p style="margin:0; font-size:13px; color:#6B7280;"><strong style="color:#111827;">{{ $games->count() }}</strong> game</p>
                <p style="margin:0; font-size:12px; color:#9CA3AF;">Edit langsung di baris → Simpan Perubahan</p>
            </div>
        @else
            <div style="padding:48px 20px; text-align:center; color:#6B7280;">
                <i class="bi bi-controller" style="font-size:40px; display:block; margin-bottom:8px; color:#D1D5DB;"></i>
                <p style="margin:0; font-size:14px;">Belum ada game</p>
            </div>
        @endif
    </div>

    <div style="margin-top:20px; background:#F9FAFB; border:1px solid #F3F4F6; border-radius:12px; padding:16px; font-size:13px; color:#6B7280;">
        <i class="bi bi-info-circle" style="color:#4F46E5; margin-right:6px;"></i>
        Game terhubung ke <strong>products.game_id</strong> dan <strong>developer_game</strong> pivot.
        Game yang masih punya produk tidak bisa dihapus.
    </div>

</div>

{{-- Modal --}}
<div id="game-modal" style="position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,0.4); display:none; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:16px; padding:28px; width:380px; box-shadow:0 25px 50px rgba(0,0,0,0.15);">
        <div style="display:flex; align-items:center; gap:12px;">
            <div id="game-modal-icon" style="width:44px; height:44px; border-radius:50%; display:flex; align-items:center; justify-content:center; background:#F0FDF4;"></div>
            <div>
                <p id="game-modal-title" style="font-size:15px; font-weight:600; color:#111827; margin:0;">Berhasil</p>
                <p id="game-modal-text" style="font-size:13px; color:#6B7280; margin:4px 0 0;"></p>
            </div>
        </div>
        <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:8px;">
            <button id="game-modal-cancel" style="display:none; padding:8px 16px; border-radius:8px; border:1px solid #E5E7EB; background:#fff; font-size:13px; font-weight:500; color:#374151; cursor:pointer;">Batal</button>
            <button id="game-modal-ok" style="padding:8px 20px; border-radius:8px; border:none; background:#4F46E5; color:#fff; font-size:13px; font-weight:600; cursor:pointer;">Mengerti</button>
        </div>
    </div>
</div>

@php
    $gameConfig = ['csrf' => csrf_token(), 'baseUrl' => route('office.games.index')];
@endphp
<script type="application/json" id="game-page-config">{!! json_encode($gameConfig) !!}</script>

<script>
(function () {
    var config = JSON.parse(document.getElementById('game-page-config').textContent);

    // Auto-slug
    var nameInput = document.getElementById('game-name-input');
    var slugInput = document.getElementById('game-slug-input');
    if (nameInput && slugInput) {
        nameInput.addEventListener('input', function () {
            slugInput.value = this.value.toLowerCase().replace(/[^a-z0-9\s-]/g, '').replace(/\s+/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
        });
    }

    window.previewGameAdd = function (input) {
        var preview = document.getElementById('game-add-preview');
        var label = input.closest('label').querySelector('.game-add-file-label');
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function (e) { preview.innerHTML = '<img src="' + e.target.result + '" style="width:100%;height:100%;object-fit:cover;">'; };
            reader.readAsDataURL(input.files[0]);
            if (label) label.textContent = input.files[0].name.substring(0, 10) + '..';
        } else {
            preview.innerHTML = '<i class="bi bi-controller" style="color:#9CA3AF;"></i>';
            if (label) label.textContent = 'Logo';
        }
    };

    document.querySelectorAll('[data-game-row]').forEach(function (row) {
        var nameEl = row.querySelector('[data-field="name"]');
        var slugEl = row.querySelector('[data-field="slug"]');
        if (nameEl && slugEl) {
            nameEl.addEventListener('input', function () {
                slugEl.value = this.value.toLowerCase().replace(/[^a-z0-9\s-]/g, '').replace(/\s+/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
            });
        }
    });

    function getRowDevIds(row) {
        var ids = [];
        row.querySelectorAll('.dev-check:checked').forEach(function (cb) { ids.push(cb.value); });
        return ids;
    }

    function devsChanged(row) {
        var dd = row.querySelector('.dev-dropdown');
        if (!dd) return false;
        var orig = (dd.getAttribute('data-orig-devs') || '').split(',').filter(Boolean).sort().join(',');
        var now = getRowDevIds(row).slice().sort().join(',');
        return orig !== now;
    }

    function updateDevBadges(dd) {
        var badges = dd.querySelector('.dev-badges');
        if (!badges) return;
        var checked = dd.querySelectorAll('.dev-check:checked');
        var html = '';
        checked.forEach(function (cb, i) {
            if (i < 2) {
                html += '<span style="background:#F3F4F6;color:#374151;font-size:11px;padding:2px 8px;border-radius:9999px;">' + cb.getAttribute('data-dev-name') + '</span>';
            }
        });
        if (checked.length > 2) {
            html += '<span style="background:#F3F4F6;color:#6B7280;font-size:11px;padding:2px 8px;border-radius:9999px;">+' + (checked.length - 2) + '</span>';
        }
        if (checked.length === 0) {
            html = '<span style="color:#9CA3AF;font-size:12px;">Pilih...</span>';
        }
        badges.innerHTML = html;
    }

    document.querySelectorAll('.dev-dropdown').forEach(function (dd) {
        dd.addEventListener('toggle', function () {
            var tr = dd.closest('[data-game-row]');
            if (!tr) return;
            if (dd.open) {
                tr.style.position = 'relative';
                tr.style.zIndex = '50';
            } else {
                tr.style.zIndex = '';
                tr.style.position = '';
            }
        });
        dd.addEventListener('change', function (e) {
            if (e.target.classList.contains('dev-check')) updateDevBadges(dd);
        });
    });

    document.addEventListener('click', function (e) {
        document.querySelectorAll('details.dev-dropdown[open]').forEach(function (dd) {
            if (!dd.contains(e.target)) dd.removeAttribute('open');
        });
    });

    document.querySelectorAll('.game-row-file-input').forEach(function (input) {
        input.addEventListener('change', function () {
            var row = this.closest('[data-game-row]');
            if (!row) return;
            var preview = row.querySelector('.game-row-preview');
            var label = row.querySelector('.game-row-file-label');
            var checkbox = row.querySelector('.game-checkbox');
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
            fd.append('default_store_id', row.querySelector('[data-field="default_store_id"]').value || '');
            fd.append('is_active', row.querySelector('[data-field="is_active"]').checked ? '1' : '0');
            fd.append('logo', file);
            getRowDevIds(row).forEach(function (did) { fd.append('developers[]', did); });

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

    var modalEl = document.getElementById('game-modal');
    var modalIcon = document.getElementById('game-modal-icon');
    var modalTitle = document.getElementById('game-modal-title');
    var modalText = document.getElementById('game-modal-text');
    var modalOk = document.getElementById('game-modal-ok');
    var modalCancel = document.getElementById('game-modal-cancel');

    function showGameModal(type, title, text, onOk, showCancel) {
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

        modalOk.onclick = function () { closeGameModal(); if (onOk) onOk(); };
        modalCancel.onclick = function () { closeGameModal(); };
        modalEl.style.display = 'flex';
    }

    window.closeGameModal = function () { modalEl.style.display = 'none'; };

    var selectAll = document.getElementById('game-select-all');
    var info = document.getElementById('game-selected-info');

    function clearSelections() {
        document.querySelectorAll('.game-checkbox').forEach(function (cb) { cb.checked = false; });
        if (selectAll) selectAll.checked = false;
        if (info) info.textContent = '0 terpilih';
    }

    function updateCounter() {
        if (!info) return;
        info.textContent = document.querySelectorAll('.game-checkbox:checked').length + ' terpilih';
    }

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            document.querySelectorAll('.game-checkbox').forEach(function (cb) { cb.checked = selectAll.checked; });
            updateCounter();
        });
    }
    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('game-checkbox')) updateCounter();
    });

    var saveBtn = document.getElementById('game-bulk-save');
    if (saveBtn) {
        saveBtn.addEventListener('click', function () {
            var rows = document.querySelectorAll('[data-game-row]');
            var pending = [];

            rows.forEach(function (row) {
                var fields = {}; var changed = false;
                row.querySelectorAll('[data-field]').forEach(function (el) {
                    if (el.type === 'file') { if (el.files && el.files.length) changed = true; return; }
                    var val = el.type === 'checkbox' ? (el.checked ? '1' : '0') : el.value;
                    if (val !== el.getAttribute('data-orig')) changed = true;
                    fields[el.getAttribute('data-field')] = val;
                });
                if (devsChanged(row)) changed = true;
                if (changed) {
                    pending.push({ row: row, id: row.querySelector('.game-checkbox').getAttribute('data-id'), fields: fields });
                }
            });

            if (!pending.length) {
                showGameModal('info', 'Tidak ada perubahan', 'Semua data masih sama.');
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
                form.append('default_store_id', item.fields.default_store_id);
                form.append('is_active', item.fields.is_active);

                var logoInput = item.row.querySelector('input[data-field="logo"]');
                if (logoInput && logoInput.files && logoInput.files.length) form.append('logo', logoInput.files[0]);
                getRowDevIds(item.row).forEach(function (did) { form.append('developers[]', did); });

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
                        var dd = item.row.querySelector('.dev-dropdown');
                        if (dd) dd.setAttribute('data-orig-devs', getRowDevIds(item.row).join(','));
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
                            showGameModal('success', 'Berhasil disimpan', success + ' game berhasil diperbarui.');
                        } else if (success === 0) {
                            showGameModal('error', 'Gagal menyimpan', 'Semua gagal disimpan.');
                        } else {
                            showGameModal('info', 'Sebagian berhasil', success + ' berhasil, ' + fail + ' gagal.');
                        }
                    }
                });
            });
        });
    }

    var delBtn = document.getElementById('game-bulk-delete');
    if (delBtn) {
        delBtn.addEventListener('click', function () {
            var checked = document.querySelectorAll('.game-checkbox:checked');
            if (!checked.length) {
                showGameModal('info', 'Belum ada yang dipilih', 'Centang game yang mau dihapus.');
                return;
            }

            showGameModal('info', 'Konfirmasi hapus', 'Hapus ' + checked.length + ' game terpilih?', function () {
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
                            var tr = cb.closest('[data-game-row]');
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
                                showGameModal('success', 'Berhasil dihapus', deleted + ' game berhasil dihapus.');
                            } else if (deleted === 0) {
                                showGameModal('error', 'Gagal dihapus', 'Game yang dipilih tidak bisa dihapus.');
                            } else {
                                showGameModal('info', 'Sebagian terhapus', deleted + ' terhapus, ' + rejected + ' ditolak.');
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