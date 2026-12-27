@extends('admin.layouts.admin')

@section('title', 'Pengaturan Sistem')

@section('content')
@php
    $allSettings = collect($groups)->flatten(1)->keyBy('key');

    $tabMap = [
        'Umum'       => ['display', 'order', 'product', 'social', 'snapshot'],
        'Harga'      => ['pricing'],
        'Koin'       => ['coin'],
        'Email'      => ['email', 'notification'],
        'MVP & Sanksi' => ['tier', 'penalty'],
        'Security'   => ['security'],
        'SEO'        => ['seo'],
        'Lainnya'    => ['user', 'splitbox'],
    ];

    $sections = [];

    // Tab aktif dari ?tab= (redirect fallback tanpa JS); fallback = tab pertama.
    // Dipakai juga oleh submit AJAX di bawah untuk toast per tab.
    $activeTab = (string) request()->query('tab', '');
    if (! array_key_exists($activeTab, $tabMap)) {
        $activeTab = array_key_first($tabMap);
    }
    // Key yang sudah punya kontrol khusus di panel (bukan input generik). Tanpa
    // pengecualian ini, halaman merender dua input dengan name yang sama.
    $dedicatedKeys = ['pause_customer_emails', 'notif_admin_bukti_bayar'];
    foreach ($tabMap as $tabName => $groupNames) {
        foreach ($groupNames as $gn) {
            if (!isset($groups[$gn])) continue;
            foreach ($groups[$gn] as $setting) {
                if (in_array($setting->key, $dedicatedKeys, true)) continue;
                $sections[$tabName][] = $setting;
            }
        }
    }
    $mappedGroups = collect($tabMap)->flatten()->all();
    // Grup yang punya editor khusus di menu lain — bukan input generik di tab
    // Lainnya. 'marketing' (halaman marketing) dan 'document' (10 key doc_*
    // milik /office/document-design, termasuk ukuran logo & aksen warna yang
    // dihitung dari logo) dikecualikan: dulu document bocor sebagai input
    // bebas sehingga ada dua permukaan kontrol dan aturannya bisa lolos.
    // Grup 'reseller' TETAP di tab Lainnya — tier & diskon Sócio diatur dari
    // sini (tidak ada panel khusus), dijaga kerah di ResellerService.
    $dedicatedGroups = ['marketing', 'document'];
    foreach ($groups as $group => $items) {
        if (in_array($group, $mappedGroups) || in_array($group, $dedicatedGroups, true)) continue;
        foreach ($items as $setting) {
            if (in_array($setting->key, $dedicatedKeys, true)) continue;
            $sections['Lainnya'][] = $setting;
        }
    }

    $unitFor = function (string $key): string {
        if (str_contains($key, 'percent') || str_contains($key, 'opacity')) return '%';
        if (str_contains($key, 'chars')) return 'karakter';
        if (str_contains($key, 'days')) return 'hari';
        if (str_contains($key, 'hours')) return 'jam';
        if (str_contains($key, 'minutes') || str_contains($key, 'per_minute')) return 'menit';
        if (str_contains($key, 'seconds') || str_contains($key, 'polling')) return 'detik';
        if (str_contains($key, 'per_kg')) return 'Rp/kg';
        if (str_contains($key, 'weight') || str_contains($key, 'berat')) return 'gram';
        if (str_starts_with($key, 'coin_')) return 'koin';
        if (preg_match('/(nominal|min_belanja|threshold|bonus|penalty|price|fee|rate|rounding|discount|purchase|ongkir|rp_)/', $key)) return 'Rp';
        return '';
    };

    $sv = function (string $key) use ($allSettings) {
        return $allSettings[$key]->value ?? '';
    };

    // Label form berasal dari deskripsi DB. Beberapa deskripsi tier ditulis sebagai
    // kalimat dokumen (menyebut amandemen, dobel satuan) — rapikan di sini, level
    // tampilan, tanpa mengubah data yang di-commit seeder.
    $labelOverrides = [
        'reward_expiry_days' => 'Masa berlaku voucher reward tier — wajib berkadaluwarsa',
        'tier_window_months' => 'Panjang window bergulir tier',
        'tier_silver_threshold' => 'Batas belanja (window) MVP Silver',
    ];

    // Urutan kunci dalam sub-grup (yang terdaftar tampil di depan; sisanya mengikuti).
    // Tier MVP dibaca sebagai tangga: window dulu, lalu ambang, lalu reward.
    $keyOrder = [
        'Tier MVP' => [
            'tier_window_months', 'tier_silver_threshold', 'tier_gold_threshold', 'tier_platinum_threshold',
            'reward_birthday_silver', 'reward_birthday_gold', 'reward_birthday_platinum',
            'reward_anniversary_gold', 'reward_anniversary_platinum', 'reward_thanks_platinum',
            'reward_min_belanja_silver', 'reward_min_belanja_gold', 'reward_min_belanja_platinum',
            'reward_expiry_days',
        ],
    ];
@endphp

