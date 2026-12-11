@extends('admin.layouts.admin')

@section('title', 'Game')

@section('content')
    <style>
        .gm-switch { position:relative; display:inline-flex; width:40px; height:22px; vertical-align:middle; }
        .gm-switch input { position:absolute; opacity:0; width:0; height:0; }
        .gm-slider { position:absolute; inset:0; background:#ddd; border-radius:9999px; transition:background .2s; cursor:pointer; }
        .gm-slider::before { content:''; position:absolute; height:18px; width:18px; left:2px; top:2px; background:#fff; border-radius:50%;
                             box-shadow:0 1px 2px rgba(0,0,0,.2); transition:transform .2s; }
        .gm-switch input:checked + .gm-slider { background:#26222f; }
        .gm-switch input:checked + .gm-slider::before { transform:translateX(18px); }
        .gm-switch input:focus-visible + .gm-slider { outline:2px solid #3F3A4A; outline-offset:2px; }
    </style>
    <style>
        /* Bahasa halaman Pengaturan: baris label kiri + kontrol kanan, sub-blok abu */
        .dv-row { display:grid; grid-template-columns:minmax(140px,190px) minmax(0,1fr); gap:8px 20px; align-items:center; }
        .dv-row + .dv-row { margin-top:14px; }
        .dv-row > label, .dv-row > span { font-size:13.5px; color:#555; line-height:1.4; }
        .dv-row input[type=text], .dv-row input[type=number], .dv-row select { width:100%; max-width:300px; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box; }
        .dv-row input[type=text].dv-mono { max-width:220px; font-size:13px; font-family:'Roboto Mono',monospace; }
        .dv-row .dv-checklist, .dv-grid .dv-checklist { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:10px 16px; }
        .dv-checklist label { display:flex; align-items:center; gap:8px; font-size:14px; color:#555; min-width:0; }
        .dv-checklist label > span { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .dv-check { appearance:none; -webkit-appearance:none; width:16px; height:16px; margin:0; border:1.5px solid #ddd; border-radius:4px; background:#fff; cursor:pointer; flex:0 0 auto; position:relative; }
        .dv-check:checked { background:#26222f; border-color:#26222f; }
        .dv-check:checked::after { content:''; position:absolute; left:4px; top:1px; width:4px; height:8px; border:solid #fff; border-width:0 2px 2px 0; transform:rotate(45deg); }
        .dv-check:focus-visible { outline:2px solid #26222f; outline-offset:2px; }
        .dv-hint { margin:4px 0 0; font-size:12px; color:#757575; }
        /* Toggle switch 40x22 (paritas baris Developer) */
        .dv-toggle { position:relative; display:inline-flex; align-items:center; cursor:pointer; }
        .dv-toggle input { position:absolute; opacity:0; width:0; height:0; }
        .dv-toggle-track { width:40px; height:22px; border-radius:9999px; background:#ddd; transition:background .15s; display:inline-block; }
        .dv-toggle input:checked + .dv-toggle-track { background:#26222f; }
        .dv-toggle-knob { position:absolute; left:3px; top:3px; width:16px; height:16px; border-radius:50%; background:#fff; box-shadow:0 1px 2px rgba(0,0,0,0.2); transition:transform .15s; }
        .dv-toggle input:checked ~ .dv-toggle-knob { transform:translateX(18px); }
        .dv-toggle input:focus-visible + .dv-toggle-track { outline:2px solid #26222f; outline-offset:2px; }
        /* Tata letak 3 kolom form Tambah Game */
        .dv-grid { display:grid; grid-template-columns:150px minmax(0,1fr) minmax(0,1fr); gap:20px 28px; }
        .dv-col { display:flex; flex-direction:column; gap:18px; min-width:0; }
        .dv-col > div > label, .dv-col > div > span { display:block; font-size:13.5px; color:#555; margin-bottom:6px; line-height:1.4; }
        .dv-grid input[type=text], .dv-grid select { width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box; background:#fff; }
        @media (max-width:900px) {
            .dv-grid { grid-template-columns:minmax(0,1fr); }
        }
        @media (max-width:640px) {
            .dv-row { grid-template-columns:minmax(0,1fr); gap:6px; }
            .dv-row input[type=text], .dv-row input[type=number], .dv-row select { max-width:none; }
            .dv-row .dv-checklist, .dv-grid .dv-checklist { grid-template-columns:minmax(0,1fr); }
        }
    </style>
@php
    $stats = [
        'total' => $games->count(),
        'active' => $games->where('is_active', true)->count(),
        'inactive' => $games->where('is_active', false)->count(),
    ];
@endphp

<div class="p-4 sm:p-6 lg:p-8">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Game</h1>
            <p style="margin:4px 0 0; font-size:13px; color:#757575;">Kelola game dan katalog.</p>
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
            <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Tambah Game</h2>
        </div>

        <form method="POST" action="{{ route('office.games.store') }}" enctype="multipart/form-data" style="padding:20px;" data-validate data-err-class="fv-err">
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
                        <span>Logo</span>
                        <div data-up data-label-new="Pilih Logo" data-label-change="Ganti Logo">
                            <div class="pf-up-frame" data-up-frame style="width:120px; aspect-ratio:1; border:1px dashed #ddd; border-radius:12px; display:flex; align-items:center; justify-content:center; background:#fff; color:#757575; text-align:center; font-size:12px;">
                                <span>Belum ada logo<br>Seret &amp; lepas di sini</span>
                            </div>
                            <label style="display:block; margin-top:10px; width:120px; border:1px solid #ddd; background:#fff; padding:8px; border-radius:9999px; font-size:13px; text-align:center; cursor:pointer;">
                                <span data-up-label>Pilih Logo</span>
                                <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp" data-up-input hidden>
                            </label>
                            <p data-up-err hidden style="margin:6px 0 0; max-width:140px; font-size:12px; color:#9E2B25;"></p>
                            <p class="dv-hint">JPG, PNG, atau WebP · maks 5 MB.</p>
                        </div>
                    </div>
                </div>
                <div class="dv-col">
                    <div>
                        <label for="game-name-input">Nama <span style="color:#9E2B25;">*</span></label>
                        <input type="text" name="name" id="game-name-input" required value="{{ old('name') }}" placeholder="cth: Genshin Impact">
                    </div>
                    <div>
                        <label for="game-slug-input">Slug</label>
                        <input type="text" name="slug" id="game-slug-input" value="{{ old('slug') }}" placeholder="genshin-impact" style="font-size:13px; font-family:'Roboto Mono',monospace;">
                    </div>
                    <div>
                        <span>Status</span>
                        <div style="display:flex; align-items:center; gap:10px;">
                            <label class="dv-toggle">
                                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))>
                                <span class="dv-toggle-track"></span>
                                <span class="dv-toggle-knob"></span>
                            </label>
                            <span>Aktif</span>
                        </div>
                    </div>
                </div>
                <div class="dv-col">
                    <div>
                        <label for="game-store-select">Toko Bawaan</label>
                        <select name="default_store_id" id="game-store-select">
                            <option value="">— ikut game —</option>
                            @foreach ($stores as $store)
                                <option value="{{ $store->id }}" @selected(old('default_store_id') == $store->id)>{{ $store->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <span>Developer</span>
                        <div class="dv-checklist">
                            @foreach ($developers as $dev)
                                <label>
                                    <input type="checkbox" name="developers[]" value="{{ $dev->id }}" class="dv-check"
                                           @checked(in_array($dev->id, old('developers', [])))>
                                    <span title="{{ $dev->name }}">{{ $dev->name }}</span>
                                </label>
                            @endforeach
                            @if ($developers->isEmpty())
                                <span style="font-size:13px; color:#757575;">Belum ada developer — buat dulu di menu Developer.</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div style="margin-top:16px;">
                <button type="submit" style="background:#26222f; color:#fff; border:none; border-radius:9999px; padding:10px 20px; font-size:13.5px; font-weight:600; cursor:pointer;">
                    + Tambah Game
                </button>
            </div>

        </form>
    </div>

    {{-- Tabel --}}
    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
            <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Daftar Game</h2>
            <p style="margin:2px 0 0; font-size:12.5px; color:#757575;">Sunting langsung di baris, lalu Simpan Perubahan.</p>
        </div>
        {{-- Toolbar bulk: gak ada gunanya saat tabel kosong — sembunyikan --}}
        @if ($games->count())
        <div style="display:flex; justify-content:space-between; align-items:center; padding:12px 20px; border-bottom:1px solid #F9FAFB; flex-wrap:wrap; gap:12px;">
            <div style="display:flex; align-items:center; gap:12px;">
                <label style="display:flex; align-items:center; gap:6px; font-size:14px; color:#555;">
                    <input type="checkbox" id="game-select-all" style="accent-color:#26222f; width:16px; height:16px;">
                    Pilih Semua
                </label>
                <span id="game-selected-info" style="font-size:13px; color:#757575;">0 terpilih</span>
            </div>
            <div style="display:flex; gap:8px;">
                <button type="button" id="game-bulk-save"
                        style="background:#26222f; color:#fff; border:none; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">
                    Simpan Perubahan
                </button>
                <button type="button" id="game-bulk-delete"
                        style="border:1px solid #F3C4C4; background:#FFF5F5; color:#9E2B25; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">
                    Hapus Terpilih
                </button>
            </div>
        </div>

        {{-- Bulk-assign: pilih banyak game → tetapkan toko/developer sekali jalan --}}
        <div id="game-bulk-assign-bar" style="display:none; align-items:flex-end; gap:16px; flex-wrap:wrap; padding:12px 20px; background:#F9FAFB; border-bottom:1px solid #F0F1F3;">
            <div>
                <label style="display:block; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em; margin-bottom:4px;">Toko bawaan</label>
                <select id="bulk-store" style="min-width:190px; border:1px solid #ddd; border-radius:8px; padding:6px 10px; font-size:13px; background:#fff;">
                    <option value="">— jangan ubah —</option>
                    <option value="__clear__">— kosongkan —</option>
                    @foreach ($stores as $store)
                        <option value="{{ $store->id }}">{{ $store->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label style="display:block; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em; margin-bottom:4px;">Aksi developer</label>
                <select id="bulk-dev-mode" style="min-width:140px; border:1px solid #ddd; border-radius:8px; padding:6px 10px; font-size:13px; background:#fff;">
                    <option value="">— jangan ubah —</option>
                    <option value="add">Tambah</option>
                    <option value="replace">Ganti semua</option>
                    <option value="remove">Hapus</option>
                </select>
            </div>
            <div id="bulk-dev-wrap" style="display:none;">
                <label style="display:block; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em; margin-bottom:4px;">Developer (pilih ≥1)</label>
                <select id="bulk-devs" multiple size="3" style="min-width:190px; max-height:84px; border:1px solid #ddd; border-radius:8px; padding:4px 8px; font-size:13px; background:#fff;">
                    @foreach ($developers as $dev)
                        <option value="{{ $dev->id }}">{{ $dev->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="button" id="game-bulk-apply"
                    style="background:#26222f; color:#fff; border:none; border-radius:8px; padding:8px 18px; font-size:13px; font-weight:600; cursor:pointer;">
                Terapkan ke 0 terpilih
            </button>
        </div>
        @endif

        @if ($games->isNotEmpty())
            <div style="overflow-x:auto;">
                <table style="width:100%; font-size:14px; border-collapse:collapse;">
                    <thead>
                        <tr style="background:#F9FAFB; border-bottom:1px solid #F9FAFB;">
                            <th style="padding:12px 16px; width:40px;"></th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Nama</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Slug</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Toko</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Developer</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Logo</th>
                            <th style="padding:12px 16px; text-align:center; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Aktif</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($games as $game)
                            <tr data-game-row style="border-bottom:1px solid #F9FAFB;">
                                <td style="padding:12px 16px; text-align:center;">
                                    <input type="checkbox" class="game-checkbox" data-id="{{ $game->id }}" style="accent-color:#26222f; width:16px; height:16px;">
                                </td>
                                <td style="padding:12px 16px;">
                                    <input type="text" value="{{ $game->name }}" data-field="name" data-orig="{{ $game->name }}"
                                           style="width:100%; min-width:150px; max-width:240px; border:1px solid #ddd; border-radius:8px; padding:6px 10px; font-size:14px;">
                                </td>
                                <td style="padding:12px 16px;">
                                    <input type="text" value="{{ $game->slug }}" data-field="slug" data-orig="{{ $game->slug }}"
                                           style="width:100%; min-width:130px; max-width:200px; border:1px solid #ddd; border-radius:8px; padding:6px 10px; font-size:13px; font-family:'Roboto Mono',monospace;">
                                </td>
                                <td style="padding:12px 16px;">
                                    <select data-field="default_store_id" data-orig="{{ $game->default_store_id }}"
                                            style="width:100%; min-width:170px; border:1px solid #ddd; border-radius:8px; padding:6px 10px; font-size:13px;">
                                        <option value="">—</option>
                                        @foreach ($stores as $store)
                                            <option value="{{ $store->id }}" @selected($game->default_store_id == $store->id)>{{ $store->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td style="padding:12px 16px; position:relative;">
                                    <details class="dev-dropdown" data-orig-devs="{{ $game->developers->pluck('id')->implode(',') }}">
                                        <summary style="cursor:pointer; list-style:none; min-width:190px; border:1px solid #ddd; border-radius:8px; padding:6px 10px; font-size:13px; display:flex; justify-content:space-between; align-items:center; gap:8px;">
                                            <span class="dev-badges" style="display:flex; gap:4px; flex-wrap:wrap;">
                                                @forelse ($game->developers as $dev)
                                                    <span style="background:#F9FAFB; color:#555; font-size:11px; padding:2px 8px; border-radius:9999px;">{{ $dev->name }}</span>
                                                @empty
                                                    <span style="color:#757575; font-size:12px;">Pilih...</span>
                                                @endforelse
                                            </span>
                                            <i class="bi bi-chevron-down" style="font-size:12px; color:#757575;"></i>
                                        </summary>
                                        <div style="position:absolute; left:0; top:100%; z-index:50; margin-top:4px; width:200px; background:#fff; border:1px solid #ddd; border-radius:8px; padding:8px 0; box-shadow:0 4px 12px rgba(0,0,0,0.1);">
                                            @foreach ($developers as $dev)
                                                <label style="display:flex; align-items:center; gap:8px; padding:6px 12px; font-size:13px; cursor:pointer;">
                                                    <input type="checkbox" class="dev-check" value="{{ $dev->id }}" data-dev-name="{{ $dev->name }}"
                                                           @checked($game->developers->pluck('id')->contains($dev->id)) style="accent-color:#26222f;">
                                                    {{ $dev->name }}
                                                </label>
                                            @endforeach
                                        </div>
                                    </details>
                                </td>
                                <td style="padding:12px 16px;">
                                    <div data-up style="display:inline-block;">
                                        <label for="game-logo-{{ $game->id }}" data-up-frame title="Klik atau seret gambar ke sini untuk ganti logo"
                                               style="width:44px; height:44px; border:1px dashed #ddd; border-radius:8px; background:#F9FAFB; display:flex; align-items:center; justify-content:center; overflow:hidden; cursor:pointer;">
                                            @if ($game->logo_path)
                                                <img src="{{ \Illuminate\Support\Facades\Storage::url($game->logo_path) }}" alt="" style="width:100%; height:100%; object-fit:cover;">
                                            @else
                                                <i class="bi bi-image" style="color:#757575; font-size:14px;"></i>
                                            @endif
                                        </label>
                                        <input type="file" id="game-logo-{{ $game->id }}" data-field="logo" accept=".jpg,.jpeg,.png,.webp" class="game-row-file-input" data-up-input hidden>
                                        <p data-up-err hidden style="margin:4px 0 0; max-width:44px; font-size:11px; color:#9E2B25;"></p>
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

            <div style="padding:16px 20px; border-top:1px solid #F9FAFB;">
                <p style="margin:0; font-size:13px; color:#757575;"><strong style="color:#26222f;">{{ $games->count() }}</strong> game</p>
            </div>
        @else
            <div style="padding:48px 20px; text-align:center; color:#757575;">
                <i class="bi bi-controller" style="font-size:40px; display:block; margin-bottom:8px; color:#ddd;"></i>
                <p style="margin:0; font-size:14px;">Belum ada game</p>
            </div>
        @endif
    </div>

    <div style="margin-top:20px; background:#F9FAFB; border:1px solid #ddd; border-radius:12px; padding:16px; font-size:13px; color:#757575;">
        <i class="bi bi-info-circle" style="color:#26222f; margin-right:6px;"></i>
        Game yang masih punya produk tidak bisa dihapus.
    </div>

</div>

{{-- Modal --}}
<div id="game-modal" style="position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,0.4); display:none; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:16px; padding:28px; width:380px; box-shadow:0 25px 50px rgba(0,0,0,0.15);">
        <div style="display:flex; align-items:center; gap:12px;">
            <div id="game-modal-icon" style="width:44px; height:44px; border-radius:50%; display:flex; align-items:center; justify-content:center; background:#E8F5E9;"></div>
            <div>
                <p id="game-modal-title" style="font-size:15px; font-weight:600; color:#26222f; margin:0;">Berhasil</p>
                <p id="game-modal-text" style="font-size:13px; color:#757575; margin:4px 0 0;"></p>
            </div>
        </div>
        <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:8px;">
            <button id="game-modal-cancel" style="display:none; padding:8px 16px; border-radius:8px; border:1px solid #ddd; background:#fff; font-size:13px; font-weight:500; color:#555; cursor:pointer;">Batal</button>
            <button id="game-modal-ok" style="padding:8px 16px; border-radius:8px; border:none; background:#26222f; color:#fff; font-size:13px; font-weight:600; cursor:pointer;">Mengerti</button>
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

    // ===== Kotak upload gambar (selaras form produk) =====
    var OK_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    var MAX_BYTES = 5 * 1024 * 1024;
    function fmtSize(n) { return n >= 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB'; }

    function initUpBox(box, onChange) {
        var input = box.querySelector('[data-up-input]');
        var frame = box.querySelector('[data-up-frame]');
        var errEl = box.querySelector('[data-up-err]');
        var label = box.querySelector('[data-up-label]');
        var labelNew = box.getAttribute('data-label-new') || 'Pilih Gambar';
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
            if (!file) { reset(); if (onChange) onChange(null, reset); return; }
            if (OK_TYPES.indexOf(file.type) === -1) { reset(); showError('Format harus JPG, PNG, atau WebP.'); if (onChange) onChange(null, null); return; }
            if (file.size > MAX_BYTES) { reset(); showError('Ukuran file ' + fmtSize(file.size) + ' melebihi batas 5 MB.'); if (onChange) onChange(null, null); return; }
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
            if (onChange) onChange(file, reset);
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
                html += '<span style="background:#F9FAFB;color:#555;font-size:11px;padding:2px 8px;border-radius:9999px;">' + cb.getAttribute('data-dev-name') + '</span>';
            }
        });
        if (checked.length > 2) {
            html += '<span style="background:#F9FAFB;color:#757575;font-size:11px;padding:2px 8px;border-radius:9999px;">+' + (checked.length - 2) + '</span>';
        }
        if (checked.length === 0) {
            html = '<span style="color:#757575;font-size:12px;">Pilih...</span>';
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

    // Semua kotak upload: baris = upload instan (AJAX), form tambah = preview + Batal.
    document.querySelectorAll('[data-up]').forEach(function (box) {
        var row = box.closest('[data-game-row]');
        initUpBox(box, function (file, reset) {
            if (row) return rowUpload(box, row, file, reset);
        });
    });

    function rowUpload(box, row, file, reset) {
        if (!file) return;
        var checkbox = row.querySelector('.game-checkbox');
        var id = checkbox ? checkbox.dataset.id : null;
        if (!id) return;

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
            if (r.ok) {
                input_clear(box);
            } else {
                showGameModal('error', 'Gagal upload', 'Logo tidak tersimpan. Coba lagi.');
                reset();
            }
        })
        .catch(function () {
            showGameModal('error', 'Gagal upload', 'Logo tidak tersimpan. Coba lagi.');
            reset();
        });
    }

    function input_clear(box) {
        var input = box.querySelector('[data-up-input]');
        if (input) input.value = '';
    }

    var modalEl = document.getElementById('game-modal');
    var modalIcon = document.getElementById('game-modal-icon');
    var modalTitle = document.getElementById('game-modal-title');
    var modalText = document.getElementById('game-modal-text');
    var modalOk = document.getElementById('game-modal-ok');
    var modalCancel = document.getElementById('game-modal-cancel');

    function showGameModal(type, title, text, onOk, showCancel) {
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
        var n = document.querySelectorAll('.game-checkbox:checked').length;
        if (info) info.textContent = n + ' terpilih';

        // Bar bulk-assign: tampil saat ada pilihan, hitungan ikut tombol Terapkan.
        var bar = document.getElementById('game-bulk-assign-bar');
        var applyBtn = document.getElementById('game-bulk-apply');
        if (bar) bar.style.display = n > 0 ? 'flex' : 'none';
        if (applyBtn) applyBtn.textContent = 'Terapkan ke ' + n + ' terpilih';
    }

    var bulkDevMode = document.getElementById('bulk-dev-mode');
    if (bulkDevMode) {
        bulkDevMode.addEventListener('change', function () {
            document.getElementById('bulk-dev-wrap').style.display = bulkDevMode.value ? '' : 'none';
        });
    }

    var bulkApplyBtn = document.getElementById('game-bulk-apply');
    if (bulkApplyBtn) {
        bulkApplyBtn.addEventListener('click', function () {
            var ids = [];
            document.querySelectorAll('.game-checkbox:checked').forEach(function (cb) { ids.push(cb.getAttribute('data-id')); });
            if (!ids.length) {
                showGameModal('info', 'Belum ada pilihan', 'Centang dulu game yang mau diubah.');
                return;
            }

            var storeVal = document.getElementById('bulk-store').value;
            var storeMode = storeVal === '' ? '' : (storeVal === '__clear__' ? 'clear' : 'set');
            var devMode = bulkDevMode.value;
            var devIds = [];
            document.querySelectorAll('#bulk-devs option:checked').forEach(function (opt) { devIds.push(opt.value); });

            if (storeMode === 'set' && devMode === '') {
                showGameModal('info', 'Tidak ada aksi', 'Pilih toko atau aksi developer dulu.');
                return;
            }
            if (devMode !== '' && !devIds.length) {
                showGameModal('info', 'Developer kosong', 'Pilih minimal satu developer.');
                return;
            }

            var form = new FormData();
            form.append('_token', config.csrf);
            ids.forEach(function (id) { form.append('ids[]', id); });
            if (storeMode) {
                form.append('store_mode', storeMode);
                if (storeMode === 'set') form.append('default_store_id', storeVal);
            }
            if (devMode) {
                form.append('dev_mode', devMode);
                devIds.forEach(function (id) { form.append('developers[]', id); });
            }

            bulkApplyBtn.disabled = true;
            bulkApplyBtn.textContent = 'Menerapkan…';

            fetch(config.baseUrl + '/bulk-assign', {
                method: 'POST',
                body: form,
                headers: { 'X-CSRF-TOKEN': config.csrf, 'Accept': 'application/json' }
            })
            .then(function (r) {
                return r.json().catch(function () { throw new Error('Respons tidak valid'); });
            })
            .then(function (data) {
                if (!data || !data.ok) {
                    var errors = (data && data.errors) || {};
                    var first = errors[Object.keys(errors)[0]];
                    showGameModal('error', 'Gagal', (first ? first[0] : (data && data.message) || 'Bulk-assign gagal.'));
                    return;
                }

                // Terapkan hasil ke baris terpilih TANPA reload — state inline ikut sinkron.
                var storeVal2 = storeMode === 'set' ? storeVal : (storeMode === 'clear' ? '' : null);
                document.querySelectorAll('.game-checkbox:checked').forEach(function (cb) {
                    var row = cb.closest('[data-game-row]');
                    if (!row) return;

                    if (storeVal2 !== null) {
                        var sel = row.querySelector('select[data-field="default_store_id"]');
                        if (sel) { sel.value = storeVal2; sel.setAttribute('data-orig', storeVal2); }
                    }

                    if (devMode) {
                        var dd = row.querySelector('.dev-dropdown');
                        if (dd) {
                            dd.querySelectorAll('.dev-check').forEach(function (chk) {
                                var isTarget = devIds.indexOf(chk.value) !== -1;
                                if (devMode === 'replace') chk.checked = isTarget;
                                else if (devMode === 'add' && isTarget) chk.checked = true;
                                else if (devMode === 'remove' && isTarget) chk.checked = false;
                            });
                            updateDevBadges(dd);
                            dd.setAttribute('data-orig-devs', getRowDevIds(row).join(','));
                        }
                    }
                });

                clearSelections();
                updateCounter();
                showGameModal('success', 'Berhasil', data.message || 'Game diperbarui.');
            })
            .catch(function (err) {
                showGameModal('error', 'Gagal', err && err.message ? err.message : 'Terjadi kesalahan jaringan.');
            })
            .finally(function () {
                bulkApplyBtn.disabled = false;
                updateCounter();
            });
        });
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