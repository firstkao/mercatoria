@extends('admin.layouts.admin')

@section('title', 'Input Order')

@section('content')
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

        <x-admin.order-layout>
            <x-slot:left>

            {{-- ══════════════════════════════════════════════════════════
                 KOLOM KIRI UTAMA (Detail Order + Item & Ringkasan Biaya)
                 ══════════════════════════════════════════════════════════ --}}
                {{-- METABOX 1: Detail Order --}}
                <x-admin.card title="Detail Order">

                    <div class="ord-cols-3">
                        {{-- Kolom 1: Umum --}}
                        <div>
                            <h3 class="ord-col-title">Umum</h3>

                            <div class="ord-field">
                                <label class="ord-label">Tanggal Order</label>
                                <input type="date" name="tanggal_order" max="{{ now()->format('Y-m-d') }}" class="ord-inp">
                            </div>

                            <div class="ord-field">
                                <label class="ord-label">Status Tujuan <span style="color:#DC2626;">*</span></label>
                                <select name="status" required class="ord-inp">
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status }}">{{ ucwords(str_replace('_', ' ', $status)) }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="ord-field">
                                <label class="ord-label">User <span style="color:#DC2626;">*</span></label>
                                <div style="position:relative;" id="user-combo">
                                    <input type="text" id="user-search" placeholder="Ketik nama / email / HP..." autocomplete="off" class="ord-inp">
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
                            <h3 class="ord-col-title">
                                <span>Catatan Pembeli</span>
                                <button type="button" id="inject-customer-note-edit" title="Edit catatan pembeli"
                                        style="border:1px solid #E5E7EB; background:#fff; color:#374151; padding:3px 8px; border-radius:6px; font-size:11px; font-weight:500; cursor:pointer; text-transform:none; letter-spacing:0;">
                                    <i class="bi bi-pencil"></i> Edit
                                </button>
                            </h3>

                            <div class="ord-field">
                                <textarea name="customer_note" id="inject-customer-note" rows="6" maxlength="500" readonly
                                          class="ord-inp" placeholder="Tidak ada catatan pembeli..."
                                          style="background:#F9FAFB; color:#6B7280; cursor:not-allowed; resize:vertical;">{{ old('customer_note') }}</textarea>
                            </div>
                        </div>

                        {{-- Kolom 3: Alamat Pengiriman --}}
                        <div>
                            <h3 class="ord-col-title">Pengiriman</h3>

                            <div class="ord-field">
                                <label for="inject-shipping-address" class="ord-label">Alamat</label>
                                <textarea name="shipping_address" id="inject-shipping-address" rows="4" maxlength="500" readonly
                                          class="ord-inp" placeholder="Terisi otomatis dari data user"
                                          style="background:#F9FAFB; color:#6B7280; cursor:not-allowed; resize:none;">{{ old('shipping_address') }}</textarea>
                            </div>

                            <div class="ord-field">
                                <label for="inject-shipping-phone" class="ord-label">No HP</label>
                                <input type="text" name="shipping_phone" id="inject-shipping-phone" maxlength="30" readonly
                                       class="ord-inp" value="{{ old('shipping_phone') }}" placeholder="Terisi otomatis"
                                       style="background:#F9FAFB; color:#6B7280; cursor:not-allowed;">
                            </div>

                            <input type="hidden" name="shipping_province" id="inject-shipping-province">
                            <input type="hidden" name="shipping_city" id="inject-shipping-city">
                            <input type="hidden" name="shipping_district" id="inject-shipping-district">
                            <input type="hidden" name="shipping_postal_code" id="inject-shipping-postal-code">
                        </div>
                    </div>
                </x-admin.card>

                {{-- METABOX 2: Item Pesanan (Dilengkapi Status Per Item) --}}
                <x-admin.card title="Item Pesanan">
                    <x-slot:actions>
                            <button type="button" id="inject-add"
                                    style="display:inline-flex; align-items:center; gap:5px; border:none; background:#4F46E5; color:#fff; padding:6px 12px; border-radius:6px; font-size:12px; font-weight:600; cursor:pointer;">
                                <i class="bi bi-plus-lg"></i> Tambah Barang
                            </button>
                            <button type="button" id="inject-recalc" title="Hitung ulang total"
                                    style="display:inline-flex; align-items:center; gap:5px; border:1px solid #E5E7EB; background:#fff; color:#374151; padding:6px 10px; border-radius:6px; font-size:12px; font-weight:600; cursor:pointer;">
                                <i class="bi bi-arrow-clockwise"></i> Hitung Ulang
                            </button>
                    </x-slot:actions>

                    <div style="overflow: visible;">
                        <table style="width:100%; border-collapse:collapse; table-layout:fixed; font-size:13px;">
                            <thead>
                                <tr style="background:#F9FAFB; border-bottom:1px solid #F3F4F6;">
                                    <th class="ord-th" style="width:64px;">Gambar</th>
                                    <th class="ord-th" style="width:26%;">Produk</th>
                                    <th class="ord-th" style="width:15%;">Status Item</th>
                                    <th class="ord-th" style="width:12%; text-align:right;">Harga Jual (Rp)</th>
                                    <th class="ord-th" style="width:7%; text-align:right; padding:10px 6px;">Qty</th>
                                    <th class="ord-th" style="width:9%; text-align:right; padding:10px 6px;">Refund Qty</th>
                                    <th class="ord-th" style="width:12%; text-align:right;">Total</th>
                                    <th class="ord-th" style="width:8%; text-align:center; padding:10px 4px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="inject-rows"></tbody>
                        </table>
                    </div>

                    {{-- Ringkasan Biaya (menyatu di kartu Item, ala WooCommerce) --}}
                    <div style="margin-top:16px; border-top:1px solid #F3F4F6; padding-top:12px;">
                        <table class="ord-totals">
                            <tr>
                                <td class="label">Subtotal</td>
                                <td class="val" id="inject-subtotal">Rp 0</td>
                            </tr>
                            <tr>
                                <td class="label"><label for="inject-coin">Pakai Koin</label></td>
                                <td class="val">
                                    <input type="number" name="coin_amount" id="inject-coin" min="0" step="1" value="0" disabled
                                           class="ord-inp ord-num" style="width:140px;">
                                    <div id="inject-coin-hint" style="font-size:11px; font-weight:400; color:#9CA3AF; margin-top:2px;"></div>
                                </td>
                            </tr>
                            <tr>
                                <td class="label"><label for="inject-voucher">Pakai Voucher</label></td>
                                <td class="val">
                                    <select name="user_voucher_id" id="inject-voucher" disabled
                                            class="ord-inp" style="width:190px; font-size:12.5px;">
                                        <option value="">— tanpa voucher —</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td class="label"><label for="inject-discount">Diskon Manual (Rp)</label></td>
                                <td class="val">
                                    <input type="number" name="discount_amount" id="inject-discount" min="0" value="0"
                                           class="ord-inp ord-num" style="width:140px;">
                                </td>
                            </tr>
                            <tr class="grand-total">
                                <td class="label">Total Pesanan</td>
                                <td class="val" id="inject-total">Rp 0</td>
                            </tr>
                            <tr id="inject-refund-hint-row" style="display:none;">
                                <td class="label" style="color:#B45309;">Setelah Refund Qty</td>
                                <td class="val" style="color:#B45309;" id="inject-total-after-refund">Rp 0</td>
                            </tr>
                            <tr>
                                <td class="label"><label for="inject-refund">Dana Dikembalikan</label></td>
                                <td class="val">
                                    <input type="number" name="refund_amount" id="inject-refund" min="0" value="0"
                                           class="ord-inp ord-num" style="width:140px;">
                                    <div style="font-size:11px; font-weight:400; color:#9CA3AF; margin-top:2px;">Isi hanya jika ada kelebihan bayar.</div>
                                </td>
                            </tr>
                            <tr>
                                <td class="label" style="font-weight:700;">Pembayaran Bersih</td>
                                <td class="val" id="inject-net-paid" style="font-weight:700;">Rp 0</td>
                            </tr>
                        </table>

                        <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; margin-top:12px; flex-wrap:wrap;">
                            <p style="margin:0; font-size:11.5px; color:#9CA3AF;">
                                Refund Qty per baris dicatat otomatis ke modul Refund saat order disimpan.
                            </p>
                            <a href="{{ route('office.refunds.index') }}"
                               style="display:inline-flex; align-items:center; gap:6px; border:1px solid #E5E7EB; background:#fff; color:#374151; padding:8px 14px; border-radius:8px; font-size:12.5px; font-weight:600; text-decoration:none;">
                                <i class="bi bi-arrow-counterclockwise"></i> Pengembalian Dana
                            </a>
                        </div>
                    </div>
                </x-admin.card>

                {{-- 3. RIWAYAT PEMBAYARAN & STATUS --}}
                <x-admin.card title="Riwayat Pembayaran & Status">
                    <h3 class="ord-col-title">Pembayaran</h3>
                    <p style="margin:0; font-size:13px; color:#9CA3AF;">
                        Belum ada pembayaran. Riwayat pembayaran tercatat setelah order disimpan.
                    </p>

                    <h3 class="ord-col-title" style="margin-top:20px;">Perubahan Status</h3>
                    <p style="margin:0; font-size:13px; color:#9CA3AF;">
                        Timeline status terbentuk otomatis begitu order lama disimpan.
                    </p>
                </x-admin.card>
            </x-slot:left>

            {{-- ══════════════════════════════════════════════════════════
                 SIDEBAR KANAN: Aksi → Customer → Atribusi → Bukti → Catatan → Pelunasan
                 ══════════════════════════════════════════════════════════ --}}
            <x-slot:right>
                {{-- 1. AKSI ORDER --}}
                <x-admin.card title="Aksi Order">
                    <p style="margin:0 0 16px; font-size:12.5px; color:#6B7280; line-height:1.5;">
                        Pastikan user, status tujuan, dan item pesanan sudah benar sebelum menyimpan.
                    </p>
                    <button type="submit"
                            style="width:100%; background:#4F46E5; color:#fff; border:none; border-radius:8px; padding:11px 20px; font-size:14px; font-weight:600; cursor:pointer;">
                        Simpan Order Lama
                    </button>
                </x-admin.card>

                {{-- 2. INFORMASI CUSTOMER --}}
                <x-admin.card title="Informasi Customer">
                    <div style="font-size:13px;">
                        <p data-customer-empty style="margin:0; color:#9CA3AF;">Pilih user dulu untuk melihat ringkasannya.</p>

                        <div data-customer-body style="display:none;">
                            <p data-customer-name style="margin:0 0 4px; font-weight:600; color:#111827;"></p>
                            <p data-customer-email style="margin:0 0 2px; color:#6B7280;"></p>
                            <p data-customer-phone style="margin:0; color:#6B7280;"></p>
                            <div style="display:flex; justify-content:space-between; margin-top:12px; padding-top:10px; border-top:1px solid #F3F4F6; color:#6B7280;">
                                <span>Jumlah pesanan</span>
                                <strong style="color:#111827;" data-customer-orders>0x</strong>
                            </div>
                            <div style="display:flex; justify-content:space-between; margin-top:6px; color:#6B7280;">
                                <span>Total belanja</span>
                                <strong style="color:#111827;" data-customer-spent>Rp 0</strong>
                            </div>
                        </div>
                    </div>
                </x-admin.card>

                {{-- 3. ATRIBUSI / ASAL --}}
                <x-admin.card title="Atribusi / Asal">
                    <table class="ord-totals">
                        <tr>
                            <td class="label">Sumber</td>
                            <td class="val">Langsung</td>
                        </tr>
                        <tr>
                            <td class="label">Landing Page</td>
                            <td class="val" style="font-size:12px;">—</td>
                        </tr>
                    </table>
                    <p style="margin:10px 0 0; font-size:11.5px; color:#9CA3AF;">
                        Atribusi kunjungan terisi otomatis dari data visitor tracking customer.
                    </p>
                </x-admin.card>

                {{-- 4. BUKTI PEMBAYARAN --}}
                <x-admin.card title="Bukti Pembayaran">
                    <p style="margin:0; font-size:13px; color:#9CA3AF;">
                        Belum ada bukti pembayaran. Order lama diinjeksi tanpa bukti bayar.
                    </p>
                </x-admin.card>

                {{-- 5. CATATAN PESANAN (Admin + Customer) --}}
                <x-admin.card title="Catatan Pesanan">
                    <h3 class="ord-col-title">Catatan Admin</h3>
                    <textarea name="admin_note" id="inject-admin-note" rows="3" maxlength="2000"
                              placeholder="Catatan internal admin (tidak dikirim ke pembeli)..."
                              class="ord-inp" style="resize:vertical;"></textarea>

                    <h3 class="ord-col-title" style="margin-top:20px; padding-top:14px; border-top:1px solid #F3F4F6;">Pesan untuk Customer</h3>
                    <textarea rows="3" class="ord-inp" disabled
                              placeholder="Tersedia setelah order tersimpan..."
                              style="resize:vertical; background:#F9FAFB; color:#9CA3AF; cursor:not-allowed;"></textarea>
                    <p style="margin:8px 0 0; font-size:11.5px; color:#9CA3AF;">
                        Pesan ke customer dikirim dari halaman detail order.
                    </p>
                </x-admin.card>

                {{-- 6. CATAT PELUNASAN & DENDA --}}
                <x-admin.card title="Catat Pelunasan & Denda">
                    <h3 class="ord-col-title">Pelunasan</h3>
                    <p style="margin:0; font-size:13px; color:#9CA3AF;">
                        Pelunasan dicatat dari halaman detail order.
                    </p>

                    <h3 class="ord-col-title" style="margin-top:20px; padding-top:14px; border-top:1px solid #F3F4F6;">Denda &amp; Hangus</h3>
                    <p style="margin:0; font-size:13px; color:#9CA3AF;">
                        Tidak ada denda aktif untuk order baru.
                    </p>
                </x-admin.card>
            </x-slot:right>
        </x-admin.order-layout>
    </form>

