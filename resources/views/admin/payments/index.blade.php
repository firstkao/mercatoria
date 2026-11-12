@extends('admin.layouts.admin')

@section('title', 'Verifikasi Pembayaran')

@section('content')
    <div>
        <h1 style="font-size:24px;font-weight:700;color:#111827;">Verifikasi Pembayaran</h1>
        <p style="font-size:14px;color:#6B7280;margin-top:2px;">Periksa bukti transfer, lalu verifikasi atau tolak.</p>
    </div>

    <div class="mt-6 space-y-5">
        @forelse ($payments as $payment)
            @php $order = $payment->order; @endphp
            <div class="rounded-2xl border border-[#E5E7EB] bg-white shadow-sm">
                {{-- Card 1: Ringkasan Pesanan --}}
                <div class="border-b border-[#E5E7EB] p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold text-[#111827]">Ringkasan Pesanan</h2>
                            <p class="mt-1 font-mono text-sm text-[#111827]">{{ $order->no_order ?? '-' }}</p>
                            <p class="text-sm text-[#6B7280]">{{ $order->user->name ?? '-' }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-xs text-[#6B7280]">Total Pembayaran</p>
                            <p class="text-xl font-bold text-[#111827]">{{ format_rp($payment->amount) }}</p>
                        </div>
                    </div>

                    <table class="mt-4 w-full text-sm">
                        <thead>
                            <tr class="border-b border-[#E5E7EB] bg-[#F9FAFB] text-left">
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

                {{-- Card 2: Bukti Pembayaran --}}
                <div class="border-b border-[#E5E7EB] p-6">
                    <h2 class="text-base font-semibold text-[#111827]">Bukti Pembayaran</h2>
                    <div class="mt-3 flex flex-wrap items-start gap-4">
                        @if ($payment->proof_path ?? $payment->file_path ?? null)
                            <a href="{{ route('office.payment-proofs.show', ['path' => basename($payment->proof_path ?? $payment->file_path)]) }}" target="_blank" title="Klik untuk buka full">
                                <img src="{{ route('office.payment-proofs.show', ['path' => basename($payment->proof_path ?? $payment->file_path)]) }}" alt="Bukti transfer"
                                     style="max-width:320px;max-height:220px;object-fit:contain;border:1px solid #E5E7EB;border-radius:8px;background:#fff;cursor:zoom-in;">
                            </a>
                        @else
                            <div style="width:320px;height:120px;border:1px dashed #E5E7EB;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#9CA3AF;font-size:13px;">Belum ada bukti</div>
                        @endif
                        <div class="text-sm text-[#374151]">
                            <p class="text-[#6B7280]">Tanggal upload: <span class="text-[#374151]">{{ $payment->uploaded_at?->format('d/m/Y H:i') ?? '-' }}</span></p>
                            <p class="text-[#6B7280]">Metode: <span class="text-[#374151]">{{ strtoupper($payment->order->payment_method ?? '-') }}</span></p>
                            <p class="text-[#6B7280]">Tipe: <span class="text-[#374151]">{{ ucfirst($payment->type) }}</span></p>
                        </div>
                    </div>
                </div>

                {{-- Card 3: Aksi --}}
                <div class="p-6">
                    <h2 class="text-base font-semibold text-[#111827]">Aksi</h2>
                    @if ($payment->status === 'pending')
                        <div class="mt-3 flex flex-wrap items-center gap-3">
                            <form method="POST" action="{{ route('office.payments.verify', [$order->no_order, $payment->id]) }}" onsubmit="return confirm('Verifikasi pembayaran ini?')">
                                @csrf
                                <button class="rounded-lg bg-[#16A34A] px-6 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#15803D]">VERIFIKASI</button>
                            </form>
                            <form method="POST" action="{{ route('office.payments.reject', [$order->no_order, $payment->id]) }}" class="flex items-center gap-2" onsubmit="return confirm('Tolak pembayaran ini?')">
                                @csrf
                                <input type="text" name="reason" placeholder="Alasan tolak" required maxlength="500"
                                       style="height:40px;border:1px solid #E5E7EB;border-radius:8px;padding:0 12px;font-size:14px;">
                                <button class="rounded-lg bg-[#DC2626] px-6 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#B91C1C]">TOLAK</button>
                            </form>
                        </div>
                    @else
                        <span class="mt-3 inline-flex items-center rounded-full px-3 py-1 text-xs font-medium {{ $payment->status === 'verified' ? 'background:#D1FAE5;color:#065F46;' : 'background:#FEE2E2;color:#991B1B;' }}">{{ $payment->status === 'verified' ? 'Terverifikasi' : 'Ditolak' }}</span>
                    @endif
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-[#E5E7EB] bg-white p-12 text-center text-[#6B7280]">Tidak ada pembayaran.</div>
        @endforelse
    </div>

    <div class="mt-5">{{ $payments->links() }}</div>
@endsection
