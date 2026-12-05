{{-- Modal Kirim Gift --}}
<div x-data="{ open: false, type: 'koin' }" style="display:inline-block;">
    <button type="button" @click="open = true" 
            style="background:#fff; border:1px solid #ddd; color:#555; border-radius:9999px; padding:6px 14px; font-size:12px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:6px; white-space:nowrap;"
            onmouseover="this.style.borderColor='#26222f'; this.style.color='#26222f';"
            onmouseout="this.style.borderColor='#ddd'; this.style.color='#555';">
        <i class="bi bi-gift"></i> Kirim Gift
    </button>

    <div x-show="open" x-cloak 
         style="position:fixed; inset:0; z-index:50; display:flex; align-items:center; justify-content:center; background:rgba(0,0,0,0.5); padding:16px;"
         @keydown.escape.window="open = false">
        
        <form method="POST" action="{{ route('office.users.gift', $user->id) }}" @click.outside="open = false"
              style="width:100%; max-width:440px; max-height:90vh; overflow-y:auto; background:#fff; border:1px solid #ddd; border-radius:16px; padding:24px; box-shadow:0 20px 25px -5px rgba(0,0,0,0.1);">
            @csrf
            
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                <h3 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Kirim Gift</h3>
                <button type="button" @click="open = false" style="background:none; border:none; color:#757575; font-size:24px; cursor:pointer; line-height:1;">&times;</button>
            </div>

            <p style="margin:0 0 20px; font-size:13px; color:#757575;">Kirim hadiah ke <strong style="color:#26222f;">{{ $user->name }}</strong></p>
            
            <div style="display:flex; flex-direction:column; gap:16px;">
                <div>
                    <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Tipe Gift</label>
                    <select name="type" x-model="type" 
                            style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; color:#26222f; background:#fff; box-sizing:border-box;">
                        <option value="koin">Koin</option>
                        <option value="voucher">Voucher</option>
                        <option value="gift_box">Gift Box Fisik</option>
                    </select>
                </div>

                <div x-show="type === 'koin'">
                    <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Nominal Koin</label>
                    <input type="number" name="coin_amount" min="1" placeholder="Contoh: 500" 
                           style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; color:#26222f; box-sizing:border-box;">
                </div>

                <div x-show="type === 'voucher'">
                    <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Pilih Voucher</label>
                    <select name="voucher_id" 
                            style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; color:#26222f; background:#fff; box-sizing:border-box;">
                        <option value="">— Pilih voucher —</option>
                        @foreach ($vouchers as $voucher)
                            <option value="{{ $voucher->id }}">{{ $voucher->code }} — {{ format_rp($voucher->nominal) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Catatan (Opsional)</label>
                    <textarea name="note" rows="3" maxlength="500" placeholder="Tulis pesan untuk pelanggan..." 
                              style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; color:#26222f; box-sizing:border-box; resize:vertical;"></textarea>
                </div>

                <div style="background:#F9FAFB; border:1px solid #F9FAFB; border-radius:12px; padding:12px;">
                    <p style="margin:0; font-size:12px; color:#757575;">
                        <i class="bi bi-info-circle" style="margin-right:4px;"></i>
                        Notifikasi bell dan email otomatis dikirim ke pelanggan.
                    </p>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:4px;">
                    <button type="button" @click="open = false" 
                            style="background:#fff; border:1px solid #ddd; color:#555; border-radius:9999px; padding:10px 18px; font-size:14px; font-weight:600; cursor:pointer;">
                        Batal
                    </button>
                    <button type="submit" 
                            style="background:#26222f; border:none; color:#fff; border-radius:9999px; padding:10px 20px; font-size:14px; font-weight:600; cursor:pointer;">
                        Kirim
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>