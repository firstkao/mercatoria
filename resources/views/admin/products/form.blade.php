@extends('admin.layouts.admin')

@section('title', $product->exists ? 'Edit Produk' : 'Tambah Produk')

@section('content')
@php
    $productTags = old('tags', $product->exists ? $product->tags->pluck('id')->all() : []);
    $developerList = $developers ?? [];
    $currentType = old('type', $product->type ?: 'single');
    $isSplitBox = $product->exists && $product->is_split_box;
    $currentStatus = old('status', $product->exists ? ($product->status ?: ($product->is_active ? 'published' : 'draft')) : 'draft');
    $attrCount = $product->exists ? $product->attributes->count() : 0;
    $hasSplitBoxAttr = $product->exists && $product->attributes->contains(fn ($a) => in_array(strtolower(trim($a->name)), ['random', 'set']));
    $weightRequired = (int) setting('default_weight_gram', 0) <= 0;
@endphp

<div id="pf-page" style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- State interaktif yang tak bisa diekspresikan via inline style (hover/focus/file input). --}}
    <style>
        #pf-page [data-prod-tab]:hover:not(.is-on) { color:#111827; }
        #pf-page button:focus-visible { outline:2px solid #4F46E5; outline-offset:2px; }
        #pf-page button[type="submit"]:hover { filter:brightness(0.94); }
        #pf-page ::placeholder { opacity:0.65; }
        #pf-page .pf-val-x:hover { color:#9E2B25; }
        /* File input tetap fokusable keyboard (sr-only), ring fokus tampil di label-nya. */
        #pf-page .pf-up-input { position:absolute; width:1px; height:1px; opacity:0; overflow:hidden; }
        #pf-page label:has(.pf-up-input:focus-visible) { outline:2px solid #4F46E5; outline-offset:2px; }
    </style>

    @if ($errors->any())
        <div style="background:#FEF2F2; border:1px solid #FECACA; color:#991B1B; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:14px;">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif
    <div id="pf-msg" style="display:none; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:14px;"></div>

    <form method="POST" action="{{ $product->exists ? route('office.products.update', $product) : route('office.products.store') }}" enctype="multipart/form-data" id="product-form" novalidate>
        @csrf
        @if ($product->exists) @method('PUT') @endif

        <input type="hidden" name="attributes_present" value="1">
        <input type="hidden" name="is_split_box" value="{{ old('is_split_box', $product->exists ? ($product->is_split_box ? 1 : 0) : 0) }}">

        {{-- Header --}}
        <div style="margin-bottom:24px;">
            <h1 style="margin:0; font-size:24px; font-weight:700; color:#111827;">
                {{ $product->exists ? 'Edit Produk' : 'Tambah Produk' }}
            </h1>
            <p style="margin:4px 0 0; font-size:14px; color:#6B7280;">
                {{ $product->exists ? 'Perbarui informasi produk' : 'Isi data produk baru' }}
            </p>
        </div>

        <div style="display:grid; grid-template-columns:minmax(0,1fr) 320px; gap:24px; align-items:start;">

            {{-- KIRI --}}
            <div>

                {{-- Informasi Produk --}}
                <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                    <div style="padding:16px 20px; border-bottom:1px solid #F3F4F6;">
                        <h2 style="margin:0; font-size:16px; font-weight:600; color:#111827;">Informasi Produk</h2>
                    </div>
                    <div style="padding:20px;">
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                            <div>
                                <label for="field-name" style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Nama Produk <span style="color:#DC2626;">*</span></label>
                                <input type="text" name="name" id="field-name" value="{{ old('name', $product->name === 'Draft tanpa judul' ? '' : $product->name) }}"
                                       style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                                @error('name')<p style="margin:4px 0 0; font-size:12px; color:#DC2626;">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="field-slug" style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Slug</label>
                                <input type="text" name="slug" id="field-slug" value="{{ old('slug', $product->slug) }}"
                                       style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                                <input type="hidden" name="slug_auto" id="field-slug-auto" value="">
                                @error('slug')<p style="margin:4px 0 0; font-size:12px; color:#DC2626;">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="field-game" style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Game <span style="color:#DC2626;">*</span></label>
                                <select name="game_id" id="field-game" style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                                    @foreach ($games as $game)
                                        <option value="{{ $game->id }}" @selected(old('game_id', $product->game_id) == $game->id)>{{ $game->name }}</option>
                                    @endforeach
                                </select>
                                @error('game_id')<p style="margin:4px 0 0; font-size:12px; color:#DC2626;">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Data Produk --}}
                <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                    <div style="padding:16px 20px; border-bottom:1px solid #F3F4F6; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                        <h2 style="margin:0; font-size:16px; font-weight:600; color:#111827;">Data Produk</h2>
                        <div>
                            <label for="input-type" style="display:block; font-size:12px; font-weight:600; color:#6B7280; margin-bottom:4px; text-transform:uppercase;">Tipe Produk <span style="color:#DC2626;">*</span></label>
                            <select name="type" id="input-type" style="border:1px solid #E5E7EB; border-radius:8px; padding:6px 12px; font-size:14px;">
                                <option value="single" @selected($currentType === 'single')>Produk Simple</option>
                                <option value="variable" @selected($currentType === 'variable')>Produk Variable</option>
                            </select>
                            @error('type')<p style="margin:4px 0 0; font-size:12px; color:#DC2626;">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    {{-- Tabs --}}
                    <div style="display:flex; gap:2px; padding:0 20px; border-bottom:1px solid #F3F4F6; background:#F9FAFB;">
                        <button type="button" class="pf-tab is-on" data-prod-tab="general" data-for="all"
                                style="padding:12px 20px; border:none; background:transparent; font-size:14px; font-weight:500; color:#6B7280; cursor:pointer; border-bottom:2px solid transparent; margin-bottom:-1px;">
                            General
                        </button>
                        <button type="button" class="pf-tab" data-prod-tab="atribut" data-for="variable" hidden
                                style="padding:12px 20px; border:none; background:transparent; font-size:14px; font-weight:500; color:#6B7280; cursor:pointer; border-bottom:2px solid transparent; margin-bottom:-1px;">
                            Atribut
                        </button>
                        <button type="button" class="pf-tab" data-prod-tab="varian" data-for="variable" hidden
                                style="padding:12px 20px; border:none; background:transparent; font-size:14px; font-weight:500; color:#6B7280; cursor:pointer; border-bottom:2px solid transparent; margin-bottom:-1px;">
                            Varian
                        </button>
                    </div>

                    <div style="padding:20px;">
                        {{-- General --}}
                        <div class="pf-panel" data-prod-panel="general">
                            <div style="display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:16px;">
                                <div>
                                    <label for="field-sku" style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">SKU <span style="color:#DC2626;">*</span></label>
                                    <input type="text" name="sku" id="field-sku" value="{{ old('sku', $product->sku) }}" required
                                           style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                                    @error('sku')<p style="margin:4px 0 0; font-size:12px; color:#DC2626;">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="field-price-rmb" style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Harga RMB <span style="color:#DC2626;">*</span></label>
                                    <input type="number" step="0.01" min="0" name="price_rmb" id="field-price-rmb" value="{{ old('price_rmb', $product->price_rmb !== null ? format_rmb($product->price_rmb) : '') }}" data-simple-only required
                                           style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                                    @error('price_rmb')<p style="margin:4px 0 0; font-size:12px; color:#DC2626;">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="field-weight-gram" style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Berat (gram) <span style="color:#DC2626;">*</span></label>
                                    <input type="number" min="1" name="weight_gram" id="field-weight-gram" value="{{ old('weight_gram', $product->weight_gram) }}" data-simple-only required
                                           style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                                    @error('weight_gram')<p style="margin:4px 0 0; font-size:12px; color:#DC2626;">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="field-availability" style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Ketersediaan <span style="color:#DC2626;">*</span></label>
                                    <select name="availability" id="field-availability" data-simple-only
                                            style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                                        <option value="tersedia" @selected(old('availability', $product->availability ?: 'tersedia') === 'tersedia')>Tersedia</option>
                                        <option value="kosong" @selected(old('availability') === 'kosong' || $product->availability === 'kosong')>Kosong</option>
                                    </select>
                                    {{-- Variable: stok ditentukan varian, induk selalu dianggap tersedia. --}}
                                    <input type="hidden" name="availability" value="tersedia" data-variable-only disabled>
                                    @error('availability')<p style="margin:4px 0 0; font-size:12px; color:#DC2626;">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            {{-- Diskon: nominal (single) + periode (berlaku juga untuk semua varian) --}}
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-top:16px; padding-top:16px; border-top:1px solid #F3F4F6;">
                                <div>
                                    <label for="field-discount-amount" style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Diskon (RMB)</label>
                                    <input type="number" step="0.01" min="0" name="discount_amount" id="field-discount-amount" data-simple-only
                                           value="{{ old('discount_amount', $product->discount_amount !== null ? format_rmb($product->discount_amount) : '') }}"
                                           placeholder="Nominal Diskon (RMB)"
                                           style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                                    @error('discount_amount')<p style="margin:4px 0 0; font-size:12px; color:#DC2626;">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Periode Diskon</label>
                                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                                        <div>
                                            <label for="field-discount-start" style="display:block; font-size:11px; color:#6B7280; margin-bottom:4px;">Mulai</label>
                                            <input type="date" name="discount_start" id="field-discount-start" value="{{ old('discount_start', $product->discount_start?->toDateString()) }}"
                                                   data-discount-date
                                                   style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px; font-size:12px; box-sizing:border-box;">
                                        </div>
                                        <div>
                                            <label for="field-discount-end" style="display:block; font-size:11px; color:#6B7280; margin-bottom:4px;">Berakhir</label>
                                            <input type="date" name="discount_end" id="field-discount-end" value="{{ old('discount_end', $product->discount_end?->toDateString()) }}"
                                                   data-discount-date
                                                   style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px; font-size:12px; box-sizing:border-box;">
                                        </div>
                                    </div>
                                    @error('discount_start')<p style="margin:4px 0 0; font-size:12px; color:#DC2626;">{{ $message }}</p>@enderror
                                    @error('discount_end')<p style="margin:4px 0 0; font-size:12px; color:#DC2626;">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        </div>

                        {{-- Atribut --}}
                        <div class="pf-panel" data-prod-panel="atribut" hidden>
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:12px;">
                                <p style="margin:0; font-size:13px; color:#6B7280;">Tambah atribut (misal: Karakter), lalu isi nilainya.</p>
                                <button type="button" id="btn-add-attr"
                                        style="border:1px solid #E5E7EB; background:#fff; padding:6px 12px; border-radius:8px; font-size:13px; cursor:pointer;">
                                    + Tambah Atribut
                                </button>
                            </div>

                            <div id="attributes-list" data-attr-count="{{ $attrCount }}">
                                @if ($product->exists)
                                    @foreach ($product->attributes as $i => $attr)
                                        <div class="pf-attr" data-attr="{{ $i }}" data-next="{{ $attr->values->count() }}"
                                             style="border:1px solid #E5E7EB; border-radius:12px; margin-bottom:12px; background:#fff;">
                                            <div style="display:flex; align-items:center; gap:12px; padding:12px 16px; border-bottom:1px solid #F3F4F6; background:#F9FAFB;">
                                                <input type="text" name="attributes[{{ $i }}][name]" value="{{ $attr->name }}"
                                                       style="flex:1; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px;">
                                                <input type="hidden" name="attributes[{{ $i }}][id]" value="{{ $attr->id }}">
                                                <button type="button" data-remove-attr
                                                        style="border:1px solid #FECACA; background:#FEF2F2; color:#DC2626; padding:6px 12px; border-radius:8px; font-size:12px; cursor:pointer;">
                                                    Hapus
                                                </button>
                                            </div>
                                            <div style="padding:12px 16px;">
                                                <div class="pf-vals" style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
                                                    @foreach ($attr->values as $j => $val)
                                                        <span class="pf-val" data-val style="display:inline-flex; align-items:center; gap:4px; border:1px solid #E5E7EB; border-radius:6px; padding:2px 6px; background:#F9FAFB;">
                                                            <input type="hidden" name="attributes[{{ $i }}][values][{{ $j }}][id]" value="{{ $val->id }}">
                                                            <input type="text" name="attributes[{{ $i }}][values][{{ $j }}][value]" value="{{ $val->value }}"
                                                                   style="border:none; background:transparent; font-size:13px; width:{{ max(60, mb_strlen($val->value) * 8) }}px;">
                                                            @if ($isSplitBox)
                                                                <select name="attributes[{{ $i }}][values][{{ $j }}][modifier]" style="border:none; background:transparent; font-size:12px;">
                                                                    <option value="0" @selected($val->modifier == 0)>—</option>
                                                                    <option value="1" @selected($val->modifier == 1)>+1</option>
                                                                    <option value="2" @selected($val->modifier == 2)>+2</option>
                                                                </select>
                                                            @else
                                                                <input type="hidden" name="attributes[{{ $i }}][values][{{ $j }}][modifier]" value="0">
                                                            @endif
                                                            <button type="button" class="pf-val-x" data-remove-val style="border:none; background:none; color:#6B7280; cursor:pointer; font-size:16px;">&times;</button>
                                                        </span>
                                                    @endforeach
                                                    <input type="text" class="pf-val-add" data-val-add placeholder="Tambah nilai, tekan Enter"
                                                           style="border:1px dashed #D1D5DB; border-radius:6px; padding:6px 10px; font-size:13px; min-width:160px;">
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                @endif
                            </div>

                            <div style="margin-top:16px; display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                                <button type="submit"
                                        style="background:#4F46E5; color:#fff; border:none; padding:8px 16px; border-radius:8px; font-size:14px; font-weight:600; cursor:pointer;">
                                    Simpan Atribut
                                </button>
                                <span style="font-size:13px; color:#6B7280;">Atribut disimpan dulu, varian dibuat di tab Varian.</span>
                            </div>
                        </div>

                        {{-- Varian --}}
                        <div class="pf-panel" data-prod-panel="varian" hidden>
                            @if ($product->exists && $product->type === 'variable')
                                <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:16px; flex-wrap:wrap; gap:12px;">
                                    <div>
                                        <p style="margin:0; font-size:15px; font-weight:600; color:#111827;">Variasi ({{ $product->variants->count() }})</p>
                                        <p style="margin:4px 0 0; font-size:12px; color:#6B7280;">Harga &amp; berat diisi per varian. SKU kosong = ikut SKU induk.</p>
                                    </div>
                                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                        <button type="button" id="btn-generate"
                                                style="background:#4F46E5; color:#fff; border:none; padding:8px 14px; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer;">
                                            Buat Variasi Otomatis
                                        </button>
                                        <button type="button" id="btn-add-variant"
                                                style="border:1px solid #E5E7EB; background:#fff; padding:8px 14px; border-radius:8px; font-size:13px; cursor:pointer;">
                                            Tambah Manual
                                        </button>
                                        @if ($product->variants->isNotEmpty())
                                            <button type="submit" form="form-variant-del-all"
                                                    data-form-confirm="Hapus SEMUA varian? Atribut akan tetap ada."
                                                    style="border:1px solid #FECACA; background:#FEF2F2; color:#DC2626; padding:8px 14px; border-radius:8px; font-size:13px; cursor:pointer;">
                                                Hapus Semua Varian
                                            </button>
                                        @endif
                                    </div>
                                </div>
                                <p id="gen-hint" style="margin:0 0 12px; font-size:12px; color:#6B7280;"></p>

                                @if ($product->variants->count())

                                <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px; margin-bottom:16px; padding:12px; background:#F9FAFB; border:1px solid #F3F4F6; border-radius:12px;">
                                    <select id="bulk-action" style="border:1px solid #E5E7EB; border-radius:8px; padding:6px 10px; font-size:13px;">
                                        <option value="price">Set Harga RMB</option>
                                        <option value="weight">Set Berat (gram)</option>
                                        <option value="availability">Set Ketersediaan</option>
                                    </select>
                                    <input type="number" step="0.01" min="0" id="bulk-value" placeholder="Nilai"
                                           style="border:1px solid #E5E7EB; border-radius:8px; padding:6px 10px; font-size:13px; width:120px;">
                                    <select id="bulk-avail" hidden style="border:1px solid #E5E7EB; border-radius:8px; padding:6px 10px; font-size:13px;">
                                        <option value="tersedia">Tersedia</option>
                                        <option value="kosong">Kosong</option>
                                    </select>
                                    <button type="button" id="btn-bulk" style="border:1px solid #E5E7EB; background:#fff; padding:6px 12px; border-radius:8px; font-size:13px; cursor:pointer;">
                                        Terapkan
                                    </button>
                                </div>
                            @else
                                <div style="padding:24px 20px; margin-bottom:12px; text-align:center; color:#6B7280; border:1px dashed #D1D5DB; border-radius:12px;">
                                    <p style="margin:0;">Belum ada variasi.</p>
                                    <p style="margin:6px 0 0; font-size:13px;">Simpan atribut di tab Atribut, lalu klik <b>Buat Variasi Otomatis</b> — atau tambah satu variasi manual.</p>
                                </div>
                            @endif

                                <div style="overflow-x:auto;">
                                    <table style="width:100%; font-size:13px; border-collapse:collapse;">
                                        <thead>
                                            <tr style="background:#F9FAFB;">
                                                <th style="padding:10px 8px; width:32px;"><input type="checkbox" id="check-all-variants"></th>
                                                <th style="padding:10px 8px; text-align:left; font-weight:500; color:#6B7280;">Varian</th>
                                                <th style="padding:10px 8px; text-align:left; font-weight:500; color:#6B7280;">SKU</th>
                                                <th style="padding:10px 8px; text-align:left; font-weight:500; color:#6B7280;">Harga RMB <span style="color:#DC2626;">*</span></th>
                                                <th style="padding:10px 8px; text-align:left; font-weight:500; color:#6B7280;">Diskon (RMB)</th>
                                                <th style="padding:10px 8px; text-align:left; font-weight:500; color:#6B7280;">Berat <span style="color:#DC2626;">*</span></th>
                                                <th style="padding:10px 8px; text-align:left; font-weight:500; color:#6B7280;">Stok</th>
                                                <th style="padding:10px 8px; text-align:left; font-weight:500; color:#6B7280;">Foto</th>
                                                <th style="padding:10px 8px; text-align:left; font-weight:500; color:#6B7280;">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($product->variants as $variant)
                                                <tr data-variant-row style="border-bottom:1px solid #F3F4F6;">
                                                    <td style="padding:10px 8px;"><input type="checkbox" class="variant-check" value="{{ $variant->id }}"></td>
                                                    <td style="padding:10px 8px;">
                                                        <div style="font-weight:500; color:#111827;">{{ $variant->name }}</div>
                                                        <div style="font-size:12px; color:#6B7280; margin-top:2px;">
                                                            @foreach ($variant->attributeValues as $av)
                                                                {{ $av->attribute->name }}: {{ $av->value }}@if (!$loop->last), @endif
                                                            @endforeach
                                                        </div>
                                                    </td>
                                                    <td style="padding:10px 8px;">
                                                        @php $vSkuError = $errors->first('variants.'.$variant->id.'.sku'); @endphp
                                                        <input type="text" name="variants[{{ $variant->id }}][sku]" value="{{ $variant->sku }}"
                                                               placeholder="{{ $product->sku }}" data-v-sku
                                                               style="width:130px; border:1px solid {{ $vSkuError ? '#DC2626' : '#E5E7EB' }}; border-radius:6px; padding:6px 8px; font-size:12px;">
                                                        @if ($vSkuError)
                                                            <p style="margin:4px 0 0; font-size:11px; color:#DC2626;">{{ $vSkuError }}</p>
                                                        @endif
                                                    </td>
                                                    @php $vPrice = $variant->price_rmb; $vWeight = $variant->weight_gram; @endphp
                                                    <td style="padding:10px 8px;">
                                                        @php $vPriceError = $errors->first('variants.'.$variant->id.'.price_rmb'); @endphp
                                                        <input type="number" step="0.01" min="0" name="variants[{{ $variant->id }}][price_rmb]"
                                                               value="{{ (float) $vPrice > 0 ? $vPrice : '' }}" data-v-price
                                                               style="width:110px; border:1px solid {{ $vPriceError ? '#DC2626' : '#E5E7EB' }}; border-radius:6px; padding:6px 8px; font-size:13px;">
                                                        @if ($vPriceError)
                                                            <p style="margin:4px 0 0; font-size:11px; color:#DC2626;">{{ $vPriceError }}</p>
                                                        @endif
                                                    </td>
                                                    <td style="padding:10px 8px;">
                                                        @php $vDiscountError = $errors->first('variants.'.$variant->id.'.discount_amount'); @endphp
                                                        <input type="number" step="0.01" min="0" name="variants[{{ $variant->id }}][discount_amount]"
                                                               value="{{ $variant->discount_amount !== null ? format_rmb($variant->discount_amount) : '' }}" data-v-discount
                                                               placeholder="0"
                                                               style="width:100px; border:1px solid {{ $vDiscountError ? '#DC2626' : '#E5E7EB' }}; border-radius:6px; padding:6px 8px; font-size:13px;">
                                                        @if ($vDiscountError)
                                                            <p style="margin:4px 0 0; font-size:11px; color:#DC2626;">{{ $vDiscountError }}</p>
                                                        @endif
                                                    </td>
                                                    <td style="padding:10px 8px;">
                                                        @php $vWeightError = $errors->first('variants.'.$variant->id.'.weight_gram'); @endphp
                                                        <input type="number" min="1" name="variants[{{ $variant->id }}][weight_gram]"
                                                               value="{{ (int) $vWeight > 0 ? $vWeight : '' }}" data-v-weight
                                                               style="width:100px; border:1px solid {{ $vWeightError ? '#DC2626' : '#E5E7EB' }}; border-radius:6px; padding:6px 8px; font-size:13px;">
                                                        @if ($vWeightError)
                                                            <p style="margin:4px 0 0; font-size:11px; color:#DC2626;">{{ $vWeightError }}</p>
                                                        @endif
                                                    </td>
                                                    <td style="padding:10px 8px;">
                                                        <select name="variants[{{ $variant->id }}][availability]" data-v-avail
                                                                style="border:1px solid #E5E7EB; border-radius:6px; padding:6px 8px; font-size:13px;">
                                                            <option value="tersedia" @selected($variant->availability === 'tersedia')>Tersedia</option>
                                                            <option value="kosong" @selected($variant->availability === 'kosong')>Kosong</option>
                                                        </select>
                                                    </td>
                                                    <td style="padding:10px 8px;">
                                                        <div data-up data-has-image="{{ $variant->image_path ? '1' : '0' }}"
                                                             data-label-new="Pilih" data-label-change="Ganti"
                                                             style="position:relative; width:64px;">
                                                            <div class="pf-up-frame is-square" data-up-frame
                                                                 style="width:64px; height:64px; border:1px dashed #D1D5DB; border-radius:10px; display:flex; align-items:center; justify-content:center; background:#F9FAFB; color:#6B7280; overflow:hidden; text-align:center;">
                                                                @if ($variant->image_path)
                                                                    <img src="{{ asset('storage/'.$variant->image_path) }}" alt=""
                                                                         style="width:100%; height:100%; object-fit:cover;">
                                                                @else
                                                                    <span style="font-size:10px; line-height:1.2;">+ Foto</span>
                                                                @endif
                                                            </div>
                                                            <label style="display:block; margin-top:4px; border:1px solid #E5E7EB; background:#fff; padding:3px 4px; border-radius:6px; font-size:10px; text-align:center; cursor:pointer;">
                                                                <span data-up-label>{{ $variant->image_path ? 'Ganti' : 'Pilih' }}</span>
                                                                <input type="file" name="variants[{{ $variant->id }}][image]" accept=".jpg,.jpeg,.png,.webp"
                                                                       class="pf-up-input" data-up-input>
                                                            </label>
                                                            <p class="pf-up-name" data-up-name hidden style="margin:4px 0 0; font-size:10px; color:#4B5563; word-break:break-all;"></p>
                                                            <p class="pf-up-err" data-up-err hidden style="margin:4px 0 0; font-size:10px; color:#DC2626;"></p>
                                                            @if ($variant->image_path)
                                                                <input type="checkbox" name="variants[{{ $variant->id }}][remove_image]" value="1" data-up-remove hidden>
                                                                <button type="button" data-up-clear title="Hapus foto varian ini"
                                                                        style="position:absolute; top:-6px; right:-6px; width:18px; height:18px; border-radius:9999px; border:1px solid #FECACA; background:#FEF2F2; color:#DC2626; font-size:12px; line-height:1; cursor:pointer;">&times;</button>
                                                            @endif
                                                        </div>
                                                    </td>
                                                    <td style="padding:10px 8px;">
                                                        <button type="submit" form="form-variant-del-{{ $variant->id }}"
                                                                data-form-confirm="Hapus varian ini?"
                                                                style="border:1px solid #FECACA; background:#FEF2F2; color:#DC2626; padding:6px 10px; border-radius:6px; font-size:12px; cursor:pointer;">
                                                            Hapus
                                                        </button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                            {{-- Baris tambah variasi manual (tersembunyi, dibuka tombol Tambah Manual). --}}
                                            <tr id="variant-new-row" hidden style="border-bottom:1px solid #F3F4F6; background:#F9FAFB;">
                                                <td style="padding:10px 8px;"></td>
                                                <td style="padding:10px 8px;">
                                                    <input type="text" name="name" form="form-variant-new" placeholder="Nama variasi" required
                                                           style="width:130px; border:1px solid #E5E7EB; border-radius:6px; padding:6px 8px; font-size:12px;">
                                                </td>
                                                <td style="padding:10px 8px;">
                                                    <input type="text" name="sku" form="form-variant-new" placeholder="{{ $product->sku }}"
                                                           style="width:120px; border:1px solid #E5E7EB; border-radius:6px; padding:6px 8px; font-size:12px;">
                                                </td>
                                                <td style="padding:10px 8px;">
                                                    <input type="number" step="0.01" min="0" name="price_rmb" form="form-variant-new" placeholder="Harga" required
                                                           style="width:100px; border:1px solid #E5E7EB; border-radius:6px; padding:6px 8px; font-size:12px;">
                                                </td>
                                                <td style="padding:10px 8px;">
                                                    <input type="number" step="0.01" min="0" name="discount_amount" form="form-variant-new" placeholder="0"
                                                           style="width:90px; border:1px solid #E5E7EB; border-radius:6px; padding:6px 8px; font-size:12px;">
                                                </td>
                                                <td style="padding:10px 8px;">
                                                    <input type="number" min="1" name="weight_gram" form="form-variant-new" placeholder="gram" required
                                                           style="width:90px; border:1px solid #E5E7EB; border-radius:6px; padding:6px 8px; font-size:12px;">
                                                </td>
                                                <td style="padding:10px 8px;">
                                                    <select name="availability" form="form-variant-new"
                                                            style="border:1px solid #E5E7EB; border-radius:6px; padding:6px 8px; font-size:12px;">
                                                        <option value="tersedia">Tersedia</option>
                                                        <option value="kosong">Kosong</option>
                                                    </select>
                                                </td>
                                                <td style="padding:10px 8px;">
                                                    <input type="file" name="image" form="form-variant-new" accept=".jpg,.jpeg,.png,.webp"
                                                           style="width:110px; font-size:11px;">
                                                </td>
                                                <td style="padding:10px 8px; white-space:nowrap;">
                                                    <button type="submit" form="form-variant-new"
                                                            style="background:#4F46E5; color:#fff; border:none; padding:6px 10px; border-radius:6px; font-size:12px; cursor:pointer;">
                                                        Simpan
                                                    </button>
                                                    <button type="button" id="variant-new-cancel"
                                                            style="border:1px solid #E5E7EB; background:#fff; padding:6px 10px; border-radius:6px; font-size:12px; cursor:pointer;">
                                                        Batal
                                                    </button>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Deskripsi --}}
                <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                    <div style="padding:16px 20px; border-bottom:1px solid #F3F4F6;">
                        <h2 style="margin:0; font-size:16px; font-weight:600; color:#111827;">Deskripsi Produk (Gambar Panjang)</h2>
                    </div>
                    <div style="padding:20px;">
                        <div data-up data-has-image="{{ $product->description_image_path ? '1' : '0' }}" data-label-new="Pilih Gambar" data-label-change="Ganti Gambar" style="max-width:520px;">
                            <div class="pf-up-frame" data-up-frame style="border:1px dashed #D1D5DB; border-radius:12px; min-height:140px; display:flex; align-items:center; justify-content:center; background:#F9FAFB; color:#6B7280; text-align:center;">
                                @if ($product->description_image_path)
                                    <img src="{{ asset('storage/'.$product->description_image_path) }}" alt="" style="max-width:100%; max-height:260px; object-fit:contain;">
                                @else
                                    <span>Belum ada gambar deskripsi<br>Seret & lepas di sini</span>
                                @endif
                            </div>
                            <label style="display:inline-flex; align-items:center; gap:6px; margin-top:10px; border:1px solid #E5E7EB; background:#fff; padding:8px 14px; border-radius:8px; font-size:13px; cursor:pointer;">
                                <span data-up-label>{{ $product->description_image_path ? 'Ganti Gambar' : 'Pilih Gambar' }}</span>
                                <input type="file" name="description_image" accept=".jpg,.jpeg,.png,.webp" class="pf-up-input" data-up-input>
                            </label>
                            @if ($product->description_image_path)
                                {{-- PRD 13.6: preview "Lihat Full" — modal full-height dengan scroll --}}
                                <div x-data="{ preview: false }" style="display:inline;">
                                    <button type="button" @click="preview = true"
                                            style="display:inline-flex; align-items:center; gap:6px; margin-left:8px; border:1px solid #E5E7EB; background:#fff; padding:8px 14px; border-radius:8px; font-size:13px; cursor:pointer;">
                                        <i class="bi bi-arrows-fullscreen"></i> Lihat Full
                                    </button>
                                    <div x-show="preview" x-cloak x-transition.opacity style="position:fixed; inset:0; z-index:9998; background:rgba(15,23,42,0.5);" @click.self="preview = false" @keydown.escape.window="preview = false">
                                        <div role="dialog" aria-modal="true" aria-label="Preview gambar deskripsi penuh"
                                             style="position:absolute; left:50%; top:5vh; transform:translateX(-50%); width:min(720px, 92vw); height:90vh; background:#fff; border-radius:12px; box-shadow:0 20px 45px rgba(15,23,42,0.3); display:flex; flex-direction:column; overflow:hidden;">
                                            <div style="display:flex; align-items:center; justify-content:space-between; padding:12px 16px; border-bottom:1px solid #F3F4F6; flex:none;">
                                                <p style="margin:0; font-size:14px; font-weight:600; color:#111827;">Preview Deskripsi (Gambar Panjang)</p>
                                                <button type="button" @click="preview = false" aria-label="Tutup"
                                                        style="border:1px solid #E5E7EB; background:#fff; width:32px; height:32px; border-radius:8px; font-size:15px; cursor:pointer;">&times;</button>
                                            </div>
                                            <div style="flex:1; overflow-y:auto; padding:16px; background:#F9FAFB;">
                                                <img src="{{ asset('storage/'.$product->description_image_path) }}"
                                                     alt="Preview gambar deskripsi {{ $product->name }}"
                                                     style="display:block; width:100%; height:auto; margin:0 auto;">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                            <p class="pf-up-name" data-up-name hidden style="margin:8px 0 0; font-size:12px; color:#4B5563;"></p>
                            <p class="pf-up-err" data-up-err hidden style="margin:6px 0 0; font-size:12px; color:#DC2626;"></p>
                            <p style="margin:6px 0 0; font-size:12px; color:#6B7280;">JPG, PNG, atau WebP · maks 10 MB</p>
                            @if ($product->description_image_path)
                                <label style="display:inline-flex; align-items:center; gap:6px; margin-top:10px; font-size:13px; color:#DC2626; cursor:pointer;">
                                    <input type="checkbox" name="remove_description_image" value="1" data-up-remove> Hapus gambar saat disimpan
                                </label>
                            @endif
                        </div>
                    </div>
                </div>

            </div>

            {{-- SIDEBAR (postbox ala WooCommerce) --}}
            <aside style="display:flex; flex-direction:column; gap:20px;">

                {{-- 1. Terbitkan --}}
                <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                    <div style="padding:16px 20px; border-bottom:1px solid #F3F4F6;">
                        <h2 style="margin:0; font-size:16px; font-weight:600; color:#111827;">Terbitkan</h2>
                    </div>
                    <div style="padding:16px 20px;">
                        <label for="input-status" style="display:block; font-size:12px; font-weight:600; color:#6B7280; margin-bottom:6px; text-transform:uppercase;">Status</label>
                        <select name="status" id="input-status" style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box; background:#fff;">
                            <option value="draft" @selected($currentStatus === 'draft')>Draf</option>
                            <option value="published" @selected($currentStatus === 'published')>Terbit</option>
                            <option value="hidden" @selected($currentStatus === 'hidden')>Sembunyikan</option>
                        </select>
                        @error('status')<p style="margin:4px 0 0; font-size:12px; color:#DC2626;">{{ $message }}</p>@enderror
                        <p style="margin:6px 0 0; font-size:12px; color:#6B7280;">Draf &amp; Sembunyikan tidak tampil di katalog.</p>

                        <div style="display:flex; flex-direction:column; gap:8px; margin-top:16px; padding-top:16px; border-top:1px solid #F3F4F6;">
                            <button type="submit"
                                    style="width:100%; background:#4F46E5; color:#fff; border:none; padding:10px 16px; border-radius:8px; font-size:14px; font-weight:600; cursor:pointer;">
                                {{ $product->exists ? 'Simpan Perubahan' : 'Simpan Produk' }}
                            </button>

                            <div style="display:flex; gap:8px;">
                                <button type="submit" onclick="document.getElementById('input-status').value='draft'"
                                        style="flex:1; border:1px solid #E5E7EB; background:#fff; color:#374151; padding:8px 12px; border-radius:8px; font-size:13px; font-weight:500; cursor:pointer;">
                                    Simpan Draf
                                </button>
                                @if ($product->exists && \Illuminate\Support\Facades\Route::has('office.products.preview'))
                                    <a href="{{ route('office.products.preview', $product) }}" target="_blank"
                                       style="flex:1; text-align:center; border:1px solid #E5E7EB; background:#fff; color:#374151; padding:8px 12px; border-radius:8px; font-size:13px; font-weight:500; text-decoration:none;">
                                        Preview
                                    </a>
                                @endif
                            </div>

                            <div style="display:flex; gap:8px;">
                                <button type="submit" form="form-duplicate"
                                        title="{{ $product->exists ? 'Salin produk ini' : 'Simpan produk terlebih dahulu' }}"
                                        @disabled(! $product->exists)
                                        style="flex:1; border:1px solid #E5E7EB; background:#fff; color:#374151; padding:8px 12px; border-radius:8px; font-size:13px; font-weight:500; cursor:pointer; {{ $product->exists ? '' : 'opacity:.5; cursor:not-allowed;' }}">
                                    <i class="bi bi-files"></i> Salin
                                </button>
                                <button type="submit" form="form-delete"
                                        title="{{ $product->exists ? 'Hapus produk ini' : 'Simpan produk terlebih dahulu' }}"
                                        @disabled(! $product->exists)
                                        style="flex:1; border:1px solid #FECACA; background:#FEF2F2; color:#DC2626; padding:8px 12px; border-radius:8px; font-size:13px; font-weight:500; cursor:pointer; {{ $product->exists ? '' : 'opacity:.5; cursor:not-allowed;' }}">
                                    <i class="bi bi-trash"></i> Hapus
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. Kategori & Toko --}}
                <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                    <div style="padding:16px 20px; border-bottom:1px solid #F3F4F6;">
                        <h2 style="margin:0; font-size:16px; font-weight:600; color:#111827;">Kategori &amp; Toko</h2>
                    </div>
                    <div style="padding:16px 20px; display:flex; flex-direction:column; gap:14px;">
                        <div>
                            <label for="field-merch-category" style="display:block; font-size:12px; font-weight:600; color:#6B7280; margin-bottom:6px; text-transform:uppercase;">Kategori</label>
                            <select name="merch_category_id" id="field-merch-category" style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                                <option value="">— Otomatis (AI/Nama) —</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected(old('merch_category_id', $product->merch_category_id) == $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="field-developer" style="display:block; font-size:12px; font-weight:600; color:#6B7280; margin-bottom:6px; text-transform:uppercase;">Developer</label>
                            <select name="developer_id" id="field-developer" style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                                <option value="">— tanpa developer —</option>
                                @foreach ($developerList as $dev)
                                    <option value="{{ $dev->id }}" @selected(old('developer_id', $product->developer_id) == $dev->id)>{{ $dev->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="field-store" style="display:block; font-size:12px; font-weight:600; color:#6B7280; margin-bottom:6px; text-transform:uppercase;">Store</label>
                            <select name="store_id" id="field-store" style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                                <option value="">— default game —</option>
                                @foreach ($stores as $store)
                                    <option value="{{ $store->id }}" @selected(old('store_id', $product->store_id) == $store->id)>{{ $store->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                {{-- 3. Foto Utama --}}
                <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                    <div style="padding:16px 20px; border-bottom:1px solid #F3F4F6;">
                        <h2 style="margin:0; font-size:16px; font-weight:600; color:#111827;">Foto Utama <span style="color:#DC2626;">*</span></h2>
                    </div>
                    <div style="padding:16px 20px;">
                        <div data-up data-has-image="{{ $product->image_path ? '1' : '0' }}" data-label-new="Pilih Foto" data-label-change="Ganti Foto">
                            <div class="pf-up-frame is-square" data-up-frame style="border:1px dashed #D1D5DB; border-radius:12px; aspect-ratio:1; display:flex; align-items:center; justify-content:center; background:#F9FAFB; color:#6B7280; text-align:center;">
                                @if ($product->image_path)
                                    <img src="{{ asset('storage/'.$product->image_path) }}" alt="" style="max-width:100%; max-height:100%; object-fit:contain;">
                                @else
                                    <span>Belum ada foto<br>Seret &amp; lepas di sini</span>
                                @endif
                            </div>
                            <label style="display:block; margin-top:10px; border:1px solid #E5E7EB; background:#fff; padding:8px; border-radius:8px; font-size:13px; text-align:center; cursor:pointer;">
                                <span data-up-label>{{ $product->image_path ? 'Ganti Foto' : 'Pilih Foto' }}</span>
                                <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="pf-up-input" data-up-input>
                            </label>
                            <p class="pf-up-name" data-up-name hidden style="margin:8px 0 0; font-size:12px; color:#4B5563;"></p>
                            <p class="pf-up-err" data-up-err hidden style="margin:6px 0 0; font-size:12px; color:#DC2626;"></p>
                            <p style="margin:6px 0 0; font-size:12px; color:#6B7280;">JPG, PNG, atau WebP · maks 6 MB</p>
                            @if ($product->image_path)
                                <label style="display:inline-flex; align-items:center; gap:6px; margin-top:10px; font-size:13px; color:#DC2626; cursor:pointer;">
                                    <input type="checkbox" name="remove_image" value="1" data-up-remove> Hapus foto saat disimpan
                                </label>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- 4. Tag Produk --}}
                <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                    <div style="padding:16px 20px; border-bottom:1px solid #F3F4F6;">
                        <h2 style="margin:0; font-size:16px; font-weight:600; color:#111827;">Tag Produk</h2>
                    </div>
                    <div style="padding:16px 20px;">
                        <div style="max-height:160px; overflow-y:auto;">
                            @foreach ($tags as $tag)
                                <label style="display:flex; align-items:center; gap:8px; margin:6px 0; font-size:13px; cursor:pointer;">
                                    <input type="checkbox" name="tags[]" value="{{ $tag->id }}" @checked(in_array($tag->id, $productTags))>
                                    {{ $tag->name }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

            </aside>

        </div>
    </form>

    @if ($product->exists && $product->is_split_box)
        {{-- Backlog teknis #5 sisa: manajer slot & kloter (openBatch/saveSlot/setClosesAt/closeRefund) kini ter-mount — dulu komponennya ada tapi tidak pernah dirender di admin. --}}
        <livewire:split-box-manager :product="$product" />
    @endif

    @if ($product->exists)
        <form id="form-duplicate" method="POST" action="{{ route('office.products.duplicate', $product) }}" style="display:none">@csrf</form>
        <form id="form-delete" method="POST" action="{{ route('office.products.destroy', $product) }}"
              data-confirm="Hapus permanen produk ini? Snapshot & invoice order lama tetap aman." style="display:none">
            @csrf @method('DELETE')
        </form>

        {{-- Form tambah variasi manual: di luar form produk supaya tidak bersarang (input memakai atribut form=""). --}}
        <form id="form-variant-new" method="POST" enctype="multipart/form-data"
              action="{{ route('office.products.variants.store', $product) }}" style="display:none">
            @csrf
        </form>

        {{-- Form hapus varian: berada di luar form produk supaya tidak bersarang. --}}
        @if ($product->variants->isNotEmpty())
            <form id="form-variant-del-all" method="POST"
                  action="{{ route('office.products.variants.destroy-all', $product) }}" style="display:none">
                @csrf @method('DELETE')
            </form>
        @endif

        @foreach ($product->variants as $variant)
            <form id="form-variant-del-{{ $variant->id }}" method="POST"
                  action="{{ route('office.products.variants.destroy', ['product' => $product, 'variant' => $variant]) }}" style="display:none">
                @csrf @method('DELETE')
            </form>
        @endforeach
    @endif

</div>

<script>
(function () {
    var form = document.getElementById('product-form');
    var isSplitBox = {{ $isSplitBox ? 'true' : 'false' }};
    var generateUrl = '{{ $product->exists ? route('office.products.generate-variations', $product) : '' }}';
    var csrf = '{{ csrf_token() }}';
    var weightRequired = {{ $weightRequired ? 'true' : 'false' }};
    var typeSel = document.getElementById('input-type');
    var msg = document.getElementById('pf-msg');
    var attrList = document.getElementById('attributes-list');
    var attrIndex = parseInt(attrList.getAttribute('data-attr-count'), 10) || 0;

    function flash(kind, text) {
        msg.style.display = 'block';
        msg.style.background = kind === 'error' ? '#FEF2F2' : '#F0FDF4';
        msg.style.border = kind === 'error' ? '1px solid #FECACA' : '1px solid #BBF7D0';
        msg.style.color = kind === 'error' ? '#991B1B' : '#166534';
        msg.innerHTML = '';
        (Array.isArray(text) ? text : [text]).forEach(function (t) {
            var d = document.createElement('div'); d.textContent = t; msg.appendChild(d);
        });
        msg.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    function clearFlash() { msg.style.display = 'none'; }

    var tabs = document.querySelectorAll('[data-prod-tab]');
    var panels = document.querySelectorAll('[data-prod-panel]');

    function openTab(name) {
        tabs.forEach(function (t) { 
            var isActive = t.getAttribute('data-prod-tab') === name;
            t.classList.toggle('is-on', isActive);
            t.style.color = isActive ? '#111827' : '#6B7280';
            t.style.fontWeight = isActive ? '600' : '500';
            t.style.borderBottomColor = isActive ? '#4F46E5' : 'transparent';
            t.style.background = isActive ? '#fff' : 'transparent';
        });
        panels.forEach(function (p) { 
            p.hidden = p.getAttribute('data-prod-panel') !== name; 
        });
    }

    function applyType() {
        var variable = typeSel.value === 'variable';
        tabs.forEach(function (t) { t.hidden = t.getAttribute('data-for') === (variable ? 'single' : 'variable'); });
        document.querySelectorAll('[data-simple-only]').forEach(function (el) {
            var cell = el.parentElement;
            if (cell) cell.style.display = variable ? 'none' : '';
            el.disabled = variable;
        });
        // Variable: ketersediaan induk selalu "tersedia" lewat hidden input.
        document.querySelectorAll('[data-variable-only]').forEach(function (el) {
            el.disabled = !variable;
        });
        var current = document.querySelector('[data-prod-tab].is-on');
        if (!current || current.hidden) openTab(variable ? 'atribut' : 'general');
        else openTab(current.getAttribute('data-prod-tab'));
        updateHint();
    }

    tabs.forEach(function (t) { t.addEventListener('click', function () { openTab(t.getAttribute('data-prod-tab')); }); });
    typeSel.addEventListener('change', applyType);

    function valueHtml(i, j, text) {
        var mod = isSplitBox
            ? '<select name="attributes[' + i + '][values][' + j + '][modifier]" style="border:none;background:transparent;font-size:12px;"><option value="0">—</option><option value="1">+1</option><option value="2">+2</option></select>'
            : '<input type="hidden" name="attributes[' + i + '][values][' + j + '][modifier]" value="0">';
        return '<span class="pf-val" data-val style="display:inline-flex;align-items:center;gap:4px;border:1px solid #E5E7EB;border-radius:6px;padding:2px 6px;background:#F9FAFB;">'
            + '<input type="text" name="attributes[' + i + '][values][' + j + '][value]" style="border:none;background:transparent;font-size:13px;width:' + Math.max(60, text.length * 8) + 'px;">'
            + mod
            + '<button type="button" class="pf-val-x" data-remove-val style="border:none;background:none;color:#6B7280;cursor:pointer;font-size:16px;">&times;</button></span>';
    }

    function addValue(box, raw) {
        var i = box.getAttribute('data-attr');
        var added = false;
        String(raw).split(/[|,\n]/).forEach(function (piece) {
            var text = piece.trim();
            if (!text) return;
            var exists = Array.prototype.some.call(box.querySelectorAll('.pf-val input[type="text"]'), function (inp) {
                return inp.value.trim().toLowerCase() === text.toLowerCase();
            });
            if (exists) return;
            var j = parseInt(box.getAttribute('data-next'), 10) || 0;
            box.setAttribute('data-next', j + 1);
            var adder = box.querySelector('[data-val-add]');
            adder.insertAdjacentHTML('beforebegin', valueHtml(i, j, text));
            adder.previousElementSibling.querySelector('input[type="text"]').value = text;
            added = true;
        });
        if (added) updateHint();
    }

    function addAttribute() {
        var i = attrIndex++;
        attrList.insertAdjacentHTML('beforeend',
            '<div class="pf-attr" data-attr="' + i + '" data-next="0" style="border:1px solid #E5E7EB;border-radius:12px;margin-bottom:12px;background:#fff;">'
            + '<div style="display:flex;align-items:center;gap:12px;padding:12px 16px;border-bottom:1px solid #F3F4F6;background:#F9FAFB;">'
            + '<input type="text" name="attributes[' + i + '][name]" style="flex:1;border:1px solid #E5E7EB;border-radius:8px;padding:8px 12px;font-size:14px;" placeholder="Nama atribut">'
            + '<button type="button" data-remove-attr style="border:1px solid #FECACA;background:#FEF2F2;color:#DC2626;padding:6px 12px;border-radius:8px;font-size:12px;cursor:pointer;">Hapus</button>'
            + '</div>'
            + '<div style="padding:12px 16px;"><div class="pf-vals" style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">'
            + '<input type="text" class="pf-val-add" data-val-add placeholder="Tambah nilai, tekan Enter" style="border:1px dashed #D1D5DB;border-radius:6px;padding:6px 10px;font-size:13px;min-width:160px;">'
            + '</div></div></div>');
        var box = attrList.lastElementChild;
        box.querySelector('input[type="text"]').focus();
        updateHint();
    }

    document.getElementById('btn-add-attr').addEventListener('click', addAttribute);

    attrList.addEventListener('click', function (e) {
        var rmVal = e.target.closest('[data-remove-val]');
        if (rmVal) { rmVal.closest('[data-val]').remove(); updateHint(); return; }
        var rmAttr = e.target.closest('[data-remove-attr]');
        if (rmAttr) { rmAttr.closest('.pf-attr').remove(); updateHint(); }
    });
    attrList.addEventListener('keydown', function (e) {
        var adder = e.target.closest('[data-val-add]');
        if (!adder) return;
        if (e.key === 'Enter' || e.key === ',') {
            e.preventDefault();
            addValue(adder.closest('.pf-attr'), adder.value);
            adder.value = '';
        }
    });
    attrList.addEventListener('blur', function (e) {
        var adder = e.target.closest && e.target.closest('[data-val-add]');
        if (adder && adder.value.trim()) { addValue(adder.closest('.pf-attr'), adder.value); adder.value = ''; }
    }, true);

    function variationSets() {
        var sets = [];
        attrList.querySelectorAll('.pf-attr').forEach(function (box) {
            var nameInput = box.querySelector('input[type="text"]');
            var vals = Array.prototype.filter.call(box.querySelectorAll('.pf-val input[type="text"]'), function (i) { return i.value.trim(); });
            if (nameInput && nameInput.value.trim() && vals.length) sets.push(vals.length);
        });
        return sets;
    }
    function updateHint() {
        var hint = document.getElementById('gen-hint');
        if (!hint) return;
        var sets = variationSets();
        var total = sets.length ? sets.reduce(function (a, b) { return a * b; }, 1) : 0;
        hint.textContent = total ? 'Akan membuat ' + total + ' variasi' : 'Isi minimal satu atribut beserta nilainya di tab Atribut.';
    }

    function runGenerate(url) {
        return fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!data.success) throw { list: [data.message || 'Gagal generate varian.'] };
                return data;
            });
    }

    /** Pesan hasil rekonsiliasi: {created, kept, deleted}. */
    function generateSummary(data) {
        return 'Berhasil! ' + (data.created || 0) + ' varian baru dibuat, '
            + (data.kept || 0) + ' dipertahankan, '
            + (data.deleted || 0) + ' varian basi dihapus.';
    }

    function goVarian(message) {
        if (message) {
            try { sessionStorage.setItem('pf-gen-msg', message); } catch (e) {}
        }
        window.location.hash = 'varian';
        window.location.reload();
    }

    // Jejak perubahan atribut: generate hanya boleh jalan untuk atribut yang sudah disimpan.
    function attributesFingerprint() {
        var parts = [];
        form.querySelectorAll('[name^="attributes["]').forEach(function (el) {
            if (el.type === 'file' || el.hidden) return;
            parts.push(el.name + '=' + (el.value || ''));
        });

        return parts.join('|');
    }
    var attrsAtLoad = attributesFingerprint();

    var btnGen = document.getElementById('btn-generate');
    if (btnGen) {
        btnGen.addEventListener('click', function () {
            clearFlash();

            if (attributesFingerprint() !== attrsAtLoad) {
                flash('error', 'Atribut sudah diubah. Klik "Simpan Atribut" dulu sebelum membuat variasi.');
                return;
            }

            if (!variationSets().length) {
                flash('error', 'Belum ada atribut tersimpan. Isi atribut di tab Atribut lalu simpan.');
                return;
            }

            var label = btnGen.textContent;
            btnGen.disabled = true;
            btnGen.textContent = 'Membuat variasi…';

            runGenerate(generateUrl).then(function (data) {
                goVarian(generateSummary(data));
                return data;
            }).catch(function (err) {
                flash('error', err && err.list ? err.list : ['Gagal generate varian.']);
                btnGen.disabled = false;
                btnGen.textContent = label;
            });
        });
    }

    // Tambah variasi manual: buka baris kosong di bawah tabel.
    var newRow = document.getElementById('variant-new-row');
    var btnAddVariant = document.getElementById('btn-add-variant');
    var btnCancelVariant = document.getElementById('variant-new-cancel');

    if (btnAddVariant && newRow) {
        btnAddVariant.addEventListener('click', function () {
            newRow.hidden = false;
            var nameInput = newRow.querySelector('input[name="name"]');
            if (nameInput) nameInput.focus();
        });
    }

    if (btnCancelVariant && newRow) {
        btnCancelVariant.addEventListener('click', function () {
            newRow.querySelectorAll('input').forEach(function (el) {
                if (el.type !== 'file') el.value = '';
            });
            newRow.hidden = true;
        });
    }

    // Tombol X pada foto varian: tandai untuk dihapus saat disimpan.
    document.querySelectorAll('[data-up-clear]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var box = btn.closest('[data-up]');
            var checkbox = box.querySelector('[data-up-remove]');
            var frame = box.querySelector('[data-up-frame]');
            var label = box.querySelector('[data-up-label]');

            if (checkbox) checkbox.checked = true;
            if (frame) frame.style.opacity = '0.35';
            if (label) label.textContent = 'Dihapus';
            btn.hidden = true;
        });
    });

    var bulkAction = document.getElementById('bulk-action');
    if (bulkAction) {
        var bulkValue = document.getElementById('bulk-value');
        var bulkAvail = document.getElementById('bulk-avail');
        bulkAction.addEventListener('change', function () {
            var isAvail = bulkAction.value === 'availability';
            bulkValue.hidden = isAvail; bulkAvail.hidden = !isAvail;
            bulkValue.step = bulkAction.value === 'weight' ? '1' : '0.01';
        });
        document.getElementById('btn-bulk').addEventListener('click', function () {
            var rows = Array.prototype.slice.call(document.querySelectorAll('[data-variant-row]'));
            var picked = rows.filter(function (r) { return r.querySelector('.variant-check').checked; });
            if (picked.length) rows = picked;
            var action = bulkAction.value;
            if (action !== 'availability' && bulkValue.value === '') { flash('error', 'Isi nilai terlebih dahulu.'); return; }
            clearFlash();
            rows.forEach(function (r) {
                if (action === 'price') r.querySelector('[data-v-price]').value = bulkValue.value;
                if (action === 'weight') r.querySelector('[data-v-weight]').value = bulkValue.value;
                if (action === 'availability') r.querySelector('[data-v-avail]').value = bulkAvail.value;
            });
        });
    }
    var checkAll = document.getElementById('check-all-variants');
    if (checkAll) {
        checkAll.addEventListener('change', function () {
            document.querySelectorAll('.variant-check').forEach(function (c) { c.checked = checkAll.checked; });
        });
    }

    form.addEventListener('submit', function () {
        // Validasi diserahkan ke backend. Kesiapan publish (foto/stok/harga/berat)
        // ditangani publishBlockedReason() -> status diturunkan ke draft + flash warning.
        clearFlash();
    });

    var nameEl = document.getElementById('field-name');
    var slugEl = document.getElementById('field-slug');
    var slugAutoEl = document.getElementById('field-slug-auto');

    function slugify(s) {
        return String(s).normalize('NFKD').replace(/[\u0300-\u036f]/g, '').toLowerCase()
            .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    }

    function syncSlug() {
        slugAutoEl.value = '1';
        slugEl.value = slugify(nameEl.value);
    }
    nameEl.addEventListener('input', syncSlug);
    syncSlug();

    var OK_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    var MAX_BYTES_DEFAULT = 6 * 1024 * 1024;   // D6 (deviasi PRD 13.6): foto utama/varian 6 MB
    var MAX_BYTES_DESC = 10 * 1024 * 1024;     // D6 (deviasi PRD 13.6): gambar deskripsi 10 MB

    document.querySelectorAll('[data-up]').forEach(function (box) {
        var input = box.querySelector('[data-up-input]');
        var frame = box.querySelector('[data-up-frame]');
        var nameElUp = box.querySelector('[data-up-name]');
        var errEl = box.querySelector('[data-up-err]');
        var label = box.querySelector('[data-up-label]');
        var removeBox = box.querySelector('[data-up-remove]');
        var hadImage = box.getAttribute('data-has-image') === '1';
        var original = frame.innerHTML;
        var objUrl = null;

        function fmtSize(n) { return n >= 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB'; }
        function showError(text) { errEl.textContent = text; errEl.hidden = false; }

        function reset() {
            input.value = '';
            if (objUrl) { URL.revokeObjectURL(objUrl); objUrl = null; }
            frame.innerHTML = original;
            nameElUp.hidden = true; errEl.hidden = true;
            label.textContent = hadImage ? box.getAttribute('data-label-change') : box.getAttribute('data-label-new');
        }

        function choose(file) {
            errEl.hidden = true;
            if (!file) { reset(); return; }
            if (OK_TYPES.indexOf(file.type) === -1) { input.value = ''; showError('Format harus JPG, PNG, atau WebP.'); return; }
            var maxBytes = (input.name === 'description_image') ? MAX_BYTES_DESC : MAX_BYTES_DEFAULT;
            var maxLabel = (maxBytes === MAX_BYTES_DESC) ? '10 MB' : '6 MB';
            if (file.size > maxBytes) { input.value = ''; showError('Ukuran file ' + fmtSize(file.size) + ' melebihi batas ' + maxLabel + '. Perkecil dulu, lalu coba lagi.'); return; }
            if (objUrl) URL.revokeObjectURL(objUrl);
            objUrl = URL.createObjectURL(file);
            frame.innerHTML = '';
            var img = document.createElement('img'); 
            img.src = objUrl; 
            img.alt = ''; 
            img.style.maxWidth = '100%'; 
            img.style.maxHeight = '260px'; 
            img.style.objectFit = 'contain';
            frame.appendChild(img);
            if (removeBox) removeBox.checked = false;
            label.textContent = box.getAttribute('data-label-change');
            // Nama file tidak ditampilkan — cukup preview gambar + tombol Batal.
            nameElUp.innerHTML = '<button type="button" data-up-cancel style="border:none;background:none;padding:0;color:#DC2626;cursor:pointer;text-decoration:underline;font-size:11px;">Batal</button>';
            nameElUp.hidden = false;
            nameElUp.querySelector('[data-up-cancel]').addEventListener('click', reset);
        }

        input.addEventListener('change', function () { choose(input.files && input.files[0]); });

        ['dragenter', 'dragover'].forEach(function (ev) {
            frame.addEventListener(ev, function (e) { e.preventDefault(); frame.style.borderColor = '#4F46E5'; });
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

        if (removeBox) {
            removeBox.addEventListener('change', function () { 
                frame.style.opacity = removeBox.checked ? '0.4' : '1';
            });
        }
    });

    applyType();

    // Pesan hasil generate dititipkan lewat sessionStorage karena halaman di-reload setelah generate.
    try {
        var genMsg = sessionStorage.getItem('pf-gen-msg');
        if (genMsg) {
            sessionStorage.removeItem('pf-gen-msg');
            flash('success', genMsg);
        }
    } catch (e) {}

    var hash = window.location.hash.replace('#', '');
    @if ($errors->has('variants.*'))
        // Error berat/harga varian: buka tab Varian supaya pesannya langsung terlihat.
        openTab('varian');
    @else
        if (typeSel.value === 'variable' && (hash === 'varian' || hash === 'atribut')) openTab(hash);
        else if (typeSel.value === 'variable' && document.querySelector('[data-variant-row]')) openTab('varian');
    @endif
})();
</script>
@endsection