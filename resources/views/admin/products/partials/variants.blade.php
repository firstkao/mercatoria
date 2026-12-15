{{-- Partial tabel varian: render awal + AJAX (navigasi halaman & Simpan Varians).
     Input baris milik form-attributes-replace (form di luar form produk) supaya
     TIDAK ikut terkirim saat Simpan produk utama ditekan, tapi tetap terkirim —
     bersama isian tab Atribut — ketika admin menekan "Simpan & Terapkan".
     Ini yang membuat penggantian nilai atribut tidak membuang harga/berat/SKU. --}}
@php
    // Sumber tunggal pagination: dipanggil dari form (tanpa data) atau dari
    // controller (AJAX Simpan Varians) — keduanya hasil HTML konsisten.
    $variantPerPage = \App\Http\Controllers\Admin\ProductController::VARIANTS_PER_PAGE;
    $variantTotal = $product->variants()->count();
    $variantShowAll = request()->boolean('vall') || $variantTotal <= $variantPerPage;
    $maxPage = max(1, (int) ceil($variantTotal / $variantPerPage));
    $variantPage = min(max(1, (int) request()->query('vpage', '1')), $maxPage);
    $variantRows = $product->variants()
        ->with('attributeValues.attribute')
        ->reorder('id', 'asc')
        ->when(! $variantShowAll, fn ($q) => $q->forPage($variantPage, $variantPerPage))
        ->get();
    $hasVariants = $variantTotal > 0;
@endphp

<div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:16px; flex-wrap:wrap; gap:12px;">
    <div>
        <p style="margin:0; font-size:15px; font-weight:600; color:#26222f;">Variasi ({{ $variantTotal }})</p>
    </div>
    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
        <button type="button" id="btn-save-variants"
                style="background:#26222f; color:#fff; border:none; padding:8px 16px; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer;">
            Simpan Varians
        </button>
        <button type="button" id="btn-add-variant"
                style="border:1px solid #ddd; background:#fff; padding:8px 14px; border-radius:8px; font-size:13px; cursor:pointer;">
            Tambah Manual
        </button>
        @if ($hasVariants)
            {{-- Tanpa data-confirm di sini: JS menampilkan modal konfirmasi sendiri
                 (aksi AJAX, bukan submit form). Dengan atribut itu klik akan
                 ditelan interseptor modal deklaratif dan fetch tak pernah jalan. --}}
            <button type="button" id="btn-bulk-delete-variants" data-bulk-delete="{{ route('office.products.variants.bulk-delete', $product) }}"
                    disabled title="Centang varian dulu"
                    style="border:1px solid #F3C4C4; background:#FFF5F5; color:#9E2B25; padding:8px 14px; border-radius:8px; font-size:13px; cursor:pointer;">
                Hapus Terpilih
            </button>
            <button type="button" data-variant-delete="{{ route('office.products.variants.destroy-all', $product) }}"
                    style="border:1px solid #F3C4C4; background:#FFF5F5; color:#9E2B25; padding:8px 14px; border-radius:8px; font-size:13px; cursor:pointer;">
                Hapus Semua Varian
            </button>
        @endif
    </div>
</div>
@if (! $hasVariants)
    {{-- Panduan membuat varian pertama — cukup saat tabel masih kosong. --}}
    <p id="gen-hint" style="margin:0 0 12px; font-size:12px; color:#757575;"></p>
@endif

@if ($hasVariants)
    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px; margin-bottom:16px; padding:12px; background:#F9FAFB; border:1px solid #F9FAFB; border-radius:12px;">
        <select id="bulk-action" style="border:1px solid #ddd; border-radius:8px; padding:6px 10px; font-size:13px;">
            <option value="price">Set Harga RMB</option>
            <option value="discount">Set Diskon (RMB)</option>
            <option value="weight">Set Berat (gram)</option>
            <option value="availability">Set Ketersediaan</option>
        </select>
        <input type="number" step="0.01" min="0" id="bulk-value" placeholder="Nilai"
               style="border:1px solid #ddd; border-radius:8px; padding:6px 10px; font-size:13px; width:120px;">
        <select id="bulk-avail" hidden style="border:1px solid #ddd; border-radius:8px; padding:6px 10px; font-size:13px;">
            <option value="tersedia">Tersedia</option>
            <option value="kosong">Kosong</option>
        </select>
        <button type="button" id="btn-bulk" style="border:1px solid #ddd; background:#fff; padding:6px 12px; border-radius:8px; font-size:13px; cursor:pointer;">
            Terapkan
        </button>
    </div>
