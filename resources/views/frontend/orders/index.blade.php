@extends('layouts.app')

@section('title', 'Pesanan Saya — MERCATORIA')

@section('content')
    @include('frontend.partials._auth-style')

    <div class="ol">
        <div class="ol-head">
            <a href="{{ route('dashboard') }}" class="ol-link" style="display:inline-block;margin-bottom:12px;font-size:13px;">&larr; Profil</a>
            <h1 class="ol-title">Pesanan Saya</h1>
        </div>

        @if ($orders->isEmpty())
            <div class="ol-empty">
                Belum ada pesanan. <a href="/" class="ol-link">Mulai belanja</a>
            </div>
        @else
            <div class="ol-table-wrap">
                <table class="ol-table">
                    <thead>
                        <tr>
                            <th>No Order</th>
                            <th>Tanggal</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td class="ol-no">{{ $order->no_order }}</td>
                                <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                                <td class="ol-price">{{ format_rp($order->total) }}</td>
                                <td><x-order-status-badge :status="$order->status" /></td>
                                <td style="text-align:right;white-space:nowrap">
                                    @if (in_array($order->status, ['menunggu_pembayaran', 'menunggu_denda'], true))
                                        <a href="{{ route('orders.pay', $order->no_order) }}" class="ol-pay" style="margin-right:12px">Bayar</a>
                                    @endif
                                    <a href="{{ route('orders.show', $order->no_order) }}" class="ol-link">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="margin-top:20px">{{ $orders->links() }}</div>
        @endif
    </div>
@endsection
