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
        .pay a { color: #02a1ea; text-decoration: none; }
        .pay-title { margin: 0 0 16px; font-size: 24px; line-height: 30px; font-weight: 600; }
        .pay-meta { margin: 0 0 4px; font-size: 14px; color: #555; }
        .pay-total { margin: 8px 0 0; font-size: 20px; font-weight: 700; color: #26222f; }
        .pay-card { margin-top: 20px; padding: 14px 16px; border: 1px solid #eee; background: #fafafa; }
        .pay-card h2 { margin: 0 0 8px; font-size: 13px; font-weight: 700; color: #26222f; }
        .pay-qr { width: 180px; height: 180px; object-fit: contain; border: 1px solid #eee; background: #fff; }
        .pay-hint { margin: 6px 0 0; font-size: 12px; color: #888; }
        .pay-file { display: block; width: 100%; height: 42px; padding: 8px 12px; border: 1px solid #ddd; background: #fff; font: 400 14px/24px 'Roboto', system-ui, sans-serif; }
        .pay-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 20px; }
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
            <div class="pay-card">
                <h2>Bayar ke {{ $paymentMethod->name }}</h2>
                @if ($paymentMethod->type === 'bank_transfer')
                    <p class="pay-meta" style="font-size:15px;line-height:22px;color:#333">
                        {{ $paymentMethod->bank_name }} — {{ $paymentMethod->account_number }}<br>
                        a.n. {{ $paymentMethod->account_name }}
                    </p>
                @else
                    @if ($paymentMethod->qr_image_path)
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($paymentMethod->qr_image_path) }}" alt="QR" class="pay-qr">
                    @endif
                    @if ($paymentMethod->instructions)
                        <p class="pay-meta" style="font-size:13px;line-height:20px;color:#555;margin-top:8px">{{ $paymentMethod->instructions }}</p>
                    @endif
                @endif
            </div>
        @endif

        @if (in_array($order->status, ['menunggu_pembayaran', 'menunggu_denda'], true))
            @php $isDenda = $order->status === 'menunggu_denda'; @endphp
            <div class="pay-card">
                <h2>{{ $isDenda ? 'Unggah Bukti Bayar Denda' : 'Unggah Bukti Bayar' }}</h2>
                <form method="POST" action="{{ route('orders.payments.store', $order->no_order) }}" enctype="multipart/form-data">
                    @csrf
                    <input type="file" name="proof" accept=".jpg,.jpeg,.png" required class="pay-file">
                    <p class="pay-hint">Format JPG/PNG, maksimal 1 MB.</p>
                    @error('proof')<p class="au-err">{{ $message }}</p>@enderror
                    <button type="submit" class="au-btn" style="margin-top:12px">UNGGAH BUKTI</button>
                </form>
            </div>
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
