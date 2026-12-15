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
    // Tombol "Split Box" hanya untuk produk sumber paket: atribut bernama "Tipe"
    // dengan nilai Random dan Set. Produk yang sudah Split Box tidak perlu tombol ini.
    $nilaiAtributTipe = $product->exists
        ? $product->attributes
            ->filter(fn ($a) => strtolower(trim((string) $a->name)) === 'tipe')
            ->flatMap(fn ($a) => $a->values->map(fn ($v) => strtolower(trim((string) $v->value))))
        : collect();
    $bolehSplitBox = $product->exists
        && ! $product->is_split_box
        && $nilaiAtributTipe->contains('random')
        && $nilaiAtributTipe->contains('set');
    $weightRequired = (int) setting('default_weight_gram', 0) <= 0;
@endphp

<div id="pf-page" class="p-4 sm:p-6 lg:p-8">

    {{-- State interaktif yang tak bisa diekspresikan via inline style (hover/focus/file input). --}}
    <style>
        #pf-page [data-prod-tab]:hover:not(.is-on) { color:#26222f; }
        #pf-page button:focus-visible { outline:2px solid #26222f; outline-offset:2px; }
        #pf-page button[type="submit"]:hover { filter:brightness(0.94); }
        #pf-page ::placeholder { opacity:0.65; }
        #pf-page .pf-val-x:hover { color:#9E2B25; }
        /* File input tetap fokusable keyboard (sr-only), ring fokus tampil di label-nya. */
        #pf-page .pf-up-input { position:absolute; width:1px; height:1px; opacity:0; overflow:hidden; }
        #pf-page label:has(.pf-up-input:focus-visible) { outline:2px solid #26222f; outline-offset:2px; }
    </style>

    @if ($errors->any())
        <div style="background:#FFF5F5; border:1px solid #F3C4C4; color:#9E2B25; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:14px;">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif
    <div id="pf-msg" style="display:none; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:14px;"></div>

    <div id="product-form-scope">
    <form method="POST" action="{{ $product->exists ? route('office.products.update', $product) : route('office.products.store') }}" enctype="multipart/form-data" id="product-form" novalidate>
        @csrf
        @if ($product->exists) @method('PUT') @endif

        <input type="hidden" name="attributes_present" value="1">
        <input type="hidden" name="is_split_box" value="{{ old('is_split_box', $product->exists ? ($product->is_split_box ? 1 : 0) : 0) }}">

        {{-- Header --}}
        <div style="margin-bottom:24px;">
            <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">
                {{ $product->exists ? 'Edit Produk' : 'Tambah Produk' }}
            </h1>
            <p style="margin:4px 0 0; font-size:13px; color:#757575;">
                {{ $product->exists ? 'Perbarui informasi produk' : 'Isi data produk baru' }}
            </p>
        </div>

        {{-- Grid 2 kolom: konten (kiri) + sidebar "Terbitkan/Foto Utama" (kanan). --}}
        <div style="display:grid; grid-template-columns:minmax(0,1fr) 320px; gap:24px; align-items:start;">

            {{-- KIRI --}}
            <div style="min-width:0;">

                {{-- Informasi Produk --}}
                <div style="background:#fff; border:1px solid #ddd; border-radius:16px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                    <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
                        <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Informasi Produk</h2>
                    </div>
                    <div style="padding:20px;">
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                            <div>
                                <label for="field-name" style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Nama Produk <span style="color:#9E2B25;">*</span></label>
                                <input type="text" name="name" id="field-name" value="{{ old('name', $product->name === 'Draft tanpa judul' ? '' : $product->name) }}"
                                       style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                                @error('name')<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="field-slug" style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Slug <span style="color:#9E2B25;">*</span></label>
                                <input type="text" name="slug" id="field-slug" value="{{ old('slug', $product->slug) }}"
                                       style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                                <input type="hidden" name="slug_auto" id="field-slug-auto" value="">
                                @error('slug')<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="field-game" style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Game <span style="color:#9E2B25;">*</span></label>
                                <select name="game_id" id="field-game" style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                                    {{-- Placeholder wajib: tanpa ini browser memilih item pertama seolah sudah terpilih. --}}
                                    <option value="" @selected(! old('game_id', $product->game_id))>— silahkan pilih —</option>
                                    @foreach ($games as $game)
                                        <option value="{{ $game->id }}" @selected(old('game_id', $product->game_id) == $game->id)>{{ $game->name }}</option>
                                    @endforeach
                                </select>
                                @error('game_id')<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="field-developer" style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Developer <span style="color:#9E2B25;">*</span></label>
                                <select name="developer_id" id="field-developer" style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                                    <option value="" @selected(! old('developer_id', $product->developer_id))>— silahkan pilih —</option>
                                    @foreach ($developerList as $dev)
                                        <option value="{{ $dev->id }}" @selected(old('developer_id', $product->developer_id) == $dev->id)>{{ $dev->name }}</option>
                                    @endforeach
                                </select>
                                @error('developer_id')<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="field-store" style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Toko <span style="color:#9E2B25;">*</span></label>
                                <select name="store_id" id="field-store" style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                                    <option value="" @selected(! old('store_id', $product->store_id))>— silahkan pilih —</option>
                                    @foreach ($stores as $store)
                                        <option value="{{ $store->id }}" @selected(old('store_id', $product->store_id) == $store->id)>{{ $store->name }}</option>
                                    @endforeach
                                </select>
                                @error('store_id')<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="field-merch-category" style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Kategori</label>
                                <select name="merch_category_id" id="field-merch-category" style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                                    <option value="">— Otomatis —</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected(old('merch_category_id', $product->merch_category_id) == $category->id)>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div style="grid-column:1 / -1;">
                                <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Tag</label>
                                <div style="max-height:160px; overflow-y:auto; border:1px solid #F9FAFB; border-radius:8px; padding:6px 12px;">
                                    @forelse ($tags as $tag)
                                        <label style="display:flex; align-items:center; gap:8px; margin:6px 0; font-size:13px; cursor:pointer;">
                                            <input type="checkbox" name="tags[]" value="{{ $tag->id }}" @checked(in_array($tag->id, $productTags))>
                                            {{ $tag->name }}
                                        </label>
                                    @empty
                                        <p style="margin:6px 0; font-size:12.5px; color:#757575;">Belum ada tag — buat di menu Tag.</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                {{-- Data Produk --}}
                <div style="background:#fff; border:1px solid #ddd; border-radius:16px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                    <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                        <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Data Produk</h2>
                        <div>
                            <label for="input-type" style="display:block; font-size:12px; font-weight:600; color:#757575; margin-bottom:4px;">Tipe Produk <span style="color:#9E2B25;">*</span></label>
                            <select name="type" id="input-type" style="border:1px solid #ddd; border-radius:8px; padding:6px 12px; font-size:14px;">
                                <option value="single" @selected($currentType === 'single')>Produk Simple</option>
                                <option value="variable" @selected($currentType === 'variable')>Produk Variable</option>
                            </select>
                            @error('type')<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    {{-- Tabs --}}
                    <div style="display:flex; gap:2px; padding:0 20px; border-bottom:1px solid #F9FAFB; background:#F9FAFB;">
                        <button type="button" class="pf-tab is-on" data-prod-tab="general" data-for="all"
                                style="padding:12px 20px; border:none; background:transparent; font-size:14px; font-weight:500; color:#757575; cursor:pointer; border-bottom:2px solid transparent; margin-bottom:-1px;">
                            Umum
                        </button>
                        <button type="button" class="pf-tab" data-prod-tab="atribut" data-for="variable" hidden
                                style="padding:12px 20px; border:none; background:transparent; font-size:14px; font-weight:500; color:#757575; cursor:pointer; border-bottom:2px solid transparent; margin-bottom:-1px;">
                            Atribut
                        </button>
                        <button type="button" class="pf-tab" data-prod-tab="varian" data-for="variable" hidden
                                style="padding:12px 20px; border:none; background:transparent; font-size:14px; font-weight:500; color:#757575; cursor:pointer; border-bottom:2px solid transparent; margin-bottom:-1px;">
                            Varian
                        </button>
                    </div>

                    <div style="padding:20px;">
                        {{-- General --}}
                        <div class="pf-panel" data-prod-panel="general">
                            <div style="display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:16px;">
                                <div>
                                    <label for="field-sku" style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">SKU <span style="color:#9E2B25;">*</span></label>
                                    <input type="text" name="sku" id="field-sku" value="{{ old('sku', $product->sku) }}" required
                                           style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                                    @error('sku')<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="field-price-rmb" style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Harga RMB <span style="color:#9E2B25;">*</span></label>
                                    <input type="number" step="0.01" min="0" name="price_rmb" id="field-price-rmb" value="{{ old('price_rmb', $product->price_rmb !== null ? format_rmb($product->price_rmb) : '') }}" data-simple-only required
                                           style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                                    @error('price_rmb')<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="field-weight-gram" style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Berat (gram) <span style="color:#9E2B25;">*</span></label>
                                    <input type="number" min="1" name="weight_gram" id="field-weight-gram" value="{{ old('weight_gram', $product->weight_gram) }}" data-simple-only required
                                           style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                                    @error('weight_gram')<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="field-availability" style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Ketersediaan <span style="color:#9E2B25;">*</span></label>
                                    <select name="availability" id="field-availability" data-simple-only
                                            style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                                        <option value="tersedia" @selected(old('availability', $product->availability ?: 'tersedia') === 'tersedia')>Tersedia</option>
                                        <option value="kosong" @selected(old('availability') === 'kosong' || $product->availability === 'kosong')>Kosong</option>
                                    </select>
                                    {{-- Variable: stok ditentukan varian, induk selalu dianggap tersedia. --}}
                                    <input type="hidden" name="availability" value="tersedia" data-variable-only disabled>
                                    @error('availability')<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            {{-- Diskon: nominal (single) + periode (berlaku juga untuk semua varian) --}}
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-top:16px; padding-top:16px; border-top:1px solid #F9FAFB;">
                                <div>
                                    <label for="field-discount-amount" style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Diskon (RMB)</label>
                                    <input type="number" step="0.01" min="0" name="discount_amount" id="field-discount-amount" data-simple-only
                                           value="{{ old('discount_amount', $product->discount_amount !== null ? format_rmb($product->discount_amount) : '') }}"
                                           placeholder="Nominal Diskon (RMB)"
                                           style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                                    @error('discount_amount')<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Periode Diskon</label>
                                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                                        <div>
                                            <label for="field-discount-start" style="display:block; font-size:11px; color:#757575; margin-bottom:4px;">Mulai</label>
                                            <input type="date" name="discount_start" id="field-discount-start" value="{{ old('discount_start', $product->discount_start?->toDateString()) }}"
                                                   data-discount-date
                                                   style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px; font-size:12px; box-sizing:border-box;">
                                        </div>
                                        <div>
                                            <label for="field-discount-end" style="display:block; font-size:11px; color:#757575; margin-bottom:4px;">Berakhir</label>
                                            <input type="date" name="discount_end" id="field-discount-end" value="{{ old('discount_end', $product->discount_end?->toDateString()) }}"
                                                   data-discount-date
                                                   style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px; font-size:12px; box-sizing:border-box;">
                                        </div>
                                    </div>
                                    @error('discount_start')<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                                    @error('discount_end')<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        </div>

                        {{-- Atribut --}}
                        <div class="pf-panel" data-prod-panel="atribut" hidden>
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:12px;">
                                @if ($attrCount === 0)
                                    <p data-attr-hint style="margin:0; font-size:13px; color:#757575;">Tambah atribut (misal: Karakter), lalu isi nilainya.</p>
                                @endif
                                <button type="button" id="btn-add-attr"
                                        style="border:1px solid #ddd; background:#fff; padding:6px 12px; border-radius:8px; font-size:13px; cursor:pointer;">
                                    + Tambah Atribut
                                </button>
                            </div>

                            <div id="attributes-list" data-attr-count="{{ $attrCount }}">
                                @include('admin.products.partials.attributes')
                            </div>

                            <div style="margin-top:16px; display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                                {{-- AJAX: mode edit simpan atribut di tempat; mode create auto-draft lalu pindah ke edit. --}}
                                <button type="button" id="btn-save-attrs"
                                        style="background:#26222f; color:#fff; border:none; padding:8px 16px; border-radius:8px; font-size:14px; font-weight:600; cursor:pointer;">
                                    Simpan Atribut
                                </button>
                                <button type="button" id="btn-replace-attrs"
                                        data-url="{{ $product->exists ? route('office.products.attributes-replace', $product) : '' }}"
                                        data-attr-ids="{{ $product->exists ? $product->attributes()->pluck('id')->map(fn ($id) => (int) $id)->implode(',') : '' }}"
                                        style="background:#fff; color:#26222f; border:1px solid #26222f; padding:8px 16px; border-radius:8px; font-size:14px; font-weight:600; cursor:pointer;">
                                    Simpan &amp; Isi Varian
                                </button>
                                <span style="font-size:12px; color:#757575;">Simpan Atribut membuang baris varian yang sudah tidak cocok; “Simpan &amp; Isi Varian” menulis atribut + isian tabel varian sekaligus.</span>
                            </div>
                            {{-- Keputusan desain: pesan atribut tampil inline di seksi ini — bukan kotak global atas halaman. --}}
                            <div id="attr-msg" style="display:none; padding:10px 14px; border-radius:10px; margin-top:12px; font-size:13px;"></div>
                        </div>

                        {{-- Varian — wadah SELALU dirender supaya alur draft baru/ganti tipe
                             bisa mengisi tab ini tanpa reload (umpan pemilik 14 Des: dulu
                             kosong sampai Simpan global karena @if menangkap kontainer). --}}
                        <div class="pf-panel" data-prod-panel="varian" hidden>
                            <div id="variants-list" data-variant-count="{{ $product->variants->count() }}">
                                @if ($product->exists && $product->type === 'variable')
                                    @include('admin.products.partials.variants', ['product' => $product])
                                @elseif (! $product->exists)
                                    <p style="margin:0; padding:16px; border:1px dashed #ddd; border-radius:12px; color:#757575; font-size:13px;">
                                        Simpan atribut dulu — tabel varian muncul otomatis setelah produk tersimpan.
                                    </p>
                                @endif
                            </div>
                            {{-- Pesan varian tampil inline di seksi ini — bukan kotak global atas halaman. --}}
                            <div id="var-msg" style="display:none; padding:10px 14px; border-radius:10px; margin-top:12px; font-size:13px;"></div>

                            {{-- Form pengganti form-variants-save: "Simpan & Isi Varian" mengirim
                                 isian tab Atribut + baris tabel varian dalam SATU transaksi
                                 (attributeFormData() meng-clone isi form ini). File ikut
                                 multipart; foto varian yang dipilih tetap diproses. --}}
                            <form id="form-attributes-replace" method="POST" enctype="multipart/form-data"
                                  action="{{ $product->exists ? route('office.products.attributes-replace', $product) : '' }}"
                                  data-attr-ids="{{ $product->exists ? $product->attributes()->pluck('id')->map(fn ($id) => (int) $id)->implode(',') : '' }}"
                                  style="display:none">
                                @csrf
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Deskripsi (gambar panjang) --}}
                <div style="background:#fff; border:1px solid #ddd; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                    <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
                        <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Deskripsi Produk</h2>
                    </div>
                    <div style="padding:20px;">
                        <div data-up data-has-image="{{ $product->description_image_path ? '1' : '0' }}" data-label-new="Pilih Gambar" data-label-change="Ganti Gambar" style="max-width:520px;">
                            <div class="pf-up-frame" data-up-frame style="border:1px dashed #ddd; border-radius:12px; min-height:140px; display:flex; align-items:center; justify-content:center; background:#F9FAFB; color:#757575; text-align:center;">
                                @if ($product->description_image_path)
                                    <img src="{{ asset('storage/'.$product->description_image_path) }}" alt="Gambar deskripsi produk" style="max-width:100%; max-height:260px; object-fit:contain;">
                                @else
                                    <span>Belum ada gambar deskripsi<br>Seret & lepas di sini</span>
                                @endif
                            </div>
                            <label style="display:block; margin-top:10px; border:1px solid #ddd; background:#fff; padding:8px; border-radius:8px; font-size:13px; text-align:center; cursor:pointer;">
                                <span data-up-label>{{ $product->description_image_path ? 'Ganti Gambar' : 'Pilih Gambar' }}</span>
                                <input type="file" name="description_image" accept=".jpg,.jpeg,.png,.webp" class="pf-up-input" data-up-input>
                            </label>
                            @if ($product->description_image_path)
                                {{-- PRD 13.6: preview "Lihat Full" — modal full-height dengan scroll --}}
                                <div x-data="{ preview: false }" style="display:inline;">
                                    <button type="button" @click="preview = true"
                                            style="display:inline-flex; align-items:center; gap:6px; margin-left:8px; border:1px solid #ddd; background:#fff; padding:8px 14px; border-radius:8px; font-size:13px; cursor:pointer;">
                                        <i class="bi bi-arrows-fullscreen"></i> Lihat Full
                                    </button>
                                    <div x-show="preview" x-cloak x-transition.opacity style="position:fixed; inset:0; z-index:9998; background:rgba(15,23,42,0.5);" @click.self="preview = false" @keydown.escape.window="preview = false">
                                        <div role="dialog" aria-modal="true" aria-label="Preview gambar deskripsi penuh"
                                             style="position:absolute; left:50%; top:5vh; transform:translateX(-50%); width:min(720px, 92vw); height:90vh; background:#fff; border-radius:12px; box-shadow:0 20px 45px rgba(15,23,42,0.3); display:flex; flex-direction:column; overflow:hidden;">
                                            <div style="display:flex; align-items:center; justify-content:space-between; padding:12px 16px; border-bottom:1px solid #F9FAFB; flex:none;">
                                                <p style="margin:0; font-size:14px; font-weight:600; color:#26222f;">Preview Deskripsi</p>
                                                <button type="button" @click="preview = false" aria-label="Tutup"
                                                        style="border:1px solid #ddd; background:#fff; width:32px; height:32px; border-radius:8px; font-size:15px; cursor:pointer;">&times;</button>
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
                            <p class="pf-up-name" data-up-name hidden style="margin:8px 0 0; font-size:12px; color:#555;"></p>
                            <p class="pf-up-err" data-up-err hidden style="margin:6px 0 0; font-size:12px; color:#9E2B25;"></p>
                            <p style="margin:6px 0 0; font-size:12px; color:#757575;">JPG, PNG, atau WebP · maks 10 MB</p>
                            @if ($product->description_image_path)
                                <label style="display:inline-flex; align-items:center; gap:6px; margin-top:10px; font-size:13px; color:#9E2B25; cursor:pointer;">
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
                <div style="background:#fff; border:1px solid #ddd; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                    <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
                        <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Terbitkan</h2>
                    </div>
                    <div style="padding:16px 20px;">
                        <label for="input-status" style="display:block; font-size:12px; font-weight:600; color:#757575; margin-bottom:6px;">Status</label>
                        <select name="status" id="input-status" style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box; background:#fff;">
                            <option value="draft" @selected($currentStatus === 'draft')>Draf</option>
                            <option value="published" @selected($currentStatus === 'published')>Terbit</option>
                            <option value="hidden" @selected($currentStatus === 'hidden')>Sembunyikan</option>
                        </select>
                        @error('status')<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror
                        <p style="margin:6px 0 0; font-size:12px; color:#757575;">Draf &amp; Sembunyikan tidak tampil di katalog.</p>

                        <div style="display:flex; flex-direction:column; gap:8px; margin-top:16px; padding-top:16px; border-top:1px solid #F9FAFB;">
                            <button type="submit"
                                    style="width:100%; background:#26222f; color:#fff; border:none; padding:10px 20px; border-radius:8px; font-size:14px; font-weight:600; cursor:pointer;">
                                {{ $product->exists ? 'Simpan Perubahan' : 'Simpan Produk' }}
                            </button>

                            <div style="display:flex; gap:8px;">
                                <button type="submit" onclick="document.getElementById('input-status').value='draft'"
                                        style="flex:1; border:1px solid #ddd; background:#fff; color:#555; padding:8px 12px; border-radius:8px; font-size:13px; font-weight:500; cursor:pointer;">
                                    Simpan Draf
                                </button>
                                @if ($product->exists && \Illuminate\Support\Facades\Route::has('office.products.preview'))
                                    <a href="{{ route('office.products.preview', $product) }}" target="_blank"
                                       style="flex:1; text-align:center; border:1px solid #ddd; background:#fff; color:#555; padding:8px 12px; border-radius:8px; font-size:13px; font-weight:500; text-decoration:none;">
                                        Preview
                                    </a>
                                @endif
                            </div>

                            {{-- Aksi sekunder: 1 baris 3 tombol, ikon di atas label. --}}
                            <div style="display:flex; gap:8px;">
                                <button type="submit" form="form-duplicate"
                                        title="{{ $product->exists ? 'Salin produk ini' : 'Simpan produk terlebih dahulu' }}"
                                        @disabled(! $product->exists)
                                        style="flex:1; min-width:0; white-space:nowrap; display:inline-flex; align-items:center; justify-content:center; gap:6px; border:1px solid #ddd; background:#fff; color:#555; padding:8px 6px; border-radius:8px; font-size:12px; font-weight:500; cursor:pointer; {{ $product->exists ? '' : 'opacity:.5; cursor:not-allowed;' }}">
                                    <i class="bi bi-files" aria-hidden="true"></i> Salin
                                </button>
                                @if ($bolehSplitBox)
                                    <button type="button" id="btn-open-split-clone"
                                            title="Buat produk Split Box dari Tipe Random/Set"
                                            onclick="window.openSplitCloneModal && window.openSplitCloneModal()"
                                            style="flex:1; min-width:0; white-space:nowrap; display:inline-flex; align-items:center; justify-content:center; gap:6px; border:1px solid #ddd; background:#fff; color:#555; padding:8px 6px; border-radius:8px; font-size:12px; font-weight:500; cursor:pointer;">
                                        <i class="bi bi-box-seam" aria-hidden="true"></i> Split Box
                                    </button>
                                @endif
                                <button type="submit" form="form-delete"
                                        title="{{ $product->exists ? 'Hapus produk ini' : 'Simpan produk terlebih dahulu' }}"
                                        @disabled(! $product->exists)
                                        style="flex:1; min-width:0; white-space:nowrap; display:inline-flex; align-items:center; justify-content:center; gap:6px; border:1px solid #F3C4C4; background:#FFF5F5; color:#9E2B25; padding:8px 6px; border-radius:8px; font-size:12px; font-weight:500; cursor:pointer; {{ $product->exists ? '' : 'opacity:.5; cursor:not-allowed;' }}">
                                    <i class="bi bi-trash" aria-hidden="true"></i> Hapus
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. Foto Utama (WAJIB — tanpa foto produk tidak boleh terbit) --}}
                <div style="background:#fff; border:1px solid #ddd; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                    <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
                        <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Foto Utama <span style="color:#9E2B25;">*</span></h2>
                    </div>
                    <div style="padding:16px 20px;">
                        <div data-up data-has-image="{{ $product->image_path ? '1' : '0' }}" data-label-new="Pilih Foto" data-label-change="Ganti Foto">
                            <div class="pf-up-frame is-square" data-up-frame style="border:1px dashed #ddd; border-radius:12px; aspect-ratio:1; display:flex; align-items:center; justify-content:center; background:#F9FAFB; color:#757575; text-align:center;">
                                @if ($product->image_path)
                                    <img src="{{ asset('storage/'.$product->image_path) }}" alt="" style="max-width:100%; max-height:100%; object-fit:contain;">
                                @else
                                    <span>Belum ada foto<br>Seret &amp; lepas di sini</span>
                                @endif
                            </div>
                            <label style="display:block; margin-top:10px; border:1px solid #ddd; background:#fff; padding:8px; border-radius:8px; font-size:13px; text-align:center; cursor:pointer;">
                                <span data-up-label>{{ $product->image_path ? 'Ganti Foto' : 'Pilih Foto' }}</span>
                                <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="pf-up-input" data-up-input>
                            </label>
                            <p class="pf-up-name" data-up-name hidden style="margin:8px 0 0; font-size:12px; color:#555;"></p>
                            <p class="pf-up-err" data-up-err hidden style="margin:6px 0 0; font-size:12px; color:#9E2B25;"></p>
                            <p style="margin:6px 0 0; font-size:12px; color:#757575;">JPG, PNG, atau WebP · maks 6 MB</p>
                            @if ($product->image_path)
                                <label style="display:inline-flex; align-items:center; gap:6px; margin-top:10px; font-size:13px; color:#9E2B25; cursor:pointer;">
                                    <input type="checkbox" name="remove_image" value="1" data-up-remove> Hapus foto saat disimpan
                                </label>
                            @endif
                        </div>
                    </div>
                </div>

            </aside>

        </div>
    </form>
    </div>

    @if ($product->exists && $product->is_split_box)
        {{-- Backlog teknis #5 sisa: manajer slot & kloter (openBatch/saveSlot/setClosesAt/closeRefund) kini ter-mount — dulu komponennya ada tapi tidak pernah dirender di admin. --}}
        <livewire:split-box-manager :product="$product" />
    @endif

    @if ($bolehSplitBox)
        {{-- Modal Split Box: dulu tombolnya tidak pernah dirender padahal openSplitCloneModal()
             sudah ada di product-form.js — endpoint splitClone juga cuma dipakai test.
             Salinan dibuat TANPA varian (duplikat produk apa adanya), lalu variannya
             lahir baru saat kloter Split Box dibuka (openBatch) — jadi karakter slot
             tetap bisa diatur sesuai kloter, bukan terpaku nama Random/Set. --}}
        <div id="modal-split-clone" class="hidden"
             style="position:fixed; inset:0; z-index:9999; background:rgba(15,23,42,0.5); align-items:center; justify-content:center; padding:16px;"
             onclick="if (event.target === this) window.closeSplitCloneModal()">
            <form method="POST" action="{{ route('office.products.split-clone', $product) }}"
                  style="width:min(440px, 100%); background:#fff; border-radius:16px; box-shadow:0 20px 45px rgba(15,23,42,0.3); padding:20px;">
                @csrf
                <h2 style="margin:0 0 6px; font-size:16px; font-weight:700; color:#26222f;">Buat Produk Split Box</h2>
                <p style="margin:0 0 16px; font-size:12px; color:#757575; line-height:1.5;">
                    Salinan dibuat sebagai <strong>draf tanpa varian</strong> dan penanda Split Box aktif.
                    Karakter per slot dibuat otomatis saat kloter pertama dibuka, jadi tidak terpaku
                    pada varian {{ $product->name }}.
                </p>

                <label for="split-name" style="display:block; font-size:12px; font-weight:600; color:#757575; margin-bottom:6px;">Nama Produk Split Box</label>
                <input type="text" name="split_name" id="split-name" required maxlength="150"
                       value="{{ $product->name }} (Split Box)"
                       style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                @error('split_name')<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror

                <label for="split-price" style="display:block; font-size:12px; font-weight:600; color:#757575; margin:12px 0 6px;">Harga Split Box (RMB)</label>
                <input type="number" step="0.01" min="0" name="split_price_rmb" id="split-price" required
                       value="{{ old('split_price_rmb', format_rmb($product->price_rmb)) }}"
                       style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                @error('split_price_rmb')<p style="margin:4px 0 0; font-size:12px; color:#9E2B25;">{{ $message }}</p>@enderror

                <p style="margin:12px 0 0; font-size:12px; color:#757575;">Harga semua karakter dalam Split Box harus sama (PRD 49.5).</p>

                <div style="display:flex; gap:8px; margin-top:20px;">
                    <button type="button" onclick="window.closeSplitCloneModal()"
                            style="flex:1; border:1px solid #ddd; background:#fff; color:#555; padding:10px 12px; border-radius:8px; font-size:13px; font-weight:500; cursor:pointer;">
                        Batal
                    </button>
                    <button type="submit"
                            style="flex:1; border:none; background:#26222f; color:#fff; padding:10px 12px; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer;">
                        Buat Split Box
                    </button>
                </div>
            </form>
        </div>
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
            <input type="hidden" name="vpage" value="{{ max(1, (int) request('vpage', 1)) }}" data-new-variant-vpage>
        </form>

        {{-- Form Simpan Varians (AJAX, terpisah dari Simpan produk utama):
             input-input tabel varian di partial memakai atribut form="" ke sini. --}}
        @if ($product->exists)
            <form id="form-variants-save" method="POST" enctype="multipart/form-data"
                  action="{{ $product->type === 'variable' ? route('office.products.variants-save', $product) : '' }}" style="display:none">
                @csrf
            </form>
        @endif
    @endif

</div>

<script>
(function () {
    var form = document.getElementById('product-form');
    var isSplitBox = {{ $isSplitBox ? 'true' : 'false' }};
    var variantsTableUrl = '{{ $product->exists ? route('office.products.variants-table', $product) : '' }}';
    var csrf = '{{ csrf_token() }}';
    var weightRequired = {{ $weightRequired ? 'true' : 'false' }};

    // ── Tabel varian (partial AJAX): referensi + state pagination ──
    var variantsList = document.getElementById('variants-list');
    var saveVariantsForm = document.getElementById('form-variants-save');
    var saveVariantsUrl = saveVariantsForm ? saveVariantsForm.getAttribute('action') : '';
    var variantsNavPage = parseInt((variantsList && variantsList.querySelector('input[name="vpage"]') || {}).value || '1', 10) || 1;
    var typeSel = document.getElementById('input-type');
    var msg = document.getElementById('pf-msg');
    var attrMsg = document.getElementById('attr-msg');
    var varMsg = document.getElementById('var-msg');
    var attrList = document.getElementById('attributes-list');
    var attrIndex = parseInt(attrList.getAttribute('data-attr-count'), 10) || 0;

    // Keputusan desain: pesan atribut/varian tampil inline di seksinya masing-masing
    // (ala WooCommerce) — bukan di kotak global yang memaksa halaman scroll.
    function flash(kind, text, target) {
        var box = target === 'attr' ? attrMsg : (target === 'var' ? varMsg : msg);
        if (!box) box = msg;
        box.style.display = 'block';
        box.style.background = kind === 'error' ? '#FFF5F5' : '#E8F5E9';
        box.style.border = kind === 'error' ? '1px solid #F3C4C4' : '1px solid #BBF7D0';
        box.style.color = kind === 'error' ? '#9E2B25' : '#167A3D';
        box.innerHTML = '';
        (Array.isArray(text) ? text : [text]).forEach(function (t) {
            var d = document.createElement('div'); d.textContent = t; box.appendChild(d);
        });
        if (box === msg) {
            msg.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }
    function clearFlash() {
        [msg, attrMsg, varMsg].forEach(function (box) {
            if (box) box.style.display = 'none';
        });
    }

    // ── Guard terbit (keputusan desain): mencet Simpan dengan status
    // Terbit saat ada wajib kosong (berat, harga, dst) TIDAK boleh diam-diam
    // turun jadi draf — tangkap di sini sebelum submit: tandai field merah,
    // sebutkan apa yang kurang, scroll ke field pertamanya.
    function pfMark(el, on) {
        if (!el) return;
        el.style.outline = on ? '2px solid #9E2B25' : '';
        el.style.outlineOffset = on ? '1px' : '';
        if (on && !el.dataset.pfGuard) {
            el.dataset.pfGuard = '1';
            var clear = function () { pfMark(el, false); };
            el.addEventListener('input', clear);
            el.addEventListener('change', clear);
        }
    }
    var pfInvalids = [];
    function pfCheck(id, label, okFn) {
        var el = document.getElementById(id);
        if (!el || el.disabled) return;
        var ok = okFn ? okFn(el) : el.value.trim() !== '';
        if (!ok) { problems.push(label); pfInvalids.push(el); pfMark(el, true); }
    }
    var problems = [];
    function collectPublishProblems() {
        problems = [];
        pfInvalids = [];
        // Tabel varian ter-mount = produk ini variable (partial varian hanya
        // dirender untuk produk variable) — pembeda yang tak bisa dibohongi
        // dropdown tipe yang belum disimpan.
        var tabelVarian = document.getElementById('btn-save-variants') !== null;
        pfCheck('field-name', 'Nama produk');
        pfCheck('field-sku', 'SKU');
        pfCheck('field-game', 'Game');
        pfCheck('field-developer', 'Developer');
        pfCheck('field-store', 'Toko');
        if (typeSel.value === 'single' && !tabelVarian) {
            pfCheck('field-price-rmb', 'Harga jual (harus lebih dari 0)', function (el) { return parseFloat(el.value) > 0; });
            if (weightRequired) {
                pfCheck('field-weight-gram', 'Berat produk (gram)', function (el) { return parseFloat(el.value) > 0; });
            }
            pfCheck('field-availability', 'Stok masih kosong — ubah Ketersediaan atau isi stok varian', function (el) { return el.value !== 'kosong'; });
        } else {
            // Varian: harga & berat di tabel varian (disimpan terpisah lewat
            // "Simpan Varians"); dinilai dari baris DOM saat ini. Cek tabel,
            // BUKAN typeSel — produk variable yang dropdown-nya baru diganti
            // (belum Simpan) tidak boleh tiba-tiba diminta harga induk.
            var rows = variantsList ? variantsList.querySelectorAll('[data-variant-row]') : [];
            var kurang = 0, adaStok = false;
            rows.forEach(function (r) {
                var p = r.querySelector('[data-v-price]');
                var w = r.querySelector('[data-v-weight]');
                var a = r.querySelector('[data-v-avail]');
                if (!p && !w) return;
                if ((parseFloat(p && p.value) || 0) <= 0 || (parseFloat(w && w.value) || 0) <= 0) kurang++;
                if (a && a.value !== 'kosong') adaStok = true;
            });
            if (kurang > 0) {
                problems.push('Harga/berat varian belum lengkap (' + kurang + ' baris) — isi lalu tekan "Simpan Varians"');
            }
            if (!adaStok) {
                problems.push('Stok semua varian kosong');
            }
        }
        return problems;
    }
    form.addEventListener('submit', function (e) {
        // "Simpan Draf" menurunkan status ke draf lebih dulu (onclick) → draf
        // boleh belum lengkap, lewat tanpa cek.
        if (document.getElementById('input-status').value !== 'published') return;
        var missing = collectPublishProblems();
        if (!missing.length) return;
        e.preventDefault();
        flash('error', ['Produk belum dapat diterbitkan — lengkapi dulu:'].concat(
            missing.map(function (m) { return '\u2022 ' + m; })
 ));
        var first = pfInvalids[0];
        if (first) {
            first.scrollIntoView({ behavior: 'smooth', block: 'center' });
            try { first.focus({ preventScroll: true }); } catch (err) {}
        }
    });

    var tabs = document.querySelectorAll('[data-prod-tab]');
    var panels = document.querySelectorAll('[data-prod-panel]');

    function openTab(name) {
        tabs.forEach(function (t) { 
            var isActive = t.getAttribute('data-prod-tab') === name;
            t.classList.toggle('is-on', isActive);
            t.style.color = isActive ? '#26222f' : '#757575';
            t.style.fontWeight = isActive ? '600' : '500';
            t.style.borderBottomColor = isActive ? '#26222f' : 'transparent';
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
        return '<span class="pf-val" data-val style="display:inline-flex;align-items:center;gap:4px;border:1px solid #ddd;border-radius:9999px;padding:2px 6px;background:#F9FAFB;">'
            + '<input type="text" name="attributes[' + i + '][values][' + j + '][value]" style="border:none;background:transparent;font-size:13px;width:' + Math.max(60, text.length * 8) + 'px;">'
            + mod
            + '<button type="button" class="pf-val-x" data-remove-val style="border:none;background:none;color:#757575;cursor:pointer;font-size:16px;">&times;</button></span>';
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
            '<div class="pf-attr" data-attr="' + i + '" data-next="0" style="border:1px solid #ddd;border-radius:12px;margin-bottom:12px;background:#fff;">'
            + '<div style="display:flex;align-items:center;gap:12px;padding:12px 16px;border-bottom:1px solid #F9FAFB;background:#F9FAFB;">'
            + '<input type="text" name="attributes[' + i + '][name]" style="flex:1;border:1px solid #ddd;border-radius:8px;padding:8px 12px;font-size:14px;" placeholder="Nama atribut">'
            + '<button type="button" data-remove-attr style="border:1px solid #F3C4C4;background:#FFF5F5;color:#9E2B25;padding:6px 12px;border-radius:8px;font-size:12px;cursor:pointer;">Hapus</button>'
            + '</div>'
            + '<div style="padding:12px 16px;"><div class="pf-vals" style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">'
            + '<input type="text" class="pf-val-add" data-val-add placeholder="Tambah nilai, tekan Enter" style="border:1px dashed #ddd;border-radius: 8px;padding:6px 10px;font-size:13px;min-width:160px;">'
            + '</div></div></div>');
        var box = attrList.lastElementChild;
        box.querySelector('input[type="text"]').focus();
        updateHint();
    }

    document.getElementById('btn-add-attr').addEventListener('click', addAttribute);

    // ── Simpan Atribut (AJAX, ala WooCommerce): tanpa reload & tanpa flash "Produk berhasil dibuat". ──
    // Mode edit: POST office.products.attributes → swap daftar in-place.
    // Mode create: produk belum punya id → silent store (draft + atribut ikut), lalu pindah ke halaman edit.
    var saveAttrsUrl = '{{ $product->exists ? route('office.products.attributes', $product) : '' }}';
    var storeUrl = '{{ route('office.products.store') }}';
    var editUrlTemplate = "{{ route('office.products.edit', '__ID__') }}";
    var productExists = {{ $product->exists ? 'true' : 'false' }};

    function attributeFormData() {
        var fd = new FormData();
        form.querySelectorAll('[name^="attributes["]').forEach(function (el) {
            if (el.type === 'file') return;
            fd.append(el.name, el.value);
        });
        fd.append('attributes_present', '1');
        // Umpan pemilik 14 Des: ikutkan nilai Tipe Produk SAAT INI (dropdown bisa
        // sudah diganti Single→Variable tanpa Simpan global) — tanpa ini server
        // menolak membuat varian dan tab Varian tetap kosong sampai Simpan global.
        if (typeSel) fd.append('type', typeSel.value);
        return fd;
    }

    function showJsonErrors(e, target) {
        var list = e.list;
        if (!list && e && e.errors) {
            list = Object.values(e.errors).flat();
        }
        flash('error', list && list.length ? list : (e && e.message ? [e.message] : ['Gagal menyimpan. Coba lagi.']), target);
    }

    /**
     * "Simpan & Isi Varian": kirim atribut + isian tabel varian dalam satu
     * request. Tanpa ini, mengganti nilai atribut menghapus varian lama lalu
     * membuat baris kosong baru — harga/berat/SKU yang sudah diisi hilang.
     *
     * Isi #form-attributes-replace (input baris di partial varian) di-clone,
     * lalu elemen tab Atribut dipindah sementara ke elemen lepas supaya ikut
     * ter-clone (cloneNode tidak membawa input yang menempel via atribut `form`).
     */
    function replaceAttributesFormData(replaceForm) {
        var scope = document.getElementById('product-form-scope');
        var host = document.createElement('div');
        if (scope) host.appendChild(scope);

        var fd;
        try {
            fd = new FormData(replaceForm);
        } finally {
            if (host.firstChild) form.parentNode.insertBefore(host.firstChild, form.nextSibling);
        }

        attrList.querySelectorAll('[name^="attributes["]').forEach(function (el) {
            if (el.type === 'file') return;
            fd.append(el.name, el.value);
        });
        // Atribut yang ada SAAT form dimuat — server memakainya untuk membedakan
        // nilai yang tetap dipakai vs benar-benar diganti.
        fd.append('previous_attribute_ids', (replaceForm.getAttribute('data-attr-ids') || '').split(','));
        if (typeSel) fd.append('type', typeSel.value);

        return fd;
    }

    (function () {
        var replaceBtn = document.getElementById('btn-replace-attrs');
        var replaceForm = document.getElementById('form-attributes-replace');
        if (!replaceBtn || !replaceForm) return;

        replaceBtn.addEventListener('click', function () {
            clearFlash();

            if (!replaceBtn.getAttribute('data-url')) {
                flash('error', 'Simpan produk dulu — tombol ini butuh produk tersimpan.', 'attr');
                return;
            }

            var label = replaceBtn.textContent;
            replaceBtn.disabled = true;
            replaceBtn.textContent = 'Menyimpan…';
            var finish = function () { replaceBtn.disabled = false; replaceBtn.textContent = label; };

            fetch(replaceBtn.getAttribute('data-url'), {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: replaceAttributesFormData(replaceForm),
            }).then(function (res) {
                return res.json().then(function (data) { return { ok: res.ok, data: data }; });
            }).then(function (hasil) {
                var data = hasil.data;
                if (!hasil.ok || !data.success) throw { message: data.message, errors: data.errors };

                attrList.innerHTML = data.html;
                attrList.setAttribute('data-attr-count', String(data.attrCount));
                attrIndex = data.attrCount;
                attrsAtLoad = attributesFingerprint();
                replaceForm.setAttribute('data-attr-ids', (data.previousAttributeIds || []).join(','));
                updateHint();
                var attrHint = document.querySelector('[data-attr-hint]');
                if (data.attrCount > 0 && attrHint) attrHint.remove();

                if (data.variantsHtml) {
                    if (variantsList) {
                        refreshVariantsList(data.variantsHtml);
                        openTab('varian');
                    } else {
                        flash('success', data.message, 'attr');
                    }
                } else {
                    flash('success', data.message, 'attr');
                }
            }).catch(function (e) { showJsonErrors(e, 'attr'); }).finally(finish);
        });
    })();

    document.getElementById('btn-save-attrs').addEventListener('click', function () {
        clearFlash();
        var btn = this;
        var label = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Menyimpan…';

        var finish = function () { btn.disabled = false; btn.textContent = label; };

        if (productExists) {
            fetch(saveAttrsUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: attributeFormData(),
            }).then(function (res) { return res.json(); }).then(function (data) {
                if (!data.success) throw { message: data.message, errors: data.errors };
                attrList.innerHTML = data.html;
                attrList.setAttribute('data-attr-count', String(data.attrCount));
                attrIndex = data.attrCount;
                attrsAtLoad = attributesFingerprint();
                updateHint();
                // Atribut sudah ada isinya — panduan awal tidak relevan lagi.
                var attrHint = document.querySelector('[data-attr-hint]');
                if (data.attrCount > 0 && attrHint) attrHint.remove();
                // Keputusan desain: simpan atribut = varian ikut disesuaikan.
                // Lewat refreshVariantsList — bukan innerHTML mentah — supaya
                // tombol di tab Varian (Simpan Varians, Generate, Tambah Manual,
                // bulk bar) langsung ter-bind ulang dan HIDUP tanpa reload.
                if (data.variantsHtml) {
                    // Halaman mungkin dimuat saat produk belum ada / tipe belum
                    // variable — #variants-list & form simpan belum ada: bangun
                    // sendiri + pasang URL dari respons (umpan pemilik 14 Des).
                    if (!variantsList) {
                        var panel = document.querySelector('[data-prod-panel="varian"]');
                        if (panel) {
                            var old = panel.querySelector('#variants-list');
                            if (old) old.remove();
                            var wrap = document.createElement('div');
                            wrap.id = 'variants-list';
                            wrap.setAttribute('data-variant-count', '0');
                            panel.insertBefore(wrap, panel.firstChild);
                            variantsList = wrap;
                        }
                    }
                    if (data.urls) {
                        variantsTableUrl = data.urls.table;
                        if (saveVariantsForm) {
                            saveVariantsForm.setAttribute('action', data.urls.save);
                        } else {
                            var f = document.createElement('form');
                            f.id = 'form-variants-save';
                            f.method = 'POST';
                            f.enctype = 'multipart/form-data';
                            f.style.display = 'none';
                            f.setAttribute('action', data.urls.save);
                            f.innerHTML = '<input type="hidden" name="_token" value="' + csrf + '">';
                            document.body.appendChild(f);
                            saveVariantsForm = f;
                        }
                        saveVariantsUrl = data.urls.save;
                    }
                    refreshVariantsList(data.variantsHtml);
                    if (data.variant_count !== undefined && variantsList) {
                        variantsList.setAttribute('data-variant-count', String(data.variant_count));
                    }
                }
                var summary = data.variant_summary || {};
                var msg = 'Atribut tersimpan.';
                if (data.variant_count !== undefined) {
                    msg += ' Varian: ' + (summary.created || 0) + ' baru, ' + (summary.kept || 0) + ' tetap, ' + (summary.deleted || 0) + ' dihapus (total ' + data.variant_count + ').';
                }
                flash('success', msg, 'attr');
            }).catch(function (e) { showJsonErrors(e, 'attr'); }).finally(finish);
            return;
        }

        fetch(storeUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: new FormData(form),
        }).then(function (res) { return res.json(); }).then(function (data) {
            if (!data.success) throw { message: data.message, errors: data.errors };
            try { sessionStorage.setItem('pf-attr-msg', 'Produk draft dibuat & atribut tersimpan. Lanjut ke tab Varian untuk membuat variasi.'); } catch (e) {}
            window.location.href = editUrlTemplate.replace('__ID__', data.product_id) + '#atribut';
        }).catch(showJsonErrors).finally(finish);
    });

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

    // Fingerprint = semua input atribut, termasuk file & hidden (nama id nilai):
    // input file/hidden juga bisa berubah (foto/produk baru), jadi tidak boleh
    // dilewati — fingerprint yang terlalu sempit membuat isian dianggap "belum
    // berubah" padahal sudah.
    function attributesFingerprint() {
        var parts = [];
        form.querySelectorAll('[name^="attributes["]').forEach(function (el) {
            parts.push(el.name + '=' + (el.type === 'file' ? (el.files && el.files.length ? el.files[0].name : '') : (el.value || '')));
        });

        return parts.join('|');
    }
    var attrsAtLoad = attributesFingerprint();

    /**
     * Semua binding yang hidup di partial varian (#variants-list) — dipanggil
     * ulang tiap kali partial ditukar (Simpan Varians / navigasi halaman),
     * karena elemen lamanya ikut terganti.
     */
    function bindVariantsArea() {
        // Tambah variasi manual: buka baris kosong di bawah tabel.
        var newRow = document.getElementById('variant-new-row');
        var btnAddVariant = document.getElementById('btn-add-variant');
        var btnCancelVariant = document.getElementById('variant-new-cancel');

        // Tombol partial yang bergantung pada jumlah centang (Hapus Terpilih).
        // Checkbox-nya IKUT ditukar tiap partial dimuat ulang, jadi state
        // tombol harus dihitung ulang di sini — bukan hanya saat ada 'change'.
        var bulkDelete = document.getElementById('btn-bulk-delete-variants');
        if (bulkDelete && variantsList) {
            bulkDelete.disabled = !variantsList.querySelector('.variant-check:checked');
        }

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
        if (variantsList) {
            variantsList.querySelectorAll('[data-up-clear]').forEach(function (btn) {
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
        }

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
                // Cakupan = baris yang TERLIHAT di halaman pagination ini. Dulu
                // query document-wide: menerapkan ke halaman 2 bisa memutar isi
                // halaman lain. Baris di luar halaman ini tidak bisa disentuh.
                var rows = variantsList
                    ? Array.prototype.slice.call(variantsList.querySelectorAll('[data-variant-row]'))
                    : [];
                var picked = rows.filter(function (r) { return r.querySelector('.variant-check').checked; });
                if (picked.length) rows = picked;
                var action = bulkAction.value;
                if (action !== 'availability' && bulkValue.value === '') { flash('error', 'Isi nilai terlebih dahulu.', 'var'); return; }
                clearFlash();
                rows.forEach(function (r) {
                    if (action === 'price') r.querySelector('[data-v-price]').value = bulkValue.value;
                    if (action === 'discount') r.querySelector('[data-v-discount]').value = bulkValue.value;
                    if (action === 'weight') r.querySelector('[data-v-weight]').value = bulkValue.value;
                    if (action === 'availability') r.querySelector('[data-v-avail]').value = bulkAvail.value;
                });
                flash('success', 'Nilai diterapkan ke baris. Klik Simpan Varians untuk menyimpan.', 'var');
            });
        }
        var checkAll = document.getElementById('check-all-variants');
        if (checkAll) {
            checkAll.checked = false;
            checkAll.addEventListener('change', function () {
                document.querySelectorAll('.variant-check').forEach(function (c) { c.checked = checkAll.checked; });
                // 'change' tiap checkbox tidak terpicu saat di-set lewat JS —
                // sinkronkan tombol Hapus Terpilih di sini.
                var bulkDelete = document.getElementById('btn-bulk-delete-variants');
                if (bulkDelete) bulkDelete.disabled = !checkAll.checked;
            });
        }

        // Upload foto varian (hanya kotak yang belum di-init).
        if (variantsList) {
            variantsList.querySelectorAll('[data-up]').forEach(initUploadBox);
        }

        // Tombol Simpan Varians hidup di partial.
        bindSaveVariantsButton();
    }

    /** Tukar isi #variants-list dengan HTML partial baru, lalu bind ulang. */
    function refreshVariantsList(html) {
        if (!variantsList) return;
        variantsList.innerHTML = html;
        var vp = variantsList.querySelector('input[name="vpage"]');
        if (vp) variantsNavPage = parseInt(vp.value, 10) || 1;
        // Sinkronkan pagination untuk aksi yang full-reload (tambah varian manual).
        var newVp = document.querySelector('[data-new-variant-vpage]');
        if (newVp) newVp.value = String(variantsNavPage);
        bindVariantsArea();
        updateHint();
    }

    /** Tombol Simpan Varians: AJAX terpisah dari Simpan produk utama. */
    function bindSaveVariantsButton() {
        var btn = document.getElementById('btn-save-variants');
        if (!btn) return;
        btn.addEventListener('click', function () {
            clearFlash();
            var label = btn.textContent;
            btn.disabled = true;
            btn.textContent = 'Menyimpan…';

            fetch(saveVariantsUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: new FormData(saveVariantsForm),
            }).then(function (res) { return res.json(); }).then(function (data) {
                if (!data.success) throw { message: data.message, errors: data.errors };
                refreshVariantsList(data.html);
                if (data.variantCount !== undefined) variantsList.setAttribute('data-variant-count', String(data.variantCount));
                flash('success', data.message || 'Varians tersimpan.', 'var');
            }).catch(function (e) { showJsonErrors(e, 'var'); }).finally(function () {
                btn.disabled = false;
                btn.textContent = label;
            });
        });
    }

    // Navigasi halaman tabel varian (‹ › dan Tampilkan Semua) — delegated, selamat terhadap swap.
    document.addEventListener('click', function (e) {
        var nav = e.target.closest('[data-variants-nav]');
        if (!nav || !variantsList) return;
        e.preventDefault();
        nav.disabled = true;
        fetch(nav.getAttribute('data-variants-nav'), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (res) { if (!res.ok) throw new Error('HTTP ' + res.status); return res.text(); })
            .then(function (html) { refreshVariantsList(html); })
            .catch(function () { flash('error', ['Gagal memuat halaman varian.'], 'var'); })
            .finally(function () { nav.disabled = false; });
    });

    // Hapus varian (tunggal/semua) — AJAX DELETE, lalu partial dimuat ulang.
    // Konfirmasi pakai AppModal (bukan data-confirm di tombol): klik pertama
    // minta izin, klik "Ya" menjalankan fetch — jadi tak ada submit form yang
    // harus di-bypass dua interseptor.
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-variant-delete]');
        if (!btn) return;
        e.preventDefault();
        if (btn.disabled) return;
        btn.disabled = true;
        var message = btn.hasAttribute('data-confirm-message')
            ? btn.getAttribute('data-confirm-message')
            : (btn.textContent.trim() === 'Hapus'
                ? 'Hapus varian ini? Tindakan ini tidak bisa dibatalkan.'
                : 'Hapus SEMUA varian produk ini? Atribut & nilainya tetap ada.');
        window.AppModal.confirm(message, { danger: true, confirmText: 'Ya, Hapus' }).then(function (ok) {
            if (!ok) { btn.disabled = false; return; }
            fetch(btn.getAttribute('data-variant-delete'), {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: new URLSearchParams({ _method: 'DELETE', vpage: String(variantsNavPage) }),
            }).then(function (res) { return res.json(); }).then(function (data) {
                if (!data.success) throw { message: data.message };
                refreshVariantsList(data.html);
                flash('success', data.message || 'Varian dihapus.', 'var');
            }).catch(function (err) { showJsonErrors(err, 'var'); }).finally(function () {
                btn.disabled = false;
            });
        });
    });

    // Hapus varian terpilih (centang per baris) — aktif mengikuti jumlah centang,
    // AJAX POST daftar id, lalu partial dimuat ulang. Konfirmasi lewat AppModal.
    document.addEventListener('change', function (e) {
        if (!e.target.classList || !e.target.classList.contains('variant-check') || !variantsList) return;
        var bulk = document.getElementById('btn-bulk-delete-variants');
        if (bulk) bulk.disabled = !variantsList.querySelector('.variant-check:checked');
    });
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-bulk-delete]');
        if (!btn || !variantsList) return;
        e.preventDefault();
        if (btn.disabled) return;
        // Hanya baris yang TERLIHAT di halaman ini — sama dengan cakupan
        // Terapkan massal; centang di halaman lain tidak ikut terkirim.
        var ids = Array.prototype.map.call(variantsList.querySelectorAll('.variant-check:checked'), function (i) { return i.value; });
        if (!ids.length) { btn.disabled = true; return; }
        btn.disabled = true;
        window.AppModal.confirm('Hapus ' + ids.length + ' varian terpilih? Tindakan ini tidak bisa dibatalkan.',
            { danger: true, confirmText: 'Ya, Hapus' }).then(function (ok) {
            if (!ok) { btn.disabled = false; return; }
            var body = [['vpage', String(variantsNavPage)]];
            ids.forEach(function (id) { body.push(['ids[]', id]); });
            fetch(btn.getAttribute('data-bulk-delete'), {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: new URLSearchParams(body),
            }).then(function (res) { return res.json(); }).then(function (data) {
                if (!data.success) throw { message: data.message };
                refreshVariantsList(data.html);
                if (data.variantCount !== undefined) variantsList.setAttribute('data-variant-count', String(data.variantCount));
                flash('success', data.message || 'Varian dihapus.', 'var');
            }).catch(function (err) { showJsonErrors(err, 'var'); }).finally(function () {
                btn.disabled = !variantsList.querySelector('.variant-check:checked');
            });
        });
    });

    form.addEventListener('submit', function () {
        // Validasi diserahkan ke backend. Kesiapan publish (foto/stok/harga/berat)
        // ditangani publishBlockedReason() -> status diturunkan ke draft + flash warning.
        clearFlash();
    });

    bindVariantsArea();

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

    /**
     * Init satu kotak upload (foto produk/varian/deskripsi). Dipakai render awal
     * dan ulang untuk partial varian yang baru ditukar (marker data-up-init).
     */
    function initUploadBox(box) {
        if (box.getAttribute('data-up-init')) return;
        box.setAttribute('data-up-init', '1');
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
            nameElUp.innerHTML = '<button type="button" data-up-cancel style="border:none;background:none;padding:0;color:#9E2B25;cursor:pointer;text-decoration:underline;font-size:11px;">Batal</button>';
            nameElUp.hidden = false;
            nameElUp.querySelector('[data-up-cancel]').addEventListener('click', reset);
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

        if (removeBox) {
            removeBox.addEventListener('change', function () { 
                frame.style.opacity = removeBox.checked ? '0.4' : '1';
            });
        }
    }
    document.querySelectorAll('[data-up]').forEach(initUploadBox);

    applyType();

    try {
        // Pesan hasil simpan-atribut mode create (redirect ke edit#atribut tanpa flash "berhasil dibuat").
        // Keputusan desain: pesan ini milik tab Atribut, bukan notif global. Redirect selalu
        // membawa #atribut, jadi panel tab terbuka di bawah dan kotak pesan tab terlihat.
        var attrMsgText = sessionStorage.getItem('pf-attr-msg');
        if (attrMsgText) {
            sessionStorage.removeItem('pf-attr-msg');
            if (window.location.hash === '#atribut' && typeSel.value === 'variable') {
                flash('success', attrMsgText, 'attr');
                window.__pfScrollAttrMsg = true;
            } else {
                flash('success', attrMsgText);
            }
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

    // Pesan hasil create diarahkan setelah panel atribut benar-benar terbuka
    // (scrollIntoView tidak bekerja di elemen dalam panel yang masih hidden).
    if (window.__pfScrollAttrMsg) {
        window.__pfScrollAttrMsg = false;
        attrMsg.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
})();
</script>
@endsection