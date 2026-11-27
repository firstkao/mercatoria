@extends('layouts.app')

@section('title', 'Keranjang — MERCATORIA')

@section('content')
    {{-- Dipakai untuk font Roboto + background #f7f7f7 (sama dengan beranda/produk/auth) --}}
    @include('frontend.partials._auth-style')

    @php
        $calc = app(\App\Services\Order\ShippingCalculatorService::class);
        $rows = $items->map(fn ($i) => ['item' => $i, 'p' => $calc->calculateItemShipping($i->product, $i->variant)]);
        $subtotal = $rows->sum(fn ($r) => $r['p']['final_price_bersih'] * $r['item']->qty);
        $province = auth()->user()->provinsi ?? null;
        // Koin yang didapat: 1 koin per Rp100 (sama dengan perhitungan di halaman produk)
        $coinEarn = intdiv((int) $subtotal, 100);
    @endphp

    <div class="cart-box">
        <h1 class="cart-title">Keranjang</h1>

        @if (! empty($purgedNotice))
            <div class="cart-notice">{{ $purgedNotice }}</div>
        @endif

        @error('qty')
            <div class="cart-notice">{{ $message }}</div>
        @enderror

        @if ($items->isEmpty())
            <div class="cart-empty">
                Keranjang kamu masih kosong.
                <a href="/semua-produk">Mulai belanja</a>
            </div>
        @else
            <form id="checkout-form" action="{{ route('checkout.show') }}" method="GET">

                <div class="cart-coin">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="#26222f" stroke-width="1.6" aria-hidden="true"><rect x="1.5" y="2.5" width="13" height="11"/><path d="M1.5 5.5h13" stroke-width="3"/></svg>
                    <span>Selesaikan pesanan ini dan kumpulkan <b id="cart-coin-n">{{ number_format($coinEarn, 0, ',', '.') }}</b> Koin untuk potongan diskon di orderan berikutnya!</span>
                </div>

                <div class="cart-table-wrap" style="margin-top:32px">
                    <table class="cart-table">
                        <colgroup>
                            <col style="width:71px"><col style="width:106px"><col><col style="width:112px"><col style="width:138px"><col style="width:160px">
                        </colgroup>
                        <thead>
                            <tr>
                                <th class="c-check"><input type="checkbox" checked class="cart-check" id="cart-all" title="Pilih semua" aria-label="Pilih semua"></th>
                                <th></th>
                                <th>Produk</th>
                                <th>Harga</th>
                                <th>Jumlah</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $r)
                                @php
                                    $item = $r['item'];
                                    $price = $r['p']['final_price_bersih'];
                                    $img = $item->variant?->image_path ?? $item->product->image_path;
                                    $url = '/'.$item->product->game->slug.'/'.$item->product->slug;
                                @endphp
                                <tr data-row data-price="{{ $price }}" data-sub="{{ $price * $item->qty }}">
                                    <td class="c-check">
                                        <input type="checkbox" name="items[]" value="{{ $item->id }}" checked
                                               form="checkout-form" class="cart-check" data-pick aria-label="Pilih {{ $item->product->name }}"
                                               @if ($item->bundle_group_id) data-bundle="{{ $item->bundle_group_id }}" @endif>
                                    </td>
                                    <td>
                                        <a href="{{ $url }}" class="cart-thumb">
                                            @if ($img)
                                                <img src="{{ \App\Services\Image\ImageOptimizerService::url($img, 'thumb') }}" alt="{{ $item->product->name }}">
                                            @endif
                                        </a>
                                    </td>
                                    <td>
                                        <a href="{{ $url }}" class="cart-name">{{ $item->product->name }}</a>
                                        @if ($item->variant)
                                            <p class="cart-variant">{{ $item->variant->attributeLabel() ?? 'Varian: '.$item->variant->name }}</p>
                                        @endif
                                        @if ($item->bundle_group_id)
                                            <p class="cart-bundle">Paket Split Box</p>
                                        @endif
                                    </td>
                                    <td>{{ format_rp($price) }}</td>
                                    <td>
                                        @if ($item->bundle_group_id)
                                            <div class="cart-qty is-static">{{ $item->qty }}</div>
                                        @else
                                            <div class="cart-qty">
                                                <x-button variant="ghost" type="button" data-step="-1" aria-label="Kurangi">-</x-button>
                                                <input type="number" name="qty" value="{{ $item->qty }}" min="1" max="999"
                                                       form="qty-form-{{ $item->id }}" data-qty-input>
                                                <x-button variant="ghost" type="button" data-step="1" aria-label="Tambah">+</x-button>
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="cart-sub">
                                            <span data-row-sub>{{ format_rp($price * $item->qty) }}</span>
                                            <x-button variant="danger" type="submit" form="delete-form-{{ $item->id }}" class="cart-x" aria-label="Hapus {{ $item->product->name }}" title="Hapus">
                                                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><circle cx="10" cy="10" r="8.5"/><path d="m7 7 6 6m0-6-6 6"/></svg>
                                            </x-button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="cart-lower">
                    <div class="cart-total">
                        <h2>Total keranjang belanja</h2>
                        <div class="cart-total-body">
                            <div class="cart-tr is-sub"><b>Subtotal</b><div id="cart-subtotal">{{ format_rp($subtotal) }}</div></div>
                            <div class="cart-tr is-ship">
                                <b>Pengiriman</b>
                                <div>
                                    @if ($province)
                                        <p>Dikirim ke <strong>{{ $province }}</strong>.</p>
                                    @else
                                        <p>Alamat pengiriman belum diatur.</p>
                                    @endif
                                    <p class="is-link"><a href="{{ route('profile.edit') }}">Ubah alamat</a></p>
                                </div>
                            </div>
                            <x-button variant="primary" type="submit" form="checkout-form" class="w-full">Lanjutkan ke checkout</x-button>
                        </div>
                    </div>
                </div>
            </form>

            @foreach ($items as $item)
                <form id="qty-form-{{ $item->id }}" method="POST" action="{{ route('cart.update', $item) }}" style="display:none">
                    @csrf @method('PATCH')
                </form>
                <form id="delete-form-{{ $item->id }}" method="POST" action="{{ route('cart.destroy', $item) }}" style="display:none">
                    @csrf @method('DELETE')
                </form>
            @endforeach

            <script>
                (function () {
                    var rp = function (n) { return 'Rp ' + Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'); };
                    var picks = document.querySelectorAll('[data-pick]');
                    var all = document.getElementById('cart-all');

                    // Total & koin mengikuti item yang dicentang
                    function recalc() {
                        var sum = 0;
                        document.querySelectorAll('[data-row]').forEach(function (tr) {
                            var c = tr.querySelector('[data-pick]');
                            if (c && c.checked) sum += parseFloat(tr.getAttribute('data-sub')) || 0;
                        });
                        document.getElementById('cart-subtotal').textContent = rp(sum);
                        document.getElementById('cart-coin-n').textContent = Math.floor(sum / 100).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                        if (all) all.checked = Array.prototype.every.call(picks, function (c) { return c.checked; });
                    }

                    picks.forEach(function (c) {
                        c.addEventListener('change', function () {
                            // Item paket Split Box dicentang/dilepas bersamaan
                            var b = c.getAttribute('data-bundle');
                            if (b) document.querySelectorAll('[data-bundle="' + b + '"]').forEach(function (o) { o.checked = c.checked; });
                            recalc();
                        });
                    });
                    if (all) all.addEventListener('change', function () {
                        picks.forEach(function (c) { c.checked = all.checked; });
                        recalc();
                    });

                    // Qty: stepper (+/-) atau ketik → hitung ulang langsung, simpan otomatis ke server
                    var timers = {};

                    function updateRow(tr) {
                        var input = tr.querySelector('[data-qty-input]');
                        if (!input) return;
                        var qty = Math.min(999, Math.max(1, parseInt(input.value, 10) || 1));
                        var sub = (parseFloat(tr.getAttribute('data-price')) || 0) * qty;
                        tr.setAttribute('data-sub', sub);
                        tr.querySelector('[data-row-sub]').textContent = rp(sub);
                        recalc();
                    }

                    function save(input) {
                        var form = document.getElementById(input.getAttribute('form'));
                        var box = input.parentNode;
                        box.classList.add('is-saving');
                        fetch(form.action, {
                            method: 'POST',
                            body: new FormData(form),
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                        })
                        .then(function (res) { return res.ok ? res.json() : Promise.reject(res); })
                        .then(function (data) {
                            // Angka keranjang di header ikut diperbarui
                            document.querySelectorAll('[data-cart-total]').forEach(function (el) { el.textContent = data.total_formatted; el.style.display = ''; });
                            document.querySelectorAll('[data-cart-count]').forEach(function (el) { el.textContent = data.count; el.style.display = ''; });
                        })
                        .catch(function () { window.location.reload(); })
                        .finally(function () { box.classList.remove('is-saving'); });
                    }

                    function queue(input) {
                        var id = input.getAttribute('form');
                        clearTimeout(timers[id]);
                        timers[id] = setTimeout(function () { save(input); }, 450);
                    }

                    document.querySelectorAll('[data-step]').forEach(function (b) {
                        b.addEventListener('click', function () {
                            var input = b.parentNode.querySelector('[data-qty-input]');
                            var n = (parseInt(input.value, 10) || 1) + parseInt(b.getAttribute('data-step'), 10);
                            input.value = Math.min(999, Math.max(1, n));
                            updateRow(input.closest('[data-row]'));
                            queue(input);
                        });
                    });
                    document.querySelectorAll('[data-qty-input]').forEach(function (i) {
                        i.addEventListener('input', function () { updateRow(i.closest('[data-row]')); queue(i); });
                        // Enter di kolom qty: simpan lewat AJAX saja (tanpa pindah halaman)
                        i.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); clearTimeout(timers[i.getAttribute('form')]); save(i); } });
                    });

                    // B4: konfirmasi sebelum menghapus item — form delete disubmit native (bukan AJAX)
                    document.querySelectorAll('form[id^="delete-form-"]').forEach(function (f) {
                        f.addEventListener('submit', function (e) {
                            if (!window.confirm('Hapus item ini dari keranjang?')) e.preventDefault();
                        });
                    });
                })();
            </script>
        @endif
    </div>
@endsection
