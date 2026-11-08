@extends('admin.layouts.admin')

@section('title', $product->exists ? 'Edit Produk' : 'Tambah Produk')

@section('content')
@php
    $productTags = old('tags', $product->exists ? $product->tags->pluck('id')->all() : []);
    $orderCount = $product->exists ? $product->ordersCount() : 0;
    $developerList = $developers ?? [];
    $currentType = old('type', $product->type ?: 'single');
    $isSplitBox = $product->exists && $product->is_split_box;
    $isPublished = $product->exists && $product->is_active;
    $attrCount = $product->exists ? $product->attributes->count() : 0;
    $weightRequired = (int) setting('default_weight_gram', 0) <= 0;
@endphp

<style>
    .pf, .pf *, .pf *::before, .pf *::after { box-sizing: border-box; }
    .pf { font-family: 'Roboto', system-ui, sans-serif; font-size: 14px; line-height: 20px; color: #333; -webkit-font-smoothing: antialiased; }
    .pf a { text-decoration: none; color: inherit; }
    .pf-wrap { position: relative; left: 50%; transform: translateX(-50%); width: min(1300px, calc(100vw - 48px)); margin: 24px 0; }

    /* Header */
    .pf-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 20px; }
    .pf-header h1 { margin: 0; font-size: 22px; line-height: 28px; font-weight: 500; color: #26222f; }
    .pf-header-actions { display: flex; flex-wrap: wrap; gap: 8px; }

    .pf-layout { display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: 24px; align-items: start; }
    @media (max-width: 960px) { .pf-layout { grid-template-columns: 1fr; } }

    /* Kartu section */
    .pf-card { margin-bottom: 20px; border: 1px solid #ddd; background: #fff; }
    .pf-card-h { display: flex; align-items: center; justify-content: space-between; gap: 12px; min-height: 48px; padding: 0 20px; border-bottom: 1px solid #ddd; background: #fbfbfb; }
    .pf-card-h h2 { margin: 0; font-size: 16px; line-height: 47px; font-weight: 500; color: #26222f; }
    .pf-card-b { padding: 20px; }

    /* Form dasar */
    .pf-label { display: block; margin: 0 0 6px; font-size: 13px; line-height: 18px; font-weight: 500; color: #26222f; }
    .pf-input, .pf-select { width: 100%; height: 38px; padding: 0 12px; border: 1px solid #ddd; border-radius: 0; background: #fff; font: 400 14px/36px 'Roboto', system-ui, sans-serif; color: #26222f; }
    .pf-input:focus, .pf-select:focus { outline: 0; border-color: #26222f; }
    .pf-input:disabled { background: #f7f7f7; color: #999; }
    .pf-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    .pf-grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; }
    @media (max-width: 700px) { .pf-grid-2, .pf-grid-3 { grid-template-columns: 1fr; } }
    .pf-err { margin: 4px 0 0; font-size: 12px; color: #c62828; }
    .pf-note { margin: 8px 0 0; font-size: 12px; line-height: 17px; color: #888; }
    .pf-req { color: #c62828; font-style: normal; }

    /* Tombol */
    .pf-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; height: 36px; padding: 0 16px; border: 1px solid #ddd; border-radius: 2px; background: #fff; font: 500 13px/34px 'Roboto', system-ui, sans-serif; color: #26222f; cursor: pointer; transition: border-color .15s, background .15s; }
    .pf-btn:hover { border-color: #26222f; }
    .pf-btn.is-primary { background: #26222f; border-color: #26222f; color: #fff; }
    .pf-btn.is-primary:hover { background: #3a3547; }
    .pf-btn.is-danger { color: #c62828; border-color: #f3c4c4; }
    .pf-btn.is-danger:hover { background: #fff5f5; border-color: #c62828; }
    .pf-btn.is-sm { height: 30px; padding: 0 12px; font-size: 12px; line-height: 28px; }
    .pf-btn.is-block { width: 100%; }
    .pf-btn:disabled { opacity: .6; cursor: default; }

    /* Chip & status */
    .pf-chip { display: inline-flex; align-items: center; height: 26px; padding: 0 10px; border: 1px solid #ddd; background: #fff; font-size: 12px; color: #26222f; }
    .pf-chip.is-on { background: #43A047; border-color: #43A047; color: #fff; }

    /* Pesan */
    .pf-flash { margin: 0 0 16px; padding: 12px 16px; border: 1px solid #c8e6c9; background: #e8f5e9; font-size: 13px; color: #2e7d32; }
    .pf-flash.is-error { border-color: #f3c4c4; background: #fff5f5; color: #c62828; }
    .pf-flash.is-info { border-color: #ddd; background: #f7f6f7; color: #26222f; }
    .pf-flash[hidden] { display: none; }

    /* Data produk (gaya WooCommerce: tab vertikal) */
    .pf-type { height: 34px; width: auto; min-width: 180px; }
    .pf-pd { display: grid; grid-template-columns: 170px minmax(0, 1fr); }
    .pf-pd-tabs { border-right: 1px solid #ddd; background: #fbfbfb; }
    .pf-tab { display: block; width: 100%; padding: 12px 18px; border: 0; border-bottom: 1px solid #ddd; border-left: 3px solid transparent; background: none; text-align: left; font: 400 14px/20px 'Roboto', system-ui, sans-serif; color: #666; cursor: pointer; }
    .pf-tab:hover { color: #26222f; }
    .pf-tab.is-on { background: #fff; color: #26222f; font-weight: 500; border-left-color: #26222f; }
    .pf-tab[hidden] { display: none; }
    .pf-panel { padding: 20px; min-width: 0; }
    .pf-panel[hidden] { display: none; }
    @media (max-width: 700px) {
        .pf-pd { grid-template-columns: 1fr; }
        .pf-pd-tabs { display: flex; border-right: 0; border-bottom: 1px solid #ddd; }
        .pf-tab { border-bottom: 0; border-left: 0; border-bottom: 3px solid transparent; text-align: center; }
        .pf-tab.is-on { border-left-color: transparent; border-bottom-color: #26222f; }
    }

    /* Atribut */
    .pf-attr { margin-bottom: 14px; border: 1px solid #ddd; background: #fff; }
    .pf-attr-top { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; padding: 12px 14px; border-bottom: 1px solid #ddd; background: #fbfbfb; }
    .pf-attr-top .pf-input { flex: 1 1 160px; max-width: 240px; }
    .pf-attr-b { padding: 14px; }
    .pf-vals { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
    .pf-val { display: inline-flex; align-items: center; gap: 2px; height: 30px; padding: 0 4px 0 8px; border: 1px solid #ddd; background: #f7f7f7; }
    .pf-val input[type="text"] { height: 28px; padding: 0; border: 0; background: transparent; font: 400 13px/28px 'Roboto', system-ui, sans-serif; color: #26222f; outline: 0; }
    .pf-val select { border: 0; background: transparent; font-size: 11px; width: 46px; }
    .pf-val-x { width: 22px; height: 22px; padding: 0; border: 0; background: none; color: #999; font-size: 16px; line-height: 20px; cursor: pointer; }
    .pf-val-x:hover { color: #c62828; }
    .pf-val-add { flex: 1 1 200px; min-width: 160px; max-width: 280px; height: 30px; padding: 0 10px; border: 1px dashed #bbb; background: #fff; font: 400 13px/28px 'Roboto', system-ui, sans-serif; color: #26222f; }
    .pf-val-add:focus { outline: 0; border-color: #26222f; border-style: solid; }
    .pf-gen { display: flex; flex-wrap: wrap; align-items: center; gap: 14px; margin-top: 18px; padding-top: 18px; border-top: 1px solid #ddd; }
    .pf-gen-hint { font-size: 13px; color: #888; }

    /* Varian */
    .pf-bulk { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 14px; padding: 12px; border: 1px solid #ddd; background: #fbfbfb; }
    .pf-bulk .pf-select, .pf-bulk .pf-input { width: auto; height: 34px; }
    .pf-bulk .pf-input { width: 120px; }
    .pf-table-wrap { overflow-x: auto; }
    .var-table { width: 100%; min-width: 640px; border-collapse: collapse; font-size: 13px; }
    .var-table th { padding: 10px 8px; text-align: left; font-size: 12px; font-weight: 500; color: #888; border-bottom: 1px solid #ddd; white-space: nowrap; }
    .var-table td { padding: 10px 8px; border-bottom: 1px solid #ddd; vertical-align: middle; }
    .var-table tbody tr:last-child td { border-bottom: 0; }
    .var-table .pf-input, .var-table .pf-select { height: 32px; font-size: 13px; line-height: 30px; }
    .var-table input[type="checkbox"] { width: 15px; height: 15px; accent-color: #26222f; }
    .pf-empty { padding: 36px 20px; border: 1px dashed #ccc; text-align: center; color: #888; }

    /* Sidebar */
    .pf-side-card { margin-bottom: 20px; border: 1px solid #ddd; background: #fff; }
    .pf-side-sec { padding: 16px 18px; border-bottom: 1px solid #ddd; }
    .pf-side-sec:last-child { border-bottom: 0; }
    .pf-side-label { margin: 0 0 8px; font-size: 12px; line-height: 16px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: #888; }
    .pf-tag { display: flex; align-items: center; gap: 8px; margin: 6px 0; font-size: 13px; }
    .pf-tag input { accent-color: #26222f; }

    /* Uploader */
    .pf-up-frame { position: relative; display: flex; align-items: center; justify-content: center; flex-direction: column; gap: 6px; min-height: 140px; padding: 12px; border: 1px dashed #bbb; background: #fafafa; color: #999; font-size: 13px; text-align: center; overflow: hidden; }
    .pf-up-frame img { display: block; max-width: 100%; max-height: 260px; object-fit: contain; }
    .pf-up-frame.is-square { aspect-ratio: 1 / 1; min-height: 0; }
    .pf-up-btn { position: relative; margin-top: 10px; cursor: pointer; }
    .pf-up-input { position: absolute; width: 1px; height: 1px; opacity: 0; overflow: hidden; clip: rect(0 0 0 0); }
    .pf-up-name, .pf-up-err { margin: 6px 0 0; font-size: 12px; color: #c62828; }
    .pf-up-hint { margin: 6px 0 0; font-size: 12px; color: #999; }
    .pf-up-remove { display: inline-flex; align-items: center; gap: 6px; margin-top: 10px; font-size: 13px; color: #c62828; cursor: pointer; }
    .pf-up-remove input { width: 15px; height: 15px; accent-color: #c62828; margin: 0; }
</style>

<div class="pf-wrap pf">

    @if (session('status'))
        <div class="pf-flash">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="pf-flash is-error">
            @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif
    <div class="pf-flash" id="pf-msg" hidden></div>

    <form method="POST" action="{{ $product->exists ? route('office.products.update', $product) : route('office.products.store') }}" enctype="multipart/form-data" id="product-form" novalidate>
        @csrf
        @if ($product->exists) @method('PUT') @endif

        <input type="hidden" name="is_active" id="input-is-active" value="{{ old('is_active', $product->exists ? ($product->is_active ? 1 : 0) : 1) }}">
        <input type="hidden" name="attributes_present" value="1">
        <input type="hidden" name="is_split_box" value="{{ old('is_split_box', $product->exists ? ($product->is_split_box ? 1 : 0) : 0) }}">

        <div class="pf-header">
            <h1>{{ $product->exists ? 'Edit Produk' : 'Tambah Produk' }}</h1>
            <div class="pf-header-actions">
                @if ($product->exists && \Illuminate\Support\Facades\Route::has('office.products.preview'))
                    <a href="{{ route('office.products.preview', $product) }}" target="_blank" class="pf-btn">Preview</a>
                @endif
                <button type="submit" onclick="document.getElementById('input-is-active').value='0'" class="pf-btn">Simpan Draft</button>
                <button type="submit" onclick="document.getElementById('input-is-active').value='1'" class="pf-btn is-primary">{{ $isPublished ? 'Perbarui' : 'Terbitkan' }}</button>
            </div>
        </div>

        <div class="pf-layout">
            {{-- ═════════ KIRI ═════════ --}}
            <div>
                {{-- Informasi Produk --}}
                <section class="pf-card">
                    <div class="pf-card-h"><h2>Informasi Produk</h2></div>
                    <div class="pf-card-b">
                        <div class="pf-grid-2">
                            <div>
                                <label class="pf-label">Nama Produk</label>
                                <input type="text" name="name" id="field-name" value="{{ old('name', $product->name === 'Draft tanpa judul' ? '' : $product->name) }}" class="pf-input" placeholder="Nama produk">
                                @error('name')<p class="pf-err">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="pf-label">Slug</label>
                                <input type="text" name="slug" id="field-slug" value="{{ old('slug', $product->slug) }}" class="pf-input" placeholder="otomatis dari nama produk">
                                <input type="hidden" name="slug_auto" id="field-slug-auto" value="">
                                @error('slug')<p class="pf-err">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="pf-label">Game <i class="pf-req">*</i></label>
                                <select name="game_id" id="field-game" class="pf-select">
                                    @foreach ($games as $game)
                                        <option value="{{ $game->id }}" @selected(old('game_id', $product->game_id) == $game->id)>{{ $game->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="pf-label">Developer</label>
                                <select name="developer_id" class="pf-select">
                                    <option value="">— tanpa developer —</option>
                                    @foreach ($developerList as $dev)
                                        <option value="{{ $dev->id }}" @selected(old('developer_id', $product->developer_id) == $dev->id)>{{ $dev->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Data Produk (WooCommerce Style) --}}
                <section class="pf-card">
                    <div class="pf-card-h">
                        <h2>Data Produk</h2>
                        <select name="type" id="input-type" class="pf-select pf-type" aria-label="Tipe produk">
                            <option value="single" @selected($currentType === 'single')>Produk Simple</option>
                            <option value="variable" @selected($currentType === 'variable')>Produk Variable</option>
                        </select>
                    </div>

                    <div class="pf-pd">
                        <div class="pf-pd-tabs" role="tablist">
                            <button type="button" class="pf-tab is-on" data-prod-tab="general" data-for="single">General</button>
                            <button type="button" class="pf-tab" data-prod-tab="atribut" data-for="variable" hidden>Atribut</button>
                            <button type="button" class="pf-tab" data-prod-tab="varian" data-for="variable" hidden>Varian</button>
                        </div>

                        <div>
                            {{-- General (Produk Simple) --}}
                            <div class="pf-panel" data-prod-panel="general">
                                <div class="pf-grid-3">
                                    <div>
                                        <label class="pf-label">SKU <i class="pf-req">*</i></label>
                                        <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" data-simple-only class="pf-input">
                                        @error('sku')<p class="pf-err">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label class="pf-label">Harga RMB <i class="pf-req">*</i></label>
                                        <input type="number" step="0.01" min="0" name="price_rmb" value="{{ old('price_rmb', $product->price_rmb) }}" data-simple-only class="pf-input">
                                        @error('price_rmb')<p class="pf-err">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label class="pf-label">Berat (gram) <i class="pf-req">*</i></label>
                                        <input type="number" min="1" name="weight_gram" value="{{ old('weight_gram', $product->weight_gram) }}" data-simple-only class="pf-input">
                                        @error('weight_gram')<p class="pf-err">{{ $message }}</p>@enderror
                                    </div>
                                </div>
                            </div>

                            {{-- Atribut --}}
                            <div class="pf-panel" data-prod-panel="atribut" hidden>
                                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px;flex-wrap:wrap">
                                    <p style="margin:0;font-size:13px;color:#888">Tambah atribut (misal: Karakter), lalu isi nilainya dan tekan Enter.</p>
                                    <button type="button" id="btn-add-attr" class="pf-btn is-sm">+ Tambah Atribut</button>
                                </div>

                                <div id="attributes-list" data-attr-count="{{ $attrCount }}">
                                    @if ($product->exists)
                                        @foreach ($product->attributes as $i => $attr)
                                            <div class="pf-attr" data-attr="{{ $i }}" data-next="{{ $attr->values->count() }}">
                                                <div class="pf-attr-top">
                                                    <input type="text" name="attributes[{{ $i }}][name]" value="{{ $attr->name }}" class="pf-input" placeholder="Nama atribut">
                                                    <input type="hidden" name="attributes[{{ $i }}][id]" value="{{ $attr->id }}">
                                                    <button type="button" class="pf-btn is-danger is-sm" data-remove-attr style="margin-left:auto">Hapus</button>
                                                </div>
                                                <div class="pf-attr-b">
                                                    <div class="pf-vals">
                                                        @foreach ($attr->values as $j => $val)
                                                            <span class="pf-val" data-val>
                                                                <input type="hidden" name="attributes[{{ $i }}][values][{{ $j }}][id]" value="{{ $val->id }}">
                                                                <input type="text" name="attributes[{{ $i }}][values][{{ $j }}][value]" value="{{ $val->value }}" size="{{ max(4, mb_strlen($val->value)) }}">
                                                                @if ($isSplitBox)
                                                                    <select name="attributes[{{ $i }}][values][{{ $j }}][modifier]">
                                                                        <option value="0" @selected($val->modifier == 0)>—</option>
                                                                        <option value="1" @selected($val->modifier == 1)>+1</option>
                                                                        <option value="2" @selected($val->modifier == 2)>+2</option>
                                                                    </select>
                                                                @else
                                                                    <input type="hidden" name="attributes[{{ $i }}][values][{{ $j }}][modifier]" value="0">
                                                                @endif
                                                                <button type="button" class="pf-val-x" data-remove-val aria-label="Hapus nilai">&times;</button>
                                                            </span>
                                                        @endforeach
                                                        <input type="text" class="pf-val-add" data-val-add placeholder="Tambah nilai, tekan Enter" autocomplete="off">
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    @endif
                                </div>

                                <div class="pf-gen">
                                    <button type="button" id="btn-generate" class="pf-btn is-primary">Simpan &amp; Generate Varian</button>
                                    <span class="pf-gen-hint" id="gen-hint"></span>
                                </div>
                            </div>

                            {{-- Varian --}}
                            <div class="pf-panel" data-prod-panel="varian" hidden>
                                @if ($product->exists && $product->type === 'variable' && $product->variants->count())
                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px;flex-wrap:wrap">
                                        <p style="margin:0;font-size:15px;font-weight:500;color:#26222f">Varian ({{ $product->variants->count() }})</p>
                                        <p style="margin:0;font-size:12px;color:#888">Harga &amp; berat diisi per varian.</p>
                                    </div>

                                    <div class="pf-table-wrap">
                                        <table class="var-table">
                                            <thead>
                                                <tr>
                                                    <th style="width:28px"><input type="checkbox" id="check-all-variants" aria-label="Pilih semua varian"></th>
                                                    <th>Varian</th>
                                                    <th>SKU</th>
                                                    <th>Harga RMB</th>
                                                    <th>Berat (gram)</th>
                                                    <th>Stok</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($product->variants as $variant)
                                                    <tr data-variant-row>
                                                        <td><input type="checkbox" class="variant-check" value="{{ $variant->id }}"></td>
                                                        <td>
                                                            <div style="font-weight:500;color:#26222f">{{ $variant->name }}</div>
                                                            <div style="font-size:12px;color:#888;margin-top:2px">
                                                                @foreach ($variant->attributeValues as $av)
                                                                    <span>{{ $av->attribute->name }}: {{ $av->value }}</span>@if (!$loop->last), @endif
                                                                @endforeach
                                                            </div>
                                                        </td>
                                                        <td style="font-size:12px;color:#666">{{ $variant->sku }}</td>
                                                        @php
                                                            $vPrice = $variant->price_rmb ?? $product->price_rmb;
                                                            $vWeight = $variant->weight_gram ?? $product->weight_gram;
                                                        @endphp
                                                        <td><input type="number" step="0.01" min="0" name="variants[{{ $variant->id }}][price_rmb]" value="{{ (float) $vPrice > 0 ? $vPrice : '' }}" class="pf-input" style="width:110px" data-v-price placeholder="Wajib"></td>
                                                        <td><input type="number" min="1" name="variants[{{ $variant->id }}][weight_gram]" value="{{ (int) $vWeight > 0 ? $vWeight : '' }}" class="pf-input" style="width:100px" data-v-weight placeholder="Wajib"></td>
                                                        <td>
                                                            <select name="variants[{{ $variant->id }}][availability]" class="pf-select" style="width:110px" data-v-avail>
                                                                <option value="tersedia" @selected($variant->availability === 'tersedia')>Tersedia</option>
                                                                <option value="kosong" @selected($variant->availability === 'kosong')>Kosong</option>
                                                            </select>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="pf-empty">
                                        <p style="margin:0;color:#555">Belum ada varian.</p>
                                        <p style="margin:6px 0 0;font-size:13px">Buka tab <b>Atribut</b>, isi atribut &amp; nilainya, lalu klik <b>Simpan &amp; Generate Varian</b>.</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Deskripsi --}}
                <section class="pf-card">
                    <div class="pf-card-h"><h2>Deskripsi Produk (Gambar Panjang)</h2></div>
                    <div class="pf-card-b">
                        <div style="max-width:520px">
                            <div class="pf-up-frame">
                                @if ($product->description_image_path)
                                    <img src="{{ asset('storage/'.$product->description_image_path) }}" alt="">
                                @else
                                    <span>Belum ada gambar deskripsi</span>
                                @endif
                            </div>
                            <label class="pf-btn pf-up-btn">
                                <span data-up-label>{{ $product->description_image_path ? 'Ganti Gambar' : 'Pilih Gambar' }}</span>
                                <input type="file" name="description_image" accept=".jpg,.jpeg,.png,.webp" class="pf-up-input">
                            </label>
                            @if ($product->description_image_path)
                                <label class="pf-up-remove">
                                    <input type="checkbox" name="remove_description_image" value="1"> Hapus gambar saat disimpan
                                </label>
                            @endif
                        </div>
                    </div>
                </section>
            </div>

            {{-- ═════════ SIDEBAR ═════════ --}}
            <aside>
                <div class="pf-side-card">
                    <div class="pf-side-sec">
                        <p class="pf-side-label">Status</p>
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <span class="pf-chip {{ $isPublished ? 'is-on' : '' }}">{{ $isPublished ? 'Terbit' : 'Draft' }}</span>
                            @if ($product->exists)
                                <span style="font-size:12px;color:#888">ID: {{ $product->id }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="pf-side-sec">
                        <p class="pf-side-label">Kategori</p>
                        <select name="merch_category_id" class="pf-select">
                            <option value="">— Otomatis (AI/Nama) —</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" @selected(old('merch_category_id', $product->merch_category_id) == $cat->id)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="pf-side-sec">
                        <p class="pf-side-label">Foto Utama <i class="pf-req">*</i></p>
                        <div>
                            <div class="pf-up-frame is-square">
                                @if ($product->image_path)
                                    <img src="{{ asset('storage/'.$product->image_path) }}" alt="">
                                @else
                                    <span>Foto Utama</span>
                                @endif
                            </div>
                            <label class="pf-btn pf-up-btn is-block">
                                <span>{{ $product->image_path ? 'Ganti Foto' : 'Pilih Foto' }}</span>
                                <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="pf-up-input">
                            </label>
                        </div>
                    </div>

                    <div class="pf-side-sec">
                        <p class="pf-side-label">Tag Produk</p>
                        <div style="max-height:160px;overflow-y:auto;padding-right:4px">
                            @foreach ($tags as $tag)
                                <label class="pf-tag">
                                    <input type="checkbox" name="tags[]" value="{{ $tag->id }}" @checked(in_array($tag->id, $productTags))>
                                    {{ $tag->name }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    @if ($product->exists)
                        <div class="pf-side-sec" style="background:#fafafa">
                            <p class="pf-side-label">Aksi Lain</p>
                            <div style="display:flex;flex-direction:column;gap:8px">
                                <button type="submit" formaction="{{ route('office.products.duplicate', $product) }}" class="pf-btn is-sm is-block">Duplikat Produk</button>
                                <button type="submit" formaction="{{ route('office.products.destroy', $product) }}" formmethod="POST" class="pf-btn is-danger is-sm is-block" onclick="return confirm('Hapus permanen produk ini?')">Hapus Permanen</button>
                            </div>
                        </div>
                    @endif
                </div>
            </aside>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Tab Switching Berdasarkan Tipe Produk (Simple / Variable)
    const typeSelect = document.getElementById('input-type');
    const tabs = document.querySelectorAll('[data-prod-tab]');
    const panels = document.querySelectorAll('[data-prod-panel]');

    function updateTypeView() {
        const isVar = typeSelect.value === 'variable';
        tabs.forEach(tab => {
            const forType = tab.getAttribute('data-for');
            if (forType === 'variable') {
                tab.hidden = !isVar;
            }
        });
        
        let activeTab = document.querySelector('.pf-tab.is-on');
        if (!activeTab || activeTab.hidden) {
            tabs.forEach(t => t.classList.remove('is-on'));
            const firstVisible = Array.from(tabs).find(t => !t.hidden);
            if (firstVisible) {
                firstVisible.classList.add('is-on');
                activeTab = firstVisible;
            }
        }
        
        const targetPanelName = activeTab ? activeTab.getAttribute('data-prod-tab') : 'general';
        panels.forEach(p => {
            p.hidden = p.getAttribute('data-prod-panel') !== targetPanelName;
        });
    }

    if (typeSelect) {
        typeSelect.addEventListener('change', updateTypeView);
        updateTypeView();
    }

    tabs.forEach(tab => {
        tab.addEventListener('click', function () {
            tabs.forEach(t => t.classList.remove('is-on'));
            tab.classList.add('is-on');
            const targetName = tab.getAttribute('data-prod-tab');
            panels.forEach(p => {
                p.hidden = p.getAttribute('data-prod-panel') !== targetName;
            });
        });
    });

    // 2. Tambah Atribut & Nilai Secara Dinamis
    const attrsList = document.getElementById('attributes-list');
    const btnAddAttr = document.getElementById('btn-add-attr');

    if (btnAddAttr && attrsList) {
        btnAddAttr.addEventListener('click', function () {
            let attrIndex = attrsList.querySelectorAll('.pf-attr').length;
            let html = `
                <div class="pf-attr" data-attr="${attrIndex}" data-next="0">
                    <div class="pf-attr-top">
                        <input type="text" name="attributes[${attrIndex}][name]" class="pf-input" placeholder="Nama atribut (mis: Karakter)">
                        <input type="hidden" name="attributes[${attrIndex}][id]" value="">
                        <button type="button" class="pf-btn is-danger is-sm" data-remove-attr style="margin-left:auto">Hapus</button>
                    </div>
                    <div class="pf-attr-b">
                        <div class="pf-vals">
                            <input type="text" class="pf-val-add" data-val-add placeholder="Tambah nilai, tekan Enter" autocomplete="off">
                        </div>
                    </div>
                </div>
            `;
            attrsList.insertAdjacentHTML('beforeend', html);
        });

        attrsList.addEventListener('click', function (e) {
            if (e.target.hasAttribute('data-remove-attr')) {
                e.target.closest('.pf-attr').remove();
            }
            if (e.target.hasAttribute('data-remove-val')) {
                e.target.closest('.pf-val').remove();
            }
        });

        attrsList.addEventListener('keydown', function (e) {
            if (e.target.classList.contains('pf-val-add') && e.key === 'Enter') {
                e.preventDefault();
                let valInput = e.target;
                let valText = valInput.value.trim();
                if (!valText) return;

                let attrEl = valInput.closest('.pf-attr');
                let attrIndex = attrEl.getAttribute('data-attr');
                let nextValIdx = parseInt(attrEl.getAttribute('data-next') || '0', 10);

                let valHtml = `
                    <span class="pf-val" data-val>
                        <input type="hidden" name="attributes[${attrIndex}][values][${nextValIdx}][id]" value="">
                        <input type="text" name="attributes[${attrIndex}][values][${nextValIdx}][value]" value="${valText}" size="${Math.max(4, valText.length)}">
                        <input type="hidden" name="attributes[${attrIndex}][values][${nextValIdx}][modifier]" value="0">
                        <button type="button" class="pf-val-x" data-remove-val aria-label="Hapus nilai">&times;</button>
                    </span>
                `;
                valInput.insertAdjacentHTML('beforebegin', valHtml);
                attrEl.setAttribute('data-next', nextValIdx + 1);
                valInput.value = '';
            }
        });
    }

    // 3. Tombol Simpan & Generate Varian via AJAX
    const btnGenerate = document.getElementById('btn-generate');
    if (btnGenerate) {
        btnGenerate.addEventListener('click', function () {
            const form = document.getElementById('product-form');
            const formData = new FormData(form);
            const genHint = document.getElementById('gen-hint');

            btnGenerate.disabled = true;
            btnGenerate.textContent = 'Memproses...';
            if (genHint) genHint.textContent = 'Menyimpan atribut dan membuat varian...';

            @if ($product->exists)
                let generateUrl = '{{ route('office.products.generate-variations', $product) }}';
                
                fetch(form.action, {
                    method: 'POST', // Pastikan method untuk simpan data utama (jika diperlukan) atau langsung tembak generate
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                }).then(res => {
                    return fetch(generateUrl, {
                        method: 'POST', // <-- Pastikan di sini tetap 'POST'
                        body: formData,
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                    });
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        window.location.reload();
                    } else {
                        alert(data.message || 'Gagal generate varian.');
                        btnGenerate.disabled = false;
                        btnGenerate.textContent = 'Simpan & Generate Varian';
                        if (genHint) genHint.textContent = '';
                    }
                })
                .catch(err => {
                    console.error(err);
                    form.submit();
                });
            @else
                form.submit();
            @endif
        });
    }
});
</script>
@endsection
