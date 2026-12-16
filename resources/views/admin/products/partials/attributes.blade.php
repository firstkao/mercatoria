{{-- Daftar atribut produk (baris). Dipakai form produk & endpoint AJAX simpan-atribut --}}
{{-- (office.products.attributes) supaya panel bisa di-swap tanpa reload halaman. --}}
@if ($product->exists)
    @foreach ($product->attributes as $i => $attr)
        <div class="pf-attr" data-attr="{{ $i }}" data-next="{{ $attr->values->count() }}"
             style="border:1px solid #ddd; border-radius:12px; margin-bottom:12px; background:#fff;">
            <div style="display:flex; align-items:center; gap:12px; padding:12px 16px; border-bottom:1px solid #F9FAFB; background:#F9FAFB;">
                <input type="text" name="attributes[{{ $i }}][name]" value="{{ $attr->name }}"
                       style="flex:1; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px;">
                <input type="hidden" name="attributes[{{ $i }}][id]" value="{{ $attr->id }}">
                <button type="button" data-remove-attr
                        style="border:1px solid #F3C4C4; background:#FFF5F5; color:#9E2B25; padding:6px 12px; border-radius:8px; font-size:12px; cursor:pointer;">
                    Hapus
                </button>
            </div>
            <div style="padding:12px 16px;">
                <div class="pf-vals" style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
                    @foreach ($attr->values->reverse() as $j => $val)
                        <span class="pf-val" data-val style="display:inline-flex; align-items:center; gap:4px; border:1px solid #ddd; border-radius:9999px; padding:2px 6px; background:#F9FAFB;">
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
                            <button type="button" class="pf-val-x" data-remove-val style="border:none; background:none; color:#757575; cursor:pointer; font-size:16px;">&times;</button>
                        </span>
                    @endforeach
                    <input type="text" class="pf-val-add" data-val-add placeholder="Tambah nilai, tekan Enter"
                           style="border:1px dashed #ddd; border-radius:8px; padding:6px 10px; font-size:13px; min-width:160px;">
                </div>
            </div>
        </div>
    @endforeach
@endif