@else
    <div style="padding:24px 20px; margin-bottom:12px; text-align:center; color:#757575; border:1px dashed #ddd; border-radius:12px;">
        <p style="margin:0;">Belum ada variasi.</p>
        <p style="margin:6px 0 0; font-size:13px;">Simpan atribut di tab Atribut, lalu klik <b>Buat Variasi Otomatis</b> — atau tambah satu variasi manual.</p>
    </div>
@endif

<div style="overflow-x:auto;">
        <table style="width:100%; font-size:13px; border-collapse:collapse;">
            <thead>
                <tr style="background:#F9FAFB;">
                    <th style="padding:10px 8px; width:32px;"><input type="checkbox" id="check-all-variants"></th>
                    <th style="padding:10px 8px; text-align:left; font-weight:500; color:#757575;">Varian</th>
                    <th style="padding:10px 8px; text-align:left; font-weight:500; color:#757575;">SKU</th>
                    <th style="padding:10px 8px; text-align:left; font-weight:500; color:#757575;">Harga RMB <span style="color:#9E2B25;">*</span></th>
                    <th style="padding:10px 8px; text-align:left; font-weight:500; color:#757575;">Diskon (RMB)</th>
                    <th style="padding:10px 8px; text-align:left; font-weight:500; color:#757575;">Berat <span style="color:#9E2B25;">*</span></th>
                    <th style="padding:10px 8px; text-align:left; font-weight:500; color:#757575;">Stok</th>
                    <th style="padding:10px 8px; text-align:left; font-weight:500; color:#757575;">Foto</th>
                    <th style="padding:10px 8px; text-align:left; font-weight:500; color:#757575;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($variantRows as $variant)
                    <tr data-variant-row style="border-bottom:1px solid #F9FAFB;">
                        <td style="padding:10px 8px;"><input type="checkbox" class="variant-check" value="{{ $variant->id }}"></td>
                        {{-- Salinan nilai untuk "Simpan & Terapkan": form-variants-save hanya
                             mengirim baris yang SUDAH ada, sedangkan penggantian atribut
                             membuat ulang baris — isiannya harus ikut terkirim. --}}
                        <input type="hidden" form="form-attributes-replace" name="rows[{{ $variant->id }}][sku]" value="{{ $variant->sku }}" data-replace-mirror="sku">
                        <input type="hidden" form="form-attributes-replace" name="rows[{{ $variant->id }}][price_rmb]" value="{{ (float) $variant->price_rmb > 0 ? $variant->price_rmb : '' }}" data-replace-mirror="price_rmb">
                        <input type="hidden" form="form-attributes-replace" name="rows[{{ $variant->id }}][weight_gram]" value="{{ $variant->weight_gram }}" data-replace-mirror="weight_gram">
                        <input type="hidden" form="form-attributes-replace" name="rows[{{ $variant->id }}][availability]" value="{{ $variant->availability }}" data-replace-mirror="availability">
                        <input type="hidden" form="form-attributes-replace" name="rows[{{ $variant->id }}][attr]" value="{{ $variant->attributeValues->pluck('id')->sort()->values()->all() ? json_encode($variant->attributeValues->mapWithKeys(fn ($av) => [(string) $av->id => $av->value])->all()) : '' }}">
                        <td style="padding:10px 8px;">
                            <div style="font-weight:500; color:#26222f;">{{ $variant->name }}</div>
                            <div style="font-size:12px; color:#757575; margin-top:2px;">
                                {{ $variant->attributeLabel() ?? 'Varian manual (tanpa atribut)' }}
                            </div>
                        </td>
                        <td style="padding:10px 8px;">
                            @php $vSkuError = $errors->first('variants.'.$variant->id.'.sku'); @endphp
                            <input type="text" form="form-attributes-replace" name="rows[{{ $variant->id }}][sku]" value="{{ $variant->sku }}"
                                   placeholder="{{ $product->sku }}" data-v-sku
                                   style="width:130px; border:1px solid {{ $vSkuError ? '#9E2B25' : '#ddd' }}; border-radius:8px; padding:6px 8px; font-size:12px;">
                            @if ($vSkuError)
                                <p style="margin:4px 0 0; font-size:11px; color:#9E2B25;">{{ $vSkuError }}</p>
                            @endif
                        </td>
                        @php $vPrice = $variant->price_rmb; $vWeight = $variant->weight_gram; @endphp
                        <td style="padding:10px 8px;">
                            @php $vPriceError = $errors->first('variants.'.$variant->id.'.price_rmb'); @endphp
                            <input type="number" step="0.01" min="0" form="form-attributes-replace" name="rows[{{ $variant->id }}][price_rmb]"
                                   value="{{ (float) $vPrice > 0 ? format_rmb($vPrice) : '' }}" data-v-price
                                   style="width:110px; border:1px solid {{ $vPriceError ? '#9E2B25' : '#ddd' }}; border-radius:8px; padding:6px 8px; font-size:13px;">
                            @if ($vPriceError)
                                <p style="margin:4px 0 0; font-size:11px; color:#9E2B25;">{{ $vPriceError }}</p>
                            @endif
                        </td>
                        <td style="padding:10px 8px;">
                            @php $vDiscountError = $errors->first('variants.'.$variant->id.'.discount_amount'); @endphp
                            <input type="number" step="0.01" min="0" form="form-attributes-replace" name="rows[{{ $variant->id }}][discount_amount]"
                                   value="{{ $variant->discount_amount !== null ? format_rmb($variant->discount_amount) : '' }}" data-v-discount
                                   placeholder="0"
                                   style="width:100px; border:1px solid {{ $vDiscountError ? '#9E2B25' : '#ddd' }}; border-radius:8px; padding:6px 8px; font-size:13px;">
                            @if ($vDiscountError)
                                <p style="margin:4px 0 0; font-size:11px; color:#9E2B25;">{{ $vDiscountError }}</p>
                            @endif
                        </td>
                        <td style="padding:10px 8px;">
                            @php $vWeightError = $errors->first('variants.'.$variant->id.'.weight_gram'); @endphp
                            <input type="number" min="1" form="form-attributes-replace" name="rows[{{ $variant->id }}][weight_gram]"
                                   value="{{ (int) $vWeight > 0 ? $vWeight : '' }}" data-v-weight
                                   style="width:100px; border:1px solid {{ $vWeightError ? '#9E2B25' : '#ddd' }}; border-radius:8px; padding:6px 8px; font-size:13px;">
                            @if ($vWeightError)
                                <p style="margin:4px 0 0; font-size:11px; color:#9E2B25;">{{ $vWeightError }}</p>
                            @endif
                        </td>
                        <td style="padding:10px 8px;">
                            <select name="rows[{{ $variant->id }}][availability]" form="form-attributes-replace" data-v-avail
                                    style="border:1px solid #ddd; border-radius:8px; padding:6px 8px; font-size:13px;">
                                <option value="tersedia" @selected($variant->availability === 'tersedia')>Tersedia</option>
                                <option value="kosong" @selected($variant->availability === 'kosong')>Kosong</option>
                            </select>
                        </td>
                        <td style="padding:10px 8px;">
                            <div data-up data-has-image="{{ $variant->image_path ? '1' : '0' }}"
                                 data-label-new="Pilih" data-label-change="Ganti"
                                 style="position:relative; width:64px;">
                                <div class="pf-up-frame is-square" data-up-frame
                                     style="width:64px; height:64px; border:1px dashed #ddd; border-radius:10px; display:flex; align-items:center; justify-content:center; background:#F9FAFB; color:#757575; overflow:hidden; text-align:center;">
                                    @if ($variant->image_path)
                                        <img src="{{ asset('storage/'.$variant->image_path) }}" alt=""
                                             style="width:100%; height:100%; object-fit:cover;">
                                    @else
                                        <span style="font-size:10px; line-height:1.2;">+ Foto</span>
                                    @endif
                                </div>
                                <label style="display:block; margin-top:4px; border:1px solid #ddd; background:#fff; padding:3px 4px; border-radius:8px; font-size:10px; text-align:center; cursor:pointer;">
                                    <span data-up-label>{{ $variant->image_path ? 'Ganti' : 'Pilih' }}</span>
                                    <input type="file" form="form-attributes-replace" name="rows[{{ $variant->id }}][image]" accept=".jpg,.jpeg,.png,.webp"
                                           class="pf-up-input" data-up-input>
                                </label>
                                <p class="pf-up-name" data-up-name hidden style="margin:4px 0 0; font-size:10px; color:#555; word-break:break-all;"></p>
                                <p class="pf-up-err" data-up-err hidden style="margin:4px 0 0; font-size:10px; color:#9E2B25;"></p>
                                @if ($variant->image_path)
                                    <input type="checkbox" form="form-attributes-replace" name="rows[{{ $variant->id }}][remove_image]" value="1" data-up-remove hidden>
                                    <button type="button" data-up-clear title="Hapus foto varian ini"
                                            style="position:absolute; top:-6px; right:-6px; width:18px; height:18px; border-radius:9999px; border:1px solid #F3C4C4; background:#FFF5F5; color:#9E2B25; font-size:12px; line-height:1; cursor:pointer;">&times;</button>
                                @endif
                            </div>
                        </td>
                        <td style="padding:10px 8px;">
                            {{-- Konfirmasi ditangani JS (AppModal), bukan data-confirm — lihat nota tombol Hapus Terpilih. --}}
                            <button type="button" data-variant-delete="{{ route('office.products.variants.destroy', ['product' => $product, 'variant' => $variant]) }}"
                                    style="border:1px solid #F3C4C4; background:#FFF5F5; color:#9E2B25; padding:6px 10px; border-radius:8px; font-size:12px; cursor:pointer;">
                                Hapus
                            </button>
                        </td>
                    </tr>
                @endforeach
                {{-- Baris tambah variasi manual (tersembunyi, dibuka tombol Tambah Manual). --}}
                <tr id="variant-new-row" hidden style="border-bottom:1px solid #F9FAFB; background:#F9FAFB;">
                    <td style="padding:10px 8px;"></td>
                    <td style="padding:10px 8px;">
                        <input type="text" name="name" form="form-variant-new" placeholder="Nama variasi" required
                               style="width:130px; border:1px solid #ddd; border-radius:8px; padding:6px 8px; font-size:12px;">
                    </td>
                    <td style="padding:10px 8px;">
                        <input type="text" name="sku" form="form-variant-new" placeholder="{{ $product->sku }}"
                               style="width:120px; border:1px solid #ddd; border-radius:8px; padding:6px 8px; font-size:12px;">
                    </td>
                    <td style="padding:10px 8px;">
                        <input type="number" step="0.01" min="0" name="price_rmb" form="form-variant-new" placeholder="Harga" required
                               style="width:100px; border:1px solid #ddd; border-radius:8px; padding:6px 8px; font-size:13px;">
                    </td>
                    <td style="padding:10px 8px;">
                        <input type="number" step="0.01" min="0" name="discount_amount" form="form-variant-new" placeholder="0"
                               style="width:90px; border:1px solid #ddd; border-radius:8px; padding:6px 8px; font-size:13px;">
                    </td>
                    <td style="padding:10px 8px;">
                        <input type="number" min="1" name="weight_gram" form="form-variant-new" placeholder="gram" required
                               style="width:90px; border:1px solid #ddd; border-radius:8px; padding:6px 8px; font-size:13px;">
                    </td>
                    <td style="padding:10px 8px;">
                        <select name="availability" form="form-variant-new"
                                style="border:1px solid #ddd; border-radius:8px; padding:6px 8px; font-size:12px;">
                            <option value="tersedia">Tersedia</option>
                            <option value="kosong">Kosong</option>
                        </select>
                    </td>
                    <td style="padding:10px 8px;">
                        <div data-up data-label-new="Pilih" data-label-change="Ganti" style="width:64px;">
                            <div class="pf-up-frame is-square" data-up-frame style="width:64px; height:64px; border:1px dashed #ddd; border-radius:10px; display:flex; align-items:center; justify-content:center; background:#F9FAFB; color:#757575; overflow:hidden; text-align:center;">
                                <span style="font-size:10px; line-height:1.2;">+ Foto</span>
                            </div>
                            <label style="display:block; margin-top:4px; border:1px solid #ddd; background:#fff; padding:3px 4px; border-radius:8px; font-size:10px; text-align:center; cursor:pointer;">
                                <span data-up-label>Pilih</span>
                                <input type="file" form="form-variant-new" name="image" accept=".jpg,.jpeg,.png,.webp" class="pf-up-input" data-up-input>
                            </label>
                            <p class="pf-up-name" data-up-name hidden style="margin:4px 0 0; font-size:10px; color:#555; word-break:break-all;"></p>
                            <p class="pf-up-err" data-up-err hidden style="margin:4px 0 0; font-size:10px; color:#9E2B25;"></p>
                        </div>
                    </td>
                    <td style="padding:10px 8px; white-space:nowrap;">
                        <button type="submit" form="form-variant-new"
                                style="background:#26222f; color:#fff; border:none; padding:6px 10px; border-radius:8px; font-size:12px; cursor:pointer;">
                            Simpan
                        </button>
                        <button type="button" id="variant-new-cancel"
                                style="border:1px solid #ddd; background:#fff; padding:6px 10px; border-radius:8px; font-size:12px; cursor:pointer;">
                            Batal
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>
</div>

