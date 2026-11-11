@extends('admin.layouts.admin')

@section('title', 'Verifikasi Pembayaran')

@section('content')
    <h1 class="text-xl font-semibold">Verifikasi Pembayaran</h1>

    <div class="mt-4 overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-100">
        <table class="w-full text-sm">
            <thead class="border-b border-gray-100 text-left text-gray-500">
                <tr>
                    <th class="px-5 py-4">No Order</th>
                    <th class="px-5 py-4">Tipe</th>
                    <th class="px-5 py-4">Nominal</th>
                    <th class="px-5 py-4">Status</th>
                    <th class="px-5 py-4">Upload</th>
                    <th class="px-5 py-4"></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($payments as $payment)
                    <tr class="border-b border-gray-50">
                        <td class="px-5 py-4 font-medium">{{ $payment->order->no_order ?? '-' }}</td>
                        <td class="px-5 py-4">{{ $payment->type }}</td>
                        <td class="px-5 py-4">{{ format_rp($payment->amount) }}</td>
                        <td class="px-5 py-4">{{ $payment->status }}</td>
                        <td class="px-5 py-4">{{ $payment->uploaded_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-5 py-4 text-right">
                            @if ($payment->order)
                                <a href="{{ route('office.orders.show', $payment->order->no_order) }}" title="Detail" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-[#6B7280] transition-colors hover:bg-[#EEF2FF] hover:text-[#4F46E5]"><i class="bi bi-eye" style="font-size:16px;"></i></a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $payments->links() }}</div>
@endsection
