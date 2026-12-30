@extends('layouts.app')

@section('title', 'Lanjut ke Pembayaran — MERCATORIA')

@section('content')
    {{-- Font Roboto + background #f7f7f7 (sama dengan beranda/produk/keranjang) --}}
    @include('frontend.partials._auth-style')

    @php
        $initialSubtotal = collect($lines)->sum(fn ($l) => $l['final_price_bersih'] * $l['qty']);
        $needsVerify = auth()->user() && ! auth()->user()->hasVerifiedEmail();
        // Sócio tidak mengisi tanggal lahir saat daftar (revisi v4.21) — dihitung di controller.
        $needsDob = $needsDob ?? false;
        $hasBundle = $items->contains(fn ($i) => $i->bundle_group_id);
        $warnIcon = '<svg width="16" height="16" viewBox="0 0 16 16" fill="#26222f" aria-hidden="true"><path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5m.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2"/></svg>';
    @endphp

    <div class="ck-box">
        <h1 class="ck-title">Lanjut ke Pembayaran</h1>

        @if ($errors->any())
            <div class="ck-notice is-error">
                <ul>
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($needsVerify || $needsDob)
            <div class="ck-notice">
                {!! $warnIcon !!}
                <span>
                    @if ($needsVerify)
                        Email kamu belum diverifikasi. Verifikasi dulu agar pesananmu bisa diproses.
                        <form method="POST" action="{{ route('verification.resend') }}" style="display:inline">@csrf<button type="submit" class="ck-resend">Kirim ulang link verifikasi</button></form>
                    @endif
                    @if ($needsVerify && $needsDob)
                        <br>
                    @endif
                    @if ($needsDob)
                        Tanggal lahir belum diisi.
                        <a href="{{ route('profile.complete') }}">Lengkapi tanggal lahir</a>
                        ·
                        <a href="{{ route('profile.edit') }}">Isi sekalian di Edit Profil</a>
                    @endif
                </span>
            </div>
        @endif

        @if ($hasBundle)
            <div class="ck-notice">
                {!! $warnIcon !!}
                <span>Slot Split Box baru terkunci setelah bukti bayar diunggah — sebelum itu slot bisa diambil orang lain.</span>
            </div>
        @endif

        <form id="checkout-form" method="POST" action="{{ route('checkout.store') }}">
            @csrf

            @foreach ($items as $item)
                <input type="hidden" name="cart_item_ids[]" value="{{ $item->id }}">
            @endforeach

            {{-- Hidden fields — di-manage JS --}}
            <input type="hidden" name="discount_type" id="discount_type_hidden" value="none">
            <input type="hidden" name="user_voucher_id" id="user_voucher_id_hidden" value="">

            <div class="ck-cols">

                {{-- ═════ KIRI ═════ --}}
                <div>
                    {{-- Alamat --}}
                    <section class="ck-sec">
                        <h2>Alamat Pengiriman</h2>
                        @php $u = auth()->user(); @endphp
                        <div class="ck-body">
                            <p class="ck-addr-name">{{ $u->name }}</p>
                            <p class="ck-addr-line">{{ $u->alamat ?? '—' }}</p>
                            @if ($u->kecamatan || $u->kota || $u->provinsi || $u->kode_pos)
                                <p class="ck-addr-line">
                                    {{ collect([
                                        $u->kecamatan ? 'Kec. ' . $u->kecamatan : null,
                                        $u->kota ? ($u->provinsi ? $u->kota . ', ' . $u->provinsi : $u->kota) : $u->provinsi,
                                        $u->kode_pos ? 'Kode Pos ' . $u->kode_pos : null,
                                    ])->filter()->implode(' — ') }}
                                </p>
                            @endif
                            <p class="ck-addr-line">{{ $u->no_hp ?? '—' }}</p>
                            <a href="{{ route('profile.edit') }}" class="ck-addr-link">Ubah alamat</a>
                        </div>
                    </section>

                    {{-- Produk --}}
                    <section class="ck-sec">
                        <h2>Item Pesanan</h2>
                        <div class="ck-table-wrap">
                            <table class="ck-table">
                                <thead>
    <tr>
        <th style="width:32px">No</th>
        <th style="width:76px"></th>
        <th>Produk</th>
        <th>Harga</th>
        <th>Jumlah</th>
        <th style="text-align:right;padding-right:20px">Subtotal</th>
    </tr>
</thead>
                                <tbody>
    @foreach ($items as $index => $item)
        @php $img = $item->variant?->image_path ?? $item->product->image_path; @endphp
        <tr>
            <td data-label="No" style="color:#26222f;font-weight:500;font-size:14px;">{{ $loop->iteration }}</td>
            <td data-label="Foto">
                <span class="ck-thumb">
                    <x-product-image :path="$img" :alt="$item->product->name" />
                </span>
            </td>
            <td data-label="Produk">
                <p class="ck-item-name">{{ $item->product->name }}</p>
                @if ($item->variant)
                    <p class="ck-item-var">{{ $item->variant->attributeLabel() ?? 'Varian: '.$item->variant->name }}</p>
                @endif
            </td>
            <td data-label="Harga">{{ format_rp($lines[$index]['final_price_bersih']) }}</td>
            <td data-label="Jumlah">{{ $item->qty }}</td>
            <td data-label="Subtotal" style="text-align:right;padding-right:20px">{{ format_rp($lines[$index]['final_price_bersih'] * $item->qty) }}</td>
        </tr>
    @endforeach
</tbody>
                            </table>
                        </div>
                        {{-- Mobile-only: kartu item ala keranjang --}}
                        <div class="ck-mob-items">
                            @foreach ($items as $index => $item)
                                @php $img = $item->variant?->image_path ?? $item->product->image_path; @endphp
                                <div class="ck-mob-card">
                                    <span class="ck-thumb"><x-product-image :path="$img" :alt="$item->product->name" /></span>
                                    <div class="ck-mob-info">
                                        <p class="ck-item-name">{{ $item->product->name }}</p>
                                        @if ($item->variant)
                                            <p class="ck-item-var">{{ $item->variant->attributeLabel() ?? 'Varian: '.$item->variant->name }}</p>
                                        @endif
                                        <div class="ck-mob-stats">
                                            <div><span class="ck-mob-label">Harga</span>{{ format_rp($lines[$index]['final_price_bersih']) }}</div>
                                            <div><span class="ck-mob-label">Jumlah</span>{{ $item->qty }}</div>
                                            <div><span class="ck-mob-label">Subtotal</span>{{ format_rp($lines[$index]['final_price_bersih'] * $item->qty) }}</div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    {{-- Pengiriman & Pembayaran --}}
                    <section class="ck-sec">
                        <h2>Pengiriman & Pembayaran</h2>
                        <div class="ck-body">
                            {{-- Satu grup: marketplace (Toco/Shopee) atau kurir (JNE).
                                 JNE disimpan sebagai platform=manual + courier=jne supaya
                                 laporan lama tetap membaca satu kolom. --}}
                            <div class="ck-field">
                                <span class="ck-label">Pengiriman</span>
                                <div class="ck-group">
                                    <span class="ck-group-label">Marketplace</span>
                                    <div class="ck-opts ck-opts--platform">
                                        <label class="ck-opt"><input type="radio" name="platform" value="toco" class="summary-trigger" checked><span>Toco</span></label>
                                        <label class="ck-opt"><input type="radio" name="platform" value="shopee" class="summary-trigger"><span>Shopee</span></label>
                                    </div>
                                </div>
                                <div class="ck-group">
                                    <span class="ck-group-label">Kurir</span>
                                    <div class="ck-opts ck-opts--platform ck-opts--courier">
                                        <label class="ck-opt"><input type="radio" name="platform" value="manual" data-courier="jne" class="summary-trigger"><span>JNE<small>Dikirim langsung</small></span></label>
                                        <label class="ck-opt"><input type="radio" name="platform" value="manual" data-courier="jnt" class="summary-trigger"><span>J&T<small>Dikirim langsung</small></span></label>
                                        <label class="ck-opt"><input type="radio" name="platform" value="manual" data-courier="lion" class="summary-trigger"><span>Lion Parcel<small>Dikirim langsung</small></span></label>
                                    </div>
                                </div>
                                <input type="hidden" name="courier" id="courier_hidden" value="">

                                {{-- Layanan kurir: radio button kecil (bukan dropdown)
                                     dari tarif yang sudah dihitung server. Nominal dikirim hanya
                                     untuk ditampilkan — server menghitung ulang saat pesanan
                                     dibuat, jadi nilai ini tidak bisa dipalsukan. --}}
                                <div class="ck-field" id="shipping-service-field" style="display:none; margin-top:14px;">
                                    <span class="ck-label">Layanan Pengiriman</span>

                                    @if ($shippingGroups !== [])
                                        <div class="ck-opts ck-opts--service">
                                            @foreach ($shippingGroups as $group)
                                                @foreach ($group['options'] as $opt)
                                                    <label class="ck-opt ck-opt--sm">
                                                        <input type="radio" name="shipping_service" value="{{ $opt['code'] }}:{{ $opt['service'] }}"
                                                               data-cost="{{ (int) $opt['cost'] }}" class="summary-trigger">
                                                        <span>{{ $opt['group'] }} {{ $opt['service'] }} — {{ format_rp($opt['cost']) }}{{ $opt['etd'] ? ' · '.$opt['etd'] : '' }}</span>
                                                    </label>
                                                @endforeach
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="ck-hint">Ongkir untuk alamatmu belum bisa dihitung otomatis. Pesanan tetap bisa dibuat dan ongkir akan ditagih admin setelah dicek.</p>
                                    @endif
                                </div>
                            </div>

                            <div class="ck-field">
                                <span class="ck-label">Skema Pembayaran</span>
                                <div class="ck-opts">
                                    <label class="ck-opt"><input type="radio" name="scheme" value="fp" class="summary-trigger" checked><span>Bayar Penuh<small>Langsung lunas</small></span></label>
                                    @if (! $isReseller)
                                        {{-- DP disembunyikan otomatis saat pembeli memilih kurir:
                                             ongkir & asuransi harus lunas di muka, tidak bisa
                                             dicicil. Aturan yang sama dijaga di server. --}}
                                        <label class="ck-opt" id="scheme-dp-opt"><input type="radio" name="scheme" value="dp" class="summary-trigger"><span>DP<small>50% dulu, sisanya saat barang tiba</small></span></label>
                                    @endif
                                </div>
                            </div>

                            <div class="ck-field">
                                <span class="ck-label">Metode Pembayaran</span>
                                <div class="ck-opts ck-opts--pay">
                                    @foreach ($methods as $method)
                                        <label class="ck-opt">
                                            <input type="radio" name="payment_method" value="{{ $method->code }}" class="summary-trigger" {{ $method->code === "bca" ? "checked" : "" }}>
                                            <span>{{ $method->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- ═══ Diskon — Koin & Voucher (exclusive) ═══ --}}
                    {{-- PRD 52: koin & voucher bukan benefit Sócio — blok tidak dirender. --}}
                    @unless ($isReseller)
                    <section class="ck-sec">
                        <h2>Diskon</h2>
                        <div class="ck-body">

                            {{-- Koin --}}
                            <div class="ck-field">
                                <label class="ck-disc-toggle" for="use_coin">
                                    <input type="checkbox" id="use_coin" value="1">
                                    <span class="ck-disc-label">Gunakan Koin</span>
                                    <span class="ck-disc-info">Saldo: {{ number_format($coinBalance, 0, ',', '.') }} koin</span>
                                </label>
                                <div id="coin-box" hidden style="margin-top:12px;">
                                    <label for="coin_amount" class="ck-label">Jumlah Koin</label>
                                    <input type="number" name="coin_amount" id="coin_amount" min="0" max="{{ min($coinBalance, $maxCoin) }}"
                                           placeholder="0" class="ck-input summary-trigger">
                                    <p class="ck-hint">Maksimal dipakai {{ number_format($maxCoin, 0, ',', '.') }} koin</p>
                                </div>
                            </div>

                            {{-- Voucher — SELALU TAMPIL (input manual + kartu jika ada) --}}
                            <div class="ck-field">
                                <label class="ck-disc-toggle" for="use_voucher">
                                    <input type="checkbox" id="use_voucher" value="1">
                                    <span class="ck-disc-label">Gunakan Voucher</span>
                                    @if ($userVouchers->isNotEmpty())
                                        <span class="ck-disc-info">{{ $userVouchers->count() }} tersedia</span>
                                    @endif
                                </label>

                                <div id="voucher-box" hidden style="margin-top:12px;">
                                    {{-- INPUT MANUAL — selalu ada, user bisa ketik kode sendiri --}}
                                    <label for="voucher_code" class="ck-label">Kode Voucher</label>
                                    <div style="display:flex; gap:8px; align-items:stretch;">
                                        <input type="text" id="voucher_code" placeholder="Ketik kode voucher kamu di sini..."
                                               class="ck-input" autocomplete="off" spellcheck="false" style="flex:1;">
                                        <button type="button" id="voucher_apply" style="flex:none; height:42px; padding:0 18px; border:1px solid #26222f; background:#26222f; color:#fff; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer;">Pakai</button>
                                    </div>
                                    <p id="voucher_msg" style="display:none; margin:8px 0 0; font-size:12px; line-height:18px;"></p>

                                    {{-- Kartu voucher — hanya jika punya voucher --}}
                                    @if ($userVouchers->isNotEmpty())
                                        <p class="ck-hint" style="margin-top:14px;">Atau pilih dari voucher kamu:</p>
                                        <div class="ck-voucher-list">
                                            @foreach ($userVouchers as $uv)
                                                <div class="ck-voucher-card"
                                                     data-id="{{ $uv->id }}"
                                                     data-code="{{ strtoupper($uv->voucher->code) }}">
                                                    <span class="v-code">{{ $uv->voucher->code }}</span>
                                                    <span class="v-nominal">Potong {{ format_rp($uv->voucher->nominal) }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>

                        </div>
                    </section>
                    @endunless

                    {{-- PRD 52 v4.20: Catatan Bonusan PO — hanya Sócio --}}
                    @if ($isReseller)
                        <section class="ck-sec">
                            <h2>Catatan Bonusan PO</h2>
                            <div class="ck-body">
                                <textarea name="bonus_note" id="bonus_note" rows="3" maxlength="500" class="ck-input"
                                          placeholder="Tulis bonusan official yang kamu mau per item, contoh: PUBG-Mobile photocard char A, Blue Archive can badge set B. Kalau tidak ada, kosongkan."
                                          aria-label="Catatan bonusan PO"></textarea>
                            </div>
                        </section>
                    @endif

                    {{-- Catatan --}}
                    <section class="ck-sec">
                        <h2>Catatan untuk Mercatoria</h2>
                        <div class="ck-body">
                            <textarea name="customer_note" id="customer_note" rows="3" maxlength="500" class="ck-input"
                                      placeholder="Contoh: bubble wrap extra, packing rapi, mau bonus A/B" aria-label="Catatan untuk Mercatoria"></textarea>
                        </div>
                    </section>
                </div>

                {{-- ═════ KANAN: ringkasan — dinamis real-time ═════ --}}
                <aside class="ck-side">
                    <section class="ck-sec">
                        <h2>Ringkasan Pembayaran</h2>
                        <dl class="ck-sum">
                            <div class="ck-sum-row"><dt>Subtotal</dt><dd id="sum-subtotal">{{ format_rp($initialSubtotal) }}</dd></div>
                            <div class="ck-sum-row is-minus" id="row-discount" style="display:none;"><dt>Diskon</dt><dd id="sum-discount">- Rp0</dd></div>
                            <div class="ck-sum-row is-main"><dt>Total Harga Barang</dt><dd id="sum-total">{{ format_rp($initialSubtotal) }}</dd></div>
                            {{-- Ongkir & premi asuransi tampil SEBELUM total bayar, sebagai
                                 biaya pengiriman yang berdiri sendiri — bukan bagian harga
                                 barang. Dasar DP tetap barang + keduanya (aturan kurir
                                 harus dibayar penuh), tapi pembeli perlu melihat asalnya. --}}
                            <div class="ck-sum-row is-muted" id="row-ongkir" style="display:none;"><dt id="sum-ongkir-label">Ongkir</dt><dd id="sum-ongkir">Rp 0</dd></div>
                            <div class="ck-sum-row is-muted" id="row-asuransi" style="display:none;"><dt>Asuransi Pengiriman</dt><dd id="sum-asuransi">Rp 0</dd></div>
                            <div class="ck-sum-row is-muted" id="row-fee-qris" style="display:none;"><dt>Fee QRIS</dt><dd id="sum-fee-qris">Rp0</dd></div>
                            <div class="ck-sum-row is-total"><dt>Bayar di Web</dt><dd id="sum-tagihan">{{ format_rp($initialSubtotal) }}</dd></div>
                            <div class="ck-sum-row is-muted" id="row-estimasi" style="display:none;"><dt id="sum-estimasi-label">Bayar di CO Toco</dt><dd id="sum-estimasi">Rp0</dd></div>
                            <div class="ck-sum-row is-muted" id="row-fee-co"><dt id="sum-fee-co-label">Bayar di CO Toco</dt><dd id="sum-fee-co">Rp0</dd></div>
                        </dl>
                        <x-button type="submit" class="ck-go">Buat Pesanan</x-button>
                    </section>
                </aside>

            </div>
        </form>

        <script>
            (function () {
                const form = document.getElementById('checkout-form');
                const token = form.querySelector('input[name=_token]').value;
                const cartItemIds = @json($items->pluck('id'));
                const rp = (value) => 'Rp ' + Number(value || 0).toLocaleString('id-ID');

                // ═══ Server config → JS ═══
                const CONFIG = {
                    subtotal: @json($initialSubtotal),
                    maxCoin: @json((float) $maxCoin),
                    qrisThreshold: @json((float) setting('qris_threshold', 500000)),
                    qrisRate: @json((float) setting('fee_qris_percent', 0.03)) / 100,
                    dpPercent: @json((float) setting('dp_minimum_percent', 50)) / 100,
                    feeShopeeFp: @json((float) setting('fee_shopee_fp', 2000)),
                    feeTocoFp: @json((float) setting('fee_toco_fp', 1)),
                    feeShopeeDp: @json((float) setting('fee_shopee_dp', 25)) / 100,
                    feeTocoDp: @json((float) setting('fee_toco_dp', 0)),
                    // Premi asuransi = persen dari nilai barang setelah diskon,
                    // dengan minimum dari setting. Dihitung ulang di server saat
                    // pesanan dibuat; angka di sini hanya untuk tampilan instan.
                    insurancePercent: @json((float) $insurancePercent) / 100,
                    insuranceRates: @json($insuranceRates ?? ['jne' => 0.2, 'jnt' => 0.2, 'lion' => 0.4]),
                    insuranceMin: @json((float) setting('insurance_min_cost', 0)),
                };

                // ═══ Voucher lookup maps ═══
                const voucherById = {};
                const voucherByCode = {};
                @foreach ($userVouchers as $uv)
                    @php $nom = (float) $uv->voucher->nominal; @endphp
                    voucherById[{{ $uv->id }}] = { code: '{{ strtoupper($uv->voucher->code) }}', nominal: {{ $nom }} };
                    voucherByCode['{{ strtoupper($uv->voucher->code) }}'] = { id: {{ $uv->id }}, nominal: {{ $nom }} };
                @endforeach

                // ═══ Element refs ═══
                const useCoin = document.getElementById('use_coin');
                const useVoucher = document.getElementById('use_voucher');
                const coinBox = document.getElementById('coin-box');
                const coinAmount = document.getElementById('coin_amount');
                const voucherBox = document.getElementById('voucher-box');
                const voucherCodeInput = document.getElementById('voucher_code');
                const discountTypeHidden = document.getElementById('discount_type_hidden');
                const voucherIdHidden = document.getElementById('user_voucher_id_hidden');
                const rowFeeQris = document.getElementById('row-fee-qris');
                const rowEstimasi = document.getElementById('row-estimasi');
                const rowFeeCo = document.getElementById('row-fee-co');
                const rowDiscount = document.getElementById('row-discount');
                const rowOngkir = document.getElementById('row-ongkir');
                const rowAsuransi = document.getElementById('row-asuransi');
                const sumOngkir = document.getElementById('sum-ongkir');
                const sumOngkirLabel = document.getElementById('sum-ongkir-label');
                const sumAsuransi = document.getElementById('sum-asuransi');
                const shippingServiceField = document.getElementById('shipping-service-field');
                const schemeDpOpt = document.getElementById('scheme-dp-opt');
                const courierHidden = document.getElementById('courier_hidden');

                function getShippingService() {
                    return document.querySelector('input[name="shipping_service"]:checked');
                }

                // ═══ Ongkir & premi asuransi ═══
                // Nilai diambil dari tarif yang sudah dirender server (atribut
                // data-cost), BUKAN dihitung ulang dari tabel kurir di browser.
                // Server tetap menghitung ulang saat pesanan dibuat; ini hanya
                // supaya ringkasan langsung berubah saat pembeli ganti layanan.
                function getShippingCost() {
                    if (form.platform.value !== 'manual') return 0;
                    const svc = getShippingService();
                    return svc ? (parseInt(svc.dataset.cost) || 0) : 0;
                }

                // Premi dihitung dari nilai barang setelah diskon (bukan dari
                // ongkir), persis seperti ShippingCalculatorService::insuranceCost.
                function getInsuranceCost(totalBarang) {
                    if (form.platform.value !== 'manual') return 0;
                    // Premi per kurir: JNE 0.2%, J&T 0.2%, Lion Parcel 0.4%.
                    const svc = getShippingService();
                    const courier = svc ? String(svc.value).split(':')[0] : 'jne';
                    const rate = (CONFIG.insuranceRates && CONFIG.insuranceRates[courier]) || CONFIG.insurancePercent;
                    if (!rate) return 0;
                    const premi = Math.round(totalBarang * (rate / 100));
                    return Math.max(CONFIG.insuranceMin || 0, premi);
                }

                // Label ongkir memakai layanan yang dipilih supaya pembeli tahu
                // tarif mana yang sedang dilihat (JNE REG vs JTR).
                function shippingLabel() {
                    const svc = getShippingService();
                    if (!svc) return 'Ongkir';
                    const label = svc.nextElementSibling ? svc.nextElementSibling.textContent.split(' — ')[0].trim() : '';
                    return label ? 'Ongkir (' + label + ')' : 'Ongkir';
                }

                let selectedVoucherId = 0;

                // ═══ Voucher card click → isi input ═══
                document.querySelectorAll('.ck-voucher-card').forEach(function (card) {
                    card.addEventListener('click', function () {
                        // Toggle: kalau udah active, unselect
                        if (this.classList.contains('is-active')) {
                            voucherCodeInput.value = '';
                        } else {
                            voucherCodeInput.value = this.dataset.code;
                        }
                        onAnyChange();
                    });
                });

                // ═══ Exclusive: Koin ↔ Voucher ═══
                if (useCoin) useCoin.addEventListener('change', function () {
                    if (this.checked && useVoucher) useVoucher.checked = false;
                    onAnyChange();
                });

                if (useVoucher) useVoucher.addEventListener('change', function () {
                    if (this.checked && useCoin) useCoin.checked = false;
                    onAnyChange();
                });

                // ═══ Sync all UI + hidden fields ═══
                function syncAll() {
                    // Toggle boxes
                    coinBox.hidden = !useCoin.checked;
                    voucherBox.hidden = !useVoucher.checked;

                    // Jalur kurir: courier wajib ikut, kalau marketplace dikosongkan
                    // supaya validasi server (required_if) tidak menolak order lama.
                    const manual = form.platform.value === 'manual';
                    const selectedCourier = manual ? (form.querySelector('input[name="platform"]:checked')?.dataset?.courier || 'jne') : '';
                    if (courierHidden) courierHidden.value = manual ? selectedCourier : '';
                    if (shippingServiceField) shippingServiceField.style.display = manual ? '' : 'none';

                    // Tampilkan hanya layanan kurir yang dipilih
                    if (manual) {
                        let firstVisible = null;
                        document.querySelectorAll('input[name="shipping_service"]').forEach(inp => {
                            const courier = String(inp.value).split(':')[0];
                            const show = (courier === selectedCourier);
                            inp.closest('label').style.display = show ? '' : 'none';
                            if (show && firstVisible === null) firstVisible = inp;
                        });
                        // Kalau layanan yang sedang checked bukan milik kurir aktif,
                        // pindahkan pilihan ke layanan pertama kurir aktif supaya
                        // shipping_service tidak mismatch (mis. courier=jne tapi
                        // service=jnt:EZ).
                        const checked = document.querySelector('input[name="shipping_service"]:checked');
                        if (!checked || String(checked.value).split(':')[0] !== selectedCourier) {
                            if (firstVisible) {
                                firstVisible.checked = true;
                                firstVisible.dispatchEvent(new Event('change', { bubbles: true }));
                            } else {
                                // Tidak ada layanan untuk kurir ini → kosongkan pilihan
                                // agar data lama (mis. lion:REGPACK) tidak nyangkut.
                                document.querySelectorAll('input[name="shipping_service"]').forEach(inp => { inp.checked = false; });
                            }
                        }
                    }

                    // Kurir wajib bayar penuh: ongkir & asuransi adalah biaya nyata
                    // yang harus dilunasi di muka, bukan bagian barang yang bisa
                    // dicicil. Opsi DP disembunyikan dan pilihan dipaksa ke FP
                    // supaya pembeli tidak mengira DP masih berlaku.
                    if (schemeDpOpt) {
                        schemeDpOpt.style.display = manual ? 'none' : '';
                        if (manual) {
                            const fpRadio = schemeDpOpt.querySelector('input[value="fp"]');
                            const fpGlobal = form.querySelector('input[name="scheme"][value="fp"]');
                            if (fpGlobal) fpGlobal.checked = true;
                        }
                    }

                    // Clear inactive inputs
                    if (!useCoin.checked) coinAmount.value = '';
                    if (!useVoucher.checked) {
                        voucherCodeInput.value = '';
                        selectedVoucherId = 0;
                    }

                    // Voucher lookup dari code input
                    if (useVoucher.checked) {
                        const code = voucherCodeInput.value.toUpperCase().trim();
                        const match = voucherByCode[code];
                        selectedVoucherId = match ? match.id : 0;

                        // Highlight card yang cocok
                        document.querySelectorAll('.ck-voucher-card').forEach(function (c) {
                            c.classList.toggle('is-active', parseInt(c.dataset.id) === selectedVoucherId);
                        });
                    } else {
                        document.querySelectorAll('.ck-voucher-card').forEach(function (c) {
                            c.classList.remove('is-active');
                        });
                    }

                    // Hidden fields
                    if (useCoin.checked && (parseInt(coinAmount.value) || 0) > 0) {
                        discountTypeHidden.value = 'coin';
                        voucherIdHidden.value = '';
                    } else if (useVoucher.checked && selectedVoucherId > 0) {
                        discountTypeHidden.value = 'voucher';
                        voucherIdHidden.value = selectedVoucherId;
                    } else {
                        discountTypeHidden.value = 'none';
                        voucherIdHidden.value = '';
                    }

                    // Aktifkan tombol submit hanya kalau data wajib lengkap,
                    // supaya tidak klik lalu reload karena ada yang kurang.
                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        const platformOk = !!form.platform.value;
                        const paymentOk = !!form.payment_method.value;
                        const schemeOk = !!form.scheme.value;
                        const courierOk = !manual || !!form.querySelector('input[name="shipping_service"]:checked');
                        submitBtn.disabled = !(platformOk && paymentOk && schemeOk && courierOk);
                    }
                }

                // ═══ Hitung diskon ═══
                function getDiscount() {
                    if (useCoin.checked) {
                        return Math.min(parseInt(coinAmount.value) || 0, CONFIG.maxCoin);
                    }
                    if (useVoucher.checked && selectedVoucherId > 0) {
                        return (voucherById[selectedVoucherId] || {}).nominal || 0;
                    }
                    return 0;
                }

                // ═══ Kalkulasi INSTANT (0ms) ═══
                function calculateInstant() {
                    const subtotal = CONFIG.subtotal;
                    const discount = getDiscount();

                    // Harga barang saja — ini yang tampil di "Total Harga Barang".
                    const hargaBarang = Math.max(0, subtotal - discount);

                    const scheme = form.scheme.value;
                    const isManual = form.platform.value === 'manual';
                    const platform = form.platform.value;
                    const method = form.payment_method.value;

                    // Ongkir & premi adalah biaya pengiriman: ditampilkan terpisah,
                    // tapi tetap ikut dasar DP dan fee QRIS — persis seperti
                    // calculateCheckoutTotal di server (kurir harus dibayar penuh).
                    const ongkir = getShippingCost();
                    const asuransi = getInsuranceCost(hargaBarang);
                    const totalBarang = hargaBarang + ongkir + asuransi;

                    // QRIS fee
                    const nominalTagihan = scheme === 'dp' ? totalBarang * CONFIG.dpPercent : totalBarang;
                    const feeQris = (method === 'qris' && nominalTagihan >= CONFIG.qrisThreshold)
                        ? Math.round(nominalTagihan * CONFIG.qrisRate)
                        : 0;

                    let tagihanWeb, estimasi, feeCo;

                    if (isManual) {
                        // Kurir: tanpa CO marketplace, dan wajib bayar penuh —
                        // ongkir + asuransi tidak bisa dicicil.
                        tagihanWeb = Math.round(totalBarang + feeQris);
                        estimasi = 0;
                        feeCo = 0;
                    } else if (scheme === 'dp') {
                        const dp = totalBarang * CONFIG.dpPercent;
                        const sisa = totalBarang - dp;
                        tagihanWeb = Math.round(dp + feeQris);
                        estimasi = platform === 'shopee'
                            ? Math.round(sisa * (1 + CONFIG.feeShopeeDp))
                            : Math.round(sisa + CONFIG.feeTocoDp);
                        feeCo = 0;
                    } else {
                        tagihanWeb = Math.round(totalBarang + feeQris);
                        estimasi = 0;
                        feeCo = platform === 'shopee' ? CONFIG.feeShopeeFp : CONFIG.feeTocoFp;
                    }

                    // Update ringkasan
                    document.getElementById('sum-subtotal').textContent = rp(subtotal);
                    document.getElementById('sum-discount').textContent = '- ' + rp(discount);
                    document.getElementById('sum-total').textContent = rp(hargaBarang);
                    sumOngkir.textContent = rp(ongkir);
                    sumOngkirLabel.textContent = shippingLabel();
                    sumAsuransi.textContent = rp(asuransi);
                    document.getElementById('sum-fee-qris').textContent = rp(feeQris);
                    document.getElementById('sum-tagihan').textContent = rp(tagihanWeb);
                    document.getElementById('sum-estimasi').textContent = rp(estimasi);
                    document.getElementById('sum-fee-co').textContent = rp(feeCo);

                    // Show/hide rows
                    rowFeeQris.style.display = feeQris > 0 ? '' : 'none';
                    rowEstimasi.style.display = (!isManual && scheme === 'dp') ? '' : 'none';
                    rowFeeCo.style.display = (!isManual && scheme !== 'dp') ? '' : 'none';
                    // Baris hanya muncul kalau ada nominalnya: menampilkan "Rp 0"
                    // akan terbaca sebagai gratis ongkir, padahal artinya tarif
                    // belum tersedia.
                    rowOngkir.style.display = ongkir > 0 ? '' : 'none';
                    rowAsuransi.style.display = asuransi > 0 ? '' : 'none';
                    rowDiscount.style.display = discount > 0 ? '' : 'none';
                }

                // ═══ AJAX → presisi dari server ═══
                async function refreshFromServer() {
                    const payload = {
                        cart_item_ids: cartItemIds,
                        platform: form.platform.value,
                        courier: form.platform.value === 'manual' ? (form.querySelector('input[name="platform"]:checked')?.dataset?.courier || 'jne') : null,
                        scheme: form.scheme.value,
                        payment_method: form.payment_method.value,
                        discount_type: discountTypeHidden.value,
                        coin_amount: useCoin.checked && coinAmount.value ? Number(coinAmount.value) : null,
                        user_voucher_id: voucherIdHidden.value ? Number(voucherIdHidden.value) : null,
                        // Kode layanan saja — nominal ongkir selalu dihitung ulang
                        // server dari tarif RajaOngkir, tidak pernah dari sini.
                        shipping_service: (function () { const s = getShippingService(); return s ? s.value : null; })(),
                    };

                    try {
                        const response = await fetch('{{ route('checkout.summary') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token,
                            },
                            body: JSON.stringify(payload),
                        });

                        if (!response.ok) return;

                        const s = await response.json();
                        document.getElementById('sum-subtotal').textContent = rp(s.subtotal);
                        document.getElementById('sum-discount').textContent = '- ' + rp(s.discount);
                        document.getElementById('sum-total').textContent = rp(s.total_barang);
                        document.getElementById('sum-fee-qris').textContent = rp(s.fee_qris);
                        document.getElementById('sum-tagihan').textContent = rp(s.tagihan_web);
                        document.getElementById('sum-estimasi').textContent = rp(s.estimasi_co_marketplace ?? 0);
                        document.getElementById('sum-fee-co').textContent = rp(s.fee_co_marketplace ?? 0);
                        // Label CO dibaca di sini (bukan dari calculateInstant)
                        // karena nilainya hanya hidup di scope fungsi itu.
                        const isManual = form.platform.value === 'manual';
                        const coLabel = 'Bayar di CO ' + (form.platform.value === 'shopee' ? 'Shopee' : 'Toco');
                        document.getElementById('sum-estimasi-label').textContent = coLabel;
                        document.getElementById('sum-fee-co-label').textContent = coLabel;

                        sumOngkir.textContent = rp(s.shipping_cost);
                        sumOngkirLabel.textContent = shippingLabel();
                        sumAsuransi.textContent = rp(s.insurance_cost ?? 0);

                        rowFeeQris.style.display = s.fee_qris > 0 ? '' : 'none';
                        rowEstimasi.style.display = (!isManual && form.scheme.value === 'dp') ? '' : 'none';
                        rowFeeCo.style.display = (!isManual && form.scheme.value !== 'dp') ? '' : 'none';
                        rowOngkir.style.display = (s.shipping_cost || 0) > 0 ? '' : 'none';
                        rowAsuransi.style.display = (s.insurance_cost || 0) > 0 ? '' : 'none';
                        rowDiscount.style.display = s.discount > 0 ? '' : 'none';
                    } catch (e) {
                        // Biarkan nilai instant
                    }
                }

                // ═══ Master handler ═══
                function onAnyChange() {
                    syncAll();
                    calculateInstant();
                    refreshFromServer();
                }

                // ═══ Event delegation ═══
                form.addEventListener('change', function (e) {
                    if (e.target === useCoin || e.target === useVoucher) return;
                    onAnyChange();
                });

                form.addEventListener('input', function (e) {
                    if (e.target.matches('input[type="number"]') || e.target.id === 'voucher_code') {
                        onAnyChange();
                    }
                });

                // Cegah Enter di input teks/angka men-trigger implicit form submit (apply voucher/koin, bukan buat pesanan).
                form.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' && e.target.matches('input[type="text"], input[type="number"]')) {
                        e.preventDefault();
                        e.target.blur();
                    }
                });

                var voucherApplyBtn = document.getElementById('voucher_apply');
                var voucherMsg = document.getElementById('voucher_msg');
                function showVoucherMsg(ok, text) {
                    if (!voucherMsg) return;
                    voucherMsg.style.display = '';
                    voucherMsg.style.color = ok ? '#167A3D' : '#9E2B25';
                    voucherMsg.textContent = text;
                }
                if (voucherApplyBtn) {
                    voucherApplyBtn.addEventListener('click', function () {
                        var code = voucherCodeInput.value.toUpperCase().trim();
                        if (!code) {
                            showVoucherMsg(false, 'Ketik kode voucher dulu.');
                            return;
                        }
                        var tokenEl = document.querySelector('input[name="_token"]');
                        voucherApplyBtn.disabled = true;
                        voucherApplyBtn.textContent = 'Cek...';
                        fetch('{{ route("checkout.validate-voucher") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': tokenEl ? tokenEl.value : '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({ code: code, cart_item_ids: cartItemIds })
                        })
                            .then(function (r) { return r.json(); })
                            .then(function (res) {
                                if (res.valid) {
                                    selectedVoucherId = res.user_voucher_id;
                                    voucherIdHidden.value = res.user_voucher_id;
                                    showVoucherMsg(true, res.message || 'Voucher berhasil dipakai.');
                                } else {
                                    selectedVoucherId = 0;
                                    voucherIdHidden.value = '';
                                    showVoucherMsg(false, res.message || 'Voucher tidak valid.');
                                }
                                if (typeof refreshFromServer === 'function') { refreshFromServer(); }
                            })
                            .catch(function () {
                                showVoucherMsg(false, 'Gagal memeriksa voucher. Coba lagi.');
                            })
                            .finally(function () {
                                voucherApplyBtn.disabled = false;
                                voucherApplyBtn.textContent = 'Pakai';
                            });
                    });
                }

                // Init
                onAnyChange();

                // Submit
                form.addEventListener('submit', function () {
                    var btn = form.querySelector('button[type="submit"]');
                    if (!btn || btn.disabled) return;
                    btn.disabled = true;
                    btn.textContent = 'Memproses...';
                });
            })();
        </script>
    </div>
@endsection