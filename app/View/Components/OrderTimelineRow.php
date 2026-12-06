<?php

namespace App\View\Components;

use App\Models\OrderStatusLog;
use Illuminate\View\Component;
use Illuminate\View\View;

class OrderTimelineRow extends Component
{
    public bool $isEvent;

    public bool $isLegacyStatus;

    public string $actorLabel;

    public bool $showNote;

    public bool $isItemMovement;

    public string $label;

    public function __construct(
        public OrderStatusLog $log,
        public string $variant = 'frontend',
        public bool $isLast = false,
    ) {
        $this->isEvent = $log->kind === 'event';
        $this->isLegacyStatus = ! $this->isEvent && ! filled($log->label) && $log->status !== 'unknown';

        $actor = $log->actor_type ?? $log->changed_by;
        $this->actorLabel = match (true) {
            $actor === 'system' => 'sistem',
            $actor === null || $actor === '' => 'tidak diketahui',
            default => (string) $actor,
        };

        // Note hanya untuk baris non-event: note panjang event (mis. forfeit "(PRD 9.3 —
        // tanpa undo)") sengaja disembunyiin di timeline; event item punya render khusus
        // isItemMovement. Perilaku ac517e7 — dipulihkan setelah 74c3e2b tak sengaja mengubahnya.
        $this->showNote = ! $this->isEvent && filled($log->note);
        // Cabang pergerakan item (menu Progress Item): status baru item tersimpan
        // di kolom status, note = nama produknya — render khusus di blade.
        $this->isItemMovement = $log->kind === 'event' && $log->code === OrderStatusLog::CODE_ITEM_STATUS;
        // displayLabel() dipanggil di constructor untuk SETIAP baris — harus murni
        // (tanpa query DB), karena hanya membaca atribut model yang sudah di-load.
        $this->label = $log->displayLabel();
    }

    public function render(): View
    {
        return view('components.order-timeline-row');
    }
}
