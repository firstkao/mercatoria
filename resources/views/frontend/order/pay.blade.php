@extends('layouts.app')

@section('title', 'Bayar Pesanan — MERCATORIA')

@section('content')
    {{-- Satu kosakata area akun (ac-*): box narrow, judul, section, tombol — selaras dashboard. --}}
    @include('frontend.partials._account-style')
    @include('frontend.partials._ac-flash')

    <div class="ac-box is-narrow">

        <div class="ac-head">
            <div>
                <h1 class="ac-title">Bayar Pesanan</h1>
                <p class="ac-lead">Nomor Pesanan <b style="color:var(--color-ink)">{{ $order->no_order }}</b></p>
                <p class="ac-total">Total Bayar: {{ format_rp($order->penalty_amount > 0 && $order->status === 'menunggu_denda' ? $order->penalty_amount : $order->tagihan_web) }}</p>
                @if ($order->status === 'menunggu_denda' && $order->penalty_deadline_at)
                    <p class="ac-lead">Batas waktu: {{ $order->penalty_deadline_at->translatedFormat('d M Y, H:i') }} WIB</p>
                @elseif ($order->payment_deadline_at)
                    <p class="ac-lead">Batas waktu: {{ $order->payment_deadline_at->translatedFormat('d M Y, H:i') }} WIB</p>
                @endif
            </div>
        </div>

        @if ($paymentMethod)
            <section class="ac-sec">
                <div class="ac-sec-h">
                    <h2>Bayar ke {{ $paymentMethod->name }}</h2>
                </div>
                <div class="ac-body">
                    @if ($paymentMethod->type === 'bank_transfer')
                        <p style="margin:0;font-size:15px;line-height:26px;color:var(--color-neutral-muted)">
                            Bank: <strong style="color:var(--color-ink)">{{ $paymentMethod->bank_name }}</strong><br>
                            No. Rekening: <strong style="font-size:20px;letter-spacing:1px;color:var(--color-secondary-accent-sky)">{{ $paymentMethod->account_number }}</strong><br>
                            Atas nama: <strong style="color:var(--color-ink)">{{ $paymentMethod->account_name }}</strong>
                        </p>
                    @else
                        @if ($paymentMethod->qr_image_path)
                            <img src="{{ \Illuminate\Support\Facades\Storage::url($paymentMethod->qr_image_path) }}" alt="QR" class="ac-qr">
                        @endif
                        @if ($paymentMethod->instructions)
                            <p style="margin:10px 0 0;font-size:14px;color:var(--color-neutral-muted)">{{ $paymentMethod->instructions }}</p>
                        @endif
                    @endif
                </div>
            </section>
        @endif

        @if (in_array($order->status, ['menunggu_pembayaran', 'menunggu_denda'], true))
            @php $isDenda = $order->status === 'menunggu_denda'; @endphp
            <section class="ac-sec">
                <div class="ac-sec-h">
                    <h2>{{ $isDenda ? 'Unggah Bukti Bayar Denda' : 'Unggah Bukti Transfer' }}</h2>
                </div>
                <div class="ac-body">
                    <p style="margin:0 0 14px;font-size:13px;color:var(--color-neutral-muted);">
                        Transfer sesuai nominal di atas, lalu unggah bukti transfer (screenshot / foto struk).
                    </p>

                    <form id="pay-form" method="POST" action="{{ route('orders.payments.store', $order->no_order) }}" enctype="multipart/form-data" style="margin:0;"
                          onsubmit="window.mtGa4 && mtGa4('add_payment_info', { no_order: @js($order->no_order) });">
                        @csrf

                        <label class="ac-filepick" id="file-label">
                            <i class="bi bi-cloud-arrow-up"></i>
                            <span id="file-text">Pilih File Bukti</span>
                            <input type="file" name="proof" accept=".jpg,.jpeg,.png" required id="proof-input">
                        </label>

                        <div class="ac-fileprev" id="file-prev" style="display:none">
                            <img id="file-prev-img" alt="Pratinjau bukti transfer">
                            <span id="file-name" class="ac-filename" style="display:none"></span>
                        </div>
                        <p class="ac-hint" style="margin:0 0 10px;text-align:center;">Format JPG/PNG, maksimal 1 MB.</p>
                        @error('proof')
                            <p class="ac-err" style="margin:0 0 8px;">{{ $message }}</p>
                        @enderror

                        <button type="submit" id="pay-submit" class="ac-btn is-block">
                            <span class="ac-spin" aria-hidden="true"></span><span id="pay-submit-text">UNGGAH BUKTI TRANSFER</span>
                        </button>
                    </form>
                </div>
            </section>
        @elseif ($order->status === 'ditahan')
            <section class="ac-sec">
                <div class="ac-sec-h">
                    <h2>Bukti Bayar Terkirim</h2>
                </div>
                <div class="ac-body">
                    <div class="ac-note" style="margin-top:0">
                        <span>Menunggu verifikasi admin.</span>
                    </div>
                </div>
            </section>
        @endif

        <div class="ac-actions is-center">
            <a href="{{ route('orders.show', $order->no_order) }}" class="ac-btn is-ghost">Lihat Detail Pesanan</a>
            <a href="{{ route('orders.index') }}" class="ac-btn is-ghost">Semua Pesanan</a>
        </div>
    </div>

    <script>
    // Pratinjau gambar bukti transfer + nama file, menggantikan nama polos.
    (function () {
        var input = document.getElementById('proof-input');
        var textEl = document.getElementById('file-text');
        var nameEl = document.getElementById('file-name');
        var prevBox = document.getElementById('file-prev');
        var prevImg = document.getElementById('file-prev-img');
        var prevUrl = null;

        input.addEventListener('change', function () {
            var f = this.files[0];
            if (prevUrl) { URL.revokeObjectURL(prevUrl); prevUrl = null; }

            if (!f) {
                textEl.textContent = 'Pilih File Bukti';
                nameEl.style.display = 'none';
                prevBox.style.display = 'none';
                return;
            }

            textEl.textContent = 'Ganti File';
            nameEl.textContent = f.name;
            nameEl.style.display = 'block';

            if (f.type && f.type.indexOf('image/') === 0) {
                prevUrl = URL.createObjectURL(f);
                prevImg.src = prevUrl;
                prevBox.style.display = 'flex';
            } else {
                prevBox.style.display = 'none';
            }
        });
    })();

    // Cegah submit ganda: tombol dikunci setelah submit pertama.
    var payForm = document.getElementById('pay-form');
    var payBtn = document.getElementById('pay-submit');

    if (payForm && payBtn) {
        var paySubmitted = false;

        payForm.addEventListener('submit', function (event) {
            if (paySubmitted) {
                event.preventDefault();

                return;
            }

            paySubmitted = true;
            payBtn.classList.add('is-loading');
            document.getElementById('pay-submit-text').textContent = 'Mengunggah…';

            // Disable setelah submit diproses browser: men-disable di dalam event submit
            // bisa membatalkan pengiriman di sebagian browser.
            setTimeout(function () {
                payBtn.disabled = true;
            }, 0);
        });
    }
    </script>
@endsection
