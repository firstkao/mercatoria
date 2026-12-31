@extends('admin.layouts.admin')

@section('title', $user->exists ? 'Edit User' : 'Tambah User')

@section('content')
<style>
    :root { --color-neutral-paper:#fff; --color-ink:#26222F; --color-neutral-muted:#757575; --color-rule:#DDDDDD; --color-white:#fff; --color-neutral-color:#F9FAFB; }
    .usr-input { height:40px; width:100%; border:1px solid var(--color-rule); border-radius:8px; padding:0 12px;
                 font-size:14px; color:var(--color-ink); background:var(--color-neutral-paper); }
    .usr-input:focus { outline:none; border-color:var(--color-ink); box-shadow:0 0 0 1px var(--color-ink); }
    .usr-input:disabled { background:var(--color-neutral-color); color:var(--color-neutral-muted); cursor:not-allowed; }
    .usr-textarea { width:100%; border:1px solid var(--color-rule); border-radius:8px; padding:10px 12px;
                    font-size:14px; color:var(--color-ink); background:var(--color-neutral-paper); resize:none; min-height:40px; box-sizing:border-box; }
    .usr-textarea:focus { outline:none; border-color:var(--color-ink); box-shadow:0 0 0 1px var(--color-ink); }
    .usr-label { display:block; font-size:12px; font-weight:500; color:var(--color-neutral-muted); margin-bottom:6px; }
    .usr-req { color:#9E2B25; }
    .usr-section { margin:0 0 14px; font-size:11px; font-weight:600; letter-spacing:0.08em; text-transform:uppercase; color:var(--color-neutral-muted); }
    .usr-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; height:38px; padding:0 20px;
               border-radius:9999px; font-size:14px; font-weight:600; cursor:pointer; text-decoration:none; }
    .usr-btn-primary { background:var(--color-ink); color:var(--color-white); border:1px solid var(--color-ink); transition:background 0.15s, border-color 0.15s; }
    .usr-btn-primary:hover { background:var(--color-neutral-color); border-color:var(--color-neutral-color); }
    .usr-btn-ghost { background:var(--color-neutral-paper); color:#555; border:1px solid var(--color-rule); font-size:14px; font-weight:500; height:38px; transition:border-color 0.15s; }
    .usr-btn-ghost:hover { border-color:var(--color-neutral-muted); }
</style>
<div class="w-full min-h-screen bg-[#F8F9FA] p-4 sm:p-6 lg:p-8">

    {{-- Header --}}
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="m-0 text-xs text-[#757575]">
                <a href="{{ route('office.users.index') }}" class="text-[#757575] no-underline transition-colors hover:text-[#26222f]">Pengguna</a>
                <span class="mx-1">/</span>
                {{ $user->exists ? 'Edit' : 'Tambah' }}
            </p>
            <h1 class="mt-1 text-xl font-bold tracking-[-0.02em] text-[#26222f]">
                {{ $user->exists ? 'Edit: '.$user->name : 'Tambah User' }}
            </h1>
        </div>
        <div class="flex items-center gap-2">
            @if ($user->exists)
                <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold {{ $user->isAdmin() ? 'border-[#CDE8D4] bg-[#E8F5E9] text-[#167A3D]' : 'border-[#ddd] bg-[#F9FAFB] text-[#757575]' }}">
                    {{ \Illuminate\Support\Str::headline($user->role) }}
                </span>
            @endif
        </div>
    </div>

    {{-- Form --}}
    <div class="rounded-2xl border border-[#ddd] bg-white shadow-sm">
        <div class="border-b border-[#F9FAFB] px-5 py-3">
            <h2 class="m-0 text-base font-bold text-[#26222f]">
                {{ $user->exists ? 'Edit Data User' : 'Data User Baru' }}
            </h2>
            <p class="mb-0 mt-1 text-xs text-[#757575]">Lengkapi data lalu simpan perubahan.</p>
        </div>

        <form method="POST" action="{{ $user->exists ? route('office.users.update', $user) : route('office.users.store') }}" class="p-5" data-validate data-err-class="fv-err">
            @csrf
            @if ($user->exists) @method('PUT') @endif

            @if ($errors->any())
                <div class="mb-4 flex items-start gap-2 rounded-lg border border-[#F3C4C4] bg-[#FFF5F5] px-4 py-3 text-[14px] text-[var(--color-danger)]">
                    <i class="bi bi-exclamation-circle mt-0.5"></i>
                    <div>
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            <p class="usr-section">Info Akun</p>

            <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label class="usr-label">Nama <span class="usr-req">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required placeholder="Nama lengkap" class="usr-input">
                </div>
                <div>
                    <label class="usr-label">Email <span class="usr-req">*</span></label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required placeholder="user@email.com" class="usr-input">
                </div>
                <div>
                    @if ($user->exists)
                        {{-- Keputusan desain (WooCommerce-style): reset password = tombol
                             kirim link, bukan kolom isian — admin tidak perlu tahu/menenang
                             password user; user yang menetapkan sandinya sendiri lewat email.
                             Tombol memakai atribut form= ke form terpisah di bawah (form
                             tidak boleh nested di dalam form utama). --}}
                        <label class="usr-label">Password</label>
                        <button type="submit" form="user-reset-password-form"
                                style="display:inline-flex;align-items:center;gap:6px;border:1px solid var(--color-rule);border-radius:8px;background:var(--color-neutral-paper);padding:8px 14px;font-size:14px;font-weight:500;color:#26222f;cursor:pointer;">
                            Kirim Link Reset ke Email
                        </button>
                    @else
                        <label class="usr-label">Password <span class="usr-req">*</span></label>
                        <input type="password" name="password" required data-validate-password placeholder="••••••••" class="usr-input">
                    @endif
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:500; color:var(--color-neutral-muted); margin-bottom:6px;">Role</label>
                    @if (! $user->exists)
                        @if (auth()->user()->isSuperAdmin())
                            {{-- Super_admin boleh pilih role saat membuat akun (keputusan desain:
                                 sebelumnya dropdown create selalu cuma Customer walau yang buka super_admin). --}}
                            <select name="role" style="border:1px solid var(--color-rule); border-radius:8px; padding:8px 12px; font-size:14px; background:var(--color-neutral-paper);">
                                @foreach (['customer' => 'Customer', 'admin' => 'Admin', 'super_admin' => 'Super Admin', 'crush' => 'Crush', 'assistant' => 'Assistant'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('role', 'customer') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        @else
                            <select name="role" style="border:1px solid var(--color-rule); border-radius:8px; padding:8px 12px; font-size:14px; background:var(--color-neutral-paper);">
                                <option value="customer" @selected(old('role', 'customer') === 'customer')>Customer</option>
                            </select>
                        @endif
                    @elseif (auth()->user()->can('changeRole', $user))
                        <select name="role" style="border:1px solid var(--color-rule); border-radius:8px; padding:8px 12px; font-size:14px; background:var(--color-neutral-paper);">
                            @foreach (['crush' => 'Crush', 'customer' => 'Customer', 'admin' => 'Admin', 'super_admin' => 'Super Admin', 'assistant' => 'Assistant'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('role', $user->role) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    @else
                        <span style="display:inline-flex; align-items:center; height:38px; background:var(--color-neutral-color); color:var(--color-neutral-muted); font-size:14px; font-weight:600; padding:0 12px; border-radius:8px;">
                            {{ \Illuminate\Support\Str::headline($user->role) }}
                        </span>
                    @endif
                </div>
            </div>

            {{-- Alamat — admin bisa konfigurasi juga saat sunting (keputusan desain) --}}
                <div class="mb-6 border-t border-[#F9FAFB] pt-5">
                    <p class="usr-section">Info Alamat</p>

                    <div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label class="usr-label">Tanggal Lahir @if (! $user->exists)<span class="usr-req">*</span>@endif</label>
                            <input type="date" name="tgl_lahir" value="{{ old('tgl_lahir', $user->tgl_lahir?->format('Y-m-d')) }}" {{ $user->exists ? '' : 'required' }} min="1900-01-01" max="{{ now()->toDateString() }}" class="usr-input">
                        </div>
                        <div>
                            <label class="usr-label">No HP <span class="usr-req">*</span></label>
                            <input type="text" name="no_hp" value="{{ old('no_hp', $user->no_hp) }}" required data-validate-phone placeholder="08xxxxxxxxxx"
                                   inputmode="numeric" oninput="this.value=this.value.replace(/[^0-9]/g,'')" class="usr-input">
                        </div>
                        {{-- Dropdown berantai Provinsi → Kota → Kecamatan → Desa/Kelurahan,
                             UX sama dengan halaman Edit Profil (keputusan pemilik 29 Nov). --}}
                        <div>
                            <label class="usr-label">Provinsi <span class="usr-req">*</span></label>
                            <select name="provinsi" id="admin-provinsi" required class="usr-region usr-input">
                                <option value="">@if(old('provinsi', $user->provinsi)){{ old('provinsi', $user->provinsi) }}@else Pilih Provinsi @endif</option>
                            </select>
                            <input type="hidden" name="provinsi_id" id="admin-provinsi_id" value="{{ old('provinsi_id', $user->provinsi_id) }}">
                        </div>
                        <div>
                            <label class="usr-label">Kota / Kabupaten <span class="usr-req">*</span></label>
                            <select name="kota" id="admin-kota" required class="usr-region usr-input is-dim" disabled>
                                <option value="">{{ old('kota', $user->kota) ?: 'Memuat...' }}</option>
                            </select>
                            <input type="hidden" name="kota_id" id="admin-kota_id" value="{{ old('kota_id') }}">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label class="usr-label">Kecamatan <span class="usr-req">*</span></label>
                            <select name="kecamatan" id="admin-kecamatan" required class="usr-region usr-input is-dim" disabled>
                                <option value="">{{ old('kecamatan', $user->kecamatan) ?: 'Memuat...' }}</option>
                            </select>
                            <input type="hidden" name="kecamatan_id" id="admin-kecamatan_id" value="{{ old('kecamatan_id') }}">
                        </div>
                        <div>
                            <label class="usr-label">Desa / Kelurahan <span class="usr-req">*</span></label>
                            <select name="kode_pos" id="admin-kode_pos" required class="usr-region usr-input is-dim" disabled>
                                <option value="">{{ old('kode_pos', $user->kode_pos) ?: 'Memuat...' }}</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="usr-label">Alamat <span class="usr-req">*</span></label>
                            <textarea name="alamat" rows="1" required placeholder="Jl. ..." class="usr-textarea">{{ old('alamat', $user->alamat) }}</textarea>
                        </div>
                    </div>
                </div>

                <script>
                (function () {
                    var provSel = document.getElementById('admin-provinsi');
                    if (!provSel) return;
                    var kotaSel = document.getElementById('admin-kota');
                    var kecSel = document.getElementById('admin-kecamatan');
                    var posSel = document.getElementById('admin-kode_pos');
                    var provId = document.getElementById('admin-provinsi_id');
                    var kotaId = document.getElementById('admin-kota_id');
                    var kecId = document.getElementById('admin-kecamatan_id');

                    // Nilai lama (bila validasi gagal) — kembalikan pilihan tersimpan.
                    var oldProv = @json(old('provinsi', $user->provinsi));
                    var oldKota = @json(old('kota', $user->kota));
                    var oldKec = @json(old('kecamatan', $user->kecamatan));
                    var oldPos = @json(old('kode_pos', $user->kode_pos));

                    function fetchJson(url) {
                        return fetch(url, { headers: { 'Accept': 'application/json' } }).then(function (r) {
                            if (!r.ok) throw new Error('fetch');
                            return r.json();
                        });
                    }

                    function fillSelect(sel, items, placeholder, valueKey, labelKey, selectVal, idInput) {
                        sel.innerHTML = '<option value="">' + placeholder + '</option>';
                        (items || []).forEach(function (item) {
                            var opt = document.createElement('option');
                            opt.value = item[valueKey] || item.nama || '';
                            opt.textContent = item[labelKey] || item.nama || '';
                            opt.dataset.id = item.id || '';
                            sel.appendChild(opt);
                        });
                        var matched = false;
                        if (selectVal) {
                            sel.value = selectVal;
                            var found = sel.options[sel.selectedIndex];
                            if (found && found.dataset.id && idInput) {
                                idInput.value = found.dataset.id;
                                matched = true;
                            } else {
                                // Umpan 4 Des: nilai lama tidak ada di daftar wilayah
                                // (tabel wilayah pernah di-reseed). Tampilkan sebagai opsi
                                // warisan tanpa id; pemanggil wajib cek balikan ini agar
                                // tidak fetch level berikutnya dengan id kosong (404).
                                var legacy = document.createElement('option');
                                legacy.value = selectVal;
                                legacy.textContent = selectVal + ' — pilih ulang';
                                sel.appendChild(legacy);
                                sel.value = selectVal;
                            }
                        }
                        return matched;
                    }

                    function enable(sel) {
                        sel.disabled = false;
                        sel.classList.remove('is-dim');
                    }

                    function fallbackInput(sel, val) {
                        sel.outerHTML = '<input type="text" name="' + sel.name + '" id="' + sel.id + '" value="' + (val || '') + '" required maxlength="100"'
                            + ' style="width:190px; border:1px solid var(--color-rule); border-radius:8px; padding:8px 12px; font-size:14px;">';
                    }

                    function lock(sel, msg) {
                        sel.disabled = true;
                        sel.classList.add('is-dim');
                        sel.innerHTML = '<option value="">' + msg + '</option>';
                    }

                    function loadKota() {
                        lock(kecSel, 'Memuat...');
                        lock(posSel, 'Pilih Kecamatan dulu');
                        if (!provSel.value || !provId.value) {
                            lock(kotaSel, 'Pilih Provinsi dulu');
                            return;
                        }
                        fetchJson('{{ route("api.regions.regencies", ["province" => "__ID__"]) }}'.replace('__ID__', provId.value))
                            .then(function (data) {
                                var kotaMatched = fillSelect(kotaSel, data, 'Pilih Kota/Kabupaten', 'nama', 'nama', oldKota, kotaId);
                                enable(kotaSel);
                                if (oldKota && kotaMatched) {
                                    loadKecamatan();
                                } else if (oldKota) {
                                    // Kota lama tak cocok dengan daftar wilayah — kec/pos
                                    // tetap menampilkan nilai lama sebagai opsi warisan.
                                    fillSelect(kecSel, [], 'Pilih Kecamatan', 'nama', 'nama', oldKec, kecId);
                                    enable(kecSel);
                                    fillSelect(posSel, [], 'Pilih Desa/Kelurahan', 'kode', 'label', oldPos);
                                    enable(posSel);
                                }
                            })
                            .catch(function () {
                                enable(kotaSel); enable(kecSel); enable(posSel);
                                fallbackInput(kotaSel, oldKota);
                                fallbackInput(kecSel, oldKec);
                                fallbackInput(posSel, oldPos);
                            });
                    }

                    function loadKecamatan() {
                        lock(posSel, 'Memuat...');
                        if (!kotaSel.value || !kotaId.value) {
                            lock(kecSel, 'Pilih Kota dulu');
                            return;
                        }
                        fetchJson('{{ route("api.regions.districts", ["regency" => "__ID__"]) }}'.replace('__ID__', kotaId.value))
                            .then(function (data) {
                                var kecMatched = fillSelect(kecSel, data, 'Pilih Kecamatan', 'nama', 'nama', oldKec, kecId);
                                enable(kecSel);
                                if (oldKec && kecMatched) {
                                    loadKodePos();
                                } else if (oldKec) {
                                    fillSelect(posSel, [], 'Pilih Desa/Kelurahan', 'kode', 'label', oldPos);
                                    enable(posSel);
                                }
                            })
                            .catch(function () {
                                enable(kecSel); enable(posSel);
                                fallbackInput(kecSel, oldKec);
                                fallbackInput(posSel, oldPos);
                            });
                    }

                    function loadKodePos() {
                        if (!kecSel.value || !kecId.value) {
                            lock(posSel, 'Pilih Kecamatan dulu');
                            return;
                        }
                        fetchJson('{{ route("api.regions.villages", ["district" => "__ID__"]) }}'.replace('__ID__', kecId.value))
                            .then(function (data) {
                                fillSelect(posSel, data, 'Pilih Desa/Kelurahan', 'kode', 'label', oldPos);
                                enable(posSel);
                            })
                            .catch(function () {
                                enable(posSel);
                                fallbackInput(posSel, oldPos);
                            });
                    }

                    provSel.addEventListener('change', function () {
                        var opt = provSel.options[provSel.selectedIndex];
                        provId.value = opt ? (opt.dataset.id || '') : '';
                        loadKota();
                    });
                    kotaSel.addEventListener('change', function () {
                        var opt = kotaSel.options[kotaSel.selectedIndex];
                        kotaId.value = opt ? (opt.dataset.id || '') : '';
                        loadKecamatan();
                    });
                    kecSel.addEventListener('change', function () {
                        var opt = kecSel.options[kecSel.selectedIndex];
                        kecId.value = opt ? (opt.dataset.id || '') : '';
                        loadKodePos();
                    });

                    // Init: isi provinsi; bila ada nilai lama, ikuti rantai sampai kode pos.
                    fetchJson('{{ route("api.regions.provinces") }}')
                        .then(function (provinces) {
                            fillSelect(provSel, provinces, 'Pilih Provinsi', 'nama', 'nama', oldProv, provId);
                            if (oldProv) {
                                loadKota();
                            } else {
                                lock(kotaSel, 'Pilih Provinsi dulu');
                                lock(kecSel, 'Pilih Kota dulu');
                                lock(posSel, 'Pilih Kecamatan dulu');
                            }
                        })
                        .catch(function () {
                            fallbackInput(provSel, oldProv);
                            fallbackInput(kotaSel, oldKota);
                            fallbackInput(kecSel, oldKec);
                            fallbackInput(posSel, oldPos);
                        });
                })();
                    </script>

                    {{-- Alamat ikut tumbuh sesuai isi — alamat panjang tidak lagi kepotong. --}}
                    <script>
                        (function () {
                            var alamat = document.querySelector('textarea[name="alamat"]');
                            if (!alamat) return;
                            function grow() {
                                alamat.style.height = 'auto';
                                alamat.style.height = (alamat.scrollHeight + 2) + 'px';
                            }
                            alamat.addEventListener('input', grow);
                            grow();
                        })();
                    </script>

            <div class="flex flex-wrap gap-3 border-t border-[#F9FAFB] pt-5">
                <button type="submit" class="usr-btn usr-btn-primary">
                    <i class="bi bi-check-lg"></i>{{ $user->exists ? 'Simpan Perubahan' : 'Simpan User' }}
                </button>
                <a href="{{ route('office.users.index') }}" class="usr-btn usr-btn-ghost">
                    Batal
                </a>
            </div>
        </form>

        @if ($user->exists)
            {{-- Form terpisah (di luar form utama — HTML melarang form nested):
                 POST kirim link reset + modal konfirmasi aplikasi via data-confirm. --}}
            <form id="user-reset-password-form" method="POST" action="{{ route('office.users.force-reset-password', $user) }}" data-confirm="Kirim link reset password ke {{ $user->email }}?">
                @csrf
            </form>

            @php
                // Keputusan pemilik 19 Des 2026: reset kuota view maks. 1x per bulan
                // kalender. Tombolnya hanya muncul saat kuota benar-benar habis, dan
                // mati bila periode bulan ini sudah dipakai.
                $stateSvc = app(\App\Services\User\UserStateService::class);
                $kuota = $stateSvc->viewUsage($user);
                $kuotaTerpakai = $kuota['used'];
                $kuotaTotal = $kuota['total'];
                $kuotaHabisAdmin = $stateSvc->isQuotaExhausted($user);
                $bolehReset = $stateSvc->canRequestReset($user);
            @endphp
            <div class="mt-5 rounded-2xl border border-[#ddd] bg-white p-5 shadow-sm">
                <p class="usr-section mb-2">Kuota View Produk</p>
                <p class="mb-3 text-sm text-[#26222f]">
                    Terpakai <b>{{ $kuotaTerpakai }}</b> dari <b>{{ $kuotaTotal }}</b>
                    @if ($user->view_quota_reset_at)
                        · terakhir direset {{ $user->view_quota_reset_at->translatedFormat('d F Y') }}
                    @endif
                </p>
                @if (! $kuotaHabisAdmin)
                    <p class="mb-0 text-xs text-[#757575]">Kuota masih ada — reset belum diperlukan.</p>
                @elseif (! $bolehReset)
                    <p class="mb-0 text-xs text-[#757575]">Kuota sudah direset bulan ini. Reset berikutnya baru bisa dilakukan bulan depan.</p>
                @else
                    <form method="POST" action="{{ route('office.users.reset-view-quota', $user) }}"
                          data-confirm="Buka kembali kuota view {{ $user->name }}? Reset hanya boleh 1x per bulan.">
                        @csrf
                        <button type="submit" class="usr-btn usr-btn-primary" style="height:34px; padding:0 16px; font-size:14px;">
                            <i class="bi bi-arrow-counterclockwise"></i>Reset Kuota View
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    {{-- Referral Info --}}
    @isset($visit)
        @if (data_get($visit, 'source') || data_get($visit, 'landing_page'))
            <div class="mt-5 rounded-2xl border border-[#ddd] bg-white p-5 shadow-sm">
                <p class="usr-section mb-2">Sumber Referral</p>
                @if (data_get($visit, 'source'))
                    <p class="mb-0 text-sm text-[#26222f]">{{ data_get($visit, 'source') }}</p>
                @endif
                @if (data_get($visit, 'landing_page'))
                    <p class="mb-0 mt-1 text-[14px] text-[var(--color-neutral-muted)]">{{ data_get($visit, 'landing_page') }}</p>
                @endif
            </div>
        @endif
    @endisset

</div>
@endsection