@extends('admin.layouts.admin')

@section('title', 'Input Order')

@section('content')
<style>
    /* ── Layout Grid Ala WooCommerce Admin ── */
    .inj-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 300px;
        gap: 24px;
        align-items: start;
    }
    @media (max-width: 1100px) {
        .inj-layout { grid-template-columns: minmax(0, 1fr); }
    }

    /* 3 Kolom Detail Order (General | Catatan Pembeli | Pengiriman) */
    .inj-order-cols {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 24px;
    }
    @media (max-width: 1100px) {
        .inj-order-cols { grid-template-columns: minmax(0, 1fr); gap: 18px; }
    }

    /* ── Desain & Warna Asli Website ── */
    .inj-card {
        background: #fff;
        border: 1px solid #F3F4F6;
        border-radius: 16px;
        padding: 20px;
        box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        margin-bottom: 24px;
    }
    .inj-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-bottom: 14px;
        margin-bottom: 16px;
        border-bottom: 1px solid #F3F4F6;
    }
    .inj-card-header h2 {
        margin: 0;
        font-size: 16px;
        font-weight: 600;
        color: #111827;
    }

    .inj-col-title {
        margin: 0 0 14px;
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
        color: #4F46E5;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .inj-field { margin-bottom: 14px; }
    .inj-field:last-child { margin-bottom: 0; }
    .inj-label {
        display: block;
        font-size: 13px;
        font-weight: 500;
        color: #374151;
        margin-bottom: 6px;
    }

    .inj-th { padding: 10px 12px; text-align: left; font-size: 11px; font-weight: 600; color: #6B7280; text-transform: uppercase; letter-spacing: .02em; }
    .inj-td { padding: 10px 12px; vertical-align: top; border-bottom: 1px solid #F3F4F6; position: relative; }

    .inj-inp { width: 100%; border: 1px solid #E5E7EB; border-radius: 8px; padding: 8px 10px; font-size: 13px; box-sizing: border-box; color: #111827; background: #fff; }
    .inj-inp:focus { outline: none; border-color: #4F46E5; box-shadow: 0 0 0 3px rgba(79,70,229,0.12); }
    .inj-inp:disabled { background: #F9FAFB; color: #9CA3AF; cursor: not-allowed; }

    .inj-search-wrap { position: relative; z-index: 10; }
    .inj-search { padding-left: 32px; }
    .inj-search-icon { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); font-size: 12px; color: #9CA3AF; pointer-events: none; }
    
    .inj-results { 
        position: absolute; 
        left: 0; 
        top: 100%; 
        z-index: 9999; 
        margin-top: 4px; 
        width: 100%; 
        min-width: 260px; 
        max-height: 240px; 
        overflow-y: auto; 
        background: #fff; 
        border: 1px solid #E5E7EB; 
        border-radius: 8px; 
        box-shadow: 0 12px 32px rgba(0,0,0,0.16); 
        display: none; 
        scrollbar-width: thin; 
    }
    .inj-opt { display: flex; align-items: center; gap: 8px; width: 100%; padding: 8px 10px; background: none; border: none; text-align: left; font-size: 13px; color: #111827; cursor: pointer; }
    .inj-opt:hover { background: #F9FAFB; }
    .inj-opt img { width: 24px; height: 24px; border-radius: 4px; object-fit: cover; border: 1px solid #E5E7EB; }

    .inj-num { text-align: right; padding: 7px 8px; }
    .inj-num::-webkit-outer-spin-button,
    .inj-num::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    .inj-num { -moz-appearance: textfield; appearance: textfield; }

    .inj-pill { border: 1px solid #E5E7EB; background: #fff; color: #374151; border-radius: 999px; padding: 4px 10px; font-size: 11px; font-weight: 500; cursor: pointer; }
    .inj-pill:hover { border-color: #C7D2FE; }
    .inj-pill.is-active { border-color: #4F46E5; background: #EEF2FF; color: #4F46E5; font-weight: 600; }

    .inj-items-footer {
        background: #F9FAFB;
        border: 1px solid #F3F4F6;
        border-radius: 12px;
        padding: 16px 20px;
        margin-top: 16px;
        display: flex;
        justify-content: flex-end;
    }
    .inj-totals-table {
        width: 100%;
        max-width: 380px;
        border-collapse: collapse;
    }
    .inj-totals-table td {
        padding: 6px 4px;
        font-size: 13.5px;
        color: #374151;
    }
    .inj-totals-table td.label {
        text-align: right;
        padding-right: 16px;
    }
    .inj-totals-table td.val {
        text-align: right;
        font-weight: 600;
        color: #111827;
        width: 160px;
    }
    .inj-totals-table tr.grand-total td {
        border-top: 1px solid #E5E7EB;
        padding-top: 12px;
        font-size: 16px;
        font-weight: 700;
        color: #111827;
    }
</style>

<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- Header --}}
    <div style="margin-bottom:24px;">
        <h1 style="margin:0; font-size:24px; font-weight:700; color:#111827;">Input Order</h1>
        <p style="margin:4px 0 0; font-size:14px; color:#6B7280;">Harga snapshot bisa diedit manual, status bebas, tanpa bukti bayar.</p>
    </div>

    <form method="POST" action="{{ route('office.orders.inject.store') }}">
        @csrf

        @if ($errors->any())
            <div style="background:#FEF2F2; border:1px solid #FECACA; color:#991B1B; padding:12px 16px; border-radius:12px; margin-bottom:20px; font-size:14px;">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div class="inj-layout">

            {{-- ══════════════════════════════════════════════════════════
                 KOLOM KIRI UTAMA (Detail Order + Item & Ringkasan Biaya)
                 ══════════════════════════════════════════════════════════ --}}
            <div>

                {{-- METABOX 1: Detail Order --}}
                <div class="inj-card">
                    <div class="inj-card-header">
                        <h2>Detail Order</h2>
                    </div>

                    <div class="inj-order-cols">
                        {{-- Kolom 1: Umum --}}
                        <div>
                            <h3 class="inj-col-title">Umum</h3>

                            <div class="inj-field">
                                <label class="inj-label">Tanggal Order</label>
                                <input type="date" name="tanggal_order" max="{{ now()->format('Y-m-d') }}" class="inj-inp">
                            </div>

                            <div class="inj-field">
                                <label class="inj-label">Status Tujuan <span style="color:#DC2626;">*</span></label>
                                <select name="status" required class="inj-inp">
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status }}">{{ ucwords(str_replace('_', ' ', $status)) }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="inj-field">
                                <label class="inj-label">User <span style="color:#DC2626;">*</span></label>
                                <div style="position:relative;" id="user-combo">
                                    <input type="text" id="user-search" placeholder="Ketik nama / email / HP..." autocomplete="off" class="inj-inp">
                                    <input type="hidden" name="user_id" id="user-id" required>
                                    <div id="user-results" style="position:absolute; left:0; top:100%; z-index:20; margin-top:4px; display:none; max-height:240px; width:100%; overflow-y:auto; background:#fff; border:1px solid #E5E7EB; border-radius:8px; box-shadow:0 4px 12px rgba(0,0,0,0.1);"></div>
                                </div>
                                <a href="{{ route('office.users.create') }}"
                                   style="display:inline-flex; align-items:center; gap:4px; margin-top:8px; border:1px solid #E5E7EB; background:#fff; color:#374151; padding:6px 12px; border-radius:8px; font-size:12px; font-weight:500; text-decoration:none;">
                                    + User Baru
                                </a>
                            </div>
                        </div>

                        {{-- Kolom 2: Catatan Pembeli --}}
                        <div>
                            <h3 class="inj-col-title">
                                <span>Catatan Pembeli</span>
                                <button type="button" id="inject-customer-note-edit" title="Edit catatan pembeli"
                                        style="border:1px solid #E5E7EB; background:#fff; color:#374151; padding:3px 8px; border-radius:6px; font-size:11px; font-weight:500; cursor:pointer; text-transform:none; letter-spacing:0;">
                                    <i class="bi bi-pencil"></i> Edit
                                </button>
                            </h3>

                            <div class="inj-field">
                                <textarea name="customer_note" id="inject-customer-note" rows="6" maxlength="500" readonly
                                          class="inj-inp" placeholder="Tidak ada catatan pembeli..."
                                          style="background:#F9FAFB; color:#6B7280; cursor:not-allowed; resize:vertical;">{{ old('customer_note') }}</textarea>
                            </div>
                        </div>

                        {{-- Kolom 3: Alamat Pengiriman --}}
                        <div>
                            <h3 class="inj-col-title">Pengiriman</h3>

                            <div class="inj-field">
                                <label for="inject-shipping-address" class="inj-label">Alamat</label>
                                <textarea name="shipping_address" id="inject-shipping-address" rows="4" maxlength="500" readonly
                                          class="inj-inp" placeholder="Terisi otomatis dari data user"
                                          style="background:#F9FAFB; color:#6B7280; cursor:not-allowed; resize:none;">{{ old('shipping_address') }}</textarea>
                            </div>

                            <div class="inj-field">
                                <label for="inject-shipping-phone" class="inj-label">No HP</label>
                                <input type="text" name="shipping_phone" id="inject-shipping-phone" maxlength="30" readonly
                                       class="inj-inp" value="{{ old('shipping_phone') }}" placeholder="Terisi otomatis"
                                       style="background:#F9FAFB; color:#6B7280; cursor:not-allowed;">
                            </div>

                            <input type="hidden" name="shipping_province" id="inject-shipping-province">
                            <input type="hidden" name="shipping_city" id="inject-shipping-city">
                            <input type="hidden" name="shipping_district" id="inject-shipping-district">
                            <input type="hidden" name="shipping_postal_code" id="inject-shipping-postal-code">
                        </div>
                    </div>
                </div>

                {{-- METABOX 2: Item Pesanan (Dilengkapi Status Per Item) --}}
                <div class="inj-card" style="margin-bottom:0;">
                    <div class="inj-card-header">
                        <h2>Item Pesanan</h2>
                        <div style="display:flex; gap:8px; flex-wrap:wrap;">
                            <button type="button" id="inject-add"
                                    style="display:inline-flex; align-items:center; gap:5px; border:none; background:#4F46E5; color:#fff; padding:6px 12px; border-radius:6px; font-size:12px; font-weight:600; cursor:pointer;">
                                <i class="bi bi-plus-lg"></i> Tambah Barang
                            </button>
                            <button type="button" id="inject-recalc" title="Hitung ulang total"
                                    style="display:inline-flex; align-items:center; gap:5px; border:1px solid #E5E7EB; background:#fff; color:#374151; padding:6px 10px; border-radius:6px; font-size:12px; font-weight:600; cursor:pointer;">
                                <i class="bi bi-arrow-clockwise"></i> Hitung Ulang
                            </button>
                        </div>
                    </div>

                    <div style="overflow: visible;">
                        <table style="width:100%; border-collapse:collapse; table-layout:fixed; font-size:13px;">
                            <thead>
                                <tr style="background:#F9FAFB; border-bottom:1px solid #F3F4F6;">
                                    <th class="inj-th" style="width:38%;">Produk</th>
                                    <th class="inj-th" style="width:20%;">Status Item</th>
                                    <th class="inj-th" style="width:14%; text-align:right;">Harga</th>
                                    <th class="inj-th" style="width:8%; text-align:right; padding:10px 6px;">Qty</th>
                                    <th class="inj-th" style="width:14%; text-align:right;">Total</th>
                                    <th class="inj-th" style="width:6%; text-align:center; padding:10px 4px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="inject-rows"></tbody>
                        </table>
                    </div>

                    {{-- Ringkasan Biaya di Bagian Bawah Tabel --}}
                    <div class="inj-items-footer">
                        <table class="inj-totals-table">
                            <tr>
                                <td class="label">Subtotal</td>
                                <td class="val" id="inject-subtotal">Rp 0</td>
                            </tr>
                            <tr>
                                <td class="label"><label for="inject-coin">Pakai Koin</label></td>
                                <td class="val">
                                    <input type="number" name="coin_amount" id="inject-coin" min="0" step="1" value="0" disabled
                                           class="inj-inp inj-num" style="width:140px;">
                                    <div id="inject-coin-hint" style="font-size:11px; font-weight:400; color:#9CA3AF; margin-top:2px;"></div>
                                </td>
                            </tr>
                            <tr>
                                <td class="label"><label for="inject-voucher">Pakai Voucher</label></td>
                                <td class="val">
                                    <select name="user_voucher_id" id="inject-voucher" disabled
                                            class="inj-inp" style="width:190px; font-size:12.5px;">
                                        <option value="">— tanpa voucher —</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td class="label"><label for="inject-discount">Diskon Manual (Rp)</label></td>
                                <td class="val">
                                    <input type="number" name="discount_amount" id="inject-discount" min="0" value="0"
                                           class="inj-inp inj-num" style="width:140px;">
                                </td>
                            </tr>
                            <tr class="grand-total">
                                <td class="label">Total</td>
                                <td class="val" id="inject-total">Rp 0</td>
                            </tr>
                            <tr>
                                <td class="label" style="padding-top:10px;"><label for="inject-refund">Dana Dikembalikan (Refund)</label></td>
                                <td class="val" style="padding-top:10px;">
                                    <input type="number" name="refund_amount" id="inject-refund" min="0" value="0"
                                           class="inj-inp inj-num" style="width:140px;">
                                    <div style="font-size:11px; font-weight:400; color:#9CA3AF; margin-top:2px;">Isi hanya jika ada kelebihan bayar.</div>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

            </div>

            {{-- ══════════════════════════════════════════════════════════
                 SIDEBAR KANAN (Aksi Order + Catatan Admin)
                 ══════════════════════════════════════════════════════════ --}}
            <div>

                {{-- SIDEBAR BOX 1: Aksi Order --}}
                <div class="inj-card">
                    <div class="inj-card-header">
                        <h2>Aksi Order</h2>
                    </div>
                    <p style="margin:0 0 16px; font-size:12.5px; color:#6B7280; line-height:1.5;">
                        Pastikan user, status tujuan, dan item pesanan sudah benar sebelum menyimpan.
                    </p>
                    <button type="submit"
                            style="width:100%; background:#4F46E5; color:#fff; border:none; border-radius:8px; padding:11px 20px; font-size:14px; font-weight:600; cursor:pointer;">
                        Simpan Order Lama
                    </button>
                </div>

                {{-- SIDEBAR BOX 2: Catatan Admin --}}
                <div class="inj-card" style="margin-bottom:0;">
                    <div class="inj-card-header">
                        <h2>Catatan Admin</h2>
                    </div>

                    <div style="background:#F9FAFB; border:1px solid #E5E7EB; border-radius:8px; padding:10px 12px; margin-bottom:14px;">
                        <p style="margin:0; font-size:12px; color:#6B7280;">
                            Catatan internal khusus admin (tidak dikirim ke pembeli).
                        </p>
                    </div>

                    <label for="inject-admin-note" class="inj-label">Tambah Catatan</label>
                    <textarea name="admin_note" id="inject-admin-note" rows="4" maxlength="2000"
                              placeholder="Catatan internal admin..."
                              class="inj-inp" style="resize:vertical;"></textarea>
                </div>

            </div>

        </div>
    </form>

</div>

{{-- Template 1 baris item (Dilengkapi Dropdown Status Item) --}}
<template id="inject-row-tpl">
    <tr data-inject-row>
        <td class="inj-td">
            <div style="display:flex; align-items:flex-start; gap:8px;">
                <img alt="" data-row-thumb style="width:36px; height:36px; border-radius:6px; border:1px solid #E5E7EB; object-fit:cover; display:none;">
                <div style="flex:1; min-width:0;">
                    <div data-row-chosen style="display:none;">
                        <p data-row-name style="margin:0; font-size:13px; font-weight:600; color:#111827; word-break:break-word;"></p>
                        <p data-row-variant-name style="margin:2px 0 0; font-size:11px; color:#6B7280;"></p>
                        <div data-row-variants style="display:flex; flex-wrap:wrap; gap:6px; margin-top:6px;"></div>
                        <button type="button" data-row-change
                                style="margin-top:6px; background:none; border:none; padding:0; font-size:11px; color:#4F46E5; cursor:pointer;">Ganti produk</button>
                    </div>
                    <div class="inj-search-wrap" data-row-search-wrap>
                        <i class="bi bi-search inj-search-icon"></i>
                        <input type="text" data-row-search placeholder="Cari produk..." autocomplete="off" class="inj-inp inj-search">
                        <div class="inj-results" data-row-results></div>
                    </div>
                    <input type="hidden" data-row-product>
                    <input type="hidden" data-row-variant>
                </div>
            </div>
        </td>
        <td class="inj-td">
            <select data-row-status class="inj-inp" disabled style="font-size:12px;">
                @foreach ($itemStatuses as $status)
                    <option value="{{ $status }}">{{ ucwords(str_replace('_', ' ', $status)) }}</option>
                @endforeach
            </select>
        </td>
        <td class="inj-td" style="text-align:right;">
            <input type="number" min="0" step="0.01" value="" placeholder="0" data-row-price class="inj-inp inj-num" style="max-width:110px;" disabled>
        </td>
        <td class="inj-td" style="text-align:right; padding:10px 6px;">
            <input type="number" min="1" step="1" value="1" data-row-qty class="inj-inp inj-num" style="max-width:65px;" disabled>
        </td>
        <td class="inj-td" style="text-align:right; vertical-align:middle;">
            <span data-row-total style="font-size:13px; font-weight:600; color:#111827;">Rp 0</span>
        </td>
        <td class="inj-td" style="text-align:center; padding:10px 4px; vertical-align:middle;">
            <button type="button" data-row-del title="Hapus baris"
                    style="display:inline-flex; align-items:center; justify-content:center; width:32px; height:32px; border:1px solid #FEE2E2; background:#fff; border-radius:8px; color:#DC2626; cursor:pointer;">
                <i class="bi bi-trash"></i>
            </button>
        </td>
    </tr>
</template>

@php
    $productList = $products->map(function ($product) use ($productPrices, $variantPrices) {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'price' => (float) ($productPrices[$product->id] ?? 0),
            'image' => $product->image_path ? \Illuminate\Support\Facades\Storage::url($product->image_path) : '',
            'variants' => $product->variants->map(fn ($variant) => [
                'id' => $variant->id,
                'name' => $variant->name,
                'price' => (float) ($variantPrices[$variant->id] ?? 0),
                'image' => $variant->image_path
                    ? \Illuminate\Support\Facades\Storage::url($variant->image_path)
                    : ($product->image_path ? \Illuminate\Support\Facades\Storage::url($product->image_path) : ''),
            ])->values()->all(),
        ];
    })->values()->all();

    $userList = [];
    foreach ($users as $u) {
        $userList[] = [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'no_hp' => $u->no_hp,
            'alamat' => $u->alamat,
            'provinsi' => $u->provinsi,
            'kota' => $u->kota,
            'kecamatan' => $u->kecamatan,
            'kode_pos' => $u->kode_pos,
        ];
    }
@endphp
<script>
(function () {
    // ── User picker ──
    var users = {!! json_encode($userList) !!};
    var search = document.getElementById('user-search');
    var results = document.getElementById('user-results');
    var hidden = document.getElementById('user-id');

    search.addEventListener('input', function () {
        var q = this.value.trim().toLowerCase();
        if (q.length < 1) { results.style.display = 'none'; return; }
        var matches = users.filter(function (u) {
            return (u.name && u.name.toLowerCase().indexOf(q) !== -1)
                || (u.email && u.email.toLowerCase().indexOf(q) !== -1)
                || (u.no_hp && u.no_hp.indexOf(q) !== -1);
        }).slice(0, 20);
        var html = matches.map(function (u) {
            var label = u.name + ' - ' + u.email;
            return '<button type="button" style="display:block; width:100%; padding:8px 12px; text-align:left; font-size:13px; background:none; border:none; cursor:pointer;" data-id="' + u.id + '" data-label="' + label.replace(/"/g, '&quot;') + '" onmouseover="this.style.background=\'#F9FAFB\'" onmouseout="this.style.background=\'none\'">' + label + '</button>';
        }).join('');
        results.innerHTML = html || '<p style="padding:8px 12px; font-size:13px; color:#6B7280;">Tidak ditemukan.</p>';
        results.style.display = 'block';
    });

    results.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-id]');
        if (!btn) return;
        hidden.value = btn.getAttribute('data-id');
        search.value = btn.getAttribute('data-label');
        results.style.display = 'none';
        syncUserBenefits();
        syncUserAddress();
    });

    function syncUserAddress() {
        var u = users.filter(function (x) { return String(x.id) === String(hidden.value); })[0];
        if (!u) return;

        var phoneEl = document.getElementById('inject-shipping-phone');
        var addrEl = document.getElementById('inject-shipping-address');
        var provEl = document.getElementById('inject-shipping-province');
        var cityEl = document.getElementById('inject-shipping-city');
        var distEl = document.getElementById('inject-shipping-district');
        var posEl = document.getElementById('inject-shipping-postal-code');

        if (provEl) provEl.value = u.provinsi || '';
        if (cityEl) cityEl.value = u.kota || '';
        if (distEl) distEl.value = u.kecamatan || '';
        if (posEl) posEl.value = u.kode_pos || '';

        if (phoneEl) phoneEl.value = u.no_hp || '';
        if (addrEl) {
            var wilayah = [];
            if (u.kecamatan) wilayah.push('Kec. ' + u.kecamatan);
            if (u.kota) wilayah.push(u.kota);
            if (u.provinsi) wilayah.push(u.provinsi);

            var lines = [];
            if (u.alamat) lines.push(u.alamat);
            if (wilayah.length) lines.push(wilayah.join(', '));
            if (u.kode_pos) lines.push('Kode Pos: ' + u.kode_pos);

            addrEl.value = lines.join('\n');
        }
    }

    document.addEventListener('click', function (e) {
        if (!e.target.closest('#user-combo')) results.style.display = 'none';
    });

    // ── Item pesanan ──
    var products = {!! json_encode($productList, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!};

    var rowsEl = document.getElementById('inject-rows');
    var tpl = document.getElementById('inject-row-tpl');
    var subtotalEl = document.getElementById('inject-subtotal');
    var totalEl = document.getElementById('inject-total');
    var discountEl = document.getElementById('inject-discount');
    var coinEl = document.getElementById('inject-coin');
    var voucherEl = document.getElementById('inject-voucher');
    var coinBalances = {!! json_encode($coinBalances ?? []) !!};
    var userVouchers = {!! json_encode($userVouchers ?? []) !!};
    var nextIdx = 0;

    coinEl.addEventListener('input', recalc);
    voucherEl.addEventListener('change', recalc);

    function syncUserBenefits() {
        var uid = hidden.value;
        var balance = uid ? (coinBalances[uid] || 0) : 0;

        coinEl.max = balance;
        coinEl.disabled = balance <= 0;
        coinEl.value = balance > 0 ? (parseInt(coinEl.value, 10) || 0) : 0;

        var list = (uid && userVouchers[uid]) ? userVouchers[uid] : [];
        voucherEl.innerHTML = '<option value="">— tanpa voucher —</option>' + list.map(function (v) {
            return '<option value="' + v.id + '" data-nominal="' + v.nominal + '">' + v.label + '</option>';
        }).join('');
        voucherEl.disabled = list.length === 0;

        recalc();
    }

    function voucherAmount() {
        var opt = voucherEl.options[voucherEl.selectedIndex];
        return opt ? (parseFloat(opt.getAttribute('data-nominal')) || 0) : 0;
    }

    function money(n) {
        return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID');
    }

    function parts(row) {
        return {
            thumb: row.querySelector('[data-row-thumb]'),
            chosen: row.querySelector('[data-row-chosen]'),
            name: row.querySelector('[data-row-name]'),
            variantName: row.querySelector('[data-row-variant-name]'),
            variants: row.querySelector('[data-row-variants]'),
            searchWrap: row.querySelector('[data-row-search-wrap]'),
            search: row.querySelector('[data-row-search]'),
            results: row.querySelector('[data-row-results]'),
            product: row.querySelector('[data-row-product]'),
            variant: row.querySelector('[data-row-variant]'),
            status: row.querySelector('[data-row-status]'),
            price: row.querySelector('[data-row-price]'),
            qty: row.querySelector('[data-row-qty]'),
            total: row.querySelector('[data-row-total]')
        };
    }

    function rowTotal(row) {
        var p = parts(row);
        var qty = parseFloat(p.qty.value) || 0;
        var price = parseFloat(p.price.value) || 0;
        p.total.textContent = money(qty * price);
        return qty * price;
    }

    function recalc() {
        var subtotal = 0;
        rowsEl.querySelectorAll('[data-inject-row]').forEach(function (row) {
            var p = parts(row);
            if (!p.product.value) { rowTotal(row); return; }
            subtotal += rowTotal(row);
        });
        var manual = parseFloat(discountEl.value) || 0;

        var coin = coinEl.disabled ? 0 : (parseInt(coinEl.value, 10) || 0);
        var balance = parseInt(coinEl.max, 10) || 0;
        if (coin > balance) { coin = balance; }
        if (coin > subtotal) { coin = subtotal; }
        if (!coinEl.disabled && String(coinEl.value) !== String(coin)) coinEl.value = coin;

        var voucher = voucherEl.disabled ? 0 : voucherAmount();

        var discount = manual + coin + voucher;
        if (discount > subtotal) discount = subtotal;
        subtotalEl.textContent = money(subtotal);
        totalEl.textContent = money(subtotal - discount);
    }

    function setItemFieldsEnabled(row, on) {
        var p = parts(row);
        p.status.disabled = !on;
        p.price.disabled = !on;
        p.qty.disabled = !on;
    }

    function renderVariants(row, product) {
        var p = parts(row);
        p.variants.innerHTML = '';

        if (!product.variants.length) {
            p.variants.style.display = 'none';
            return;
        }

        p.variants.style.display = 'flex';

        product.variants.forEach(function (v) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'inj-pill';
            btn.textContent = v.name;
            btn.addEventListener('click', function () {
                p.variant.value = v.id;
                p.variantName.textContent = 'Varian: ' + v.name;
                Array.prototype.forEach.call(p.variants.querySelectorAll('.inj-pill'), function (b) {
                    b.classList.toggle('is-active', b === btn);
                });
                if (v.price > 0) p.price.value = v.price;
                recalc();
            });
            p.variants.appendChild(btn);
        });
    }

    function chooseProduct(row, product) {
        var p = parts(row);

        p.product.value = product.id;
        p.variant.value = '';
        p.name.textContent = product.name;
        p.variantName.textContent = product.variants.length ? 'Pilih varian di bawah.' : 'Tanpa varian.';
        p.search.value = '';
        p.results.style.display = 'none';
        p.searchWrap.style.display = 'none';
        p.chosen.style.display = 'block';

        if (product.image) {
            p.thumb.src = product.image;
            p.thumb.style.display = 'block';
        } else {
            p.thumb.removeAttribute('src');
            p.thumb.style.display = 'none';
        }

        renderVariants(row, product);
        p.qty.value = 1;
        p.price.value = product.price > 0 ? product.price : '';
        setItemFieldsEnabled(row, true);
        recalc();
    }

    function resetProduct(row) {
        var p = parts(row);

        p.product.value = '';
        p.variant.value = '';
        p.name.textContent = '';
        p.variantName.textContent = '';
        p.variants.innerHTML = '';
        p.variants.style.display = 'none';
        p.chosen.style.display = 'none';
        p.searchWrap.style.display = 'block';
        p.thumb.removeAttribute('src');
        p.thumb.style.display = 'none';
        p.price.value = '';
        p.qty.value = 1;
        setItemFieldsEnabled(row, false);
        p.search.focus();
        recalc();
    }

    function searchProducts(row, query) {
        var p = parts(row);
        var q = query.trim().toLowerCase();
        var matches = products.filter(function (prod) {
            return !q || prod.name.toLowerCase().indexOf(q) !== -1;
        }).slice(0, 20);

        p.results.innerHTML = '';

        if (!matches.length) {
            var empty = document.createElement('p');
            empty.style.cssText = 'margin:0; padding:8px 10px; font-size:12px; color:#6B7280;';
            empty.textContent = 'Produk tidak ditemukan.';
            p.results.appendChild(empty);
            p.results.style.display = 'block';
            return;
        }

        matches.forEach(function (prod) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'inj-opt';

            if (prod.image) {
                var img = document.createElement('img');
                img.src = prod.image;
                img.alt = '';
                btn.appendChild(img);
            }

            var span = document.createElement('span');
            span.textContent = prod.name;
            btn.appendChild(span);
            btn.addEventListener('click', function () { chooseProduct(row, prod); });

            p.results.appendChild(btn);
        });

        p.results.style.display = 'block';
    }

    function wireRow(row) {
        var p = parts(row);

        p.search.addEventListener('input', function () { searchProducts(row, this.value); });
        p.search.addEventListener('focus', function () { searchProducts(row, this.value); });
        p.price.addEventListener('input', recalc);
        p.qty.addEventListener('input', recalc);

        row.querySelector('[data-row-change]').addEventListener('click', function () { resetProduct(row); });
        row.querySelector('[data-row-del]').addEventListener('click', function () {
            if (rowsEl.querySelectorAll('[data-inject-row]').length <= 1) {
                alert('Minimal harus ada 1 baris item.');
                return;
            }
            row.remove();
            recalc();
        });
    }

    function addRow() {
        var idx = nextIdx++;
        var node = tpl.content.firstElementChild.cloneNode(true);

        node.querySelector('[data-row-product]').name = 'items[' + idx + '][product_id]';
        node.querySelector('[data-row-variant]').name = 'items[' + idx + '][variant_id]';
        node.querySelector('[data-row-status]').name = 'items[' + idx + '][status]';
        node.querySelector('[data-row-price]').name = 'items[' + idx + '][price]';
        node.querySelector('[data-row-qty]').name = 'items[' + idx + '][qty]';

        rowsEl.appendChild(node);
        wireRow(node);

        return node;
    }

    document.getElementById('inject-add').addEventListener('click', function () {
        var row = addRow();
        parts(row).search.focus();
        recalc();
    });

    document.getElementById('inject-recalc').addEventListener('click', recalc);
    discountEl.addEventListener('input', recalc);

    // Catatan pembeli: read-only sampai ikon pensil diklik.
    var noteEl = document.getElementById('inject-customer-note');
    var noteEdit = document.getElementById('inject-customer-note-edit');

    if (noteEdit && noteEl) {
        noteEdit.addEventListener('click', function () {
            noteEl.readOnly = !noteEl.readOnly;
            noteEl.style.background = noteEl.readOnly ? '#F9FAFB' : '#fff';
            noteEl.style.color = noteEl.readOnly ? '#6B7280' : '#111827';
            noteEl.style.cursor = noteEl.readOnly ? 'not-allowed' : 'text';
            if (!noteEl.readOnly) noteEl.focus();
        });
    }

    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-row-search-wrap]')) return;
        rowsEl.querySelectorAll('[data-row-results]').forEach(function (box) {
            box.style.display = 'none';
        });
    });

    // Layout Klien: tabel mulai kosong, baris dibuat lewat "+ Tambah Barang".
    recalc();
})();
</script>
@endsection