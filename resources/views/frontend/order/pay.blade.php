@extends('layouts.app')

@section('title', 'Bayar Pesanan — MERCATORIA')

@section('content')
    {{-- Satu kosakata area akun (ac-*): box narrow, judul, section, tombol — selaras dashboard. --}}
    @include('frontend.partials._account-style')

    <div class="ac-box is-narrow">

        <p style="margin:0 0 10px"><a href="{{ route('orders.show', $order->no_order) }}" class="ac-link">&larr; Detail Pesanan</a></p>

        <div class="ac-head">
            <div>
                <h1 class="ac-title">Bayar Pesanan</h1>
                <p class="ac-lead">No. Pesanan {{ $order->no_order }}</p>
                <p style="margin:8px 0 0;font-size:20px;font-weight:700;color:#26222f">Total Bayar: {{ format_rp($order->penalty_amount > 0 && $order->status === 'menunggu_denda' ? $order->penalty_amount : $order->tagihan_web) }}</p>
                @if ($order->status === 'menunggu_denda' && $order->penalty_deadline_at)
                    <p class="ac-lead">Batas waktu: {{ $order->penalty_deadline_at->format('d/m/Y H:i') }}</p>
                @elseif ($order->payment_deadline_at)
                    <p class="ac-lead">Batas waktu: {{ $order->payment_deadline_at->format('d/m/Y H:i') }}</p>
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
                        <p style="margin:0;font-size:15px;line-height:26px;color:#555">
                            Bank: <strong style="color:#26222f">{{ $paymentMethod->bank_name }}</strong><br>
                            No. Rekening: <strong style="font-size:20px;letter-spacing:1px;color:#0C6FA6">{{ $paymentMethod->account_number }}</strong><br>
                            Atas nama: <strong style="color:#26222f">{{ $paymentMethod->account_name }}</strong>
                        </p>
                    @else
                        @if ($paymentMethod->qr_image_path)
                            <img src="{{ \Illuminate\Support\Facades\Storage::url($paymentMethod->qr_image_path) }}" alt="QR" class="pay-qr" style="width:220px;height:220px;">
                        @endif
                        @if ($paymentMethod->instructions)
                            <p style="margin:10px 0 0;font-size:14px;color:#555">{{ $paymentMethod->instructions }}</p>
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
                    <p style="margin:0 0 14px;font-size:13px;color:#555;">
                        Transfer sesuai nominal di atas, lalu unggah bukti transfer (screenshot / foto struk).
                    </p>

                    <form id="pay-form" method="POST" action="{{ route('orders.payments.store', $order->no_order) }}" enctype="multipart/form-data" style="margin:0;"
                          onsubmit="window.mtGa4 && mtGa4('add_payment_info', { no_order: @js($order->no_order) });">
                        @csrf

                        <label id="file-label">
                            <i class="bi bi-cloud-arrow-up"></i>
                            <span id="file-text">Pilih File Bukti</span>
                            <input type="file" name="proof" accept=".jpg,.jpeg,.png" required style="display:none;" id="proof-input">
                        </label>

                        <p id="file-name" style="display:none;"></p>
                        <p class="pay-hint" style="margin:0 0 10px;text-align:center;">Format JPG/PNG, maksimal 1 MB.</p>
                        @error('proof')
                            <p class="au-err" style="margin:0 0 8px;">{{ $message }}</p>
                        @enderror

                        <x-button type="submit" id="pay-submit" class="pay-submit">
                            <span class="pay-spinner" aria-hidden="true"></span><span id="pay-submit-text">UNGGAH BUKTI TRANSFER</span>
                        </x-button>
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

        <div class="ac-actions">
            <a href="{{ route('orders.show', $order->no_order) }}" class="ac-btn is-ghost">Lihat Detail Pesanan</a>
            <a href="{{ route('orders.index') }}" class="ac-btn is-ghost">Semua Pesanan</a>
        </div>
    </div>

    <script>
    document.getElementById('proof-input').addEventListener('change', function () {
        const fileName = this.files[0] ? this.files[0].name : '';
        const nameEl = document.getElementById('file-name');
        const textEl = document.getElementById('file-text');

        if (fileName) {
            nameEl.textContent = fileName;
            nameEl.style.display = 'block';
            textEl.textContent = 'Ganti File';
        } else {
            nameEl.style.display = 'none';
            textEl.textContent = 'Pilih File Bukti';
        }
    });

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
