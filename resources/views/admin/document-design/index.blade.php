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
                                <div>
                                    <label for="logo_size" class="{{ $ddLabel }}">Ukuran logo <span class="text-[11px] font-normal text-[#757575]">· <span id="logo_size_val">{{ (int) ($design['doc_logo_size'] ?? 56) }}</span>px</span></label>
                                    <input type="range" id="logo_size" name="logo_size" min="24" max="120" step="2" value="{{ (int) ($design['doc_logo_size'] ?? 56) }}" class="w-full accent-[#26222f]">
                                </div>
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
                        <div id="pv_docs" class="flex items-center gap-1">
                            <button type="button" data-doc="invoice" class="pv-doc rounded-full bg-[#26222f] px-3 py-1 text-xs font-semibold text-white">Invoice</button>
                            <button type="button" data-doc="packing" class="pv-doc rounded-full border border-[#ddd] bg-white px-3 py-1 text-xs font-medium text-[#555] transition-colors hover:border-[#26222f]">Packing List</button>
                        </div>
                        <div id="pv_scenarios" class="flex items-center gap-1">
                            <button type="button" data-scenario="clean" class="pv-scen rounded-full border border-[#ddd] bg-white px-3 py-1 text-xs font-medium text-[#555] transition-colors hover:border-[#26222f]">FP Lunas</button>
                            <button type="button" data-scenario="dp" class="pv-scen rounded-full border border-[#ddd] bg-white px-3 py-1 text-xs font-medium text-[#555] transition-colors hover:border-[#26222f]">DP</button>
                            <button type="button" data-scenario="refund" class="pv-scen rounded-full border border-transparent bg-[#26222f] px-3 py-1 text-xs font-semibold text-white">Refund</button>
                        </div>
                        <span class="rounded-full border border-[#ddd] bg-[#F9FAFB] px-3 py-1 text-xs font-semibold text-[#555]">A4 · Live</span>
                    </div>
                </div>
                <div id="pv-scaler" style="width:100%; display:flex; justify-content:center; align-items:flex-start;">
                    <div id="pv-zoom" style="width:794px; flex-shrink:0; transform-origin:top center;">
                <div id="pv_paper_invoice" style="width:794px; background:#fff; box-shadow:0 20px 25px -5px rgba(32,37,133,0.06), 0 8px 10px -6px rgba(99,94,226,0.04); border:1px solid #e2e8f0; border-radius:16px; aspect-ratio:210/297; padding:0 0 24px; overflow:hidden; font-family:'Inter',Arial,sans-serif; font-size:12px; color:#0f172a; position:relative; display:flex; flex-direction:column;">
                        <div id="pv_bar" style="position:absolute; top:0; left:0; right:0; height:6px; background:linear-gradient(90deg,#202585,#635EE2,#67CCF7);"></div>

                        <div id="pv_watermark" style="position:absolute; top:50%; left:50%; transform:translate(-50%,-50%) rotate(-30deg); font-size:58px; font-weight:700; letter-spacing:8px; color:#000; opacity:0.05; pointer-events:none; display:none; white-space:nowrap;">MERCATORIA</div>

                        <div style="padding:40px 44px 0; flex:1; min-height:0; display:flex; flex-direction:column;">
                            {{-- HEADER: brand kiri, judul + stempel + metadata kanan --}}
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:32px; padding-bottom:14px; border-bottom:1px solid #F1F5F9;">
                                <div style="min-width:0;">
                                    <img id="pv_logo" src="{{ $logoDataUri }}" alt="" style="display: {{ $logoDataUri ? 'block' : 'none' }}; max-height:{{ (int) ($design['doc_logo_size'] ?? 56) }}px; width:auto;">
                                    <div id="pv_brandbox" style="display: {{ $logoDataUri ? 'none' : 'block' }};">
                                        <div id="pv_brand" style="font-family:'Cinzel',serif; font-size:26px; font-weight:600; letter-spacing:0.06em; color:#635EE2; line-height:1;">MERCATORIA</div>
                                        <div style="font-family:'Cinzel',serif; margin-top:6px; font-size:9.5px; font-weight:500; letter-spacing:0.14em; text-transform:uppercase; color:#67CCF7;">Merch For Better Future</div>
                                    </div>
                                    <div id="pv_tagline" style="margin-top:10px; font-size:12px; font-weight:500; color:#64748B;">{{ $design['doc_invoice_tagline'] ?: 'Official Chinese IP & Game Merchandise Store' }}</div>
                                    <div id="pv_meta" style="margin-top:14px; display:flex; flex-wrap:wrap; gap:6px 16px; align-items:center;"></div>
                                </div>
                                <div style="text-align:right; flex-shrink:0;">
                                    <div style="margin-bottom:8px; display:flex; flex-direction:column; align-items:flex-end; gap:14px;">
                                        <span id="pv_stamp" style="display:inline-block; border:2px solid #059669; color:#059669; background:#ECFDF5; padding:4px 14px; font-size:12px; font-weight:800; letter-spacing:0.16em; text-transform:uppercase; transform:rotate(-5deg); border-radius:8px;">PAID / LUNAS</span>
                                        <span id="pv_refbadge" style="display:inline-flex; align-items:center; gap:4px; padding:2px 8px; border-radius:6px; font-size:10px; font-weight:600; background:#FFFBEB; color:#B45309; border:1px solid #FDE68A;"><span style="width:6px; height:6px; border-radius:50%; background:#F59E0B;"></span>Partial Refund Applied</span>
                                    </div>
                                    <h1 id="pv_h1" style="font-family:'Plus Jakarta Sans',Arial,sans-serif; margin:0; font-size:28px; font-weight:700; letter-spacing:-0.02em; text-transform:uppercase; color:#202585; line-height:1.1;">Invoice / Receipt</h1>
                                    <div style="margin-top:10px; font-size:12px;">
                                        <div style="display:flex; justify-content:flex-end; gap:16px;"><span style="color:#94A3B8; font-weight:500;">Invoice / Order</span><span style="font-weight:600; color:#0F172A; font-family:'Roboto Mono',monospace;">#321</span></div>
                                        <div style="display:flex; justify-content:flex-end; gap:16px; margin-top:6px;"><span style="color:#94A3B8; font-weight:500;">Tanggal Order</span><span style="font-weight:500; color:#334155;">10 November 2026</span></div>
                                        <div style="display:flex; justify-content:flex-end; gap:16px; margin-top:6px;"><span style="color:#94A3B8; font-weight:500;">Tanggal Bayar</span><span style="font-weight:600; color:#059669;">15 Nov 2026, 22:27 WIB</span></div>
                                    </div>
                                </div>
                            </div>

                            {{-- Billed To + Payment & Fulfillment --}}
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; padding:12px 0 14px; border-bottom:1px solid #F1F5F9;">
                                <div style="min-width:0;">
                                    <div style="display:flex; align-items:center; gap:8px; margin-bottom:8px;">
                                        <span style="font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:0.08em; color:#94A3B8;">Billed To</span>
                                    </div>
                                    <div style="font-family:'Plus Jakarta Sans',Arial,sans-serif; font-weight:600; font-size:16px; color:#0F172A;">Pembeli 2</div>
                                    <div style="margin-top:10px; display:flex; flex-direction:column; gap:6px; font-size:12px; color:#475569;">
                                        <span style="display:inline-flex; align-items:center; gap:8px;"><svg style="color:#635EE2; flex-shrink:0;" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>pembeli-2@example.com</span>
                                        <span style="display:inline-flex; align-items:center; gap:8px;"><svg style="color:#635EE2; flex-shrink:0;" width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>+628123456789</span>
                                        <span style="display:flex; align-items:flex-start; gap:8px;"><svg style="color:#635EE2; flex-shrink:0; margin-top:2px;" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg><span style="line-height:1.5;">Jl. Pati No.165, Bendungan, Kec. Cilegon, Kota Cilegon, Banten 42417</span></span>
                                    </div>
                                </div>
                                <div style="background:#F8FAFC; border:1px solid #E2E8F0; border-radius:12px; padding:16px; align-self:stretch;">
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
                            <table style="width:100%; border-collapse:collapse; margin-top:10px;">
                                <thead>
                                    <tr style="border-bottom:1px solid #E2E8F0;">
                                        <th style="text-align:left; padding:9px 16px 9px 0; width:41%; font-size:11px; font-weight:600; letter-spacing:0.08em; text-transform:uppercase; color:#94A3B8;">Item &amp; SKU</th>
                                        <th style="text-align:center; padding:9px 8px; width:7%; font-size:11px; font-weight:600; letter-spacing:0.08em; text-transform:uppercase; color:#94A3B8;">Qty</th>
                                        <th style="text-align:right; padding:9px 12px; width:16%; font-size:11px; font-weight:600; letter-spacing:0.08em; text-transform:uppercase; color:#94A3B8;">Harga Satuan</th>
                                        <th style="text-align:right; padding:9px 12px; width:16%; font-size:11px; font-weight:600; letter-spacing:0.08em; text-transform:uppercase; color:#94A3B8;">Diskon Item</th>
                                        <th style="text-align:right; padding:9px 0 9px 12px; width:20%; font-size:11px; font-weight:600; letter-spacing:0.08em; text-transform:uppercase; color:#94A3B8;">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr style="border-bottom:1px solid #F1F5F9;">
                                        <td style="padding:9px 16px 9px 0; vertical-align:top;">
                                            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
                                                <span style="font-size:13px; font-weight:600; color:#0F172A; line-height:1.4;">[REVERSE:1999] Burning the Last Tethers Drake Metal Brooch</span>
                                            </div>
                                            <div style="font-size:11px; color:#64748B; margin-top:4px; font-family:'Roboto Mono',monospace;">SKU: <span style="color:#475569;">*荆棘与烈火*德雷克金属胸针</span></div>
                                        </td>
                                        <td style="padding:9px 8px; vertical-align:top; text-align:center; font-size:13px; font-weight:500; color:#334155;">1</td>
                                        <td style="padding:9px 12px; vertical-align:top; text-align:right; font-family:'Roboto Mono',monospace; font-size:12px; color:#475569;">Rp 170.000</td>
                                        <td style="padding:9px 12px; vertical-align:top; text-align:right; font-family:'Roboto Mono',monospace; font-size:12px; color:#059669;">- Rp 35.464</td>
                                        <td style="padding:9px 0 9px 12px; vertical-align:top; text-align:right; font-family:'Roboto Mono',monospace; font-size:12px; font-weight:600; color:#0F172A;">Rp 134.536</td>
                                    </tr>
                                    <tr id="pv_refrow" style="background:#FFF1F2; border-bottom:1px solid #F1F5F9;">
                                        <td style="padding:9px 16px 9px 0; vertical-align:top;">
                                            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
                                                <span style="font-size:13px; font-weight:600; color:#334155; line-height:1.4;">[REVERSE:1999] Sewing Box Series Wristwatch - Random</span>
                                                <span id="pv_itembadge" style="display:inline-flex; align-items:center; padding:2px 6px; border-radius:4px; font-size:10px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; background:#FFF1F2; color:#E11D48; border:1px solid #FECDD3;">Refunded</span>
                                            </div>
                                            <div style="display:flex; flex-wrap:wrap; gap:4px 12px; align-items:center; font-size:11px; color:#64748B; margin-top:4px;"><span>Tipe: <strong style="font-weight:500; color:#475569;">Random</strong></span><span style="font-family:'Roboto Mono',monospace;">SKU: *箱中缝缝补*系列腕表</span></div>
                                        </td>
                                        <td id="pv_refqty" style="padding:9px 8px; vertical-align:top; text-align:center; font-size:13px; font-weight:500; color:#94A3B8;"><span style="text-decoration:line-through;">1</span><span style="display:block; font-size:10px; font-weight:600; color:#E11D48;">0</span></td>
                                        <td id="pv_refprice" style="padding:9px 12px; vertical-align:top; text-align:right; font-family:'Roboto Mono',monospace; font-size:12px; color:#94A3B8; text-decoration:line-through;">Rp 255.000</td>
                                        <td id="pv_refdisc" style="padding:9px 12px; vertical-align:top; text-align:right; font-family:'Roboto Mono',monospace; font-size:12px; color:#94A3B8; text-decoration:line-through;">- Rp 35.464</td>
                                        <td id="pv_refsumitem" style="padding:9px 0 9px 12px; vertical-align:top; text-align:right; font-family:'Roboto Mono',monospace; font-size:12px;"><span style="color:#94A3B8; text-decoration:line-through; display:block;">Rp 219.536</span><span style="font-size:11px; font-weight:600; color:#E11D48;">Rp 0</span></td>
                                    </tr>
                                </tbody>
                            </table>

                            {{-- Koin & catatan skema + kalkulasi --}}
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:32px; margin-top:10px; margin-bottom:40px;">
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
                                    <div id="pv_refsum" style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px; color:#E11D48;"><span>Pengembalian Dana <span style="font-size:10px; color:#FB7185; display:block;">(15 Nov 2026)</span></span><span style="font-weight:500; font-family:'Roboto Mono',monospace; flex-shrink:0;">- Rp 219.536</span></div>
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
                        <div style="margin:auto 44px 0; padding-top:12px; border-top:1px solid #F1F5F9;">
                            <div style="display:flex; justify-content:space-between; align-items:center; gap:16px;">
                                <div id="pv_footer" style="font-size:11px; color:#64748B; line-height:1.5; max-width:440px;">{!! str_replace('Mercatoria', '<strong class="pv-accent" style="color:'.e($accent).';">Mercatoria</strong>', e($design['doc_footer_text'] ?: 'Terima kasih telah berbelanja di Mercatoria. Simpan dokumen ini sebagai bukti pembayaran resmi untuk klaim pesanan maupun layanan pelanggan.')) !!}</div>
                                <div style="display:inline-flex; align-items:center; gap:8px; padding:6px 12px; border-radius:8px; background:#F8FAFC; border:1px solid #E2E8F0; font-size:11px; font-weight:500; color:#334155; flex-shrink:0;"><svg style="color:#059669; flex-shrink:0;" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg><span>Verified Digital Receipt &mdash; No physical signature required</span></div>
                            </div>
                            <div style="margin-top:10px; padding-top:10px; border-top:1px solid #F1F5F9; display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap;">
                                <div style="display:flex; flex-wrap:wrap; gap:8px 16px; align-items:center; font-size:11px; font-weight:500; color:#475569;">
                                    <span style="display:inline-flex; align-items:center; gap:6px;"><svg style="color:#202585; flex-shrink:0;" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg>mercatoria.id</span>
                                    <span style="display:inline-flex; align-items:center; gap:6px;"><svg style="color:#202585; flex-shrink:0;" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>cs@mercatoria.id</span>
                                </div>
                                <div id="pv_socials" style="display:flex; flex-wrap:wrap; gap:8px 16px; align-items:center; font-size:11px; color:#475569; justify-content:flex-end;"></div>
                            </div>
                        </div>
                    </div>

                {{-- ─── PAPER: PACKING LIST (pandu gudang; tanpa alamat pembeli) ─── --}}
                <div id="pv_paper_packing" style="display:none; width:794px; background:#fff; box-shadow:0 20px 25px -5px rgba(32,37,133,0.06), 0 8px 10px -6px rgba(99,94,226,0.04); border:1px solid #e2e8f0; border-radius:16px; aspect-ratio:210/297; padding:0 0 24px; overflow:hidden; font-family:'Inter',Arial,sans-serif; font-size:12px; color:#0f172a; position:relative; flex-direction:column;">
                        <div style="position:absolute; top:0; left:0; right:0; height:6px; background:linear-gradient(90deg,#202585,#635EE2,#67CCF7);"></div>
                        <div style="padding:40px 44px 0; flex:1; min-height:0; display:flex; flex-direction:column;">
                            {{-- Header: brand kiri, judul + metadata kanan --}}
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:32px; padding-bottom:14px; border-bottom:1px solid #F1F5F9;">
                                <div style="min-width:0;">
                                    <img src="{{ $logoDataUri }}" alt="" style="display: {{ $logoDataUri ? 'block' : 'none' }}; max-height:{{ (int) ($design['doc_logo_size'] ?? 56) }}px; width:auto;">
                                    <div style="display: {{ $logoDataUri ? 'none' : 'block' }};">
                                        <div style="font-family:'Cinzel',serif; font-size:26px; font-weight:600; letter-spacing:0.06em; color:#635EE2; line-height:1;">MERCATORIA</div>
                                        <div style="font-family:'Cinzel',serif; margin-top:6px; font-size:9.5px; font-weight:500; letter-spacing:0.14em; text-transform:uppercase; color:#67CCF7;">Merch For Better Future</div>
                                    </div>
                                </div>
                                <div style="text-align:right; flex-shrink:0;">
                                    <h1 style="font-family:'Plus Jakarta Sans',Arial,sans-serif; margin:0; font-size:28px; font-weight:700; letter-spacing:-0.02em; text-transform:uppercase; color:{{ $accent }}; line-height:1.1;">Packing List</h1>
                                    <div style="margin-top:10px; font-size:12px;">
                                        <div style="display:flex; justify-content:flex-end; gap:16px;"><span style="color:#94A3B8; font-weight:500;">No. Order</span><span style="font-weight:600; color:#0F172A; font-family:'Roboto Mono',monospace;">#321</span></div>
                                        <div style="display:flex; justify-content:flex-end; gap:16px; margin-top:6px;"><span style="color:#94A3B8; font-weight:500;">Tanggal Order</span><span style="font-weight:500; color:#334155;">10 November 2026</span></div>
                                        <div style="display:flex; justify-content:flex-end; gap:16px; margin-top:6px;"><span style="color:#94A3B8; font-weight:500;">Pembeli</span><span style="font-weight:500; color:#334155;">Pembeli 2</span></div>
                                        <div style="display:flex; justify-content:flex-end; gap:16px; margin-top:6px;"><span style="color:#94A3B8; font-weight:500;">Platform</span><span style="font-weight:600; color:#047857;">Toco</span></div>
                                    </div>
                                </div>
                            </div>

                            {{-- Tabel centang isi paket --}}
                            <table style="width:100%; border-collapse:collapse; margin-top:10px;">
                                <thead>
                                    <tr style="border-bottom:1px solid #E2E8F0;">
                                        <th style="width:6%; padding:9px 8px 9px 0; font-size:11px; font-weight:600; letter-spacing:0.08em; text-transform:uppercase; color:#94A3B8; text-align:center;">✓</th>
                                        <th style="width:54%; padding:9px 12px 9px 0; font-size:11px; font-weight:600; letter-spacing:0.08em; text-transform:uppercase; color:#94A3B8; text-align:left;">Produk &amp; SKU</th>
                                        <th style="width:24%; padding:9px 8px; font-size:11px; font-weight:600; letter-spacing:0.08em; text-transform:uppercase; color:#94A3B8; text-align:left;">Varian</th>
                                        <th style="width:16%; padding:9px 0 9px 8px; font-size:11px; font-weight:600; letter-spacing:0.08em; text-transform:uppercase; color:#94A3B8; text-align:center;">Qty</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr style="border-bottom:1px solid #F1F5F9;">
                                        <td style="padding:10px 8px 10px 0; text-align:center; vertical-align:top;"><span style="display:inline-block; width:15px; height:15px; border:1.5px solid #94A3B8; border-radius:4px;"></span></td>
                                        <td style="padding:10px 12px 10px 0; vertical-align:top;">
                                            <div style="font-size:13px; font-weight:600; color:#0F172A; line-height:1.4;">[REVERSE:1999] Burning the Last Tethers Drake Metal Brooch</div>
                                            <div style="font-size:11px; color:#64748B; margin-top:3px; font-family:'Roboto Mono',monospace;">SKU: *荆棘与烈火*德雷克金属胸针</div>
                                        </td>
                                        <td style="padding:10px 8px; vertical-align:top; font-size:12px; color:#475569;">—</td>
                                        <td style="padding:10px 0 10px 8px; vertical-align:top; text-align:center; font-family:'Roboto Mono',monospace; font-size:13px; font-weight:600; color:#0F172A;">1</td>
                                    </tr>
                                    <tr style="border-bottom:1px solid #F1F5F9;">
                                        <td style="padding:10px 8px 10px 0; text-align:center; vertical-align:top;"><span style="display:inline-block; width:15px; height:15px; border:1.5px solid #94A3B8; border-radius:4px;"></span></td>
                                        <td style="padding:10px 12px 10px 0; vertical-align:top;">
                                            <div style="font-size:13px; font-weight:600; color:#0F172A; line-height:1.4;">[REVERSE:1999] Sewing Box Series Wristwatch - Random</div>
                                            <div style="font-size:11px; color:#64748B; margin-top:3px; font-family:'Roboto Mono',monospace;">SKU: *箱中缝缝补*系列腕表</div>
                                        </td>
                                        <td style="padding:10px 8px; vertical-align:top; font-size:12px; color:#475569;">Random</td>
                                        <td style="padding:10px 0 10px 8px; vertical-align:top; text-align:center; font-family:'Roboto Mono',monospace; font-size:13px; font-weight:600; color:#0F172A;">1</td>
                                    </tr>
                                </tbody>
                            </table>

                            {{-- Catatan pembelian --}}
                            <div style="margin-top:16px; background:#FEF3C7; border:1px solid #FDE68A; border-radius:12px; padding:12px 16px; font-size:12px; color:#92400E; line-height:1.5;">
                                <strong style="font-weight:600;">Catatan Pembelian:</strong> Bubble wrap ekstra, tolong bungkus aman.
                            </div>
                        </div>

                        {{-- Footer: panduan + tanda tangan packer --}}
                        <div style="margin:auto 44px 0; padding-top:12px; border-top:1px solid #F1F5F9;">
                            <table style="width:100%; border-collapse:collapse;">
                                <tr>
                                    <td style="vertical-align:bottom; font-size:11px; color:#64748B; line-height:1.5; width:60%;">Periksa isi paket sesuai checklist sebelum ditutup.</td>
                                    <td style="vertical-align:bottom; width:40%; text-align:right;">
                                        <div style="display:inline-block; width:200px; border-top:1px solid #94A3B8; padding-top:6px; font-size:11px; color:#64748B; text-align:center;">Tanda tangan packer</div>
                                    </td>
                                </tr>
                            </table>
                            <div style="margin-top:10px; padding-top:10px; border-top:1px solid #F1F5F9; display:flex; flex-wrap:wrap; gap:8px 16px; align-items:center; font-size:11px; font-weight:500; color:#475569;">
                                <span style="display:inline-flex; align-items:center; gap:6px;"><svg style="color:#202585; flex-shrink:0;" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg>mercatoria.id</span>
                                <span style="display:inline-flex; align-items:center; gap:6px;"><svg style="color:#202585; flex-shrink:0;" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>info@mercatoria.id</span>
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
            var logoSize = document.getElementById('logo_size');
            var email = document.getElementById('email_cs');
            var wa = document.getElementById('whatsapp');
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
                // Ukur paper yang sedang terlihat (bukan wrapper, yang bisa ter-stretch).
                var visible = pvPaperPacking && pvPaperPacking.style.display !== 'none'
                    ? pvPaperPacking : pvPaperInvoice;
                pvScaler.style.height = visible ? visible.getBoundingClientRect().height + 'px' : '';
            }
            fitZoom();
            window.addEventListener('resize', fitZoom);
            window.addEventListener('load', fitZoom);
            var pvBar = document.getElementById('pv_bar');
            var ICONS = {
                globe: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="COLOR" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg>',
                mail: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="COLOR" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>',
                wa: '<svg width="14" height="14" viewBox="0 0 24 24" fill="COLOR"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>',
                ig: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="COLOR" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5" stroke-width="2.4"/></svg>',
                threads: '<svg width="14" height="14" viewBox="0 0 24 24" fill="COLOR"><path d="M12.186 24h-.007c-3.581-.024-6.334-1.205-8.184-3.509C2.35 18.44 1.5 15.586 1.472 12.01v-.017c.03-3.579.879-6.43 2.525-8.482C5.845 1.205 8.6.024 12.18 0h.014c2.746.02 5.043.725 6.826 2.098 1.677 1.29 2.858 3.13 3.509 5.467l-2.04.569c-1.104-3.96-3.898-5.984-8.304-6.015-2.91.022-5.11.936-6.54 2.717C4.307 6.504 3.616 8.914 3.589 12c.027 3.086.718 5.496 2.057 7.164 1.43 1.783 3.631 2.698 6.54 2.717 2.623-.02 4.358-.631 5.8-2.045 1.647-1.613 1.618-3.593 1.09-4.798-.31-.71-.873-1.3-1.634-1.75-.192 1.352-.622 2.446-1.284 3.272-.886 1.102-2.14 1.704-3.73 1.79-1.202.065-2.361-.218-3.259-.801-1.063-.689-1.685-1.74-1.752-2.964-.065-1.19.408-2.285 1.33-3.082.88-.76 2.119-1.207 3.583-1.291a13.853 13.853 0 0 1 3.02.142c-.126-.742-.375-1.332-.75-1.757-.513-.586-1.308-.883-2.359-.89h-.029c-.844 0-1.992.232-2.721 1.32L7.734 7.847c.98-1.454 2.568-2.256 4.478-2.256h.044c3.194.02 5.097 1.975 5.287 5.388.108.046.216.094.321.142 1.49.7 2.58 1.761 3.154 3.07.797 1.82.871 4.79-1.548 7.158-1.85 1.81-4.094 2.628-7.277 2.65Zm1.003-11.69c-.242 0-.487.007-.739.021-1.836.103-2.98.946-2.916 2.143.067 1.256 1.452 1.839 2.784 1.767 1.224-.065 2.818-.543 3.086-3.71a10.5 10.5 0 0 0-2.215-.221z"/></svg>',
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
                pvSocials.innerHTML = socialLine();
                if (wmOn.checked && wmText.value.trim()) {
                    pvWm.textContent = wmText.value.trim();
                    pvWm.style.display = '';
                } else {
                    pvWm.style.display = 'none';
                }
            }

            [brand, email, wa, wmOn, wmText, socIg, socThreads, socX, socFb].forEach(function (el) {
                el.addEventListener('input', apply);
                el.addEventListener('change', apply);
            });
            logoSize.addEventListener('input', function () {
                pvLogo.style.maxHeight = this.value + 'px';
                var packLogo = document.querySelector('#pv_paper_packing img');
                if (packLogo) packLogo.style.maxHeight = this.value + 'px';
                document.getElementById('logo_size_val').textContent = this.value;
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
                    pvRefQty.style.cssText = 'padding:9px 8px; vertical-align:top; text-align:center; font-size:13px; font-weight:500; color:#94A3B8;';
                    pvRefQty.innerHTML = '<span style="text-decoration:line-through;">1</span><span style="display:block; font-size:10px; font-weight:600; color:#E11D48;">0</span>';
                    pvRefPrice.style.cssText = 'padding:9px 12px; vertical-align:top; text-align:right; font-family:\'Roboto Mono\',monospace; font-size:12px; color:#94A3B8; text-decoration:line-through;';
                    pvRefDisc.style.cssText = 'padding:9px 12px; vertical-align:top; text-align:right; font-family:\'Roboto Mono\',monospace; font-size:12px; color:#94A3B8; text-decoration:line-through;';
                    pvRefSumItem.innerHTML = '<span style="color:#94A3B8; text-decoration:line-through; display:block;">Rp 219.536</span><span style="font-size:11px; font-weight:600; color:#E11D48;">Rp 0</span>';
                } else {
                    pvItemBadge.style.display = 'none';
                    pvRefQty.style.cssText = 'padding:9px 8px; vertical-align:top; text-align:center; font-size:13px; font-weight:500; color:#334155;';
                    pvRefQty.textContent = '1';
                    pvRefPrice.style.cssText = 'padding:9px 12px; vertical-align:top; text-align:right; font-family:\'Roboto Mono\',monospace; font-size:12px; color:#475569;';
                    pvRefDisc.style.cssText = 'padding:9px 12px; vertical-align:top; text-align:right; font-family:\'Roboto Mono\',monospace; font-size:12px; color:#059669;';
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

            // ── Toggle dokumen: Invoice / Packing List ──
            var pvPaperInvoice = document.getElementById('pv_paper_invoice');
            var pvPaperPacking = document.getElementById('pv_paper_packing');
            var pvScenarios = document.getElementById('pv_scenarios');
            function showDoc(name) {
                var isInv = name === 'invoice';
                pvPaperInvoice.style.display = isInv ? '' : 'none';
                pvPaperPacking.style.display = isInv ? 'none' : 'flex';
                pvScenarios.style.display = isInv ? 'flex' : 'none';
                document.querySelectorAll('#pv_docs .pv-doc').forEach(function (b) {
                    var on = (b.getAttribute('data-doc') === name);
                    b.classList.remove('bg-[#26222f]', 'text-white', 'font-semibold', 'border-transparent');
                    b.classList.remove('bg-white', 'text-[#555]', 'font-medium', 'border-[#ddd]');
                    if (on) {
                        b.classList.add('bg-[#26222f]', 'text-white', 'font-semibold', 'border-transparent');
                    } else {
                        b.classList.add('bg-white', 'text-[#555]', 'font-medium', 'border-[#ddd]');
                    }
                });
                fitZoom();
            }
            document.querySelectorAll('#pv_docs .pv-doc').forEach(function (b) {
                b.addEventListener('click', function () { showDoc(b.getAttribute('data-doc')); });
            });

            apply();
            setScenario('refund');
            showDoc('invoice');
        })();
    </script>
</div>
@endsection