</div>

{{-- Template 1 baris item (Dilengkapi Dropdown Status Item) --}}
<template id="inject-row-tpl">
    <tr data-inject-row>
        <td class="ord-td" style="vertical-align:middle;">
            <img alt="" data-row-thumb style="width:50px; height:50px; border-radius:6px; border:1px solid #E5E7EB; object-fit:cover; display:none;">
            <div data-row-thumb-empty style="width:50px; height:50px; border-radius:6px; border:1px solid #E5E7EB; background:#F9FAFB; display:flex; align-items:center; justify-content:center; color:#D1D5DB;">
                <i class="bi bi-image"></i>
            </div>
        </td>
        <td class="ord-td">
            <div style="min-width:0;">
                <div data-row-chosen style="display:none;">
                    <p data-row-name style="margin:0; font-size:13px; font-weight:600; color:#111827; word-break:break-word;"></p>
                    <p data-row-variant-name style="margin:2px 0 0; font-size:11px; color:#6B7280;"></p>
                    <p data-row-sku style="margin:2px 0 0; font-family:monospace; font-size:10px; color:#9CA3AF;"></p>
                    <div data-row-variants style="display:flex; flex-wrap:wrap; gap:6px; margin-top:6px;"></div>
                    <button type="button" data-row-change
                            style="margin-top:6px; background:none; border:none; padding:0; font-size:11px; color:#4F46E5; cursor:pointer;">Ganti produk</button>
                </div>
                <div class="inj-search-wrap" data-row-search-wrap>
                    <i class="bi bi-search inj-search-icon"></i>
                    <input type="text" data-row-search placeholder="Cari produk..." autocomplete="off" class="ord-inp inj-search">
                    <div class="inj-results" data-row-results></div>
                </div>
                <input type="hidden" data-row-product>
                <input type="hidden" data-row-variant>
            </div>
        </td>
        <td class="ord-td">
            <select data-row-status class="ord-inp" disabled style="font-size:12px;">
                @foreach ($itemStatuses as $status)
                    <option value="{{ $status }}">{{ ucwords(str_replace('_', ' ', $status)) }}</option>
                @endforeach
            </select>
        </td>
        <td class="ord-td" style="text-align:right;">
            <input type="number" min="0" step="0.01" value="" placeholder="0" data-row-price class="ord-inp ord-num" style="max-width:110px;" disabled>
        </td>
        <td class="ord-td" style="text-align:right; padding:10px 6px;">
            <input type="number" min="1" step="1" value="1" data-row-qty class="ord-inp ord-num" style="max-width:65px;" disabled>
            <div data-row-qty-note style="font-size:10px; color:#DC2626; margin-top:2px;"></div>
        </td>
        <td class="ord-td" style="text-align:right; padding:10px 6px;">
            <input type="number" min="0" step="1" value="0" data-row-refunded class="ord-inp ord-num" style="max-width:65px;" disabled>
        </td>
        <td class="ord-td" style="text-align:right; vertical-align:middle;">
            <span data-row-total style="font-size:13px; font-weight:600; color:#111827;">Rp 0</span>
        </td>
        <td class="ord-td" style="text-align:center; padding:10px 4px; vertical-align:middle;">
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
            'sku' => $product->sku,
            'price' => (float) ($productPrices[$product->id] ?? 0),
            'image' => $product->image_path ? \Illuminate\Support\Facades\Storage::url($product->image_path) : '',
            'variants' => $product->variants->map(fn ($variant) => [
                'id' => $variant->id,
                'name' => $variant->name,
                'sku' => $variant->sku,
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
            'orders_count' => (int) ($u->orders_count ?? 0),
            'total_spent' => (float) ($u->orders_total_spent ?? 0),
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
        syncCustomerCard(hidden.value);
    });

    // Kartu "Informasi Customer" di sidebar — data agregat ikut user yang dipilih.
    function syncCustomerCard(uid) {
        var body = document.querySelector('[data-customer-body]');
        var empty = document.querySelector('[data-customer-empty]');
        if (!body || !empty) return;

        var u = users.filter(function (x) { return String(x.id) === String(uid); })[0];

        if (!u) {
            body.style.display = 'none';
            empty.style.display = 'block';
            return;
        }

        document.querySelector('[data-customer-name]').textContent = u.name || '-';
        document.querySelector('[data-customer-email]').textContent = u.email || '';
        document.querySelector('[data-customer-phone]').textContent = u.no_hp || '';
        document.querySelector('[data-customer-orders]').textContent = (u.orders_count || 0) + 'x';
        document.querySelector('[data-customer-spent]').textContent = 'Rp ' + Math.round(u.total_spent || 0).toLocaleString('id-ID');

        empty.style.display = 'none';
        body.style.display = 'block';
    }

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
            thumbEmpty: row.querySelector('[data-row-thumb-empty]'),
            chosen: row.querySelector('[data-row-chosen]'),
            name: row.querySelector('[data-row-name]'),
            sku: row.querySelector('[data-row-sku]'),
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
            qtyNote: row.querySelector('[data-row-qty-note]'),
            refunded: row.querySelector('[data-row-refunded]'),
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
        var refundedSubtotal = 0;
        var hasRefund = false;

        rowsEl.querySelectorAll('[data-inject-row]').forEach(function (row) {
            var p = parts(row);
            if (!p.product.value) { rowTotal(row); return; }
            var line = rowTotal(row);
            subtotal += line;

            var qty = parseInt(p.qty.value, 10) || 0;
            var refunded = parseInt(p.refunded.value, 10) || 0;
            if (refunded > qty) { refunded = qty; p.refunded.value = refunded; }
            if (refunded < 0) { refunded = 0; p.refunded.value = 0; }
            if (refunded > 0) { hasRefund = true; }

            if (p.qtyNote) {
                p.qtyNote.textContent = refunded > 0 ? '−' + refunded + ' refund' : '';
            }

            refundedSubtotal += (parseFloat(p.price.value) || 0) * (qty - refunded);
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

        var hintRow = document.getElementById('inject-refund-hint-row');
        var hintEl = document.getElementById('inject-total-after-refund');

        if (hintRow && hintEl) {
            if (hasRefund) {
                hintRow.style.display = '';
                hintEl.textContent = money(Math.max(0, refundedSubtotal - discount));
            } else {
                hintRow.style.display = 'none';
            }
        }

        var netEl = document.getElementById('inject-net-paid');
        if (netEl) {
            var refundEl = document.getElementById('inject-refund');
            var refundValue = refundEl ? (parseFloat(refundEl.value) || 0) : 0;
            netEl.textContent = money(Math.max(0, (subtotal - discount) - refundValue));
        }
    }

    function setItemFieldsEnabled(row, on) {
        var p = parts(row);
        p.status.disabled = !on;
        p.price.disabled = !on;
        p.qty.disabled = !on;
        p.refunded.disabled = !on;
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
                if (p.sku) p.sku.textContent = 'SKU: ' + (v.sku || product.sku || '—');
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
        if (p.sku) p.sku.textContent = 'SKU: ' + (product.sku || '—');
        p.search.value = '';
        p.results.style.display = 'none';
        p.searchWrap.style.display = 'none';
        p.chosen.style.display = 'block';

        if (product.image) {
            p.thumb.src = product.image;
            p.thumb.style.display = 'block';
            if (p.thumbEmpty) p.thumbEmpty.style.display = 'none';
        } else {
            p.thumb.removeAttribute('src');
            p.thumb.style.display = 'none';
            if (p.thumbEmpty) p.thumbEmpty.style.display = 'flex';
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
        if (p.sku) p.sku.textContent = '';
        p.variants.innerHTML = '';
        p.variants.style.display = 'none';
        p.chosen.style.display = 'none';
        p.searchWrap.style.display = 'block';
        p.thumb.removeAttribute('src');
        p.thumb.style.display = 'none';
        if (p.thumbEmpty) p.thumbEmpty.style.display = 'flex';
        if (p.qtyNote) p.qtyNote.textContent = '';
        p.refunded.value = 0;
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
        p.refunded.addEventListener('input', recalc);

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
        node.querySelector('[data-row-refunded]').name = 'items[' + idx + '][refunded_qty]';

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

    var refundAmountEl = document.getElementById('inject-refund');
    if (refundAmountEl) refundAmountEl.addEventListener('input', recalc);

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
    syncCustomerCard(hidden.value);
    recalc();
})();
</script>
@endsection