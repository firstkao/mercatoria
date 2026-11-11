@extends('admin.layouts.admin')

@section('title', 'Desain Dokumen')

@section('content')
    <p class="font-mono text-[10px] uppercase tracking-[0.22em] text-ink/45">Pengaturan</p>
    <h1 class="mt-2 font-display text-[1.5rem] font-semibold text-ink">Desain Dokumen</h1>
    <p class="mt-1 text-sm text-ink/55">Atur tampilan invoice &amp; packing list. Ubah di kiri, lihat hasilnya langsung di kanan.</p>

    <form method="POST" action="{{ route('office.document-design.update') }}" enctype="multipart/form-data" class="mt-6">
        @csrf
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-[340px_1fr]">
            {{-- ═══ KIRI: Kontrol ═══ --}}
            <div class="space-y-4">
                <div class="rounded-xl border border-rule bg-white p-4">
                    <p class="font-mono text-[10px] font-medium uppercase tracking-[0.16em] text-ink/60">Brand</p>
                    <div class="mt-3 space-y-3">
                        <div>
                            <label class="text-xs text-ink/70" for="brand_name">Nama toko</label>
                            <input type="text" id="brand_name" name="brand_name" value="{{ $design['doc_brand_name'] }}" required maxlength="60"
                                   class="mt-1 w-full rounded-lg border border-rule px-5 py-4 text-sm text-ink">
                        </div>
                        <div>
                            <label class="text-xs text-ink/70">Logo (opsional)</label>
                            <input type="file" id="logo_input" name="logo" accept=".jpg,.jpeg,.png,.webp"
                                   class="mt-1 block w-full rounded-lg border border-rule px-5 py-4 text-xs text-ink">
                            <p class="mt-1 text-[11px] text-ink/40">Kosongkan = pakai nama toko sebagai teks. JPG/PNG/WebP, maks 2 MB.</p>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-rule bg-white p-4">
                    <p class="font-mono text-[10px] font-medium uppercase tracking-[0.16em] text-ink/60">Warna Aksen</p>
                    <div class="mt-3 flex flex-wrap gap-2" id="accent_group">
                        @foreach ($accents as $hex => $label)
                            <label class="flex cursor-pointer items-center gap-1.5 rounded-lg border border-rule px-2.5 py-1.5 text-xs text-ink/70 hover:border-ink">
                                <input type="radio" name="accent_color" value="{{ $hex }}" class="accent-radio" @checked($design['doc_accent_color'] === $hex)>
                                <span class="inline-block h-4 w-4 rounded-full border border-black/10" style="background:{{ $hex }}"></span>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="rounded-xl border border-rule bg-white p-4">
                    <p class="font-mono text-[10px] font-medium uppercase tracking-[0.16em] text-ink/60">Kontak</p>
                    <div class="mt-3 space-y-3">
                        <div>
                            <label class="text-xs text-ink/70" for="email_cs">Email CS</label>
                            <input type="text" id="email_cs" name="email_cs" value="{{ $design['doc_email_cs'] }}" maxlength="100"
                                   class="mt-1 w-full rounded-lg border border-rule px-5 py-4 text-sm text-ink">
                        </div>
                        <div>
                            <label class="text-xs text-ink/70" for="whatsapp">Nomor WhatsApp</label>
                            <input type="text" id="whatsapp" name="whatsapp" value="{{ $design['doc_whatsapp'] }}" maxlength="30" placeholder="08xxxxxxxxxx"
                                   class="mt-1 w-full rounded-lg border border-rule px-5 py-4 text-sm text-ink">
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-rule bg-white p-4">
                    <p class="font-mono text-[10px] font-medium uppercase tracking-[0.16em] text-ink/60">Teks</p>
                    <div class="mt-3 space-y-3">
                        <div>
                            <label class="text-xs text-ink/70" for="invoice_tagline">Tagline header</label>
                            <input type="text" id="invoice_tagline" name="invoice_tagline" value="{{ $design['doc_invoice_tagline'] }}" maxlength="120"
                                   class="mt-1 w-full rounded-lg border border-rule px-5 py-4 text-sm text-ink">
                        </div>
                        <div>
                            <label class="text-xs text-ink/70" for="footer_text">Teks footer</label>
                            <textarea id="footer_text" name="footer_text" rows="3" maxlength="300"
                                      class="mt-1 w-full rounded-lg border border-rule px-5 py-4 text-sm text-ink">{{ $design['doc_footer_text'] }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-rule bg-white p-4">
                    <p class="font-mono text-[10px] font-medium uppercase tracking-[0.16em] text-ink/60">Watermark</p>
                    <div class="mt-3 space-y-3">
                        <label class="flex items-center gap-2 text-sm text-ink/80">
                            <input type="checkbox" id="watermark_enabled" name="watermark_enabled" value="1" @checked($watermarkEnabled) class="rounded border-rule"> Tampilkan watermark
                        </label>
                        <input type="text" id="watermark_text" name="watermark_text" value="{{ $design['doc_watermark_text'] }}" maxlength="60"
                               class="w-full rounded-lg border border-rule px-5 py-4 text-sm text-ink">
                    </div>
                </div>

                <button type="submit" class="w-full rounded-lg bg-black px-6 py-3 text-sm font-semibold tracking-[0.12em] text-white transition-colors hover:bg-ink">SIMPAN DESAIN</button>
            </div>

            {{-- ═══ KANAN: Preview Live ═══ --}}
            <div class="rounded-xl border border-rule bg-paper p-6">
                <p class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink/55">Preview Invoice</p>
                <div class="mx-auto mt-4 w-full max-w-[620px] bg-white shadow-sm" style="aspect-ratio: 210/297; max-height: 760px; padding: 28px 30px; overflow: hidden; font-size: 11px; color: #333;">
                    <div id="pv_watermark" class="pointer-events-none absolute opacity-[0.06]" style="font-size: 44px; font-weight: 700; letter-spacing: 6px; transform: rotate(-30deg); display: none;">MERCATORIA</div>
                    <div id="pv_header" style="border-bottom: 2px solid #141B22; padding-bottom: 8px;">
                        <div id="pv_brand" style="font-size: 17px; font-weight: 700; letter-spacing: 2px; color: #141B22;">MERCATORIA</div>
                        <img id="pv_logo" src="{{ $logoDataUri }}" alt="" style="display: {{ $logoDataUri ? 'block' : 'none' }}; max-height: 36px;">
                        <div id="pv_meta" style="margin-top: 4px; color: #555; line-height: 1.5;">mercatoria.id · CS: info@mercatoria.id<br>Invoice = Bukti Pembayaran</div>
                    </div>
                    <div style="margin-top: 10px;">
                        <div style="font-size: 13px; font-weight: 700; color: #141B22;">Invoice</div>
                        <div style="font-size: 12px; font-weight: 700; letter-spacing: 1px;">MER-ABCD-0001</div>
                        <div style="margin-top: 4px; color: #555;">Tanggal: 12/11/2026 10:30<br>Pembeli: Nama Pembeli</div>
                    </div>
                    <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
                        <thead>
                            <tr>
                                <th id="pv_th1" style="text-align: left; padding: 5px 6px; border: 1px solid #e1e1e1; font-size: 9px; text-transform: uppercase; letter-spacing: .05em;">Item</th>
                                <th style="text-align: left; padding: 5px 6px; border: 1px solid #e1e1e1; font-size: 9px;">Qty</th>
                                <th style="text-align: left; padding: 5px 6px; border: 1px solid #e1e1e1; font-size: 9px;">Harga</th>
                                <th style="text-align: left; padding: 5px 6px; border: 1px solid #e1e1e1; font-size: 9px;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td style="padding: 5px 6px; border: 1px solid #e1e1e1;">Contoh Produk Merchandise</td>
                                <td style="padding: 5px 6px; border: 1px solid #e1e1e1;">1</td>
                                <td style="padding: 5px 6px; border: 1px solid #e1e1e1;">Rp255.000</td>
                                <td style="padding: 5px 6px; border: 1px solid #e1e1e1;">Rp255.000</td>
                            </tr>
                        </tbody>
                    </table>
                    <div style="margin-top: 10px; width: 45%; margin-left: auto;">
                        <div style="display: flex; justify-content: space-between; padding: 2px 0;">Subtotal<span>Rp255.000</span></div>
                        <div id="pv_grand" style="display: flex; justify-content: space-between; padding: 4px 0; border-top: 1px solid #141B22; font-weight: 700; color: #141B22;">Total<span>Rp255.000</span></div>
                    </div>
                    <div id="pv_footer" style="margin-top: 18px; padding-top: 6px; border-top: 1px solid #e1e1e1; color: #888; font-size: 8px;">Terima kasih telah berbelanja di Mercatoria.</div>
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
@endsection
