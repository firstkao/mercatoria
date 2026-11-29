@extends('admin.layouts.admin')

@section('title', 'Desain Dokumen')

@section('content')
<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    <div style="margin-bottom:24px;">
        <h1 style="margin:0; font-size:24px; font-weight:700; color:#26222f;">Desain Dokumen</h1>
        <p style="margin:4px 0 0; font-size:14px; color:#757575;">Atur tampilan invoice & packing list. Ubah di kiri, lihat hasilnya langsung di kanan.</p>
    </div>

    <form method="POST" action="{{ route('office.document-design.update') }}" enctype="multipart/form-data">
        @csrf
        <div style="display:grid; grid-template-columns: 360px 1fr; gap:24px; align-items:start;">
            
            {{-- Kiri: Kontrol --}}
            <div style="display:flex; flex-direction:column; gap:16px;">
                
                {{-- Brand --}}
                <div style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; padding:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                    <p style="margin:0 0 16px; font-size:13px; font-weight:600; color:#26222f;">Brand</p>
                    <div style="display:flex; flex-direction:column; gap:16px;">
                        <div>
                            <label for="brand_name" style="display:block; font-size:13px; font-weight:500; color:#555; margin-bottom:6px;">Nama toko</label>
                            <input type="text" id="brand_name" name="brand_name" value="{{ $design['doc_brand_name'] }}" required maxlength="60"
                                   style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                        </div>
                        
                        <div>
                            <label style="display:block; font-size:13px; font-weight:500; color:#555; margin-bottom:6px;">Logo (opsional)</label>
                            <div data-up data-label-new="Pilih Logo" data-label-change="Ganti Logo">
                                <div class="pf-up-frame" data-up-frame style="width:96px; aspect-ratio:1; border:1px dashed #ddd; border-radius:12px; display:flex; align-items:center; justify-content:center; background:#F9FAFB; color:#757575; text-align:center; font-size:12px;">
                                    @if($logoDataUri)
                                        <img src="{{ $logoDataUri }}" style="max-width:100%; max-height:100%; object-fit:contain;">
                                    @else
                                        <span>Belum ada logo<br>Seret &amp; lepas di sini</span>
                                    @endif
                                </div>
                                <label style="display:block; margin-top:10px; width:96px; border:1px solid #ddd; background:#fff; padding:8px; border-radius:8px; font-size:13px; text-align:center; cursor:pointer;">
                                    <span data-up-label>Pilih Logo</span>
                                    <input type="file" id="logo_input" name="logo" accept=".jpg,.jpeg,.png,.webp" data-up-input hidden>
                                </label>
                                <p data-up-err hidden style="margin:6px 0 0; max-width:96px; font-size:12px; color:#9E2B25;"></p>
                                <p style="margin:6px 0 0; max-width:220px; font-size:12px; color:#757575;">JPG, PNG, atau WebP · maks 2 MB · kosongkan = pakai nama toko</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Warna Aksen --}}
                <div style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; padding:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                    <p style="margin:0 0 16px; font-size:13px; font-weight:600; color:#26222f;">Warna Aksen</p>
                    <div style="display:flex; flex-wrap:wrap; gap:8px;" id="accent_group">
                        @foreach ($accents as $hex => $label)
                            <label style="display:flex; cursor:pointer; align-items:center; gap:6px; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:13px; color:#555;">
                                <input type="radio" name="accent_color" value="{{ $hex }}" class="accent-radio" @checked($design['doc_accent_color'] === $hex) style="accent-color:#26222f;">
                                <span style="display:inline-block; width:14px; height:14px; border-radius:50%; background:{{ $hex }}; border:1px solid rgba(0,0,0,0.1);"></span>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Kontak --}}
                <div style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; padding:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                    <p style="margin:0 0 16px; font-size:13px; font-weight:600; color:#26222f;">Kontak</p>
                    <div style="display:flex; flex-direction:column; gap:16px;">
                        <div>
                            <label for="email_cs" style="display:block; font-size:13px; font-weight:500; color:#555; margin-bottom:6px;">Email CS</label>
                            <input type="text" id="email_cs" name="email_cs" value="{{ $design['doc_email_cs'] }}" maxlength="100"
                                   style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                        </div>
                        <div>
                            <label for="whatsapp" style="display:block; font-size:13px; font-weight:500; color:#555; margin-bottom:6px;">Nomor WhatsApp</label>
                            <input type="text" id="whatsapp" name="whatsapp" value="{{ $design['doc_whatsapp'] }}" maxlength="30" placeholder="08xxxxxxxxxx"
                                   style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                        </div>
                    </div>
                </div>

                {{-- Teks --}}
                <div style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; padding:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                    <p style="margin:0 0 16px; font-size:13px; font-weight:600; color:#26222f;">Teks</p>
                    <div style="display:flex; flex-direction:column; gap:16px;">
                        <div>
                            <label for="invoice_tagline" style="display:block; font-size:13px; font-weight:500; color:#555; margin-bottom:6px;">Tagline header</label>
                            <input type="text" id="invoice_tagline" name="invoice_tagline" value="{{ $design['doc_invoice_tagline'] }}" maxlength="120"
                                   style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                        </div>
                        <div>
                            <label for="footer_text" style="display:block; font-size:13px; font-weight:500; color:#555; margin-bottom:6px;">Teks footer</label>
                            <textarea id="footer_text" name="footer_text" rows="3" maxlength="300"
                                      style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box; resize:vertical;">{{ $design['doc_footer_text'] }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- Kanal Sosial --}}
                <div style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; padding:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                    <p style="margin:0 0 16px; font-size:13px; font-weight:600; color:#26222f;">Kanal Sosial</p>
                    <p style="margin:-6px 0 12px; font-size:12px; color:#757575;">Tampil di footer invoice. Kosongkan untuk menyembunyikan.</p>
                    <div style="display:flex; flex-direction:column; gap:12px;">
                        <div>
                            <label for="social_ig" style="display:block; font-size:13px; font-weight:500; color:#555; margin-bottom:6px;">Instagram</label>
                            <input type="text" id="social_ig" name="social_ig" value="{{ $design['doc_social_ig'] }}" maxlength="60" placeholder="@mercatoria_id"
                                   style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                        </div>
                        <div>
                            <label for="social_threads" style="display:block; font-size:13px; font-weight:500; color:#555; margin-bottom:6px;">Threads</label>
                            <input type="text" id="social_threads" name="social_threads" value="{{ $design['doc_social_threads'] }}" maxlength="60" placeholder="@mercatoria_id"
                                   style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                        </div>
                        <div>
                            <label for="social_x" style="display:block; font-size:13px; font-weight:500; color:#555; margin-bottom:6px;">X / Twitter</label>
                            <input type="text" id="social_x" name="social_x" value="{{ $design['doc_social_x'] }}" maxlength="60" placeholder="@mercatoria_id2"
                                   style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                        </div>
                        <div>
                            <label for="social_fb" style="display:block; font-size:13px; font-weight:500; color:#555; margin-bottom:6px;">Facebook</label>
                            <input type="text" id="social_fb" name="social_fb" value="{{ $design['doc_social_fb'] }}" maxlength="60" placeholder="Mercatoria"
                                   style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                        </div>
                    </div>
                </div>

                {{-- Watermark --}}
                <div style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; padding:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                    <p style="margin:0 0 16px; font-size:13px; font-weight:600; color:#26222f;">Watermark</p>
                    <div style="display:flex; flex-direction:column; gap:12px;">
                        <label style="display:flex; align-items:center; gap:8px; font-size:14px; color:#555; cursor:pointer;">
                            <input type="checkbox" id="watermark_enabled" name="watermark_enabled" value="1" @checked($watermarkEnabled) style="accent-color:#26222f; width:16px; height:16px;"> 
                            Tampilkan watermark
                        </label>
                        <input type="text" id="watermark_text" name="watermark_text" value="{{ $design['doc_watermark_text'] }}" maxlength="60"
                               style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; box-sizing:border-box;">
                    </div>
                </div>

                <button type="submit" style="width:100%; background:#26222f; color:#fff; border:none; border-radius:8px; padding:12px; font-size:14px; font-weight:600; cursor:pointer;">
                    Simpan Desain
                </button>
            </div>

            {{-- Kanan: Preview --}}
            <div style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; padding:24px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                <p style="margin:0 0 16px; font-size:13px; font-weight:600; color:#26222f;">Preview Invoice</p>
                <div style="background:#F9FAFB; padding:24px; border-radius:12px; display:flex; justify-content:center;">
                    <div style="width:100%; max-width:620px; background:#fff; box-shadow:0 4px 12px rgba(0,0,0,0.08); aspect-ratio:210/297; max-height:760px; padding:0 0 20px; overflow:hidden; font-size:11px; color:#333; position:relative;">
                        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; height:5px;">
                            <div style="background:#202585;"></div><div style="background:#635EE2;"></div><div style="background:#67CCF7;"></div>
                        </div>

                        <div id="pv_watermark" style="position:absolute; top:50%; left:50%; transform:translate(-50%,-50%) rotate(-30deg); font-size:58px; font-weight:700; letter-spacing:8px; color:#000; opacity:0.05; pointer-events:none; display:none; white-space:nowrap;">MERCATORIA</div>

                        <div style="padding:20px 28px 0;">
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px;">
                                <div>
                                    <img id="pv_logo" src="{{ $logoDataUri }}" alt="" style="display: {{ $logoDataUri ? 'block' : 'none' }}; max-height:44px;">
                                    <div id="pv_brand" style="font-size:17px; font-weight:800; letter-spacing:2.5px; color:#202585;">MERCATORIA</div>
                                    <div id="pv_meta" style="margin-top:6px; color:#757575; line-height:1.6; font-size:9.5px;">mercatoria.id · CS: info@mercatoria.id</div>
                                </div>
                                <div style="text-align:right;">
                                    <span id="pv_stamp" style="display:inline-block; border:2px solid #059669; color:#059669; background:#ECFDF5; padding:3px 10px; font-size:9px; font-weight:800; letter-spacing:2.5px; text-transform:uppercase; transform:rotate(-5deg); border-radius:2px;">LUNAS</span>
                                    <div style="font-size:19px; font-weight:800; text-transform:uppercase; color:#202585; margin-top:6px;">Invoice / Receipt</div>
                                    <div id="pv_no" style="margin-top:5px; font-size:10px; color:#555;">Invoice No. <span class="mono">INV-MER-0001</span></div>
                                </div>
                            </div>

                            <div style="display:flex; justify-content:space-between; margin-top:14px; gap:16px;">
                                <div>
                                    <div style="font-size:8.5px; font-weight:700; text-transform:uppercase; letter-spacing:1.2px; color:#9aa1ab;">Billed To</div>
                                    <div style="font-size:12px; font-weight:700; color:#26222f; margin-top:2px;">Nama Pembeli</div>
                                    <div style="font-size:9.5px; color:#757575; margin-top:2px;">pembeli@example.com</div>
                                </div>
                                <div style="background:#F8FAFC; border:1px solid #E2E8F0; border-radius:8px; padding:10px 12px; width:46%; font-size:9.5px;">
                                    <div style="font-size:8.5px; font-weight:700; text-transform:uppercase; letter-spacing:1.2px; color:#9aa1ab; margin-bottom:4px;">Payment &amp; Fulfillment</div>
                                    <div style="display:flex; justify-content:space-between;"><span style="color:#757575;">Metode</span><span style="font-weight:700; color:#26222f;">QRIS</span></div>
                                    <div style="display:flex; justify-content:space-between;"><span style="color:#757575;">Skema</span><span style="font-weight:700; color:#202585;">PENUH</span></div>
                                    <div style="display:flex; justify-content:space-between;"><span style="color:#757575;">Platform</span><span style="font-weight:700; color:#26222f;">Web</span></div>
                                </div>
                            </div>

                            <table style="width:100%; border-collapse:collapse; margin-top:14px;">
                                <thead>
                                    <tr>
                                        <th id="pv_th1" style="text-align:left; padding:5px 6px; border-bottom:1px solid #e5e7eb; font-size:9px; letter-spacing:0.9px; text-transform:uppercase; color:#9aa1ab;">Item &amp; IP</th>
                                        <th style="text-align:left; padding:5px 6px; border-bottom:1px solid #e5e7eb; font-size:9px; letter-spacing:0.9px; text-transform:uppercase; color:#9aa1ab;">Varian</th>
                                        <th style="text-align:center; padding:5px 6px; border-bottom:1px solid #e5e7eb; font-size:9px; letter-spacing:0.9px; text-transform:uppercase; color:#9aa1ab;">Qty</th>
                                        <th style="text-align:right; padding:5px 6px; border-bottom:1px solid #e5e7eb; font-size:9px; letter-spacing:0.9px; text-transform:uppercase; color:#9aa1ab;">Harga</th>
                                        <th style="text-align:right; padding:5px 6px; border-bottom:1px solid #e5e7eb; font-size:9px; letter-spacing:0.9px; text-transform:uppercase; color:#9aa1ab;">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td style="padding:7px 6px; border-bottom:1px solid #f0f0f0;"><span style="font-weight:700; color:#26222f;">Contoh Produk Merchandise</span></td>
                                        <td style="padding:7px 6px; border-bottom:1px solid #f0f0f0; color:#757575; font-size:9.5px;">Standar</td>
                                        <td style="padding:7px 6px; border-bottom:1px solid #f0f0f0; text-align:center;">1</td>
                                        <td style="padding:7px 6px; border-bottom:1px solid #f0f0f0; text-align:right;">Rp255.000</td>
                                        <td style="padding:7px 6px; border-bottom:1px solid #f0f0f0; text-align:right; font-weight:700; color:#26222f;">Rp255.000</td>
                                    </tr>
                                </tbody>
                            </table>

                            <div style="display:flex; justify-content:space-between; margin-top:14px; gap:16px;">
                                <div style="flex:1;"></div>
                                <div style="width:48%;">
                                    <div style="display:flex; justify-content:space-between; padding:3px 0; font-size:10.5px;">Subtotal<span>Rp255.000</span></div>
                                    <div id="pv_grandcard" style="background:#EEF1FB; border:1px solid #DBE2F8; border-radius:8px; padding:10px 12px; margin-top:6px;">
                                        <div id="pv_grand" style="display:flex; justify-content:space-between; font-weight:800; font-size:13px; color:#202585;">Total<span>Rp255.000</span></div>
                                        <div style="display:flex; justify-content:space-between; font-size:10.5px; margin-top:4px;">Tagihan Web<span style="font-weight:700;">Rp255.000</span></div>
                                    </div>
                                </div>
                            </div>

                            <div id="pv_footer" style="margin-top:18px; padding-top:8px; border-top:1px solid #eee; color:#757575; font-size:9px;">Terima kasih telah berbelanja di Mercatoria.</div>
                            <div style="display:flex; justify-content:space-between; margin-top:6px; font-size:9px; color:#757575;">
                                <span id="pv_tagline">Invoice = Bukti Pembayaran</span>
                                <span id="pv_socials"><strong style="color:#202585;">IG</strong> @mercatoria_id</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <script>
        // ===== Kotak upload logo (selaras form produk) — daftar SEBELUM listener preview live =====
        (function () {
            var OK_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
            var MAX_BYTES = 2 * 1024 * 1024;
            function fmtSize(n) { return n >= 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB'; }

            document.querySelectorAll('[data-up]').forEach(function (box) {
                var input = box.querySelector('[data-up-input]');
                var frame = box.querySelector('[data-up-frame]');
                var errEl = box.querySelector('[data-up-err]');
                var label = box.querySelector('[data-up-label]');
                var labelNew = box.getAttribute('data-label-new') || 'Pilih Logo';
                var labelChange = box.getAttribute('data-label-change') || labelNew;
                var hadImage = box.getAttribute('data-has-image') === '1';
                var original = frame.innerHTML;
                var objUrl = null;

                function showError(text) { errEl.textContent = text; errEl.hidden = false; }

                function reset() {
                    input.value = '';
                    if (objUrl) { URL.revokeObjectURL(objUrl); objUrl = null; }
                    frame.innerHTML = original;
                    if (errEl) errEl.hidden = true;
                    if (label) label.textContent = hadImage ? labelChange : labelNew;
                }

                function choose(file) {
                    if (errEl) errEl.hidden = true;
                    if (!file) { reset(); return; }
                    if (OK_TYPES.indexOf(file.type) === -1) { reset(); showError('Format harus JPG, PNG, atau WebP.'); return; }
                    if (file.size > MAX_BYTES) { reset(); showError('Ukuran file ' + fmtSize(file.size) + ' melebihi batas 2 MB.'); return; }
                    if (objUrl) URL.revokeObjectURL(objUrl);
                    objUrl = URL.createObjectURL(file);
                    frame.innerHTML = '';
                    var img = document.createElement('img');
                    img.src = objUrl;
                    img.alt = '';
                    img.style.maxWidth = '100%';
                    img.style.maxHeight = '100%';
                    img.style.objectFit = 'contain';
                    frame.appendChild(img);
                    if (label) label.textContent = labelChange;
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
            });
        })();
    </script>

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
            var socIg = document.getElementById('social_ig');
            var socThreads = document.getElementById('social_threads');
            var socX = document.getElementById('social_x');
            var socFb = document.getElementById('social_fb');

            var pvBrand = document.getElementById('pv_brand');
            var pvLogo = document.getElementById('pv_logo');
            var pvMeta = document.getElementById('pv_meta');
            var pvGrand = document.getElementById('pv_grand');
            var pvFooter = document.getElementById('pv_footer');
            var pvWm = document.getElementById('pv_watermark');
            var pvTh1 = document.getElementById('pv_th1');
            var pvSocials = document.getElementById('pv_socials');
            var pvTagline = document.getElementById('pv_tagline');

            function accent() {
                var r = document.querySelector('.accent-radio:checked');
                return r ? r.value : '#202585';
            }
            function contactLine() {
                var parts = ['mercatoria.id'];
                if (email.value.trim()) parts.push(email.value.trim());
                if (wa.value.trim()) parts.push('WA ' + wa.value.trim());
                return parts.join(' · ');
            }
            function socialLine() {
                var parts = [];
                if (socIg.value.trim()) parts.push('<strong style="color:' + accent() + '">IG</strong> ' + socIg.value.trim());
                if (socThreads.value.trim()) parts.push('<strong style="color:' + accent() + '">Threads</strong> ' + socThreads.value.trim());
                if (socX.value.trim()) parts.push('<strong style="color:' + accent() + '">X</strong> ' + socX.value.trim());
                if (socFb.value.trim()) parts.push('<strong style="color:' + accent() + '">FB</strong> ' + socFb.value.trim());
                return parts.join(' &nbsp;·&nbsp; ') || '&nbsp;';
            }
            function apply() {
                var a = accent();
                pvBrand.style.color = a;
                pvBrand.textContent = brand.value.trim() || 'MERCATORIA';
                pvMeta.innerHTML = contactLine();
                pvGrand.style.color = a;
                pvFooter.textContent = footer.value.trim() || ' ';
                pvTagline.textContent = tagline.value.trim() || ' ';
                pvSocials.innerHTML = socialLine();
                if (wmOn.checked && wmText.value.trim()) {
                    pvWm.textContent = wmText.value.trim();
                    pvWm.style.display = '';
                } else {
                    pvWm.style.display = 'none';
                }
            }

            [brand, email, wa, tagline, footer, wmOn, wmText, socIg, socThreads, socX, socFb].forEach(function (el) {
                el.addEventListener('input', apply);
                el.addEventListener('change', apply);
            });
            document.querySelectorAll('.accent-radio').forEach(function (r) { r.addEventListener('change', apply); });

            // Preview live invoice: frame upload sudah ditangani widget data-up di atas.
            logoInput.addEventListener('change', function () {
                if (this.files && this.files.length) {
                    pvLogo.src = URL.createObjectURL(this.files[0]);
                    pvLogo.style.display = 'block';
                    pvBrand.style.display = 'none';
                } else {
                    pvLogo.style.display = 'none';
                    pvBrand.style.display = '';
                }
            });

            apply();
        })();
    </script>
</div>
@endsection