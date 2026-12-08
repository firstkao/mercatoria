<?php

namespace App\Livewire;

use App\Models\Cart;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SplitBoxBatch;
use App\Services\SplitBox\SplitBoxService;
use Illuminate\Support\Str;
use Livewire\Component;

class SplitBoxPicker extends Component
{
    public Product $product;

    /** @var array<int, int> slot_id => qty terpilih */
    public array $selected = [];

    public string $message = '';

    public bool $messageIsError = false;

    public function mount(Product $product): void
    {
        $this->product = $product->load(['splitBox.slots.variant.attributeValues', 'splitBox.slots.batchSlots.batch']);

        foreach (optional($this->product->splitBox)->slots ?? [] as $slot) {
            $this->selected[$slot->id] = 0;
        }
    }

    public function increment(int $slotId): void
    {
        $available = $this->getAvailable($slotId);
        $this->selected[$slotId] = min($available, ($this->selected[$slotId] ?? 0) + 1);
        $this->message = '';
        $this->messageIsError = false;
    }

    public function decrement(int $slotId): void
    {
        $this->selected[$slotId] = max(0, ($this->selected[$slotId] ?? 0) - 1);
        $this->message = '';
        $this->messageIsError = false;
    }

    public function addToCart(SplitBoxService $splitBox): void
    {
        // PRD §52.3 v4.21: split box bukan benefit Sócio — SEMUA status non-none
        // (pending/aktif/ditangguhkan) ditolak, bukan cuma aktif. Pagar server;
        // UI picker memang disembunyikan saat aktif, pending tetap bisa melihat.
        $customer = Customer::firstWhere('user_id', auth()->id());

        if ($customer?->isSocio()) {
            $this->message = 'Split Box tidak tersedia untuk akun Sócio.';
            $this->messageIsError = true;

            return;
        }

        if (! $this->product->splitBox) {
            $this->message = 'Produk ini bukan split box.';
            $this->messageIsError = true;

            return;
        }

        $lines = [];

        foreach ($this->product->splitBox->slots as $slot) {
            $qty = (int) ($this->selected[$slot->id] ?? 0);

            if ($qty > 0) {
                $available = $this->getAvailable($slot->id);

                if ($qty > $available) {
                    $this->message = "Slot \"{$slot->variant?->name}\" tersisa {$available}. Kurangi jumlahnya.";
                    $this->messageIsError = true;

                    return;
                }

                $lines[] = ['slot' => $slot, 'qty' => $qty];
            }
        }

        if ($lines === []) {
            $this->message = 'Pilih minimal 1 karakter.';
            $this->messageIsError = true;

            return;
        }

        if (! $splitBox->validatePair($lines)) {
            $this->message = 'Karakter dengan tanda + membutuhkan karakter normal yang cukup.';
            $this->messageIsError = true;

            return;
        }

        $bundleId = (string) Str::uuid();

        foreach ($lines as $line) {
            Cart::create([
                'user_id' => auth()->id(),
                'product_id' => $this->product->id,
                'variant_id' => $line['slot']->variant_id,
                'split_box_slot_id' => $line['slot']->id,
                'bundle_group_id' => $bundleId,
                'qty' => $line['qty'],
            ]);
        }

        $this->message = 'Paket Split Box masuk keranjang.';
        $this->messageIsError = false;
        $this->selected = array_fill_keys(array_keys($this->selected), 0);
    }

    public function render()
    {
        $this->product->load(['splitBox.slots.variant.attributeValues', 'splitBox.slots.batchSlots.batch']);

        $modifierNeeded = 0;
        $normalCount = 0;
        $hotCount = 0;

        foreach (optional($this->product->splitBox)->slots ?? [] as $slot) {
            $qty = (int) ($this->selected[$slot->id] ?? 0);
            $modifier = (int) $slot->variant?->attributeValues->max('modifier');

            if ($modifier > 0) {
                $modifierNeeded += $modifier * $qty;
                $hotCount += $qty;
            } else {
                $normalCount += $qty;
            }
        }

        return view('livewire.split-box-picker', [
            'modifierNeeded' => $modifierNeeded,
            'normalCount' => $normalCount,
            'hotCount' => $hotCount,
            'pairMissing' => max(0, $modifierNeeded - $normalCount),
            // v4: nama 'slots' terpakai fitur internal Livewire (SlotProxy) — pakai slotRows.
            'slotRows' => optional($this->product->splitBox)->slots?->map(fn ($slot) => [
                'id' => $slot->id,
                'name' => $slot->variant?->name,
                'modifier' => (int) $slot->variant?->attributeValues->max('modifier'),
                'available' => $slot->batchSlots
                    ->filter(fn ($bs) => $bs->batch->status === SplitBoxBatch::STATUS_OPEN)
                    ->sum(fn ($bs) => $bs->availableQty()),
            ]),
        ]);
    }

    private function getAvailable(int $slotId): int
    {
        $slot = $this->product->splitBox?->slots->firstWhere('id', $slotId);

        if (! $slot) {
            return 0;
        }

        return (int) $slot->batchSlots
            ->filter(fn ($bs) => $bs->batch->status === SplitBoxBatch::STATUS_OPEN)
            // P1 #5 audit: stok slot = sum lintas semua kloter terbuka (PRD 49.10),
            // bukan max() satu kloter.
            ->sum(fn ($bs) => $bs->availableQty());
    }
}
