<?php

namespace App\View\Components;

use App\Models\Order;
use App\Services\Order\OrderTimelineService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

/**
 * Umpan pemilik 6 Des — timeline cabang: rel utama = status order, pergerakan
 * item jadi cabang per item/kloter. Satu komponen untuk admin & frontend.
 */
class OrderTimeline extends Component
{
    /** @var array{main: Collection, branches: Collection} */
    public array $timeline;

    public function __construct(
        public Collection $logs,
        public string $variant = 'frontend',
        public ?Order $order = null,
    ) {
        $this->timeline = app(OrderTimelineService::class)->build($logs);
    }

    public function render(): View
    {
        return view('components.order-timeline');
    }
}
