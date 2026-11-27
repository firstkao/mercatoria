@extends('layouts.app')

@section('title', 'Bayar '.$order->no_order.' — MERCATORIA')

@section('content')
    @include('frontend.partials._auth-style')

    <style>
        .pay, .pay *, .pay *::before, .pay *::after { box-sizing: border-box; }
        .pay {
            position: relative; left: 50%; transform: translateX(-50%);
            width: min(640px, calc(100vw - 48px)); margin: 32px 0 28px;
            padding: 32px; background: #fff; border: 1px solid #eee;
            font-family: 'Roboto', system-ui, sans-serif; color: #26222f; -webkit-font-smoothing: antialiased;
        }
        .pay a { color: #0C6FA6; text-decoration: none; }
        .pay-title { margin: 0 0 16px; font-size: 24px; line-height: 30px; font-weight: 600; }
        .pay-meta { margin: 0 0 4px; font-size: 14px; color: #555; }
        .pay-total { margin: 8px 0 0; font-size: 20px; font-weight: 700; color: #26222f; }
        .pay-card { margin-top: 20px; padding: 14px 16px; border: 1px solid #eee; background: #fafafa; }
        .pay-card h2 { margin: 0 0 8px; font-size: 13px; font-weight: 700; color: #26222f; }
        .pay-qr { width: 180px; height: 180px; object-fit: contain; border: 1px solid #eee; background: #fff; }
        .pay-hint { margin: 6px 0 0; font-size: 12px; color: #555; }
        .pay-file { display: block; width: 100%; height: 42px; padding: 8px 12px; border: 1px solid #ddd; background: #fff; font: 400 14px/24px 'Roboto', system-ui, sans-serif; }
        .pay-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 20px; }
        .pay-spinner { display: none; width: 15px; height: 15px; margin-right: 8px; vertical-align: -2px; border: 2px solid rgba(255,255,255,.35); border-top-color: #fff; border-radius: 50%; animation: pay-spin .7s linear infinite; }
        .pay-submit.is-loading { background: #555 !important; cursor: default; }
        .pay-submit.is-loading .pay-spinner { display: inline-block; }
        @keyframes pay-spin { to { transform: rotate(360deg); } }
        @media (max-width: 767px) { .pay { padding: 20px 16px; } }
    </style>

    <div class="pay">
        <h1 class="pay-title">Bayar Pesanan</h1>
        <p class="pay-meta">No. Pesanan: {{ $order->no_order }}</p>
        <p class="pay-total">Total Bayar: {{ format_rp($order->penalty_amount > 0 && $order->status === 'menunggu_denda' ? $order->penalty_amount : $order->tagihan_web) }}</p>
        @if ($order->status === 'menunggu_denda' && $order->penalty_deadline_at)
            <p class="pay-meta">Batas waktu: {{ $order->penalty_deadline_at->format('d/m/Y H:i') }}</p>
        @elseif ($order->payment_deadline_at)
            <p class="pay-meta">Batas waktu: {{ $order->payment_deadline_at->format('d/m/Y H:i') }}</p>
        @endif

        @if ($paymentMethod)
            <div class="pay-card" style="border:1px solid #d0d0d0;background:#f4f9ff;">
                <h2 style="font-size:15px;font-weight:700;color:#26222f;margin:0 0 10px;">Bayar ke {{ $paymentMethod->name }}</h2>
                @if ($paymentMethod->type === 'bank_transfer')
                    <p class="pay-meta" style="font-size:16px;line-height:26px;color:#333">
                        Bank: <strong>{{ $paymentMethod->bank_name }}</strong><br>
                        No. Rekening: <strong style="font-size:20px;letter-spacing:1px;color:#0c6fa6;">{{ $paymentMethod->account_number }}</strong><br>
                        Atas nama: <strong>{{ $paymentMethod->account_name }}</strong>
                    </p>
                @else
                    @if ($paymentMethod->qr_image_path)
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($paymentMethod->qr_image_path) }}" alt="QR" class="pay-qr" style="width:220px;height:220px;">
                    @endif
                    @if ($paymentMethod->instructions)
                        <p class="pay-meta" style="font-size:14px;line-height:22px;color:#555;margin-top:10px">{{ $paymentMethod->instructions }}</p>
                    @endif
                @endif
            </div>
        @endif

        @if (in_array($order->status, ['menunggu_pembayaran', 'menunggu_denda'], true))
            @php $isDenda = $order->status === 'menunggu_denda'; @endphp
            <div class="pay-card">
    <h2>{{ $isDenda ? 'Unggah Bukti Bayar Denda' : 'Unggah Bukti Transfer' }}</h2>
    <p style="margin:0 0 12px;font-size:13px;color:#555;">
        Transfer sesuai nominal di atas, lalu unggah bukti transfer (screenshot / foto struk).
    </p>

    <form id="pay-form" method="POST" action="{{ route('orders.payments.store', $order->no_order) }}" enctype="multipart/form-data" style="margin:0;"
          onsubmit="window.mtGa4 && mtGa4('add_payment_info', { no_order: @js($order->no_order) });">
        @csrf

        <label style="display:flex;align-items:center;justify-content:center;gap:8px;cursor:pointer;font-size:15px;padding:11px 16px;border:1px dashed #0c6fa6;color:#0c6fa6;width:100%;margin:0 0 6px;background:#fff;border-radius:4px;" id="file-label">
            <i class="bi bi-cloud-arrow-up"></i> 
            <span id="file-text">Pilih File Bukti</span>
            <input type="file" name="proof" accept=".jpg,.jpeg,.png" required style="display:none;" id="proof-input">
        </label>

        <p id="file-name" style="margin:0 0 10px;text-align:center;font-size:13px;color:#0c6fa6;font-weight:500;display:none;"></p>
        <p style="margin:0 0 10px;text-align:center;font-size:12px;color:#555;">Format JPG/PNG, maksimal 1 MB.</p>
        @error('proof')
            <p class="au-err" style="margin:0 0 8px;">{{ $message }}</p>
        @enderror

        <button type="submit" id="pay-submit" class="pay-submit" style="width:100%;font-size:16px;font-weight:700;padding:12px;background:#111;color:#fff;border:none;border-radius:4px;margin:0;display:block;cursor:pointer;">
    <span class="pay-spinner" aria-hidden="true"></span><span id="pay-submit-text">UNGGAH BUKTI TRANSFER</span>
</button>
    </form>
</div>

<script>
document.getElementById('proof-input').addEventListener('change', function () {
    const fileName = this.files[0] ? this.files[0].name : '';
    const nameEl = document.getElementById('file-name');
    const textEl = document.getElementById('file-text');

    if (fileName) {
        nameEl.textContent = '✓ ' + fileName;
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

        @elseif ($order->status === 'ditahan')
            <div class="pay-card">
                <h2>Bukti Bayar Terkirim</h2>
                <p class="pay-meta" style="margin:0">Menunggu verifikasi admin.</p>
            </div>
        @endif

        <div class="pay-actions">
            <a href="{{ route('orders.show', $order->no_order) }}" class="au-btn is-ghost">Lihat Detail Pesanan</a>
            <a href="{{ route('orders.index') }}" class="au-btn is-ghost">Semua Pesanan</a>
        </div>
    </div>
@endsection
