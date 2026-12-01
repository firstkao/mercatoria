<div class="mt-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-[#F9FAFB]">
    <h2 class="text-sm font-semibold">Split Box — Slot &amp; Kloter</h2>

    @if ($statusMessage)
        <p class="mt-2 rounded px-3 py-2 text-sm
            {{ $statusIsError ? 'bg-red-50 text-red-800' : 'bg-green-50 text-green-800' }}">
            {{ $statusMessage }}
        </p>
    @endif

    @if ($product->splitBox)

        {{-- ═══ SLOT TABLE ═══ --}}
        <table class="mt-3 w-full text-sm">
            <thead class="border-b border-gray-100 text-left text-gray-500">
                <tr>
                    <th class="py-2 text-[11px] font-semibold uppercase tracking-[0.06em] text-[#757575]">Karakter</th>
                    <th class="py-2 text-[11px] font-semibold uppercase tracking-[0.06em] text-[#757575]">Role</th>
                    <th class="py-2 text-[11px] font-semibold uppercase tracking-[0.06em] text-[#757575]">Qty/box</th>
                    <th class="py-2 text-[11px] font-semibold uppercase tracking-[0.06em] text-[#757575]">Sisa stok</th>
                    <th class="py-2 text-[11px] font-semibold uppercase tracking-[0.06em] text-[#757575]"></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($product->splitBox->slots as $slot)
                    <tr class="border-b border-gray-50" wire:key="slot-{{ $slot->id }}">
                        <td class="py-2 text-[11px] font-semibold uppercase tracking-[0.06em] text-[#757575]">{{ $slot->variant?->name ?? '—' }}</td>
                        <td class="py-2 text-[11px] font-semibold uppercase tracking-[0.06em] text-[#757575]">
                            @php $modifier = (int) ($slot->variant?->attributeValues->max('modifier') ?? 0); @endphp
                            @if ($modifier > 0)
                                <span class="rounded-full bg-orange-100 px-1.5 py-0.5 text-[10px] text-orange-700">Wajib Pair +{{ $modifier }}</span>
                            @else
                                <span class="rounded-full bg-emerald-100 px-1.5 py-0.5 text-[10px] text-emerald-700">Normal</span>
                            @endif
                        </td>
                        <td class="py-2 text-[11px] font-semibold uppercase tracking-[0.06em] text-[#757575]">
                            <input type="number" wire:model="slotQtys.{{ $slot->id }}" min="1"
                                   class="w-16 rounded-lg border border-gray-200 px-2 py-1 text-xs">
                        </td>
                        <td class="py-2 text-[11px] font-semibold uppercase tracking-[0.06em] text-[#757575]">
                            {{ $slot->batchSlots->filter(fn ($bs) => $bs->batch?->status === 'open')->sum(fn ($bs) => max(0, $bs->qty_total - $bs->qty_taken)) }}
                        </td>
                        <td class="py-2 text-right">
                            <button wire:click="saveSlot({{ $slot->id }})"
                                    wire:loading.attr="disabled"
                                    class="inline-flex items-center border border-[#ddd] bg-white text-[#555] rounded-full px-2.5 py-1 text-xs hover:border-[#26222f] disabled:opacity-50">
                                <span wire:loading.remove wire:target="saveSlot({{ $slot->id }})">Simpan</span>
                                <span wire:loading wire:target="saveSlot({{ $slot->id }})">...</span>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($product->splitBox->slots->isEmpty())
            <p class="mt-2 text-sm text-[#757575]">Belum ada slot. Tambahkan varian produk terlebih dahulu.</p>
        @endif

        {{-- ═══ KLOTER LIST ═══ --}}
        <h3 class="mt-4 text-sm font-semibold">Kloter</h3>

        @if ($product->splitBox->batches->isEmpty())
            <p class="mt-2 text-sm text-[#757575]">Belum ada kloter.</p>
        @else
            <ul class="mt-2 space-y-1 text-sm">
                @foreach ($product->splitBox->batches as $batch)
                    <li class="flex items-center justify-between rounded border border-gray-100 px-3 py-2"
                        wire:key="batch-{{ $batch->id }}">
                        @php
                            $batchLabel = [
                                'open' => 'Buka', 'full' => 'Penuh',
                                'closed' => 'Ditutup', 'cancelled' => 'Dibatalkan',
                            ][$batch->status] ?? $batch->status;
                        @endphp
                        <span>
                            Kloter #{{ $batch->batch_no }} —
                            <span class="
                                @if ($batch->status === 'open') text-emerald-600
                                @elseif ($batch->status === 'full') text-blue-600
                                @elseif ($batch->status === 'closed') text-gray-500
                                @elseif ($batch->status === 'cancelled') text-red-600
                                @else text-red-500 @endif
                            ">{{ $batchLabel }}</span>
                            @if ($batch->status === 'open')
                                <input type="datetime-local" value="{{ $batch->closes_at?->format('Y-m-d\TH:i') }}"
                                       wire:change="setClosesAt({{ $batch->id }}, $event.target.value)"
                                       title="Tutup otomatis (opsional)"
                                       class="ml-2 rounded-lg border border-gray-200 px-1.5 py-0.5 text-xs text-gray-600">
                            @elseif ($batch->closes_at)
                                <span class="ml-1 text-xs text-[#757575]">· tutup otomatis {{ $batch->closes_at->format('d/m/Y H:i') }}</span>
                            @endif
                        </span>
                        @if (in_array($batch->status, ['open', 'full'], true))
                            <button wire:click="closeRefund({{ $batch->id }})"
                                    data-confirm="Tutup kloter & refund semua order terkunci?"
                                    data-confirm-title="Tutup Kloter" data-confirm-text="Tutup &amp; Refund" data-confirm-danger="1"
                                    wire:loading.attr="disabled"
                                    class="inline-flex items-center border border-[#F3C4C4] bg-[#FFF5F5] text-[#9E2B25] rounded-full px-2.5 py-1 text-xs font-semibold disabled:opacity-50">
                                <span wire:loading.remove wire:target="closeRefund({{ $batch->id }})">Tutup Kloter &amp; Refund Semua</span>
                                <span wire:loading wire:target="closeRefund({{ $batch->id }})">...</span>
                            </button>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        {{-- ═══ OPEN BATCH BUTTON ═══ --}}
        <button wire:click="openBatch"
                wire:loading.attr="disabled"
                class="mt-3 rounded-full border border-[#ddd] bg-white px-4 py-2 text-sm font-medium text-[#555] hover:border-[#26222f] disabled:opacity-50">
            <span wire:loading.remove wire:target="openBatch">+ Buka Kloter Baru</span>
            <span wire:loading wire:target="openBatch">Membuka...</span>
        </button>

    @endif
</div>
