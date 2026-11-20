@extends('admin.layouts.admin')

@section('title', 'Desain Dokumen')

@section('content')
<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- Header --}}
    <div style="margin-bottom:24px;">
        <h1 style="margin:0; font-size:24px; font-weight:700; color:#111827;">Desain Dokumen</h1>
        <p style="margin:4px 0 0; font-size:14px; color:#6B7280;">Atur tampilan invoice & packing list. Ubah di kiri, lihat hasilnya langsung di kanan.</p>
    </div>

    <form method="POST" action="{{ route('office.document-design.update') }}" enctype="multipart/form-data">
        @csrf
        <div style="display:grid; grid-template-columns: 340px 1fr; gap:24px; align-items:start;">
            
            {{-- ═══ KIRI: Kontrol ═══ --}}
            <div>
                {{-- Card Brand --}}
                <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; padding:20px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                    <p style="margin:0 0 16px; font-size:11px; font-weight:700; color:#6B7280; text-transform:uppercase; letter-spacing:0.05em; border-bottom:1px solid #F3F4F6; padding-bottom:12px;">Brand</p>
                    <div style="display:flex; flex-direction:column; gap:16px;">
                        <div>
                            <label for="brand_name" style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Nama toko</label>
                            <input type="text" id="brand_name" name="brand_name" value="{{ $design['doc_brand_name'] }}" required maxlength="60"
                                   style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:10px 12px; font-size:14px; color:#111827; outline:none; box-sizing:border-box;">
                        </div>
                        
                        {{-- Upload Logo Section --}}
                        <div>
                            <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Logo (opsional)</label>
                            
                            <div style="display:flex; align-items:center; gap:12px;">
                                <!-- Kotak Preview Kecil -->
                                <div id="logo-preview-box" style="width:48px; height:48px; border-radius:8px; border:1px dashed #D1D5DB; display:flex; align-items:center; justify-content:center; overflow:hidden; background:#F9FAFB;">
                                    @if($logoDataUri)
                                        <img src="{{ $logoDataUri }}" style="max-width:100%; max-height:100%; object-fit:contain;">
                                    @else
                                        <i class="bi bi-image" style="color:#9CA3AF; font-size:18px;"></i>
                                    @endif
                                </div>

                                <!-- Input File Tersembunyi & Label Tombol -->
                                <input type="file" id="logo_input" name="logo" accept=".jpg,.jpeg,.png,.webp" style="display:none;">
                                
                                <label for="logo_input" 
                                       style="display:inline-flex; align-items:center; gap:8px; background:#fff; border:1px solid #E5E7EB; color:#374151; border-radius:8px; padding:10px 16px; font-size:13px; font-weight:600; cursor:pointer; transition:all 0.15s;"
                                       onmouseover="this.style.borderColor='#4F46E5'; this.style.color='#4F46E5'; this.style.background='#F5F3FF';" 
                                       onmouseout="this.style.borderColor='#E5E7EB'; this.style.color='#374151'; this.style.background='#fff';">
                                    <i class="bi bi-upload"></i> Pilih Logo
                                </label>
                            </div>
                            
                            <p style="margin:8px 0 0; font-size:11px; color:#9CA3AF;">Kosongkan = pakai nama toko sebagai teks. JPG/PNG/WebP, maks 2 MB.</p>
                        </div>
                    </div>
                </div>

                {{-- Card Warna Aksen --}}
                <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; padding:20px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                    <p style="margin:0 0 16px; font-size:11px; font-weight:700; color:#6B7280; text-transform:uppercase; letter-spacing:0.05em; border-bottom:1px solid #F3F4F6; padding-bottom:12px;">Warna Aksen</p>
                    <div style="display:flex; flex-wrap:wrap; gap:8px;" id="accent_group">
                        @foreach ($accents as $hex => $label)
                            <label style="display:flex; cursor:pointer; align-items:center; gap:6px; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:13px; color:#374151; transition:all 0.15s;" onmouseover="this.style.borderColor='#4F46E5'" onmouseout="this.style.borderColor='#E5E7EB'">
                                <input type="radio" name="accent_color" value="{{ $hex }}" class="accent-radio" @checked($design['doc_accent_color'] === $hex) style="accent-color:#4F46E5;">
                                <span style="display:inline-block; width:14px; height:14px; border-radius:50%; border:1px solid rgba(0,0,0,0.1); background:{{ $hex }}"></span>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Card Kontak --}}
                <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; padding:20px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                    <p style="margin:0 0 16px; font-size:11px; font-weight:700; color:#6B7280; text-transform:uppercase; letter-spacing:0.05em; border-bottom:1px solid #F3F4F6; padding-bottom:12px;">Kontak</p>
                    <div style="display:flex; flex-direction:column; gap:16px;">
                        <div>
                            <label for="email_cs" style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Email CS</label>
                            <input type="text" id="email_cs" name="email_cs" value="{{ $design['doc_email_cs'] }}" maxlength="100"
                                   style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:10px 12px; font-size:14px; color:#111827; outline:none; box-sizing:border-box;">
                        </div>
                        <div>
                            <label for="whatsapp" style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Nomor WhatsApp</label>
                            <input type="text" id="whatsapp" name="whatsapp" value="{{ $design['doc_whatsapp'] }}" maxlength="30" placeholder="08xxxxxxxxxx"
                                   style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:10px 12px; font-size:14px; color:#111827; outline:none; box-sizing:border-box;">
                        </div>
                    </div>
                </div>

                {{-- Card Teks --}}
                <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; padding:20px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                    <p style="margin:0 0 16px; font-size:11px; font-weight:700; color:#6B7280; text-transform:uppercase; letter-spacing:0.05em; border-bottom:1px solid #F3F4F6; padding-bottom:12px;">Teks</p>
                    <div style="display:flex; flex-direction:column; gap:16px;">
                        <div>
                            <label for="invoice_tagline" style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Tagline header</label>
                            <input type="text" id="invoice_tagline" name="invoice_tagline" value="{{ $design['doc_invoice_tagline'] }}" maxlength="120"
                                   style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:10px 12px; font-size:14px; color:#111827; outline:none; box-sizing:border-box;">
                        </div>
                        <div>
                            <label for="footer_text" style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Teks footer</label>
                            <textarea id="footer_text" name="footer_text" rows="3" maxlength="300"
                                      style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:10px 12px; font-size:14px; color:#111827; outline:none; box-sizing:border-box; resize:vertical;">{{ $design['doc_footer_text'] }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- Card Watermark --}}
                <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; padding:20px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                    <p style="margin:0 0 16px; font-size:11px; font-weight:700; color:#6B7280; text-transform:uppercase; letter-spacing:0.05em; border-bottom:1px solid #F3F4F6; padding-bottom:12px;">Watermark</p>
                    <div style="display:flex; flex-direction:column; gap:16px;">
                        <label style="display:flex; align-items:center; gap:8px; font-size:14px; color:#374151; cursor:pointer;">
                            <input type="checkbox" id="watermark_enabled" name="watermark_enabled" value="1" @checked($watermarkEnabled) style="accent-color:#4F46E5; width:16px; height:16px;"> Tampilkan watermark
                        </label>
                        <input type="text" id="watermark_text" name="watermark_text" value="{{ $design['doc_watermark_text'] }}" maxlength="60"
                               style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:10px 12px; font-size:14px; color:#111827; outline:none; box-sizing:border-box;">
                    </div>
                </div>

                <button type="submit" style="width:100%; background:#4F46E5; color:#fff; border:none; border-radius:8px; padding:12px 24px; font-size:14px; font-weight:600; cursor:pointer; transition:background 0.2s;" onmouseover="this.style.background='#4338CA'" onmouseout="this.style.background='#4F46E5'">
                    SIMPAN DESAIN
                </button>
            </div>

            {{-- ═══ KANAN: Preview Live ═══ --}}
            <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; padding:24px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                <p style="margin:0 0 16px; font-size:11px; font-weight:700; color:#6B7280; text-transform:uppercase; letter-spacing:0.05em;">Preview Invoice</p>
                <div style="background:#F3F4F6; padding:24px; border-radius:12px; display:flex; justify-content:center;">
                    <div style="width:100%; max-width:620px; background:#fff; box-shadow:0 4px 6px -1px rgba(0,0,0,0.1); aspect-ratio:210/297; max-height:760px; padding:32px 36px; overflow:hidden; font-size:11px; color:#333; position:relative;">
                        <div id="pv_watermark" style="position:absolute; top:50%; left:50%; transform:translate(-50%,-50%) rotate(-30deg); font-size:64px; font-weight:700; letter-spacing:6px; color:#000; opacity:0.05; pointer-events:none; display:none; white-space:nowrap;">MERCATORIA</div>
                        
                        <div id="pv_header" style="border-bottom:2px solid #141B22; padding-bottom:12px;">
                            <div id="pv_brand" style="font-size:20px; font-weight:800; letter-spacing:2px; color:#141B22;">MERCATORIA</div>
                            <img id="pv_logo" src="{{ $logoDataUri }}" alt="" style="display: {{ $logoDataUri ? 'block' : 'none' }}; max-height:40px;">
                            <div id="pv_meta" style="margin-top:6px; color:#555; line-height:1.5; font-size:11px;">mercatoria.id · CS: info@mercatoria.id<br>Invoice = Bukti Pembayaran</div>
                        </div>
                        
                        <div style="margin-top:16px;">
                            <div style="font-size:14px; font-weight:700; color:#141B22;">Invoice</div>
                            <div style="font-size:13px; font-weight:700; letter-spacing:1px;">MER-ABCD-0001</div>
                            <div style="margin-top:4px; color:#555;">Tanggal: 12/11/2026 10:30<br>Pembeli: Nama Pembeli</div>
                        </div>
                        
                        <table style="width:100%; border-collapse:collapse; margin-top:16px;">
                            <thead>
                                <tr>
                                    <th id="pv_th1" style="text-align:left; padding:6px 8px; border:1px solid #e5e7eb; font-size:10px; text-transform:uppercase; letter-spacing:0.05em; background:#f9fafb;">Item</th>
                                    <th style="text-align:left; padding:6px 8px; border:1px solid #e5e7eb; font-size:10px; background:#f9fafb;">Qty</th>
                                    <th style="text-align:left; padding:6px 8px; border:1px solid #e5e7eb; font-size:10px; background:#f9fafb;">Harga</th>
                                    <th style="text-align:left; padding:6px 8px; border:1px solid #e5e7eb; font-size:10px; background:#f9fafb;">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td style="padding:8px; border:1px solid #e5e7eb;">Contoh Produk Merchandise</td>
                                    <td style="padding:8px; border:1px solid #e5e7eb;">1</td>
                                    <td style="padding:8px; border:1px solid #e5e7eb;">Rp255.000</td>
                                    <td style="padding:8px; border:1px solid #e5e7eb;">Rp255.000</td>
                                </tr>
                            </tbody>
                        </table>
                        
                        <div style="margin-top:16px; width:50%; margin-left:auto;">
                            <div style="display:flex; justify-content:space-between; padding:4px 0; font-size:11px;">Subtotal<span>Rp255.000</span></div>
                            <div id="pv_grand" style="display:flex; justify-content:space-between; padding:6px 0; border-top:2px solid #141B22; font-weight:700; color:#141B22; font-size:12px;">Total<span>Rp255.000</span></div>
                        </div>
                        
                        <div id="pv_footer" style="margin-top:24px; padding-top:8px; border-top:1px solid #e5e7eb; color:#888; font-size:9px;">Terima kasih telah berbelanja di Mercatoria.</div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <script>
        (function () {
            var brand = document.getElementById('brand_name');
            var logoInput = document.getElementById('logo_input');
            var email = document.getElementById('email_cs');
            var wa = document.getElementById('whatsapp');
            var tagline = document.getElementById('invoice_tagline');
            var footer = document.getElementById('footer_text');
            var wmOn = document.getElementById('watermark_enabled');
            var wmText = document.getElementById('watermark_text');

            var pvBrand = document.getElementById('pv_brand');
            var pvLogo = document.getElementById('pv_logo');
            var pvMeta = document.getElementById('pv_meta');
            var pvHeader = document.getElementById('pv_header');
            var pvGrand = document.getElementById('pv_grand');
            var pvFooter = document.getElementById('pv_footer');
            var pvWm = document.getElementById('pv_watermark');
            var pvTh1 = document.getElementById('pv_th1');

            function accent() {
                var r = document.querySelector('.accent-radio:checked');
                return r ? r.value : '#141B22';
            }
            function contactLine() {
                var parts = ['mercatoria.id'];
                if (email.value.trim()) parts.push('CS: ' + email.value.trim());
                if (wa.value.trim()) parts.push('WA: ' + wa.value.trim());
                return parts.join(' · ') + '<br>' + (tagline.value.trim() || '&nbsp;');
            }
            function apply() {
                var a = accent();
                pvHeader.style.borderColor = a;
                pvBrand.style.color = a;
                pvBrand.textContent = brand.value.trim() || 'MERCATORIA';
                pvMeta.innerHTML = contactLine();
                pvGrand.style.borderColor = a;
                pvGrand.style.color = a;
                pvTh1.style.color = a;
                pvFooter.textContent = footer.value.trim() || ' ';
                if (wmOn.checked && wmText.value.trim()) {
                    pvWm.textContent = wmText.value.trim();
                    pvWm.style.display = '';
                } else {
                    pvWm.style.display = 'none';
                }
            }

            [brand, email, wa, tagline, footer, wmOn, wmText].forEach(function (el) {
                el.addEventListener('input', apply);
                el.addEventListener('change', apply);
            });
            document.querySelectorAll('.accent-radio').forEach(function (r) { r.addEventListener('change', apply); });

            // Update Logo Preview
            logoInput.addEventListener('change', function () {
                var previewBox = document.getElementById('logo-preview-box');
                
                if (this.files && this.files.length) {
                    var fileUrl = URL.createObjectURL(this.files[0]);
                    
                    // Update preview besar di kanan
                    pvLogo.src = fileUrl;
                    pvLogo.style.display = 'block';
                    pvBrand.style.display = 'none';
                    
                    // Update kotak preview kecil di kiri
                    if (previewBox) {
                        previewBox.innerHTML = '<img src="' + fileUrl + '" style="max-width:100%; max-height:100%; object-fit:contain;">';
                    }
                } else {
                    pvLogo.style.display = 'none';
                    pvBrand.style.display = '';
                    if (previewBox) {
                        previewBox.innerHTML = '<i class="bi bi-image" style="color:#9CA3AF; font-size:18px;"></i>';
                    }
                }
            });

            apply();
        })();
    </script>
</div>
@endsection