<div class="p-4 sm:p-6 lg:p-8">
<style>
    /* Pengaturan: nav vertikal (desktop) ala daftar tipe email; chip scroll di HP. */
    .st-grid { display:grid; grid-template-columns:240px minmax(0,1fr); gap:24px; align-items:start; }
    .st-nav { background:#fff; border:1px solid #ddd; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05); padding:8px; position:sticky; top:24px; }
    .st-nav-item { display:flex; align-items:center; gap:10px; width:100%; text-align:left; background:none; border:1px solid transparent; border-radius:10px; padding:10px 14px; font-size:13.5px; font-weight:500; color:#555; cursor:pointer; }
    .st-nav-item:hover { background:#F9FAFB; }
    .st-nav-item.is-active { background:#F9FAFB; border-color:#26222f; color:#26222f; font-weight:600; }
    .st-nav-item .bi { font-size:15px; color:#757575; }
    .st-nav-item.is-active .bi { color:#26222f; }
    .st-sub { background:#F9FAFB; border:1px solid #F9FAFB; border-radius:12px; padding:16px 20px; }
    .st-sub + .st-sub { margin-top:16px; }
    .st-sub h3 { margin:0 0 14px; font-size:13px; font-weight:600; color:#26222f; }
    .st-row { display:grid; grid-template-columns:minmax(190px,260px) minmax(0,1fr); gap:12px 20px; align-items:center; }
    .st-row + .st-row { margin-top:12px; }
    .st-row label { font-size:13.5px; color:#555; line-height:1.4; }
    .st-row input[type=text], .st-row input[type=number], .st-row select, .st-row textarea { width:100%; max-width:420px; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box; background:#fff; }
    .st-row textarea { max-width:none; }
    @media (max-width:960px) {
        .st-grid { grid-template-columns:minmax(0,1fr) !important; }
        .st-nav { position:static; display:flex; overflow-x:auto; gap:6px; padding:6px; }
        .st-nav-item { flex:0 0 auto; width:auto; border-radius:9999px; padding:8px 14px; white-space:nowrap; }
        .st-nav-item.is-active { background:#26222f; color:#fff; }
        .st-nav-item.is-active .bi { color:#fff; }
        .st-row { grid-template-columns:minmax(0,1fr); gap:6px; }
        .st-row input[type=text], .st-row input[type=number], .st-row select, .st-row textarea { max-width:none; }
    }
</style>

    {{-- Header --}}
    <div style="margin-bottom:24px;">
        <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Pengaturan Sistem</h1>
        <p style="margin:4px 0 0; font-size:13px; color:#757575;">Pengaturan sistem dan konfigurasi.</p>
    </div>

    {{-- Nav vertikal + panel (ala Pengaturan WooCommerce) --}}
    <div class="st-grid">
        <nav class="st-nav" role="tablist" aria-label="Kategori pengaturan">
            @foreach (array_keys($sections) as $i => $name)
                @php
                    $stIcon = [
                        'Umum' => 'bi-sliders', 'Harga' => 'bi-tags', 'Koin' => 'bi-coin',
                        'Email' => 'bi-envelope', 'MVP & Sanksi' => 'bi-trophy', 'Security' => 'bi-shield-check',
                        'SEO' => 'bi-search', 'Lainnya' => 'bi-three-dots',
                    ][$name] ?? 'bi-gear';
                @endphp
                <button type="button" data-settings-tab="{{ $name }}"
                        class="settings-tab st-nav-item {{ $name === $activeTab ? 'is-active' : '' }}">
                    <i class="bi {{ $stIcon }}" aria-hidden="true"></i> {{ $name }}
                </button>
            @endforeach
        </nav>

    <form method="POST" action="{{ route('office.settings.update') }}" id="settings-form">
        @csrf
        <input type="hidden" name="tab" id="active-tab-input" value="{{ $activeTab }}">

        {{-- Generic Tabs — dipecah sub-grup berjudul --}}
        @php
            // Judul sub-grup per nama grup + bucket khusus grup 'user' & 'coin'
            $subTitleFor = function (string $tab, string $group, string $key) {
                if ($group === 'user') {
                    if (str_starts_with($key, 'cart_')) return 'Keranjang Ditinggalkan';
                    if (str_starts_with($key, 'state_') || $key === 'auto_delete_crush_days' || $key === 'view_limit') return 'Crush, Ex & ONS';
                    return 'Akun & Verifikasi';
                }
                if ($group === 'coin') {
                    if (str_starts_with($key, 'coin_referral')) return 'Referral';
                    if (str_starts_with($key, 'coin_') && ! str_starts_with($key, 'coin_referral')) return 'Perolehan & Diskon';
                    return 'Bonus & Masa Berlaku';
                }
                if ($group === 'seo') {
                    if (str_starts_with($key, 'ga4_')) return 'Analytics';
                    if ($key === 'seo_robots_extra' || str_starts_with($key, 'google_')) return 'Teknis';
                    return 'Beranda';
                }
                return [
                    'display' => 'Beranda & Katalog',
                    'order' => 'Pesanan & Invoice',
                    'social' => 'Kanal Sosial & Marketplace',
                    'tier' => 'Tier MVP',
                    'penalty' => 'Sanksi Keterlambatan',
                ][$group] ?? 'Lainnya';
            };
            $tabDesc = [
                'Umum' => 'Preferensi beranda, katalog, pesanan & kanal sosial.',
                'Koin' => 'Aturan perolehan, diskon & masa berlaku koin.',
                'MVP & Sanksi' => 'Batas tier MVP & sanksi keterlambatan CO.',
                'SEO' => 'Judul beranda, robots.txt & analytics.',
                'Lainnya' => 'State pelanggan, keranjang & pengaturan lain.',
            ];
        @endphp
        @foreach ($sections as $name => $items)
            @if(in_array($name, ['Umum', 'Koin', 'MVP & Sanksi', 'SEO', 'Lainnya']))
                @php
                    $grouped = [];
                    foreach ($items as $setting) {
                        $grouped[$subTitleFor($name, $setting->group ?? '', $setting->key)][] = $setting;
                    }
                    // urutan sub-grup yang stabil & logis, bukan mengikuti urutan baris DB
                    $subOrder = [
                        'Beranda & Katalog', 'Pesanan & Invoice', 'Kanal Sosial & Marketplace',
                        'Perolehan & Diskon', 'Referral', 'Bonus & Masa Berlaku',
                        'Tier MVP', 'Sanksi Keterlambatan',
                        'Beranda', 'Teknis', 'Analytics',
                        'Keranjang Ditinggalkan', 'Crush, Ex & ONS', 'Akun & Verifikasi', 'Lainnya',
                    ];
                    uksort($grouped, function ($a, $b) use ($subOrder) {
                        return array_search($a, $subOrder) <=> array_search($b, $subOrder);
                    });
                    foreach ($grouped as $subTitle => $subItems) {
                        if (isset($keyOrder[$subTitle])) {
                            $rank = array_flip($keyOrder[$subTitle]);
                            usort($subItems, fn ($a, $b) => ($rank[$a->key] ?? 999) <=> ($rank[$b->key] ?? 999));
                            $grouped[$subTitle] = $subItems;
                        }
                    }
                @endphp
                <div class="settings-panel" data-settings-panel="{{ $name }}" style="background:#fff; border:1px solid #ddd; border-radius:16px; padding:24px; box-shadow:0 1px 2px rgba(0,0,0,0.05); {{ $name !== $activeTab ? 'display:none;' : '' }}">
                    <h2 style="margin:0 0 4px; font-size:16px; font-weight:700; color:#26222f;">{{ $name }}</h2>
                    <p style="margin:0 0 20px; font-size:13px; color:#757575;">{{ $tabDesc[$name] ?? 'Pengaturan kategori ini.' }}</p>

                    @foreach ($grouped as $subTitle => $subItems)
                        <div class="st-sub">
                            <h3>{{ $subTitle }}</h3>
                            @foreach ($subItems as $setting)
                                @php
                                    $unit = $unitFor($setting->key);
                                    $label = trim($labelOverrides[$setting->key]
                                        ?? ($setting->description ?: str_replace('_', ' ', ucwords($setting->key, '_'))), '. ');
                                @endphp
                                <div class="st-row">
                                    <label for="setting-{{ $setting->key }}">
                                        {{ $label }}@if ($unit !== '') <span style="color:#757575;">({{ $unit }})</span>@endif
                                    </label>
                                    <div>
                                        @if ($setting->type === 'bool')
                                            <select name="settings[{{ $setting->key }}]" id="setting-{{ $setting->key }}">
                                                <option value="1" @selected($setting->value === '1')>Aktif</option>
                                                <option value="0" @selected($setting->value === '0')>Nonaktif</option>
                                            </select>
                                        @elseif ($setting->type === 'text')
                                            {{-- Teks multi-baris (mis. baris robots.txt tambahan). --}}
                                            <textarea name="settings[{{ $setting->key }}]" id="setting-{{ $setting->key }}" rows="4"
                                                      style="font-family:var(--font-mono, 'Roboto Mono', monospace); resize:vertical;">{{ $setting->value }}</textarea>
                                        @else
                                            <input type="text" name="settings[{{ $setting->key }}]" id="setting-{{ $setting->key }}"
                                                   value="{{ $setting->value }}">
                                        @endif
                                        @error('settings.'.$setting->key)<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endforeach

                    <div style="margin-top:24px;">
                        <button type="submit" style="background:#26222f; color:#fff; border:none; border-radius:8px; padding:10px 20px; font-size:14px; font-weight:600; cursor:pointer;">
                            Simpan Pengaturan
                        </button>
                    </div>
                </div>
            @endif
        @endforeach

        {{-- TAB: Harga --}}
        <div class="settings-panel" data-settings-panel="Harga" style="background:#fff; border:1px solid #ddd; border-radius:16px; padding:24px; box-shadow:0 1px 2px rgba(0,0,0,0.05); {{ 'Harga' !== $activeTab ? 'display:none;' : '' }}">
            <h2 style="margin:0 0 20px; font-size:16px; font-weight:700; color:#26222f;">Harga & Pengiriman</h2>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:24px;">
                <div>
                    <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;" for="setting-rate_rmb_idr">Rate RMB → IDR *</label>
                    <input type="text" name="settings[rate_rmb_idr]" id="setting-rate_rmb_idr" value="{{ $sv('rate_rmb_idr') }}"
                           style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                    <p style="margin:4px 0 0; font-size:12px; color:#757575;">Min 1.000, maks 10.000.</p>
                    @if ($rateLastChange)
                        <p style="margin:4px 0 0; font-size:12px; color:#757575;">Kurs terakhir diubah: {{ $rateLastChange->created_at->translatedFormat('d M Y H:i') }} oleh {{ $rateLastChange->admin?->name ?? '—' }}</p>
                    @endif
                    @error('settings.rate_rmb_idr')<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;" for="setting-profit_percent">Profit (%) *</label>
                    <input type="text" name="settings[profit_percent]" id="setting-profit_percent" value="{{ $sv('profit_percent') }}"
                           style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                    @error('settings.profit_percent')<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                </div>
            </div>

            <div style="background:#F9FAFB; border:1px solid #F9FAFB; border-radius:12px; padding:20px; margin-bottom:24px;">
                <h3 style="margin:0 0 16px; font-size:14px; font-weight:600; color:#26222f;">Pengiriman</h3>
                <div style="display:flex; flex-direction:column; gap:16px;">
                    <div>
                        <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Ongkir CN → Batam (per kg) *</label>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <input type="text" name="settings[ongkir_cn_btm_per_kg]" value="{{ $sv('ongkir_cn_btm_per_kg') }}"
                                   style="flex:1; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px;">
                            <span style="font-size:13px; color:#757575;">Rp/kg</span>
                        </div>
                    </div>
                    <div>
                        <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Ongkir Batam → Jakarta (per kg) *</label>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <input type="text" name="settings[ongkir_btm_jkt_per_kg]" value="{{ $sv('ongkir_btm_jkt_per_kg') }}"
                                   style="flex:1; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px;">
                            <span style="font-size:13px; color:#757575;">Rp/kg</span>
                        </div>
                    </div>
                    <div>
                        <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Faktor Ongkir Batam → Jakarta *</label>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <input type="text" name="settings[ongkir_btm_jkt_factor]" value="{{ setting('ongkir_btm_jkt_factor', '0.5') }}"
                                   style="flex:1; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px;">
                            <span style="font-size:13px; color:#757575;">× tarif (1 = penuh, 0,5 = setengah)</span>
                        </div>
                    </div>
                    <div>
                        <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Default Berat Produk (gram)</label>
                        <input type="text" name="settings[default_weight_gram]" value="{{ $sv('default_weight_gram') }}"
                               style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                        <p style="margin:4px 0 0; font-size:12px; color:#757575;">0 = wajib input manual.</p>
                    </div>
                </div>
            </div>

            <h3 style="margin:0 0 16px; font-size:14px; font-weight:600; color:#26222f;">Fee Marketplace & Pembayaran</h3>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:16px; margin-bottom:24px;">
                <div>
                    <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Fee Toco FP</label>
                    <input type="text" name="settings[fee_toco_fp]" value="{{ $sv('fee_toco_fp') }}"
                           style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Fee Toco DP</label>
                    <input type="text" name="settings[fee_toco_dp]" value="{{ $sv('fee_toco_dp') }}"
                           style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Fee Shopee FP</label>
                    <input type="text" name="settings[fee_shopee_fp]" value="{{ $sv('fee_shopee_fp') }}"
                           style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Fee Shopee DP (%)</label>
                    <input type="text" name="settings[fee_shopee_dp]" value="{{ $sv('fee_shopee_dp') }}"
                           style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Fee QRIS (%)</label>
                    <input type="text" name="settings[fee_qris_percent]" value="{{ $sv('fee_qris_percent') }}"
                           style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Threshold QRIS</label>
                    <input type="text" name="settings[qris_threshold]" value="{{ $sv('qris_threshold') }}"
                           style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">DP Minimum (%)</label>
                    <input type="text" name="settings[dp_minimum_percent]" value="{{ $sv('dp_minimum_percent') }}"
                           style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                </div>
            </div>

            <div style="background:#F9FAFB; border:1px solid #F9FAFB; border-radius:12px; padding:20px; margin-bottom:24px;">
                <h3 style="margin:0 0 4px; font-size:14px; font-weight:600; color:#26222f;">Asuransi &amp; Gratis Ongkir</h3>
                <p style="margin:0 0 16px; font-size:12px; color:#757575; line-height:1.5;">
                    Kurir &amp; ongkir otomatis (JNE, J&T, Lion Parcel) dihitung dari RajaOngkir — konfigurasi ada di kode, tidak perlu diatur di sini.
                </p>
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:16px;">
                    @foreach ([
                        ['insurance_percent', 'Premi Asuransi', 'text', 'Persen dari nilai barang. 0 = tanpa premi.'],
                        ['insurance_min_cost', 'Premi Asuransi Minimum', 'number', 'Premi minimum (Rp). 0 = tanpa minimum.'],
                        
                    ] as [$key, $label, $inputType, $hint])
                        <div>
                            <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;" for="setting-{{ $key }}">{{ $label }}</label>
                            <input type="{{ $inputType }}" name="settings[{{ $key }}]" id="setting-{{ $key }}" value="{{ $sv($key) }}"
                                   style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                            <p style="margin:4px 0 0; font-size:12px; color:#757575;">{{ $hint }}</p>
                            @error('settings.'.$key)<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
            </div>

            <div style="background:#F9FAFB; border:1px solid #F9FAFB; border-radius:12px; padding:20px; margin-bottom:24px;">
                <h3 style="margin:0 0 16px; font-size:14px; font-weight:600; color:#26222f;">RajaOngkir (Ongkir Otomatis)</h3>
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:16px;">
                    @foreach ([
                        ['rajaongkir_origin_postal_code', 'Kode Pos Asal', 'text'],
                        ['rajaongkir_origin_id', 'ID Asal (Destination ID)', 'number'],
                        ['rajaongkir_origin_label', 'Label Asal', 'text'],
                        ['rajaongkir_default_courier', 'Kurir Default', 'text'],
                        ['rajaongkir_rounding_gram', 'Pembulatan Berat (gram)', 'number'],
                        ['rajaongkir_weight_factor', 'Faktor Berat btm->jkt', 'text'],
                        ['rajaongkir_allowed_services', 'Layanan yang Diizinkan', 'text'],
                        ['rajaongkir_trucking_min_gram', 'Berat Minimum Trucking (gram)', 'number'],
                        ['shipping_free_min_total', 'Minimal Total Gratis Ongkir', 'number'],
                    ] as [$key, $label, $inputType])
                        <div>
                            <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;" for="setting-{{ $key }}">{{ $label }}</label>
                            <input type="{{ $inputType }}" name="settings[{{ $key }}]" id="setting-{{ $key }}" value="{{ $sv($key) }}"
                                   style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                            @error('settings.'.$key)<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
            </div>

            <h3 style="margin:0 0 16px; font-size:14px; font-weight:600; color:#26222f;">Batas Bayar &amp; Pembulatan</h3>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:16px; margin-bottom:24px;">
                @foreach ([
                    ['payment_deadline_hours', 'Batas upload bukti bayar (jam)', '24'],
                    ['price_rounding', 'Pembulatan harga item (Rp)', '5000'],
                ] as [$key, $label, $default])
                    @php $val = $sv($key) !== '' ? $sv($key) : $default; @endphp
                    <div>
                        <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;" for="setting-{{ $key }}">{{ $label }}</label>
                        <input type="number" min="1" required name="settings[{{ $key }}]" id="setting-{{ $key }}" value="{{ $val }}"
                               style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                        @error('settings.'.$key)<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>

            <button type="submit" style="background:#26222f; color:#fff; border:none; border-radius:8px; padding:10px 20px; font-size:14px; font-weight:600; cursor:pointer;">
                Simpan Pengaturan
            </button>
        </div>

        {{-- TAB: Email --}}
        <div class="settings-panel" data-settings-panel="Email" style="background:#fff; border:1px solid #ddd; border-radius:16px; padding:24px; box-shadow:0 1px 2px rgba(0,0,0,0.05); {{ 'Email' !== $activeTab ? 'display:none;' : '' }}">
            <h2 style="margin:0 0 20px; font-size:16px; font-weight:700; color:#26222f;">Kontrol Pengiriman Email</h2>

            @php $emailPaused = $sv('pause_customer_emails') === '1'; @endphp
            <div style="background:#F9FAFB; border:1px solid #F9FAFB; border-radius:12px; padding:20px; margin-bottom:20px;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                    <div>
                        <p style="margin:0; font-size:14px; font-weight:600; color:#26222f;">Stop Kirim Email ke Pelanggan</p>
                        <p style="margin:4px 0 0; font-size:13px; color:#757575;">Global Kill-Switch</p>
                    </div>
                    <label style="display:flex; align-items:center; gap:12px; cursor:pointer;">
                        <input type="checkbox" name="settings[pause_customer_emails]" value="1" id="kill-switch" {{ $emailPaused ? 'checked' : '' }} style="accent-color:#9E2B25; width:18px; height:18px;">
                        <span id="kill-label-text" style="font-size:14px; font-weight:600; color:{{ $emailPaused ? '#9E2B25' : '#167A3D' }};">
                            {{ $emailPaused ? 'AKTIF — Email Dihentikan' : 'NONAKTIF — Normal' }}
                        </span>
                    </label>
                </div>
                <div id="kill-warning" style="{{ $emailPaused ? '' : 'display:none;' }} margin-top:16px; background:#FFF5F5; border:1px solid #F3C4C4; border-radius:8px; padding:16px;">
                    <p style="margin:0; font-size:14px; font-weight:600; color:#9E2B25;">Status: Pengiriman Email ke Pelanggan Dihentikan</p>
                    <ul style="margin:12px 0 0; padding-left:20px; font-size:13px; color:#757575;">
                        <li>Sistem web, transaksi, & notifikasi tetap jalan normal.</li>
                        <li>Semua email ke pelanggan tidak dikirim.</li>
                        <li>Aktivitas tetap tercatat di Email Log sebagai SUPPRESSED.</li>
                        <li>Email 2FA OTP Admin tetap berjalan.</li>
                    </ul>
                    <div style="margin-top:12px;">
                        <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Catatan / Alasan (Opsional)</label>
                        <textarea name="settings[email_stop_reason]" rows="2" style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">{{ $sv('email_stop_reason') }}</textarea>
                    </div>
                </div>
            </div>

            <div style="background:#F9FAFB; border:1px solid #F9FAFB; border-radius:12px; padding:20px; margin-bottom:20px;">
                <h3 style="margin:0 0 16px; font-size:14px; font-weight:600; color:#26222f;">Pengirim Email (SMTP)</h3>
                <div style="display:flex; flex-direction:column; gap:12px;">
                    @foreach(['email_security' => 'Email Keamanan', 'email_notification' => 'Email Notifikasi', 'email_cs' => 'Email CS'] as $k => $lbl)
                        <div style="display:grid; grid-template-columns:200px 1fr; gap:12px; align-items:center;">
                            <label style="font-size:14px; color:#555;">{{ $lbl }}</label>
                            <input type="text" name="settings[{{ $k }}]" value="{{ $sv($k) }}"
                                   style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                        </div>
                    @endforeach
                </div>
            </div>

            <div style="background:#F9FAFB; border:1px solid #F9FAFB; border-radius:12px; padding:20px; margin-bottom:20px;">
                <h3 style="margin:0 0 16px; font-size:14px; font-weight:600; color:#26222f;">Notifikasi Admin</h3>
                <label style="display:flex; align-items:flex-start; gap:12px; cursor:pointer;">
                    <input type="checkbox" name="settings[notif_admin_bukti_bayar]" value="1" id="setting-notif_admin_bukti_bayar" @checked($sv('notif_admin_bukti_bayar') === '1') style="accent-color:#26222f; width:18px; height:18px; margin-top:2px;">
                    <div>
                        <span style="font-size:14px; font-weight:600; color:#26222f;">Email admin saat bukti bayar masuk</span>
                        <p style="margin:4px 0 0; font-size:13px; color:#757575;">Kirim pemberitahuan ke email admin tiap pembeli mengunggah bukti transfer.</p>
                    </div>
                </label>
            </div>

            <div style="background:#F9FAFB; border:1px solid #F9FAFB; border-radius:12px; padding:20px; margin-bottom:20px;">
                <h3 style="margin:0 0 16px; font-size:14px; font-weight:600; color:#26222f;">Notifikasi Bell &amp; Batas Karakter</h3>
                <div style="display:flex; flex-direction:column; gap:14px;">
                    @foreach ([
                        ['bell_dropdown_limit', 'Item dropdown bell', '10', 'Maksimal notifikasi di dropdown bell.'],
                        ['bell_per_page', 'Notifikasi per halaman', '20', 'Jumlah item per halaman daftar notifikasi.'],
                        ['bell_polling_seconds', 'Interval polling bell (detik)', '60', 'Seberapa sering bell mengecek notifikasi baru.'],
                        ['bell_retention_days', 'Retensi notifikasi (hari)', '90', 'Notifikasi lebih tua dari ini dihapus otomatis.'],
                    ] as [$key, $label, $default, $hint])
                        @php $val = $sv($key) !== '' ? $sv($key) : $default; @endphp
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; align-items:center;">
                            <div>
                                <label style="font-size:14px; color:#555;" for="setting-{{ $key }}">{{ $label }}</label>
                                <p style="margin:2px 0 0; font-size:12px; color:#757575;">{{ $hint }}</p>
                            </div>
                            <div>
                                <input type="number" min="1" required name="settings[{{ $key }}]" id="setting-{{ $key }}" value="{{ $val }}"
                                       style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                                @error('settings.'.$key)<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div style="display:flex; gap:12px;">
                <button type="button" id="btn-test-email" style="border:1px solid #ddd; background:#fff; color:#555; border-radius:8px; padding:10px 16px; font-size:14px; font-weight:500; cursor:pointer;">
                    Kirim Email Test
                </button>
                <button type="submit" style="background:#26222f; color:#fff; border:none; border-radius:8px; padding:10px 20px; font-size:14px; font-weight:600; cursor:pointer;">
                    Simpan Pengaturan
                </button>
            </div>
        </div>

        {{-- TAB: Security --}}
        <div class="settings-panel" data-settings-panel="Security" style="background:#fff; border:1px solid #ddd; border-radius:16px; padding:24px; box-shadow:0 1px 2px rgba(0,0,0,0.05); display:none;">
            <h2 style="margin:0 0 8px; font-size:16px; font-weight:700; color:#26222f;">Proteksi Foto & Watermark</h2>
            <p style="margin:0 0 20px; font-size:13px; color:#757575;">Bebas copy teks — hanya gambar yang dilindungi.</p>

            <div style="display:flex; flex-direction:column; gap:16px; margin-bottom:24px;">
                <label style="display:flex; align-items:flex-start; gap:12px; background:#F9FAFB; border:1px solid #F9FAFB; border-radius:12px; padding:16px; cursor:pointer;">
                    <input type="checkbox" name="settings[image_watermark_enabled]" value="1" @checked($sv('image_watermark_enabled') === '1') style="accent-color:#26222f; width:18px; height:18px; margin-top:2px;">
                    <div>
                        <span style="font-size:14px; font-weight:600; color:#26222f;">Aktifkan Server-Side Auto-Watermark</span>
                        <p style="margin:4px 0 0; font-size:13px; color:#757575;">Menempatkan watermark langsung ke file gambar publik.</p>
                    </div>
                </label>
                <label style="display:flex; align-items:flex-start; gap:12px; background:#F9FAFB; border:1px solid #F9FAFB; border-radius:12px; padding:16px; cursor:pointer;">
                    <input type="checkbox" name="settings[bot_verify_dns]" value="1" @checked($sv('bot_verify_dns') === '1') style="accent-color:#26222f; width:18px; height:18px; margin-top:2px;">
                    <div>
                        <span style="font-size:14px; font-weight:600; color:#26222f;">Verifikasi crawler lewat DNS</span>
                        <p style="margin:4px 0 0; font-size:13px; color:#757575;">Bot mesin pencari hanya dipercaya kalau reverse DNS cocok.</p>
                    </div>
                </label>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:24px;">
                <div>
                    <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Teks Watermark</label>
                    <input type="text" name="settings[watermark_text]" value="{{ $sv('watermark_text') ?: 'MERCATORIA · mercatoria.id' }}"
                           style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Pola Watermark</label>
                    <select name="settings[watermark_pattern]" style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; background:#fff;">
                        <option value="diagonal_tiled" @selected($sv('watermark_pattern') === 'diagonal_tiled')>Diagonal Tiled</option>
                        <option value="center" @selected($sv('watermark_pattern') === 'center')>Center</option>
                        <option value="bottom_right" @selected($sv('watermark_pattern') === 'bottom_right')>Bottom Right</option>
                        <option value="corner_4" @selected($sv('watermark_pattern') === 'corner_4')>4 Sudut</option>
                    </select>
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Opacity Watermark (%)</label>
                    <input type="text" name="settings[image_watermark_opacity]" value="{{ $sv('image_watermark_opacity') ?: '25' }}"
                           style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                </div>
                <div style="display:flex; align-items:flex-end; padding-bottom:8px;">
                    <label style="display:flex; align-items:center; gap:8px; font-size:14px; color:#555; cursor:pointer;">
                        <input type="checkbox" name="settings[heavy_watermark]" value="1" @checked($sv('heavy_watermark') === '1') style="accent-color:#26222f; width:16px; height:16px;">
                        Heavy watermark jika URL dibuka langsung
                    </label>
                </div>
            </div>

            <div style="background:#F9FAFB; border:1px solid #F9FAFB; border-radius:12px; padding:20px; margin-bottom:24px;">
                <h3 style="margin:0 0 16px; font-size:14px; font-weight:600; color:#26222f;">Proteksi Akses &amp; Crawler</h3>
                <div style="display:flex; flex-direction:column; gap:14px;">
                    @foreach ([
                        ['bot_whitelist_search', 'Izinkan bot mesin pencari', 'bool', '1', 'Katalog boleh dibaca Google/Bing.'],
                        ['bot_whitelist_ai', 'Izinkan bot AI', 'bool', '1', 'Katalog boleh dibaca crawler AI.'],
                        ['bot_whitelist_social', 'Izinkan bot sosial', 'bool', '1', 'Pratinjau tautan saat dibagikan.'],
                        ['share_restrict_id_only', 'Koin share hanya IP Indonesia', 'bool', '1', 'Batasi perolehan koin share ke IP Indonesia.'],
                        ['forever_delete_enabled', 'Forever Delete di daftar spammer', 'bool', '1', 'Aktifkan hapus permanen user spammer.'],
                        ['login_rate_limit_per_minute', 'Rate limit login (per menit)', 'number', '5', 'Percobaan login per menit per IP.'],
                        ['login_lockout_minutes', 'Lockout login (menit)', 'number', '15', 'Durasi terkunci setelah 5 kali gagal.'],
                        ['log_retention_days', 'Retensi log (hari)', 'number', '3', 'Umur log sebelum dibersihkan.'],
                    ] as [$key, $label, $type, $default, $hint])
                        @php $val = $sv($key) !== '' ? $sv($key) : $default; @endphp
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; align-items:center;">
                            <div>
                                <label style="font-size:14px; color:#555;" for="setting-{{ $key }}">{{ $label }}</label>
                                <p style="margin:2px 0 0; font-size:12px; color:#757575;">{{ $hint }}</p>
                            </div>
                            <div>
                                @if ($type === 'bool')
                                    <select name="settings[{{ $key }}]" id="setting-{{ $key }}" style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; background:#fff;">
                                        <option value="1" @selected($val === '1')>Aktif</option>
                                        <option value="0" @selected($val === '0')>Nonaktif</option>
                                    </select>
                                @else
                                    <input type="number" min="1" required name="settings[{{ $key }}]" id="setting-{{ $key }}" value="{{ $val }}"
                                           style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                                @endif
                                @error('settings.'.$key)<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div style="background:#F9FAFB; border:1px solid #F9FAFB; border-radius:12px; padding:20px; margin-bottom:24px;">
                @php $turnstileVal = $sv('turnstile_required') !== '' ? $sv('turnstile_required') : '1'; @endphp
                <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                    <div style="flex:1; min-width:220px;">
                        <label style="font-size:14px; font-weight:600; color:#26222f;" for="setting-turnstile_required">Wajib Turnstile di production</label>
                        <p style="margin:4px 0 0; font-size:13px; color:#757575;">Kontrol harian ada di sini. Env <code>TURNSTILE_REQUIRED</code> adalah override darurat dan menang atas nilai ini.</p>
                    </div>
                    <select name="settings[turnstile_required]" id="setting-turnstile_required" style="border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; background:#fff;">
                        <option value="1" @selected($turnstileVal === '1')>Aktif</option>
                        <option value="0" @selected($turnstileVal === '0')>Nonaktif</option>
                    </select>
                </div>
                @error('settings.turnstile_required')<p style="margin:8px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
            </div>

            <button type="submit" style="background:#26222f; color:#fff; border:none; border-radius:8px; padding:10px 20px; font-size:14px; font-weight:600; cursor:pointer;">
                Simpan Pengaturan
            </button>
        </div>

    </form>
    </div><!-- /st-grid -->

</div>

{{-- Modals --}}
<div id="modal-kill-switch" style="position:fixed; inset:0; z-index:100; display:none; align-items:center; justify-content:center; background:rgba(0,0,0,0.5); padding:16px;">
    <div style="background:#fff; border-radius:16px; padding:24px; width:100%; max-width:480px; box-shadow:0 25px 50px rgba(0,0,0,0.15);">
        <h3 style="margin:0 0 12px; font-size:16px; font-weight:700; color:#26222f;">Hentikan Pengiriman Email?</h3>
        <p style="margin:0 0 20px; font-size:14px; color:#757575;">Yakin ingin menghentikan sementara pengiriman email ke seluruh pelanggan?</p>
        <div style="display:flex; justify-content:flex-end; gap:8px;">
            <button type="button" id="modal-kill-cancel" style="border:1px solid #ddd; background:#fff; color:#555; border-radius:8px; padding:10px 16px; font-size:14px; font-weight:500; cursor:pointer;">Batal</button>
            <button type="button" id="modal-kill-confirm" style="background:#fff; color:#9E2B25; border:1px solid #F3C4C4; border-radius:8px; padding:10px 16px; font-size:14px; font-weight:600; cursor:pointer;">Ya, Hentikan</button>
        </div>
    </div>
</div>

<div id="modal-test-email" style="position:fixed; inset:0; z-index:100; display:none; align-items:center; justify-content:center; background:rgba(0,0,0,0.5); padding:16px;">
    <div style="background:#fff; border-radius:16px; padding:24px; width:100%; max-width:480px; box-shadow:0 25px 50px rgba(0,0,0,0.15);">
        <h3 style="margin:0 0 12px; font-size:16px; font-weight:700; color:#26222f;">Kirim Email Test</h3>
        <p style="margin:0 0 20px; font-size:14px; color:#757575;">Email test akan dikirim ke alamat admin yang terdaftar.</p>
        <div style="display:flex; justify-content:flex-end; gap:8px;">
            <button type="button" id="modal-test-cancel" style="border:1px solid #ddd; background:#fff; color:#555; border-radius:8px; padding:10px 16px; font-size:14px; font-weight:500; cursor:pointer;">Batal</button>
            <button type="button" id="modal-test-confirm" style="background:#26222f; color:#fff; border:none; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">Kirim Sekarang</button>
        </div>
    </div>
</div>

<div id="modal-info" style="position:fixed; inset:0; z-index:100; display:none; align-items:center; justify-content:center; background:rgba(0,0,0,0.5); padding:16px;">
    <div style="background:#fff; border-radius:16px; padding:24px; width:100%; max-width:400px; box-shadow:0 25px 50px rgba(0,0,0,0.15);">
        <h3 id="modal-info-title" style="margin:0 0 12px; font-size:18px; font-weight:600; color:#26222f;">Informasi</h3>
        <p id="modal-info-message" style="margin:0 0 20px; font-size:14px; color:#757575;"></p>
        <div style="display:flex; justify-content:flex-end;">
            <button type="button" id="modal-info-close" style="background:#26222f; color:#fff; border:none; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">Mengerti</button>
        </div>
    </div>
</div>

<script>
(function () {
    var tabs = document.querySelectorAll('.settings-tab');
    var panels = document.querySelectorAll('[data-settings-panel]');
    var activeTab = @js($activeTab);

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            tabs.forEach(function (t) { t.classList.remove('is-active'); });
            tab.classList.add('is-active');

            activeTab = tab.getAttribute('data-settings-tab');
            var input = document.getElementById('active-tab-input');
            if (input) input.value = activeTab;

            panels.forEach(function (p) {
                p.style.display = p.getAttribute('data-settings-panel') === activeTab ? '' : 'none';
            });

            // Tab ikut URL — reload/redirect fallback tetap mendarat di tab ini.
            try { history.replaceState(null, '', new URL('?tab=' + encodeURIComponent(activeTab), location.href)); } catch (e) {}
        });
    });

    // ---- Simpan via fetch: tanpa reload, toast sukses per tab ----
    var form = document.getElementById('settings-form');
    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();

            var fd = new FormData(form);
            fd.set('tab', activeTab);

            var buttons = form.querySelectorAll('button[type=submit]');
            buttons.forEach(function (b) { b.disabled = true; b.dataset.label = b.textContent; b.textContent = 'Menyimpan…'; });

            fetch(form.action, {
                method: 'POST',
                body: fd,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(function (res) {
                return res.json().catch(function () { throw new Error('Respons tidak valid'); }).then(function (data) { return { res: res, data: data }; });
            })
            .then(function (out) {
                if (out.res.ok && out.data && out.data.ok) {
                    showToast(out.data.message || 'Pengaturan tersimpan.', false);
                } else {
                    var errors = (out.data && out.data.errors) || {};
                    var first = errors[Object.keys(errors)[0]];
                    showToast((out.data && out.data.message) || (first ? first[0] : 'Gagal menyimpan pengaturan.'), true);
                }
            })
            .catch(function () {
                // Jaringan/JS gagal → fallback submit normal (redirect tetap ke tab sama).
                form.submit();
            })
            .finally(function () {
                buttons.forEach(function (b) { b.disabled = false; if (b.dataset.label) b.textContent = b.dataset.label; });
            });
        });
    }

    function showToast(message, isError) {
        var toast = document.createElement('div');
        toast.textContent = message;
        toast.style.cssText = 'position:fixed;top:20px;right:20px;z-index:9999;max-width:340px;padding:14px 18px;border-radius:10px;font-size:14px;font-weight:600;color:#fff;box-shadow:0 8px 24px rgba(0,0,0,.18);background:' + (isError ? '#9E2B25' : '#167A3D') + ';opacity:0;transition:opacity .2s;';
        document.body.appendChild(toast);
        requestAnimationFrame(function () { toast.style.opacity = '1'; });
        setTimeout(function () {
            toast.style.opacity = '0';
            setTimeout(function () { toast.remove(); }, 250);
        }, 3500);
    }

    function openModal(id) {
        var el = document.getElementById(id);
        if (el) el.style.display = 'flex';
    }
    function closeModal(id) {
        var el = document.getElementById(id);
        if (el) el.style.display = 'none';
    }

    var killSwitch = document.getElementById('kill-switch');
    var killLabel = document.getElementById('kill-label-text');
    var killWarning = document.getElementById('kill-warning');

    function updateKillVisual() {
        if (!killSwitch) return;
        var checked = killSwitch.checked;
        if (killLabel) {
            killLabel.textContent = checked ? 'AKTIF — Email Dihentikan' : 'NONAKTIF — Normal';
            killLabel.style.color = checked ? '#9E2B25' : '#167A3D';
        }
        if (killWarning) {
            killWarning.style.display = checked ? '' : 'none';
        }
    }

    if (killSwitch) {
        killSwitch.addEventListener('change', function (e) {
            if (e.target.checked) {
                e.target.checked = false;
                openModal('modal-kill-switch');
            } else {
                updateKillVisual();
            }
        });
    }

    document.getElementById('modal-kill-confirm')?.addEventListener('click', function () {
        if (killSwitch) { killSwitch.checked = true; updateKillVisual(); }
        closeModal('modal-kill-switch');
    });
    document.getElementById('modal-kill-cancel')?.addEventListener('click', function () { closeModal('modal-kill-switch'); });

    document.getElementById('btn-test-email')?.addEventListener('click', function () { openModal('modal-test-email'); });
    document.getElementById('modal-test-cancel')?.addEventListener('click', function () { closeModal('modal-test-email'); });
    
    document.getElementById('modal-test-confirm')?.addEventListener('click', function () {
        var btn = this;
        btn.disabled = true;
        btn.textContent = 'Mengirim...';
        fetch('{{ route('office.settings.test-email') }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json', 'Content-Type': 'application/json' },
        })
        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
        .then(function (res) {
            closeModal('modal-test-email');
            showInfo(res.ok ? 'Email Test Terkirim' : 'Gagal', res.data.message || (res.ok ? 'Email test telah dikirim.' : 'Gagal mengirim email test.'));
        })
        .catch(function () {
            closeModal('modal-test-email');
            showInfo('Error', 'Terjadi kesalahan jaringan.');
        })
        .finally(function () { btn.disabled = false; btn.textContent = 'Kirim Sekarang'; });
    });

    function showInfo(title, message) {
        document.getElementById('modal-info-title').textContent = title;
        document.getElementById('modal-info-message').textContent = message;
        openModal('modal-info');
    }
    document.getElementById('modal-info-close')?.addEventListener('click', function () { closeModal('modal-info'); });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeModal('modal-kill-switch');
            closeModal('modal-test-email');
            closeModal('modal-info');
        }
    });
})();
</script>
@endsection