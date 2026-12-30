@extends('layouts.app')

@section('title', 'Edit Profil — MERCATORIA')

@section('content')
    @include('frontend.partials._account-style')

    @php
        // Satu sumber kebenaran: User::profileGaps() dipakai gerbang
        // EnsureProfileComplete. Halaman ini menampilkan kekurangannya secara
        // eksplisit — dulu user cuma dilempar redirect tanpa tahu apa yang kurang.
        $profileGaps = $user->profileGaps();
    @endphp

    <div class="ac-box">
        <div class="ac-head">
            <a href="javascript:history.back()" class="ac-back" aria-label="Kembali"><i class="bi bi-arrow-left"></i></a>
            <div>
                <h1 class="ac-title">Edit Profil</h1>
                <p class="ac-lead">Ubah data diri dan alamat pengiriman kamu.</p>
            </div>
        </div>

        @include('frontend.partials._ac-flash')
        @include('frontend.partials._account-nav', ['active' => 'edit'])

        @if ($profileGaps !== [])
            <div style="margin:16px 20px 0; padding:14px 16px; border:1px solid rgba(158,43,37,.4); border-radius:10px; background:#FFF5F5;">
                <p style="margin:0 0 6px; font-size:14px; font-weight:600; color:#9E2B25;">
                    @if ($user->isMigrated())
                        Akunmu diimpor dari sistem lama — lengkapi dulu data berikut sebelum bisa menjelajah &amp; membuat pesanan.
                    @else
                        Lengkapi data berikut sebelum membuat pesanan.
                    @endif
                </p>
                <ul style="margin:0; padding-left:18px; font-size:13px; line-height:20px; color:#9E2B25;">
                    @foreach ($profileGaps as $field => $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="ac-sec">
            <div class="ac-sec-h"><h2>Data Profil</h2></div>
            <div class="ac-body">
                <form method="POST" action="{{ route('profile.update') }}" class="au-form" data-validate>
                    @csrf @method('PUT')

                    <div class="au-grid">
                        <div>
                            <label for="profile-name" class="au-label">Nama <i>*</i></label>
                            <x-input name="name" type="text" :required="true" :value="old('name', $user->name)" id="profile-name" minlength="2" maxlength="100" autocomplete="name" bare inputClass="au-input" errorClass="au-err" />
                        </div>
                        <div>
                            <label for="profile-email" class="au-label">Email <i>*</i></label>
                            <x-input name="email" type="email" :required="true" :value="old('email', $user->email)" id="profile-email" autocomplete="email" bare inputClass="au-input" errorClass="au-err" />
                        </div>
                        <div>
                            <label for="profile-phone" class="au-label">No HP (WA) <i>*</i></label>
                            <x-input name="no_hp" type="text" :required="true" :value="old('no_hp', $user->no_hp)" id="profile-phone" data-validate-phone autocomplete="tel" bare inputClass="au-input" errorClass="au-err" />
                        </div>
                        <div>
                            <label for="profile-birthdate" class="au-label">Tanggal Lahir <i>*</i> <small>(hanya bisa diisi sekali)</small></label>
                            @if ($user->tgl_lahir)
                                <input id="profile-birthdate" type="text" value="{{ $user->tgl_lahir->format('d/m/Y') }}" disabled class="au-input">
                            @else
                                <input id="profile-birthdate" type="date" name="tgl_lahir" required
                                       value="{{ old('tgl_lahir') }}" max="{{ now()->subDay()->toDateString() }}" min="1900-01-02"
                                       autocomplete="bday" class="au-input @if (isset($profileGaps['tgl_lahir'])) is-gap @endif">
                                @error('tgl_lahir')<p class="au-err">{{ $message }}</p>@enderror
                            @endif
                        </div>
                        <div>
                            <label for="profile-referral" class="au-label">Kode Undangan <small>(Tidak dapat diubah)</small></label>
                            <input id="profile-referral" type="text" value="{{ $user->referrer?->referral_code ?? '-' }}" disabled class="au-input">
                        </div>
                        <div>
                            <label for="provinsi" class="au-label">Provinsi <i>*</i></label>
                            <select name="provinsi" id="provinsi" required data-region="province" class="au-input @if (isset($profileGaps['provinsi'])) is-gap @endif">
                                <option value="{{ old('provinsi', $user->provinsi) }}" selected>{{ old('provinsi', $user->provinsi) ?: 'Pilih Provinsi' }}</option>
                            </select>
                            <input type="hidden" name="provinsi_id" id="provinsi_id" value="{{ old('provinsi_id') }}">
                        </div>
                        <div>
                            <label for="kota" class="au-label">Kota / Kabupaten <i>*</i></label>
                            <select name="kota" id="kota" required class="au-input is-dim @if (isset($profileGaps['provinsi'])) is-gap @endif">
                                <option value="">{{ old('kota', $user->kota) ?: 'Memuat...' }}</option>
                            </select>
                            <input type="hidden" name="kota_id" id="kota_id" value="{{ old('kota_id') }}">
                        </div>
                        <div>
                            <label for="kecamatan" class="au-label">Kecamatan <i>*</i></label>
                            <select name="kecamatan" id="kecamatan" required class="au-input is-dim @if (isset($profileGaps['provinsi'])) is-gap @endif">
                                <option value="">{{ old('kecamatan', $user->kecamatan) ?: 'Memuat...' }}</option>
                            </select>
                            <input type="hidden" name="kecamatan_id" id="kecamatan_id" value="{{ old('kecamatan_id') }}">
                        </div>
                        <div>
                            <label for="kode_pos" class="au-label">Desa / Kelurahan <i>*</i></label>
                            <select name="kode_pos" id="kode_pos" required class="au-input is-dim @if (isset($profileGaps['kode_pos'])) is-gap @endif">
                                <option value="">{{ old('kode_pos', $user->kode_pos) ?: 'Memuat...' }}</option>
                            </select>
                        </div>
                    </div>

                    <script>
                    (function () {
                        var provSel = document.getElementById('provinsi');
                        var kotaSel = document.getElementById('kota');
                        var kecSel = document.getElementById('kecamatan');
                        var posSel = document.getElementById('kode_pos');
                        var provId = document.getElementById('provinsi_id');
                        var kotaId = document.getElementById('kota_id');
                        var kecId = document.getElementById('kecamatan_id');
                        if (!provSel) return;

                        var userProv = @json(old('provinsi', $user->provinsi));
                        var userKota = @json(old('kota', $user->kota));
                        var userKec = @json(old('kecamatan', $user->kecamatan));
                        var userPos = @json(old('kode_pos', $user->kode_pos));

                        function fetchJson(url) {
                            return fetch(url, { headers: { 'Accept': 'application/json' } }).then(function (r) {
                                if (!r.ok) throw new Error('fetch');
                                return r.json();
                            });
                        }

                        function fillSelect(sel, items, placeholder, valueKey, labelKey, selectVal) {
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
                                if (found && found.dataset.id) {
                                    if (sel === provSel) provId.value = found.dataset.id;
                                    if (sel === kotaSel) kotaId.value = found.dataset.id;
                                    if (sel === kecSel) kecId.value = found.dataset.id;
                                    matched = true;
                                } else {
                                    // Umpan 4 Des: nilai lama tidak ada di daftar wilayah
                                    // (tabel wilayah pernah di-reseed, mis. 'Jakarta Selatan'
                                    // vs 'Kota Jakarta Selatan'). Tampilkan sebagai opsi
                                    // warisan tanpa id — jangan lanjut fetch level berikutnya
                                    // (dulu 404 /api/regions/districts/ karena id kosong).
                                    var legacy = document.createElement('option');
                                    legacy.value = selectVal;
                                    legacy.textContent = selectVal + ' — pilih ulang dari daftar';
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

                        function fallbackInput(sel, name, val) {
                            sel.outerHTML = '<input type="text" name="' + name + '" id="' + name + '" value="' + (val || '') + '" required maxlength="100" class="au-input">';
                        }

                        function initCascade() {
                            fetchJson('{{ route("api.regions.provinces") }}')
                                .then(function (provinces) {
                                    var provMatched = fillSelect(provSel, provinces, 'Pilih Provinsi', 'nama', 'nama', userProv);
                                    if (!userProv || !provMatched) { enable(kotaSel); enable(kecSel); enable(posSel); return; }
                                    return fetchJson('{{ route("api.regions.regencies", ["province" => "__ID__"]) }}'.replace('__ID__', provId.value))
                                        .then(function (regencies) {
                                            var kotaMatched = fillSelect(kotaSel, regencies, 'Pilih Kota/Kabupaten', 'nama', 'nama', userKota);
                                            enable(kotaSel);
                                            if (!userKota || !kotaMatched) { enable(kecSel); enable(posSel); return; }
                                            return fetchJson('{{ route("api.regions.districts", ["regency" => "__ID__"]) }}'.replace('__ID__', kotaId.value))
                                                .then(function (districts) {
                                                    var kecMatched = fillSelect(kecSel, districts, 'Pilih Kecamatan', 'nama', 'nama', userKec);
                                                    enable(kecSel);
                                                    if (!userKec || !kecMatched) { enable(posSel); return; }
                                                    return fetchJson('{{ route("api.regions.villages", ["district" => "__ID__"]) }}'.replace('__ID__', kecId.value))
                                                        .then(function (codes) {
                                                            fillSelect(posSel, codes, 'Pilih Desa/Kelurahan', 'kode', 'label', userPos);
                                                            enable(posSel);
                                                        })
                                                        .catch(function () {
                                                            enable(posSel);
                                                            fallbackInput(posSel, 'kode_pos', userPos);
                                                        });
                                                })
                                                .catch(function () {
                                                    enable(kecSel); enable(posSel);
                                                    fallbackInput(kecSel, 'kecamatan', userKec);
                                                });
                                        })
                                        .catch(function () {
                                            enable(kotaSel); enable(kecSel); enable(posSel);
                                            fallbackInput(kotaSel, 'kota', userKota);
                                        });
                                })
                                .catch(function () {
                                    fallbackInput(provSel, 'provinsi', userProv);
                                    fallbackInput(kotaSel, 'kota', userKota);
                                    fallbackInput(kecSel, 'kecamatan', userKec);
                                    fallbackInput(posSel, 'kode_pos', userPos);
                                });
                        }

                        provSel.addEventListener('change', function () {
                            var opt = provSel.options[provSel.selectedIndex];
                            provId.value = opt ? (opt.dataset.id || '') : '';
                            kotaSel.disabled = true; kotaSel.classList.add('is-dim');
                            kecSel.disabled = true; kecSel.classList.add('is-dim');
                            posSel.disabled = true; posSel.classList.add('is-dim');
                            kotaSel.innerHTML = '<option value="">Memuat...</option>';
                            kecSel.innerHTML = '<option value="">Pilih Kota dulu</option>';
                            posSel.innerHTML = '<option value="">Pilih Kecamatan dulu</option>';
                            if (!provSel.value || !provId.value) {
                                kotaSel.innerHTML = '<option value="">Pilih Provinsi dulu</option>';
                                return;
                            }
                            fetchJson('{{ route("api.regions.regencies", ["province" => "__ID__"]) }}'.replace('__ID__', provId.value))
                                .then(function (data) {
                                    fillSelect(kotaSel, data, 'Pilih Kota/Kabupaten', 'nama', 'nama');
                                    enable(kotaSel);
                                })
                                .catch(function () {
                                    enable(kotaSel);
                                    fallbackInput(kotaSel, 'kota', '');
                                });
                        });

                        kotaSel.addEventListener('change', function () {
                            var opt = kotaSel.options[kotaSel.selectedIndex];
                            kotaId.value = opt ? (opt.dataset.id || '') : '';
                            kecSel.disabled = true; kecSel.classList.add('is-dim');
                            posSel.disabled = true; posSel.classList.add('is-dim');
                            kecSel.innerHTML = '<option value="">Memuat...</option>';
                            posSel.innerHTML = '<option value="">Pilih Kecamatan dulu</option>';
                            if (!kotaSel.value || !kotaId.value) {
                                kecSel.innerHTML = '<option value="">Pilih Kota dulu</option>';
                                return;
                            }
                            fetchJson('{{ route("api.regions.districts", ["regency" => "__ID__"]) }}'.replace('__ID__', kotaId.value))
                                .then(function (data) {
                                    fillSelect(kecSel, data, 'Pilih Kecamatan', 'nama', 'nama');
                                    enable(kecSel);
                                })
                                .catch(function () {
                                    enable(kecSel);
                                    fallbackInput(kecSel, 'kecamatan', '');
                                });
                        });

                        kecSel.addEventListener('change', function () {
                            var opt = kecSel.options[kecSel.selectedIndex];
                            kecId.value = opt ? (opt.dataset.id || '') : '';
                            posSel.disabled = true; posSel.classList.add('is-dim');
                            posSel.innerHTML = '<option value="">Memuat...</option>';
                            if (!kecSel.value || !kecId.value) {
                                posSel.innerHTML = '<option value="">Pilih Kecamatan dulu</option>';
                                return;
                            }
                            fetchJson('{{ route("api.regions.villages", ["district" => "__ID__"]) }}'.replace('__ID__', kecId.value))
                                .then(function (data) {
                                    fillSelect(posSel, data, 'Pilih Desa/Kelurahan', 'kode', 'label');
                                    enable(posSel);
                                })
                                .catch(function () {
                                    enable(posSel);
                                    fallbackInput(posSel, 'kode_pos', '');
                                });
                        });

                        initCascade();
                    })();
                </script>

                    <div>
                        <label for="profile-address" class="au-label">Alamat Lengkap <i>*</i></label>
                        <textarea id="profile-address" name="alamat" rows="2" required minlength="{{ \App\Models\User::MIN_ALAMAT }}" maxlength="500" autocomplete="street-address" class="au-input @if (isset($profileGaps['alamat'])) is-gap @endif">{{ old('alamat', $user->alamat) }}</textarea>
                        @error('alamat')<p class="au-err">{{ $message }}</p>@enderror
                    </div>

                    <div><button type="submit" class="ac-btn">Simpan Profil</button></div>
                </form>
            </div>
        </section>

        <section class="ac-sec">
            <div class="ac-sec-h"><h2>Ganti Kata Sandi</h2></div>
            <div class="ac-body">
                <form method="POST" action="{{ route('profile.password') }}" class="au-form" data-validate>
                    @csrf

                    <div class="au-grid ac-grid3">
                        <div>
                            <label for="current-password" class="au-label">Kata Sandi Lama <i>*</i></label>
                            <x-input name="current_password" type="password" :required="true" id="current-password" autocomplete="current-password" bare inputClass="au-input" errorClass="au-err" />
                        </div>
                        <div>
                            <label for="new-password" class="au-label">Kata Sandi Baru <i>*</i> <small>(Min 10 karakter, huruf &amp; angka)</small></label>
                            <x-input name="password" type="password" :required="true" id="new-password" minlength="10" data-validate-password autocomplete="new-password" bare inputClass="au-input" errorClass="au-err" />
                        </div>
                        <div>
                            <label for="confirm-password" class="au-label">Ulangi Kata Sandi Baru <i>*</i></label>
                            <x-input name="password_confirmation" type="password" :required="true" id="confirm-password" minlength="10" data-match="#new-password" data-validate-password autocomplete="new-password" bare inputClass="au-input" />
                        </div>
                    </div>

                    <div><button type="submit" class="ac-btn is-ghost">Ganti Kata Sandi</button></div>
                </form>
            </div>
        </section>
    </div>
@endsection
