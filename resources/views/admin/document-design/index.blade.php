@extends('admin.layouts.admin')

@section('title', 'Desain Dokumen')

@section('content')
<div class="p-4 sm:p-6 lg:p-8">

    {{-- Font dokumen (comp Official Receipt): Inter body, Plus Jakarta display, Cinzel wordmark --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700&family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    {{-- ─── HEADER ─── --}}
    <div class="mb-6">
        <h1 class="text-xl font-bold tracking-[-0.02em] text-[#26222f]">Desain Dokumen</h1>
        <p class="mt-1 text-[13px] text-[#757575]">Atur tampilan invoice & packing list. Ubah di kiri, lihat hasilnya langsung di kanan.</p>
    </div>

    <form method="POST" action="{{ route('office.document-design.update') }}" enctype="multipart/form-data">
        @csrf
        {{-- Full width mengikuti halaman admin lain; kanvas A4 di kanan tetap berukuran asli --}}
        <div class="grid w-full grid-cols-1 items-start gap-6 lg:grid-cols-[360px_minmax(0,1fr)]">

            {{-- ── Kiri: SEMUA kontrol dalam satu kartu (sub-seksi label mono) ── --}}
            <div class="rounded-2xl border border-[#ddd] bg-white shadow-sm">
                @php
                    $ddInput = 'h-10 w-full rounded-lg border border-[#ddd] bg-white px-3 text-sm text-[#26222f] outline-none transition-colors focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f]';
                    $ddLabel = 'mb-1.5 block text-[13px] font-medium text-[#555]';
                    $ddSection = 'font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#757575]';
                @endphp

                {{-- Brand --}}
                <div class="p-5">
                    <p class="{{ $ddSection }}">Brand</p>
                    <div class="mt-4 flex flex-col gap-4">
                        <div>
                            <label for="brand_name" class="{{ $ddLabel }}">Nama toko</label>
                            <input type="text" id="brand_name" name="brand_name" value="{{ $design['doc_brand_name'] }}" required maxlength="60" class="{{ $ddInput }}">
                        </div>
                        <div>
                            <label class="{{ $ddLabel }}">Logo (opsional)</label>
                            <div data-up data-label-new="Pilih Logo" data-label-change="Ganti Logo">
                                <div data-up-frame class="pf-up-frame flex aspect-square w-24 items-center justify-center rounded-xl border border-dashed border-[#ddd] bg-[#F9FAFB] p-1 text-center text-xs text-[#757575] transition-colors">
                                    @if($logoDataUri)
                                        <img src="{{ $logoDataUri }}" alt="Logo dokumen" class="max-h-full max-w-full object-contain">
                                    @else
                                        <span>Belum ada logo<br>Seret &amp; lepas di sini</span>
                                    @endif
                                </div>
                                <label class="mt-2.5 block w-24 cursor-pointer rounded-full border border-[#ddd] bg-white py-1.5 text-center text-xs font-semibold text-[#555] transition-colors hover:border-[#757575]">
                                    <span data-up-label>Pilih Logo</span>
                                    <input type="file" id="logo_input" name="logo" accept=".jpg,.jpeg,.png,.webp" data-up-input hidden>
                                </label>
                                <p data-up-err hidden class="mt-1.5 max-w-24 text-xs text-[#9E2B25]"></p>
                                <p class="mt-1.5 text-xs text-[#757575]">JPG, PNG, atau WebP · maks 2 MB · kosongkan = pakai nama toko</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Kontak --}}
                <div class="border-t border-[#F9FAFB] p-5">
                    <p class="{{ $ddSection }}">Kontak</p>
                    <div class="mt-4 flex flex-col gap-4">
                        <div>
                            <label for="email_cs" class="{{ $ddLabel }}">Email CS</label>
                            <input type="text" id="email_cs" name="email_cs" value="{{ $design['doc_email_cs'] }}" maxlength="100" class="{{ $ddInput }}">
                        </div>
                        <div>
                            <label for="whatsapp" class="{{ $ddLabel }}">Nomor WhatsApp</label>
                            <input type="text" id="whatsapp" name="whatsapp" value="{{ $design['doc_whatsapp'] }}" maxlength="30" placeholder="08xxxxxxxxxx" class="{{ $ddInput }}">
                        </div>
                    </div>
                </div>

                {{-- Teks --}}
                <div class="border-t border-[#F9FAFB] p-5">
                    <p class="{{ $ddSection }}">Teks</p>
                    <div class="mt-4 flex flex-col gap-4">
                        <div>
                            <label for="invoice_tagline" class="{{ $ddLabel }}">Tagline header</label>
                            <input type="text" id="invoice_tagline" name="invoice_tagline" value="{{ $design['doc_invoice_tagline'] }}" maxlength="120" class="{{ $ddInput }}">
                        </div>
                        <div>
                            <label for="footer_text" class="{{ $ddLabel }}">Teks footer</label>
                            <textarea id="footer_text" name="footer_text" rows="3" maxlength="300"
                                      class="w-full rounded-lg border border-[#ddd] bg-white px-3 py-2 text-sm text-[#26222f] outline-none transition-colors focus:border-[#26222f] focus:ring-1 focus:ring-[#26222f] resize-y">{{ $design['doc_footer_text'] }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- Kanal Sosial --}}
                <div class="border-t border-[#F9FAFB] p-5">
                    <p class="{{ $ddSection }}">Kanal Sosial</p>
                    <p class="mb-4 mt-2 text-xs text-[#757575]">Tampil di footer invoice. Kosongkan untuk menyembunyikan.</p>
                    <div class="flex flex-col gap-4">
                        <div>
                            <label for="social_ig" class="{{ $ddLabel }}">Instagram</label>
                            <input type="text" id="social_ig" name="social_ig" value="{{ $design['doc_social_ig'] }}" maxlength="60" placeholder="@mercatoria_id" class="{{ $ddInput }}">
                        </div>
                        <div>
                            <label for="social_threads" class="{{ $ddLabel }}">Threads</label>
                            <input type="text" id="social_threads" name="social_threads" value="{{ $design['doc_social_threads'] }}" maxlength="60" placeholder="@mercatoria_id" class="{{ $ddInput }}">
                        </div>
                        <div>
                            <label for="social_x" class="{{ $ddLabel }}">X / Twitter</label>
                            <input type="text" id="social_x" name="social_x" value="{{ $design['doc_social_x'] }}" maxlength="60" placeholder="@mercatoria_id2" class="{{ $ddInput }}">
                        </div>
                        <div>
                            <label for="social_fb" class="{{ $ddLabel }}">Facebook</label>
                            <input type="text" id="social_fb" name="social_fb" value="{{ $design['doc_social_fb'] }}" maxlength="60" placeholder="Mercatoria" class="{{ $ddInput }}">
                        </div>
                    </div>
                </div>

                {{-- Watermark --}}
                <div class="border-t border-[#F9FAFB] p-5">
                    <p class="{{ $ddSection }}">Watermark</p>
                    <div class="mt-4 flex flex-col gap-3">
                        <label class="flex cursor-pointer items-center gap-2.5 text-sm text-[#555]">
                            <input type="checkbox" id="watermark_enabled" name="watermark_enabled" value="1" @checked($watermarkEnabled) style="accent-color:#26222f;" class="h-4 w-4">
                            Tampilkan watermark
                        </label>
                        <input type="text" id="watermark_text" name="watermark_text" value="{{ $design['doc_watermark_text'] }}" maxlength="60" class="{{ $ddInput }}">
                    </div>
                </div>

                <div class="border-t border-[#F9FAFB] p-5">
                    <button type="submit"
                            class="inline-flex h-[42px] w-full items-center justify-center rounded-full bg-[#26222f] text-sm font-semibold text-white transition-colors hover:bg-[#3F3A4A]">
                        Simpan Desain
                    </button>
                </div>
            </div>

            {{-- ── Kanan: Preview — tingginya menyamai batas bawah kartu kontrol ── --}}
            <div class="flex h-full flex-col overflow-hidden rounded-2xl border border-[#ddd] bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-[#ddd] px-5 py-3">
                    <h2 class="text-base font-bold text-[#26222f]">Preview Invoice</h2>
                    <div class="flex items-center gap-2">
                        <div id="pv_scenarios" class="flex items-center gap-1">
                            <button type="button" data-scenario="clean" class="pv-scen rounded-full border border-[#ddd] bg-white px-3 py-1 text-xs font-medium text-[#555] transition-colors hover:border-[#26222f]">FP Lunas</button>
                            <button type="button" data-scenario="dp" class="pv-scen rounded-full border border-[#ddd] bg-white px-3 py-1 text-xs font-medium text-[#555] transition-colors hover:border-[#26222f]">DP</button>
                            <button type="button" data-scenario="refund" class="pv-scen rounded-full border border-transparent bg-[#26222f] px-3 py-1 text-xs font-semibold text-white">Refund</button>
                        </div>
                        <span class="rounded-full border border-[#ddd] bg-[#F9FAFB] px-3 py-1 text-xs font-semibold text-[#555]">A4 · Live</span>
                    </div>
                </div>
                <div id="pv-scaler" style="width:100%; display:flex; justify-content:center;">
                    <div id="pv-zoom" style="width:794px; flex-shrink:0; transform-origin:top center;">
                <div style="width:794px; background:#fff; box-shadow:0 20px 25px -5px rgba(32,37,133,0.06), 0 8px 10px -6px rgba(99,94,226,0.04); border:1px solid #e2e8f0; border-radius:16px; aspect-ratio:210/297; padding:0 0 24px; overflow:hidden; font-family:'Inter',Arial,sans-serif; font-size:12px; color:#0f172a; position:relative; display:flex; flex-direction:column;">
                        <div id="pv_bar" style="position:absolute; top:0; left:0; right:0; height:6px; background:linear-gradient(90deg,#202585,#635EE2,#67CCF7);"></div>

                        <div id="pv_watermark" style="position:absolute; top:50%; left:50%; transform:translate(-50%,-50%) rotate(-30deg); font-size:58px; font-weight:700; letter-spacing:8px; color:#000; opacity:0.05; pointer-events:none; display:none; white-space:nowrap;">MERCATORIA</div>

                        <div style="padding:20px 44px 0; flex:1; min-height:0; display:flex; flex-direction:column;">
                            {{-- HEADER: brand kiri, judul + stempel + metadata kanan --}}
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:32px; padding-bottom:20px; border-bottom:1px solid #F1F5F9;">
                                <div style="min-width:0;">
                                    <img id="pv_logo" src="{{ $logoDataUri }}" alt="" style="display: {{ $logoDataUri ? 'block' : 'none' }}; max-height:56px; width:auto;">
                                    <div id="pv_brandbox" style="display: {{ $logoDataUri ? 'none' : 'block' }};">
                                        <div id="pv_brand" style="font-family:'Cinzel',serif; font-size:26px; font-weight:600; letter-spacing:0.06em; color:#635EE2; line-height:1;">MERCATORIA</div>
                                        <div style="font-family:'Cinzel',serif; margin-top:6px; font-size:9.5px; font-weight:500; letter-spacing:0.14em; text-transform:uppercase; color:#67CCF7;">Merch For Better Future</div>
                                    </div>
                                    <div id="pv_tagline" style="margin-top:14px; font-size:12px; font-weight:500; color:#64748B;">Official Chinese IP &amp; Game Merchandise Store</div>
                                    <div id="pv_meta" style="margin-top:14px; display:flex; flex-wrap:wrap; gap:6px 16px; align-items:center;"></div>
                                </div>
                                <div style="text-align:right; flex-shrink:0;">
                                    <div style="margin-bottom:8px; display:flex; flex-direction:column; align-items:flex-end; gap:6px;">
                                        <span id="pv_stamp" style="display:inline-block; border:2px solid #059669; color:#059669; background:#ECFDF5; padding:4px 14px; font-size:12px; font-weight:800; letter-spacing:0.16em; text-transform:uppercase; transform:rotate(-5deg); border-radius:8px;">PAID / LUNAS</span>
                                        <span id="pv_refbadge" style="display:inline-flex; align-items:center; gap:4px; padding:2px 8px; border-radius:6px; font-size:10px; font-weight:600; background:#FFFBEB; color:#B45309; border:1px solid #FDE68A;"><span style="width:6px; height:6px; border-radius:50%; background:#F59E0B;"></span>Partial Refund Applied</span>
                                    </div>
                                    <h1 id="pv_h1" style="font-family:'Plus Jakarta Sans',Arial,sans-serif; margin:0; font-size:30px; font-weight:700; letter-spacing:-0.02em; text-transform:uppercase; color:#202585; line-height:1.1;">Invoice / Receipt</h1>
                                    <div style="margin-top:14px; font-size:12px;">
                                        <div style="display:flex; justify-content:flex-end; gap:16px;"><span style="color:#94A3B8; font-weight:500;">Invoice / Order</span><span style="font-weight:600; color:#0F172A; font-family:'Roboto Mono',monospace;">#321 <span style="color:#94A3B8; font-weight:400;">(Ref: 93799)</span></span></div>
                                        <div style="display:flex; justify-content:flex-end; gap:16px; margin-top:6px;"><span style="color:#94A3B8; font-weight:500;">Tanggal Order</span><span style="font-weight:500; color:#334155;">10 November 2026</span></div>
                                        <div style="display:flex; justify-content:flex-end; gap:16px; margin-top:6px;"><span style="color:#94A3B8; font-weight:500;">Tanggal Bayar</span><span style="font-weight:600; color:#059669;">15 Nov 2026, 22:27 WIB</span></div>
                                    </div>
                                </div>
                            </div>

                            {{-- Billed To + Payment & Fulfillment --}}
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; padding:18px 0 20px; border-bottom:1px solid #F1F5F9;">
                                <div style="min-width:0;">
                                    <div style="display:flex; align-items:center; gap:8px; margin-bottom:8px;">
                                        <span style="font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:0.08em; color:#94A3B8;">Billed To</span>
                                        <span style="padding:2px 6px; border-radius:4px; font-size:10px; font-weight:500; font-family:'Roboto Mono',monospace; background:#F1F5F9; color:#475569;">Customer ID #120</span>
                                    </div>
                                    <div style="font-family:'Plus Jakarta Sans',Arial,sans-serif; font-weight:600; font-size:16px; color:#0F172A;">Pembeli 2 (redaksi PII)</div>
                                    <div style="margin-top:10px; display:flex; flex-direction:column; gap:6px; font-size:12px; color:#475569;">
                                        <span style="display:inline-flex; align-items:center; gap:8px;"><svg style="color:#635EE2; flex-shrink:0;" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>pembeli-2@example.com</span>
                                        <span style="display:inline-flex; align-items:center; gap:8px;"><svg style="color:#635EE2; flex-shrink:0;" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg>+628xx-redaksi</span>
                                        <span style="display:flex; align-items:flex-start; gap:8px;"><svg style="color:#635EE2; flex-shrink:0; margin-top:2px;" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg><span style="line-height:1.5;">Jl. Pati No.165, Bendungan, Kec. Cilegon, Kota Cilegon, Banten 42417</span></span>
                                    </div>
                                </div>
                                <div style="background:#F8FAFC; border:1px solid #E2E8F0; border-radius:12px; padding:20px; align-self:stretch;">
                                    <div style="font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:0.08em; color:#94A3B8; margin-bottom:10px;">Payment &amp; Fulfillment</div>
                                    <div style="display:flex; flex-direction:column; gap:8px; font-size:12px;">
                                        <div style="display:flex; justify-content:space-between; gap:8px;"><span style="color:#64748B;">Metode Pembayaran</span><span id="pv_method" style="font-weight:600; color:#0F172A;">QRIS</span></div>
                                        <div style="display:flex; justify-content:space-between; gap:8px;"><span style="color:#64748B;">Skema Pembayaran</span><span id="pv_scheme" class="pv-accent" style="font-weight:600; color:#202585;">Full Payment (100%)</span></div>
                                        <div style="display:flex; justify-content:space-between; align-items:baseline; gap:8px;"><span style="color:#64748B;">Nominal CO Toko</span><span style="font-weight:600; font-family:'Roboto Mono',monospace; color:#1E293B;">Rp 1 <span style="font-weight:400; font-size:10px; color:#64748B;">(saat tiba di ID)</span></span></div>
                                        <div style="display:flex; justify-content:space-between; gap:8px;"><span style="color:#64748B;">Pengiriman</span><span style="font-weight:500; color:#047857;">Toco — Gratis Ongkir</span></div>
                                    </div>
                                </div>
                            </div>

                            {{-- Tabel rincian item --}}
                            <table style="width:100%; border-collapse:collapse; margin-top:16px;">
                                <thead>
                                    <tr style="border-bottom:1px solid #E2E8F0;">
                                        <th style="text-align:left; padding:12px 16px 12px 0; width:44%; font-size:11px; font-weight:600; letter-spacing:0.08em; text-transform:uppercase; color:#94A3B8;">Item &amp; SKU</th>
                                        <th style="text-align:center; padding:12px 8px; width:8%; font-size:11px; font-weight:600; letter-spacing:0.08em; text-transform:uppercase; color:#94A3B8;">Qty</th>
                                        <th style="text-align:right; padding:12px 12px; width:14%; font-size:11px; font-weight:600; letter-spacing:0.08em; text-transform:uppercase; color:#94A3B8;">Harga Satuan</th>
                                        <th style="text-align:right; padding:12px 12px; width:15%; font-size:11px; font-weight:600; letter-spacing:0.08em; text-transform:uppercase; color:#94A3B8;">Diskon Item</th>
                                        <th style="text-align:right; padding:12px 0 12px 12px; width:19%; font-size:11px; font-weight:600; letter-spacing:0.08em; text-transform:uppercase; color:#94A3B8;">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr style="border-bottom:1px solid #F1F5F9;">
                                        <td style="padding:11px 16px 11px 0; vertical-align:top;">
                                            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
                                                <span style="font-size:13px; font-weight:600; color:#0F172A; line-height:1.4;">[REVERSE:1999] Burning the Last Tethers Drake Metal Brooch</span>
                                                <span style="display:inline-flex; align-items:center; padding:2px 6px; border-radius:4px; font-size:10px; font-weight:600; background:#EEF2FF; color:#202585; border:1px solid #E0E7FF;">Diproses</span>
                                            </div>
                                            <div style="font-size:11px; color:#64748B; margin-top:4px; font-family:'Roboto Mono',monospace;">SKU: <span style="color:#475569;">*荆棘与烈火*德雷克金属胸针</span></div>
                                        </td>
                                        <td style="padding:11px 8px; vertical-align:top; text-align:center; font-size:13px; font-weight:500; color:#334155;">1</td>
                                        <td style="padding:11px 12px; vertical-align:top; text-align:right; font-family:'Roboto Mono',monospace; font-size:12px; color:#475569;">Rp 170.000</td>
                                        <td style="padding:11px 12px; vertical-align:top; text-align:right; font-family:'Roboto Mono',monospace; font-size:12px; color:#059669;">- Rp 35.464</td>
                                        <td style="padding:11px 0 11px 12px; vertical-align:top; text-align:right; font-family:'Roboto Mono',monospace; font-size:12px; font-weight:600; color:#0F172A;">Rp 134.536</td>
                                    </tr>
                                    <tr id="pv_refrow" style="background:#FFF1F2; border-bottom:1px solid #F1F5F9;">
                                        <td style="padding:11px 16px 11px 0; vertical-align:top;">
                                            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
                                                <span style="font-size:13px; font-weight:600; color:#334155; line-height:1.4;">[REVERSE:1999] Sewing Box Series Wristwatch - Random</span>
                                                <span id="pv_itembadge" style="display:inline-flex; align-items:center; padding:2px 6px; border-radius:4px; font-size:10px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; background:#FFF1F2; color:#E11D48; border:1px solid #FECDD3;">Refunded</span>
                                            </div>
                                            <div style="display:flex; flex-wrap:wrap; gap:4px 12px; align-items:center; font-size:11px; color:#64748B; margin-top:4px;"><span>Tipe: <strong style="font-weight:500; color:#475569;">Random</strong></span><span style="font-family:'Roboto Mono',monospace;">SKU: *箱中缝缝补*系列腕表</span></div>
                                            <div id="pv_refnote" style="font-size:10.5px; font-weight:500; color:#E11D48; margin-top:4px;">Dana dikembalikan (-1 qty / -Rp 219.536) pada 15 Nov 2026 (Ref #93813)</div>
                                        </td>
                                        <td id="pv_refqty" style="padding:11px 8px; vertical-align:top; text-align:center; font-size:13px; font-weight:500; color:#94A3B8;"><span style="text-decoration:line-through;">1</span><span style="display:block; font-size:10px; font-weight:600; color:#E11D48;">0</span></td>
                                        <td id="pv_refprice" style="padding:11px 12px; vertical-align:top; text-align:right; font-family:'Roboto Mono',monospace; font-size:12px; color:#94A3B8; text-decoration:line-through;">Rp 255.000</td>
                                        <td id="pv_refdisc" style="padding:11px 12px; vertical-align:top; text-align:right; font-family:'Roboto Mono',monospace; font-size:12px; color:#94A3B8; text-decoration:line-through;">- Rp 35.464</td>
                                        <td id="pv_refsumitem" style="padding:11px 0 11px 12px; vertical-align:top; text-align:right; font-family:'Roboto Mono',monospace; font-size:12px;"><span style="color:#94A3B8; text-decoration:line-through; display:block;">Rp 219.536</span><span style="font-size:11px; font-weight:600; color:#E11D48;">Rp 0</span></td>
                                    </tr>
                                </tbody>
                            </table>

                            {{-- Koin & catatan skema + kalkulasi --}}
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:32px; margin-top:16px;">
                                <div style="width:50%; display:flex; flex-direction:column; gap:12px;">
                                    <div style="padding:12px; border-radius:12px; background:#F8FAFC; border:1px solid #E2E8F0;">
                                        <div style="font-family:'Plus Jakarta Sans',Arial,sans-serif; font-weight:600; color:#202585; font-size:11px; text-transform:uppercase; letter-spacing:0.08em;">Koin Mercatoria &amp; Promo</div>
                                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:8px; font-size:11px;">
                                            <div style="background:#fff; padding:8px; border-radius:8px; border:1px solid #F1F5F9;"><span style="color:#94A3B8; display:block;">Koin Didapatkan</span><span style="font-weight:600; color:#059669; font-family:'Roboto Mono',monospace;">+3.541 Koin</span></div>
                                            <div style="background:#fff; padding:8px; border-radius:8px; border:1px solid #F1F5F9;"><span style="color:#94A3B8; display:block;">Koin Ditukarkan</span><span style="font-weight:600; color:#635EE2; font-family:'Roboto Mono',monospace;">20.928 Koin</span></div>
                                        </div>
                                        <div style="font-size:11px; color:#64748B; padding-top:2px;">Kupon aktif: <span style="font-weight:600; color:#334155; background:#fff; padding:1px 6px; border-radius:4px; border:1px solid #E2E8F0; font-family:'Roboto Mono',monospace;">meroyal</span> + Penukaran Koin</div>
                                    </div>
                                    <div style="font-size:12px; color:#64748B; line-height:1.5;">
                                        <div style="font-weight:600; color:#334155;">Catatan Skema Pre-Order:</div>
                                        <div id="pv_schemenote" style="margin-top:4px;">Skema <strong style="font-weight:600;">Full Payment (100%)</strong> telah lunas. <strong style="font-weight:600;">Nominal CO Toko sebesar Rp 1</strong> dibayarkan saat barang tiba di gudang Indonesia sebelum pengiriman domestik via Toco.</div>
                                    </div>
                                </div>
                                <div style="width:46%; display:flex; flex-direction:column; gap:10px; font-size:12px;">
                                    <div style="display:flex; justify-content:space-between; align-items:center; color:#475569;"><span>Subtotal Item</span><span style="font-weight:500; color:#0F172A; font-family:'Roboto Mono',monospace;">Rp 425.000</span></div>
                                    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px; color:#475569;"><span>Diskon <span style="font-size:10px; color:#94A3B8; display:block;">(Kupon "meroyal" &amp; 20.928 Koin)</span></span><span style="font-weight:500; color:#059669; font-family:'Roboto Mono',monospace; flex-shrink:0;">- Rp 70.928</span></div>
                                    <div style="display:flex; justify-content:space-between; align-items:center; color:#475569;"><span>Pengiriman (Toco)</span><span style="font-weight:500; color:#0F172A; font-family:'Roboto Mono',monospace;">Rp 0</span></div>
                                    <div style="display:flex; justify-content:space-between; align-items:center; color:#334155; padding-top:8px; border-top:1px solid #E2E8F0; font-weight:500;"><span id="pv_totalvia">Total Pesanan Awal (via QRIS)</span><span style="font-weight:600; color:#0F172A; font-family:'Roboto Mono',monospace;">Rp 354.072</span></div>
                                    <div id="pv_refsum" style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px; color:#E11D48;"><span>Pengembalian Dana <span style="font-size:10px; color:#FB7185; display:block;">(Ref #93813 &bull; 15 Nov 2026)</span></span><span style="font-weight:500; font-family:'Roboto Mono',monospace; flex-shrink:0;">- Rp 219.536</span></div>
                                    <div id="pv_grandcard" style="padding-top:12px; margin-top:4px; display:flex; justify-content:space-between; align-items:center; background:linear-gradient(90deg,#EEF1FB,#E9F8FD); padding:14px; border-radius:12px; border:1px solid #C7D2FE;">
                                        <div>
                                            <span id="pv_grandlabel" class="pv-accent" style="font-family:'Plus Jakarta Sans',Arial,sans-serif; font-weight:700; font-size:14px; color:#202585; display:block;">Pembayaran Bersih</span>
                                            <span id="pv_grandsub" style="font-size:10px; font-weight:600; color:#059669;">Net Paid via QRIS</span>
                                            <span id="pv_sisa" style="display:none; font-size:10px; font-weight:600; color:#92400E;">Sisa pelunasan Rp 177.036</span>
                                        </div>
                                        <span id="pv_grand" class="pv-accent" style="font-family:'Plus Jakarta Sans',Arial,sans-serif; font-weight:700; font-size:20px; color:#202585; font-family:'Roboto Mono',monospace; letter-spacing:-0.02em;">Rp 134.536</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- FOOTER --}}
                        <div style="margin:auto 44px 0; padding-top:16px; border-top:1px solid #F1F5F9;">
                            <div style="display:flex; justify-content:space-between; align-items:center; gap:16px;">
                                <div id="pv_footer" style="font-size:11px; color:#64748B; line-height:1.5; max-width:440px;">Terima kasih telah berbelanja di <strong style="color:#202585;">Mercatoria</strong>. Simpan dokumen ini sebagai bukti pembayaran resmi untuk klaim pesanan maupun layanan pelanggan.</div>
                                <div style="display:inline-flex; align-items:center; gap:8px; padding:6px 12px; border-radius:8px; background:#F8FAFC; border:1px solid #E2E8F0; font-size:11px; font-weight:500; color:#334155; flex-shrink:0;"><svg style="color:#059669; flex-shrink:0;" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg><span>Verified Digital Receipt &mdash; No physical signature required</span></div>
                            </div>
                            <div style="margin-top:12px; padding-top:12px; border-top:1px solid #F1F5F9; display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap;">
                                <div style="display:flex; flex-wrap:wrap; gap:8px 16px; align-items:center; font-size:11px; font-weight:500; color:#475569;">
                                    <span style="display:inline-flex; align-items:center; gap:6px;"><svg style="color:#202585; flex-shrink:0;" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg>mercatoria.id</span>
                                    <span style="display:inline-flex; align-items:center; gap:6px;"><svg style="color:#202585; flex-shrink:0;" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>cs@mercatoria.id</span>
                                </div>
                                <div id="pv_socials" style="display:flex; flex-wrap:wrap; gap:8px 16px; align-items:center; font-size:11px; color:#475569; justify-content:flex-end;"></div>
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
            var pvGrandSub = document.getElementById('pv_grandsub');
            var pvFooter = document.getElementById('pv_footer');
            var pvWm = document.getElementById('pv_watermark');
            var pvTh1 = document.getElementById('pv_th1');
            var pvSocials = document.getElementById('pv_socials');
            var pvTagline = document.getElementById('pv_tagline');
            var pvH1 = document.getElementById('pv_h1');

            // Kertas A4 fix 794px, diskalakan proporsional mengikuti lebar kolom preview.
            var pvScaler = document.getElementById('pv-scaler');
            var pvZoom = document.getElementById('pv-zoom');
            function fitZoom() {
                if (!pvScaler || !pvZoom) return;
                var s = Math.min(1, pvScaler.clientWidth / 794);
                pvZoom.style.transform = 'scale(' + s + ')';
                pvZoom.style.width = '794px';
                pvScaler.style.height = pvZoom.getBoundingClientRect().height + 'px';
            }
            fitZoom();
            window.addEventListener('resize', fitZoom);
            window.addEventListener('load', fitZoom);
            var pvBar = document.getElementById('pv_bar');
            var ICONS = {
                globe: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="COLOR" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg>',
                mail: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="COLOR" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>',
                wa: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="COLOR" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg>',
                ig: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="COLOR" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5" stroke-width="2.4"/></svg>',
                threads: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="COLOR" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 12a4 4 0 10-4 4c2.5 0 4.5-1.5 4.5-4.5 0-4.2-3.2-7.5-7.5-7.5S1.5 7.3 1.5 11.5 4.7 19 9 19c2.2 0 4.2-.8 5.6-2.2"/></svg>',
                x: '<svg width="14" height="14" viewBox="0 0 24 24" fill="COLOR"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>',
                fb: '<svg width="14" height="14" viewBox="0 0 24 24" fill="COLOR"><path d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z"/></svg>'
            };
            function ico(name, color) { return ICONS[name].split('COLOR').join(color); }
            function esc(t) { return t.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }

            // Aksen mengikuti warna logo: disarikan dari sampel piksel (algoritma sama
            // dengan doc_extract_accent di BE), fallback Royal comp bila tanpa logo.
            var baseAccent = '{{ $accent }}';
            var liveAccent = baseAccent;
            function accent() { return liveAccent; }
            function accentFromImage(img, cb) {
                var s = 50;
                var c = document.createElement('canvas');
                c.width = s; c.height = s;
                var ctx = c.getContext('2d');
                if (!ctx) { cb(baseAccent); return; }
                ctx.drawImage(img, 0, 0, s, s);
                var d;
                try { d = ctx.getImageData(0, 0, s, s).data; } catch (e) { cb(baseAccent); return; }
                var counts = {};
                for (var i = 0; i < d.length; i += 4) {
                    if (d[i + 3] < 135) continue;
                    var r = d[i], g = d[i + 1], b = d[i + 2];
                    var mx = Math.max(r, g, b), mn = Math.min(r, g, b);
                    var sat = mx ? (mx - mn) / mx : 0;
                    if (mx < 40 || mx > 235 || sat < 0.25) continue;
                    var key = Math.round(r / 24) + '_' + Math.round(g / 24) + '_' + Math.round(b / 24);
                    counts[key] = (counts[key] || 0) + 1;
                }
                var best = null, bn = -1;
                for (var k in counts) if (counts[k] > bn) { bn = counts[k]; best = k; }
                if (!best) { cb(baseAccent); return; }
                var p = best.split('_').map(Number);
                var R = Math.min(255, p[0] * 24 + 12), G = Math.min(255, p[1] * 24 + 12), B = Math.min(255, p[2] * 24 + 12);
                var lum = 0.299 * R + 0.587 * G + 0.114 * B;
                if (lum > 140) { var f = 110 / Math.max(lum, 1); R = Math.round(R * f); G = Math.round(G * f); B = Math.round(B * f); }
                cb('rgb(' + R + ',' + G + ',' + B + ')');
            }
            function contactLine() {
                var a = accent();
                function row(svg, text) {
                    return '<div style="margin-top:3px; display:flex; align-items:center; gap:4px; font-size:8.5px; font-weight:600; color:#334155;">' + svg + '<span>' + esc(text) + '</span></div>';
                }
                var rows = [row(ico('globe', a), 'mercatoria.id')];
                if (email.value.trim()) rows.push(row(ico('mail', a), email.value.trim()));
                if (wa.value.trim()) rows.push(row(ico('wa', a), wa.value.trim()));
                return rows.join('');
            }
            function socialLine() {
                var a = accent();
                var defs = [['ig', socIg], ['threads', socThreads], ['x', socX], ['fb', socFb]];
                var parts = [];
                defs.forEach(function (d) {
                    var v = d[1].value.trim();
                    if (v) parts.push('<span style="display:inline-flex; align-items:center; gap:4px;">' + ico(d[0], a) + '<span style="font-weight:600; color:#334155;">' + esc(v) + '</span></span>');
                });
                return parts.join('') || '&nbsp;';
            }
            function apply() {
                var a = accent();
                pvBrand.textContent = brand.value.trim() || 'MERCATORIA';
                pvMeta.innerHTML = contactLine();
                pvH1.style.color = a;
                pvBar.style.background = 'linear-gradient(90deg, ' + a + ', #635EE2, #67CCF7)';
                document.querySelectorAll('.pv-accent').forEach(function (el) { el.style.color = a; });
                pvFooter.innerHTML = footer.value.trim()
                    ? esc(footer.value.trim()).replace(/Mercatoria/g, '<strong style="color:' + a + ';">Mercatoria</strong>')
                    : 'Terima kasih telah berbelanja di <strong style="color:' + a + ';">Mercatoria</strong>. Simpan dokumen ini sebagai bukti pembayaran resmi untuk klaim pesanan maupun layanan pelanggan.';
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
            // Preview live invoice: frame upload sudah ditangani widget data-up di atas.
            logoInput.addEventListener('change', function () {
                if (this.files && this.files.length) {
                    pvLogo.onload = function () { accentFromImage(pvLogo, function (c) { liveAccent = c; apply(); }); };
                    pvLogo.src = URL.createObjectURL(this.files[0]);
                    pvLogo.style.display = 'block';
                    document.getElementById('pv_brandbox').style.display = 'none';
                } else {
                    pvLogo.style.display = 'none';
                    document.getElementById('pv_brandbox').style.display = '';
                    liveAccent = baseAccent;
                }
            });

            // ── Skenario contoh: FP Lunas / DP / Refund (data demo comp, bukan data nyata) ──
            var pvStamp = document.getElementById('pv_stamp');
            var pvRefBadge = document.getElementById('pv_refbadge');
            var pvMethod = document.getElementById('pv_method');
            var pvScheme = document.getElementById('pv_scheme');
            var pvRefRow = document.getElementById('pv_refrow');
            var pvItemBadge = document.getElementById('pv_itembadge');
            var pvRefNote = document.getElementById('pv_refnote');
            var pvRefQty = document.getElementById('pv_refqty');
            var pvRefPrice = document.getElementById('pv_refprice');
            var pvRefDisc = document.getElementById('pv_refdisc');
            var pvRefSumItem = document.getElementById('pv_refsumitem');
            var pvSchemeNote = document.getElementById('pv_schemenote');
            var pvTotalVia = document.getElementById('pv_totalvia');
            var pvRefSum = document.getElementById('pv_refsum');
            var pvSisa = document.getElementById('pv_sisa');

            var NOTE_DP = 'Skema <strong style="font-weight:600;">DP (Down Payment)</strong> — DP telah dibayar. <strong style="font-weight:600;">Sisa pelunasan + Nominal CO Toko sebesar Rp 1</strong> dibayarkan saat barang tiba di gudang Indonesia sebelum pengiriman domestik via Toco.';
            var NOTE_FULL = 'Skema <strong style="font-weight:600;">Full Payment (100%)</strong> telah lunas. <strong style="font-weight:600;">Nominal CO Toko sebesar Rp 1</strong> dibayarkan saat barang tiba di gudang Indonesia sebelum pengiriman domestik via Toco.';

            function setScenario(name) {
                var dp = name === 'dp';
                var refund = name === 'refund';
                var method = dp ? 'BCA' : 'QRIS';
                var a = accent();

                pvStamp.textContent = dp ? 'DP DIBAYAR' : 'PAID / LUNAS';
                pvStamp.style.borderColor = dp ? a : '#059669';
                pvStamp.style.color = dp ? a : '#059669';
                pvStamp.style.backgroundColor = dp ? '#EEF1FB' : '#ECFDF5';

                pvRefBadge.style.display = refund ? 'inline-flex' : 'none';
                pvMethod.textContent = method;
                pvScheme.textContent = dp ? 'DP (Down Payment)' : 'Full Payment (100%)';
                pvSchemeNote.innerHTML = dp ? NOTE_DP : NOTE_FULL;
                pvTotalVia.textContent = 'Total Pesanan Awal (via ' + method + ')';
                pvRefSum.style.display = refund ? 'flex' : 'none';
                pvGrand.textContent = dp ? 'Rp 177.036' : (refund ? 'Rp 134.536' : 'Rp 354.072');
                pvGrandSub.textContent = 'Net Paid via ' + method;
                pvSisa.style.display = dp ? 'block' : 'none';

                pvRefRow.style.background = refund ? '#FFF1F2' : 'transparent';
                if (refund) {
                    pvItemBadge.textContent = 'Refunded';
                    pvItemBadge.style.cssText = 'display:inline-flex; align-items:center; padding:2px 6px; border-radius:4px; font-size:10px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; background:#FFF1F2; color:#E11D48; border:1px solid #FECDD3;';
                    pvRefNote.style.display = '';
                    pvRefQty.style.cssText = 'padding:11px 8px; vertical-align:top; text-align:center; font-size:13px; font-weight:500; color:#94A3B8;';
                    pvRefQty.innerHTML = '<span style="text-decoration:line-through;">1</span><span style="display:block; font-size:10px; font-weight:600; color:#E11D48;">0</span>';
                    pvRefPrice.style.cssText = 'padding:11px 12px; vertical-align:top; text-align:right; font-family:\'Roboto Mono\',monospace; font-size:12px; color:#94A3B8; text-decoration:line-through;';
                    pvRefDisc.style.cssText = 'padding:11px 12px; vertical-align:top; text-align:right; font-family:\'Roboto Mono\',monospace; font-size:12px; color:#94A3B8; text-decoration:line-through;';
                    pvRefSumItem.innerHTML = '<span style="color:#94A3B8; text-decoration:line-through; display:block;">Rp 219.536</span><span style="font-size:11px; font-weight:600; color:#E11D48;">Rp 0</span>';
                } else {
                    pvItemBadge.textContent = 'Diproses';
                    pvItemBadge.style.cssText = 'display:inline-flex; align-items:center; padding:2px 6px; border-radius:4px; font-size:10px; font-weight:600; background:#EEF2FF; color:' + a + '; border:1px solid #E0E7FF;';
                    pvRefNote.style.display = 'none';
                    pvRefQty.style.cssText = 'padding:11px 8px; vertical-align:top; text-align:center; font-size:13px; font-weight:500; color:#334155;';
                    pvRefQty.textContent = '1';
                    pvRefPrice.style.cssText = 'padding:11px 12px; vertical-align:top; text-align:right; font-family:\'Roboto Mono\',monospace; font-size:12px; color:#475569;';
                    pvRefDisc.style.cssText = 'padding:11px 12px; vertical-align:top; text-align:right; font-family:\'Roboto Mono\',monospace; font-size:12px; color:#059669;';
                    pvRefSumItem.innerHTML = '<strong style="color:#0F172A;">Rp 219.536</strong>';
                }
            }

            document.querySelectorAll('#pv_scenarios .pv-scen').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    document.querySelectorAll('#pv_scenarios .pv-scen').forEach(function (b) {
                        b.classList.remove('bg-[#26222f]', 'text-white', 'font-semibold', 'border-transparent');
                        b.classList.add('bg-white', 'text-[#555]', 'font-medium', 'border-[#ddd]');
                    });
                    btn.classList.remove('bg-white', 'text-[#555]', 'font-medium', 'border-[#ddd]');
                    btn.classList.add('bg-[#26222f]', 'text-white', 'font-semibold', 'border-transparent');
                    setScenario(btn.getAttribute('data-scenario'));
                });
            });

            apply();
            setScenario('refund');
        })();
    </script>
</div>
@endsection
