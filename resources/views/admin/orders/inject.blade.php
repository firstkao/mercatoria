@extends('admin.layouts.admin')

@section('title', 'Input Order')

@section('content')
<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- Header --}}
    <div style="margin-bottom:24px;">
        <h1 style="margin:0; font-size:24px; font-weight:700; color:#111827;">Input Order</h1>
        <p style="margin:4px 0 0; font-size:14px; color:#6B7280;">Harga snapshot bisa diedit manual, status bebas, tanpa bukti bayar.</p>
    </div>

    <form method="POST" action="{{ route('office.orders.inject.store') }}"
          style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; padding:24px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        @csrf

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:16px; margin-bottom:24px;">
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">User <span style="color:#DC2626;">*</span></label>
                <div style="position:relative;" id="user-combo">
                    <input type="text" id="user-search" placeholder="Ketik nama / email / HP untuk cari..." autocomplete="off"
                           style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                    <input type="hidden" name="user_id" id="user-id" required>
                    <div id="user-results" style="position:absolute; left:0; top:100%; z-index:20; margin-top:4px; display:none; max-height:240px; width:100%; overflow-y:auto; background:#fff; border:1px solid #E5E7EB; border-radius:8px; box-shadow:0 4px 12px rgba(0,0,0,0.1);"></div>
                    <p id="user-selected" style="margin:6px 0 0; font-size:12px; color:#6B7280;">Belum ada user terpilih.</p>
                </div>
                <a href="{{ route('office.users.create') }}" 
                   style="display:inline-flex; align-items:center; gap:4px; margin-top:8px; border:1px solid #E5E7EB; background:#fff; color:#374151; padding:6px 12px; border-radius:8px; font-size:12px; font-weight:500; text-decoration:none;">
                    + User Baru
                </a>
            </div>

            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Status Tujuan <span style="color:#DC2626;">*</span></label>
                <select name="status" required style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; background:#fff; box-sizing:border-box;">
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}">{{ ucwords(str_replace('_', ' ', $status)) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Catatan Pembeli</label>
                <input type="text" name="customer_note" maxlength="500" readonly value="{{ old('customer_note') }}"
                       placeholder="Catatan dari pembeli (hanya baca)"
                       style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box; background:#F9FAFB; color:#6B7280; cursor:not-allowed;">
                <p style="margin:6px 0 0; font-size:11px; color:#9CA3AF;">Catatan dari pembeli — tidak diedit admin.</p>
            </div>

            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Tanggal Order</label>
                <input type="date" name="tanggal_order" max="{{ now()->format('Y-m-d') }}"
                       style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <h2 style="margin:0; font-size:16px; font-weight:600; color:#111827;">Item Pesanan</h2>
            <a href="{{ route('office.products.create') }}" 
               style="display:inline-flex; align-items:center; gap:4px; border:1px solid #E5E7EB; background:#fff; color:#374151; padding:6px 12px; border-radius:8px; font-size:12px; font-weight:500; text-decoration:none;">
                + Produk Baru
            </a>
        </div>

        <div style="overflow-x:auto; margin-bottom:16px;">
            <table style="width:100%; font-size:14px; border-collapse:collapse;">
                <thead>
                    <tr style="background:#F9FAFB; border-bottom:1px solid #F3F4F6;">
                        <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase; width:34%;">Produk</th>
                        <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase; width:24%;">Varian</th>
                        <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase; width:10%;">Qty</th>
                        <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase; width:22%;">Harga Snapshot (Rp)</th>
                        <th style="padding:12px 16px; width:48px;"></th>
                    </tr>
                </thead>
                <tbody id="inject-tbody">
                    @for ($i = 0; $i < 3; $i++)
                        <tr data-inject-row style="border-bottom:1px solid #F3F4F6;">
                            <td style="padding:12px 16px;">
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <img src="" alt="" data-thumb="product-{{ $i }}" style="width:40px; height:40px; border-radius:6px; border:1px solid #E5E7EB; object-fit:cover; display:none;">
                                    <select name="items[{{ $i }}][product_id]" data-select="product-{{ $i }}" data-role="product"
                                            style="flex:1; border:1px solid #E5E7EB; border-radius:6px; padding:6px 10px; font-size:13px;">
                                        <option value="">— pilih produk —</option>
                                        @foreach ($products as $product)
                                            <option value="{{ $product->id }}" data-price="{{ $productPrices[$product->id] ?? 0 }}" data-image="{{ $product->image_path ? \Illuminate\Support\Facades\Storage::url($product->image_path) : '' }}">{{ $product->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </td>
                            <td style="padding:12px 16px;">
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <img src="" alt="" data-thumb="variant-{{ $i }}" style="width:40px; height:40px; border-radius:6px; border:1px solid #E5E7EB; object-fit:cover; display:none;">
                                    <select name="items[{{ $i }}][variant_id]" data-select="variant-{{ $i }}" data-role="variant"
                                            style="flex:1; border:1px solid #E5E7EB; border-radius:6px; padding:6px 10px; font-size:13px;">
                                        <option value="">— tanpa varian —</option>
                                        @foreach ($products as $product)
                                            @if ($product->variants->isNotEmpty())
                                                <optgroup label="{{ $product->name }}">
                                                    @foreach ($product->variants as $variant)
                                                        <option value="{{ $variant->id }}" data-product="{{ $product->id }}" data-price="{{ $variantPrices[$variant->id] ?? 0 }}" data-image="{{ $variant->image_path ? \Illuminate\Support\Facades\Storage::url($variant->image_path) : ($product->image_path ? \Illuminate\Support\Facades\Storage::url($product->image_path) : '') }}">{{ $variant->name }}</option>
                                                    @endforeach
                                                </optgroup>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>
                            </td>
                            <td style="padding:12px 16px;">
                                <input type="number" name="items[{{ $i }}][qty]" min="1" value="1" data-qty
                                       style="width:100%; border:1px solid #E5E7EB; border-radius:6px; padding:6px 10px; font-size:13px; box-sizing:border-box;">
                            </td>
                            <td style="padding:12px 16px;">
                                <input type="number" step="0.01" name="items[{{ $i }}][price]" min="0" placeholder="manual" data-price-input
                                       style="width:100%; border:1px solid #E5E7EB; border-radius:6px; padding:6px 10px; font-size:13px; box-sizing:border-box;">
                            </td>
                            <td style="padding:12px 16px; text-align:right;">
                                <button type="button" class="inject-del" title="Hapus baris"
                                        style="display:inline-flex; align-items:center; justify-content:center; width:32px; height:32px; border:1px solid #FEE2E2; background:#fff; border-radius:8px; color:#DC2626; cursor:pointer;">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    @endfor
                </tbody>
            </table>
        </div>

        {{-- Catatan Admin --}}
        <div style="margin-bottom:20px;">
            <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Catatan Admin</label>
            <textarea name="admin_note" rows="2" maxlength="2000" placeholder="Catatan internal admin (tidak dikirim ke pembeli)..."
                      style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;"></textarea>
        </div>

        {{-- Ringkasan Biaya --}}
        <div style="display:flex; justify-content:flex-end; margin-bottom:20px;">
            <div style="width:380px; border:1px solid #E5E7EB; border-radius:12px; padding:16px; background:#F9FAFB;">
                <div style="display:flex; justify-content:space-between; padding:6px 0; font-size:14px; color:#374151;">
                    <span>Subtotal</span>
                    <span id="inject-subtotal">Rp 0</span>
                </div>
                <div style="display:flex; justify-content:space-between; align-items:center; padding:6px 0; font-size:14px; color:#374151;">
                    <label for="inject-discount">Diskon (Rp)</label>
                    <input type="number" name="discount_amount" id="inject-discount" min="0" value="0"
                           style="width:140px; border:1px solid #E5E7EB; border-radius:6px; padding:6px 10px; font-size:13px; text-align:right;">
                </div>
                <div style="display:flex; justify-content:space-between; padding:10px 0; margin-top:4px; border-top:1px solid #E5E7EB; font-size:16px; font-weight:700; color:#111827;">
                    <span>Total</span>
                    <span id="inject-total">Rp 0</span>
                </div>
                <div style="display:flex; justify-content:space-between; align-items:center; padding:6px 0; font-size:14px; color:#374151;">
                    <label for="inject-refund">Dana Dikembalikan (Refund)</label>
                    <input type="number" name="refund_amount" id="inject-refund" min="0" value="0"
                           style="width:140px; border:1px solid #E5E7EB; border-radius:6px; padding:6px 10px; font-size:13px; text-align:right;">
                </div>
                <p style="margin:2px 0 0; font-size:11px; color:#9CA3AF; text-align:right;">Isi hanya jika ada kelebihan bayar.</p>
            </div>
        </div>

        <p style="margin:0 0 20px; font-size:12px; color:#9CA3AF;">Baris tanpa produk diabaikan. Harga yang diketik menjadi harga snapshot final (bisa diedit).</p>

        <button type="submit" style="background:#4F46E5; color:#fff; border:none; border-radius:8px; padding:10px 24px; font-size:14px; font-weight:600; cursor:pointer;">
            Simpan Order Lama
        </button>
    </form>

</div>

@php
    $userList = [];
    foreach ($users as $u) {
        $userList[] = ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'no_hp' => $u->no_hp];
    }
@endphp
<script>
(function () {
    var users = {!! json_encode($userList) !!};
    var search = document.getElementById('user-search');
    var results = document.getElementById('user-results');
    var hidden = document.getElementById('user-id');
    var picked = document.getElementById('user-selected');

    search.addEventListener('input', function () {
        var q = this.value.trim().toLowerCase();
        if (q.length < 1) { results.style.display = 'none'; return; }
        var matches = users.filter(function (u) {
            return (u.name && u.name.toLowerCase().indexOf(q) !== -1)
                || (u.email && u.email.toLowerCase().indexOf(q) !== -1)
                || (u.no_hp && u.no_hp.indexOf(q) !== -1);
        }).slice(0, 20);
        var html = matches.map(function (u) {
            var label = u.name + ' · ' + u.email + (u.no_hp ? ' · ' + u.no_hp : '');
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
        picked.textContent = 'Terpilih: ' + btn.getAttribute('data-label');
        picked.style.color = '#047857';
        results.style.display = 'none';
    });

    document.addEventListener('click', function (e) {
        if (!e.target.closest('#user-combo')) results.style.display = 'none';
    });

    function syncThumb(sel) {
        var img = document.querySelector('img[data-thumb="' + sel.getAttribute('data-select') + '"]');
        if (!img) return;
        var opt = sel.options[sel.selectedIndex];
        var src = opt ? (opt.getAttribute('data-image') || '') : '';
        if (src) { img.src = src; img.style.display = 'block'; }
        else { img.removeAttribute('src'); img.style.display = 'none'; }
    }

    document.querySelectorAll('select[data-select]').forEach(function (sel) {
        sel.addEventListener('change', function () { syncThumb(sel); });
        syncThumb(sel);
    });

    // ── Dynamic item flow ──
    var tbody = document.getElementById('inject-tbody');
    var subtotalEl = document.getElementById('inject-subtotal');
    var totalEl = document.getElementById('inject-total');
    var discountEl = document.getElementById('inject-discount');

    function rowParts(row) {
        return {
            product: row.querySelector('[data-role="product"]'),
            variant: row.querySelector('[data-role="variant"]'),
            qty: row.querySelector('[data-qty]'),
            price: row.querySelector('[data-price-input]')
        };
    }

    // Varian hanya masuk akal untuk produk yang sedang dipilih → daftar opsi
    // disaring ulang tiap ganti produk (produk lain = varian salah).
    function variantTemplate(sel) {
        if (!sel) return [];
        return Array.prototype.map.call(sel.querySelectorAll('option[data-product]'), function (opt) {
            return {
                value: opt.value,
                label: opt.textContent,
                product: opt.getAttribute('data-product'),
                price: opt.getAttribute('data-price') || '',
                image: opt.getAttribute('data-image') || ''
            };
        });
    }

    function rebuildVariants(row, tpl) {
        var sel = rowParts(row).variant;
        if (!sel) return;
        var productId = rowParts(row).product.value;

        sel.innerHTML = '';
        var placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = '— tanpa varian —';
        sel.appendChild(placeholder);

        tpl.forEach(function (o) {
            if (!productId || o.product !== productId) return;
            var opt = document.createElement('option');
            opt.value = o.value;
            opt.textContent = o.label;
            if (o.price) opt.setAttribute('data-price', o.price);
            if (o.image) opt.setAttribute('data-image', o.image);
            sel.appendChild(opt);
        });

        syncThumb(sel);
    }

    function setDisabledStyle(el, disabled) {
        if (!el) return;
        el.style.background = disabled ? '#F9FAFB' : '#fff';
        el.style.color = disabled ? '#9CA3AF' : '#111827';
    }

    function syncRow(row) {
        var p = rowParts(row);
        var hasProduct = p.product.value !== '';
        [p.variant, p.qty, p.price].forEach(function (el) {
            if (!el) return;
            el.disabled = !hasProduct;
            setDisabledStyle(el, !hasProduct);
        });
        row.style.opacity = hasProduct ? '1' : '0.55';
        if (!hasProduct) {
            if (p.variant) p.variant.value = '';
            if (p.qty) p.qty.value = 1;
            if (p.price) p.price.value = '';
        }
    }

    function recalc() {
        var subtotal = 0;
        tbody.querySelectorAll('[data-inject-row]').forEach(function (row) {
            var p = rowParts(row);
            if (!p.product.value) return;
            var qty = parseFloat(p.qty.value) || 0;
            var price = parseFloat(p.price.value) || 0;
            subtotal += qty * price;
        });
        var discount = parseFloat(discountEl.value) || 0;
        if (discount > subtotal) discount = subtotal;
        var total = subtotal - discount;
        if (subtotalEl) subtotalEl.textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
        if (totalEl) totalEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
    }

    tbody.querySelectorAll('[data-inject-row]').forEach(function (row) {
        var p = rowParts(row);
        var tpl = variantTemplate(p.variant);

        if (p.product) {
            p.product.addEventListener('change', function () {
                rebuildVariants(row, tpl);
                if (this.value) {
                    var opt = this.options[this.selectedIndex];
                    if (p.qty) p.qty.value = 1;
                    if (p.price) p.price.value = opt.getAttribute('data-price') || '';
                }
                syncRow(row);
                recalc();
            });
        }
        if (p.variant) {
            p.variant.addEventListener('change', function () {
                var opt = this.options[this.selectedIndex];
                var dp = opt ? (opt.getAttribute('data-price') || '') : '';
                if (dp && p.price) p.price.value = dp;
                recalc();
            });
        }
        if (p.qty) p.qty.addEventListener('input', recalc);
        if (p.price) p.price.addEventListener('input', recalc);
        syncRow(row);
    });

    if (discountEl) discountEl.addEventListener('input', recalc);

    tbody.addEventListener('click', function (e) {
        var btn = e.target.closest('.inject-del');
        if (!btn) return;
        if (tbody.querySelectorAll('[data-inject-row]').length <= 1) {
            alert('Minimal harus ada 1 baris item.');
            return;
        }
        btn.closest('[data-inject-row]').remove();
        recalc();
    });

    recalc();
})();
</script>
@endsection
