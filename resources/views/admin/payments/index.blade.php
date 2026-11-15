@extends('admin.layouts.admin')

@section('title', 'Verifikasi Pembayaran')

@section('content')
    <div>
        <h1 style="font-size:24px;font-weight:700;color:#111827;">Verifikasi Pembayaran</h1>
        <p style="font-size:14px;color:#6B7280;margin-top:2px;">Periksa bukti transfer, lalu verifikasi atau tolak.</p>
    </div>

    <div class="mt-6 space-y-5">
        @forelse ($payments as $payment)
            @php
                $order = $payment->order;
                $statusMeta = match ($payment->status) {
                    'pending' => ['label' => 'Menunggu Verifikasi', 'bg' => '#FEF3C7', 'fg' => '#92400E', 'border' => '#FDE68A'],
                    'verified' => ['label' => 'Terverifikasi', 'bg' => '#D1FAE5', 'fg' => '#065F46', 'border' => '#A7F3D0'],
                    default => ['label' => 'Ditolak', 'bg' => '#FEE2E2', 'fg' => '#991B1B', 'border' => '#FECACA'],
                };
                $proof = $payment->proof_path ?? $payment->file_path ?? null;
            @endphp

            <div class="rounded-lg border border-gray-200 bg-white shadow-sm">
                {{-- Header: ID pesanan + customer + badge status --}}
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-200 p-6">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-mono text-lg font-bold text-[#111827]">{{ $order->no_order ?? '-' }}</p>
                            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold"
                                  style="background:{{ $statusMeta['bg'] }};color:{{ $statusMeta['fg'] }};border:1px solid {{ $statusMeta['border'] }};">
                                {{ $statusMeta['label'] }}
                            </span>
                        </div>
                        <p class="mt-1 text-sm font-semibold text-[#374151]">{{ $order->user->name ?? '-' }}</p>
                        <p class="text-xs text-[#6B7280]">{{ $order->user->email ?? '' }}</p>
                    </div>
                    <div class="text-right">
                        <p class="font-mono text-[10px] uppercase tracking-[0.05em] text-[#6B7280]">Total Pembayaran</p>
                        <p class="text-2xl font-bold text-[#111827]">{{ format_rp($payment->amount) }}</p>
                    </div>
                </div>

                {{-- Item pesanan --}}
                <div class="border-b border-gray-200 p-6">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 bg-[#F9FAFB] text-left">
                                <th class="px-4 py-2.5 font-mono text-[10px] font-semibold uppercase tracking-[0.05em] text-[#6B7280]">Produk</th>
                                <th class="px-4 py-2.5 font-mono text-[10px] font-semibold uppercase tracking-[0.05em] text-[#6B7280]">Varian</th>
                                <th class="px-4 py-2.5 font-mono text-[10px] font-semibold uppercase tracking-[0.05em] text-[#6B7280]">Qty</th>
                                <th class="px-4 py-2.5 font-mono text-[10px] font-semibold uppercase tracking-[0.05em] text-[#6B7280]">Harga</th>
                                <th class="px-4 py-2.5 text-right font-mono text-[10px] font-semibold uppercase tracking-[0.05em] text-[#6B7280]">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($order->items ?? [] as $item)
                                <tr class="border-b border-[#F3F4F6] last:border-b-0">
                                    <td class="px-4 py-2.5 text-[#374151]">{{ $item->snapshot->product_name ?? '-' }}</td>
                                    <td class="px-4 py-2.5 text-[#6B7280]">{{ $item->snapshot->variant_name ?? '-' }}</td>
                                    <td class="px-4 py-2.5 text-[#374151]">{{ $item->snapshot->qty ?? 0 }}</td>
                                    <td class="px-4 py-2.5 text-[#374151]">{{ format_rp($item->snapshot->final_price ?? 0) }}</td>
                                    <td class="px-4 py-2.5 text-right font-semibold text-[#111827]">{{ format_rp($item->snapshot->subtotal ?? 0) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-4 text-center text-[#6B7280]">Tidak ada item.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Bukti pembayaran --}}
                <div class="border-b border-gray-200 p-6">
                    <div class="flex flex-wrap items-start gap-6">
                        @if ($proof)
                            <a href="{{ route('office.payment-proofs.show', ['path' => basename($proof)]) }}" target="_blank" rel="noopener"
                               class="block cursor-pointer" title="Klik untuk buka ukuran penuh di tab baru">
                                <img src="{{ route('office.payment-proofs.show', ['path' => basename($proof)]) }}" alt="Bukti transfer"
                                     class="cursor-pointer rounded-lg border border-gray-200 bg-white object-contain transition-shadow hover:shadow-md"
                                     style="width:400px;max-width:100%;height:320px;">
                            </a>
                        @else
                            <div class="flex h-[200px] w-[400px] max-w-full items-center justify-center rounded-lg border border-dashed border-gray-300 text-sm text-[#9CA3AF]">
                                Belum ada bukti transfer
                            </div>
                        @endif

                        <div class="space-y-1.5 text-sm text-[#374151]">
                            <p class="font-mono text-[10px] uppercase tracking-[0.05em] text-[#6B7280]">Detail Pembayaran</p>
                            <p><span class="text-[#6B7280]">Tanggal upload:</span> {{ $payment->uploaded_at?->format('d/m/Y H:i') ?? '-' }}</p>
                            <p><span class="text-[#6B7280]">Metode:</span> {{ strtoupper($payment->method ?? $payment->order->payment_method ?? '-') }}</p>
                            <p><span class="text-[#6B7280]">Tipe:</span> {{ ucfirst($payment->type) }}</p>
                            <p><span class="text-[#6B7280]">Status pembayaran:</span> {{ $statusMeta['label'] }}</p>
                        </div>
                    </div>
                </div>

                {{-- Aksi --}}
                <div class="p-6">
                    @if ($payment->status === 'pending')
                        <div class="flex flex-wrap items-end gap-4">
                            <form method="POST" action="{{ route('office.payments.verify', [$order->no_order, $payment->id]) }}"
                                  onsubmit="return confirm('Terima pembayaran ini?')">
                                @csrf
                                <button class="inline-flex h-10 items-center justify-center rounded-lg bg-[#16A34A] px-6 text-sm font-semibold text-white transition-colors hover:bg-[#15803D]">
                                    <i class="bi bi-check2-circle me-2"></i> Terima Pembayaran
                                </button>
                            </form>

                            <form method="POST" action="{{ route('office.payments.reject', [$order->no_order, $payment->id]) }}"
                                  class="flex flex-wrap items-end gap-3" onsubmit="return confirm('Tolak pembayaran ini?')">
                                @csrf
                                <div>
                                    <label for="reason-{{ $payment->id }}" class="mb-1.5 block font-mono text-[10px] font-semibold uppercase tracking-[0.05em] text-[#6B7280]">Alasan tolak</label>
                                    <input type="text" name="reason" id="reason-{{ $payment->id }}" required maxlength="500"
                                           placeholder="cth: nominal tidak sesuai"
                                           class="h-10 w-64 rounded-lg border border-gray-300 px-3 text-sm text-[#374151] focus:border-[#DC2626] focus:outline-none">
                                </div>
                                <button class="inline-flex h-10 items-center justify-center rounded-lg bg-[#DC2626] px-6 text-sm font-semibold text-white transition-colors hover:bg-[#B91C1C]">
                                    <i class="bi bi-x-circle me-2"></i> Tolak
                                </button>
                            </form>
                        </div>
                    @else
                        <p class="text-sm text-[#6B7280]">
                            Pembayaran ini sudah diproses
                            @if ($payment->reject_reason)
                                — alasan tolak: <span class="font-medium text-[#991B1B]">{{ $payment->reject_reason }}</span>
                            @endif
                        </p>
                        <a href="{{ route('office.orders.show', $order->no_order) }}"
                           class="mt-3 inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 bg-white px-5 text-sm font-semibold text-[#374151] hover:border-[#9CA3AF]">
                            Lihat Pesanan
                        </a>
                    @endif
                </div>
            </div>
        @empty
            <div class="rounded-lg border border-gray-200 bg-white p-12 text-center text-[#6B7280] shadow-sm">Tidak ada pembayaran.</div>
        @endforelse
    </div>

    <div class="mt-5">{{ $payments->links() }}</div>
@endsection
