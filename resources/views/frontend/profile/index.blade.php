@extends('layouts.app')

@section('title', 'Pesanan Saya — MERCATORIA')

@section('content')
    {{-- Satu kosakata area akun (ac-*): box, tab nav, section, tabel — selaras dashboard. --}}
    @include('frontend.partials._account-style')

    <div class="ac-box">

        <div class="ac-head">
            <div>
                <h1 class="ac-title">Pesanan Saya</h1>
                <p class="ac-lead">Semua pesanan dan status pengirimannya, dari WH China sampai tiba di Indonesia.</p>
            </div>
        </div>

        @include('frontend.partials._ac-flash')

        @include('frontend.partials._account-nav', ['active' => 'orders'])

        <section class="ac-sec">
            <div class="ac-sec-h">
                <h2>Riwayat Pesanan <span>({{ $orders->total() }})</span></h2>
            </div>

            @if ($orders->isEmpty())
                <div class="ac-empty is-cta">Belum ada pesanan.</div>
                <div class="ac-empty-cta"><a href="{{ route('catalog.all') }}" class="ac-btn is-ghost is-sm">Mulai Belanja</a></div>
            @else
                <div class="ac-table-wrap">
                    <table class="ac-table">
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
                                    <td style="font-weight:600;color:#26222f">{{ $order->no_order }}</td>
                                    <td>{{ $order->created_at->translatedFormat('d M Y, H:i') }}</td>
                                    <td style="font-weight:600;color:#26222f">{{ format_rp($order->total) }}</td>
                                    <td><x-order-status-badge :status="$order->status" /></td>
                                    <td style="text-align:right;white-space:nowrap">
                                        @if (in_array($order->status, ['menunggu_pembayaran', 'menunggu_denda'], true))
                                            <a href="{{ route('orders.pay', $order->no_order) }}" class="ac-btn is-sm" style="margin-right:8px">Bayar</a>
                                        @endif
                                        <a href="{{ route('orders.show', $order->no_order) }}" class="ac-btn is-sm">Detail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="ac-pager" style="padding: 0 22px 20px">{{ $orders->links('vendor.pagination.catalog-pager') }}</div>
            @endif
        </section>
    </div>
@endsection