@if ($hasVariants)
    {{-- Pagination ala WooCommerce: info jumlah + halaman bernomor.
         Mode "tampilkan semua" gak ada lagi di UI — dengan varian 50+,
         render & aksi massal di semua baris sekaligus berisiko; server
         tetap menghormati ?vall=1 untuk kebutuhan khusus. --}}
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-top:14px; padding-top:12px; border-top:1px solid #F9FAFB;">
        <input type="hidden" form="form-variants-save" name="vpage" value="{{ $variantPage }}">
        @php
            $from = ($variantPage - 1) * $variantPerPage + 1;
            $to = min($variantTotal, $variantPage * $variantPerPage);
            $paged = $maxPage > 1 && ! $variantShowAll;
            // Halaman bernomor: selalu 1 & halaman terakhir, plus jendela ±2
            // di sekitar halaman aktif — sisanya jadi ellipsis.
            $pageList = $paged
                ? collect(range(1, $maxPage))
                    ->filter(fn ($i) => $i === 1 || $i === $maxPage || abs($i - $variantPage) <= 2)
                    ->values()
                : collect();
        @endphp
        <span style="font-size:12px; color:#757575;">
            @if ($variantShowAll)
                Menampilkan {{ $variantTotal }} varian
            @else
                Menampilkan {{ $from }}–{{ $to }} dari {{ $variantTotal }} varian
            @endif
        </span>
        @if ($paged)
            <div style="display:flex; align-items:center; gap:4px;">
                @if ($variantPage > 1)
                    <button type="button" data-variants-nav="{{ route('office.products.variants-table', ['product' => $product, 'vpage' => 1]) }}"
                            aria-label="Halaman pertama"
                            style="border:1px solid #ddd; background:#fff; padding:6px 10px; border-radius:8px; font-size:12px; cursor:pointer; min-width:30px;">&laquo;</button>
                    <button type="button" data-variants-nav="{{ route('office.products.variants-table', ['product' => $product, 'vpage' => $variantPage - 1]) }}"
                            aria-label="Halaman sebelumnya"
                            style="border:1px solid #ddd; background:#fff; padding:6px 10px; border-radius:8px; font-size:12px; cursor:pointer; min-width:30px;">&lsaquo;</button>
                @endif
                @foreach ($pageList as $i)
                    @if (! $loop->first && $i - $pageList[$loop->index - 1] > 1)
                        <span style="font-size:12px; color:#757575; padding:0 2px;">…</span>
                    @endif
                    @if ($i === $variantPage)
                        <span aria-current="page"
                              style="display:inline-block; min-width:30px; text-align:center; border:1px solid #26222f; background:#26222f; color:#fff; padding:6px 10px; border-radius:8px; font-size:12px; font-weight:600;">{{ $i }}</span>
                    @else
                        <button type="button" data-variants-nav="{{ route('office.products.variants-table', ['product' => $product, 'vpage' => $i]) }}"
                                style="border:1px solid #ddd; background:#fff; color:#555; padding:6px 10px; border-radius:8px; font-size:12px; cursor:pointer; min-width:30px;">{{ $i }}</button>
                    @endif
                @endforeach
                @if ($variantPage < $maxPage)
                    <button type="button" data-variants-nav="{{ route('office.products.variants-table', ['product' => $product, 'vpage' => $variantPage + 1]) }}"
                            aria-label="Halaman berikutnya"
                            style="border:1px solid #ddd; background:#fff; padding:6px 10px; border-radius:8px; font-size:12px; cursor:pointer; min-width:30px;">&rsaquo;</button>
                    <button type="button" data-variants-nav="{{ route('office.products.variants-table', ['product' => $product, 'vpage' => $maxPage]) }}"
                            aria-label="Halaman terakhir"
                            style="border:1px solid #ddd; background:#fff; padding:6px 10px; border-radius:8px; font-size:12px; cursor:pointer; min-width:30px;">&raquo;</button>
                @endif
            </div>
        @endif
    </div>
@endif
