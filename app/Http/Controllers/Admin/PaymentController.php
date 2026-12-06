<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(): View
    {
        $payments = Payment::with(['order.user', 'order.items.snapshot', 'order.payments', 'order.refunds', 'verifier'])
            ->orderByDesc('id')
            ->paginate(30);

        // Umpan pemilik 5 Des: admin harus aware posisi DP/FP/Pelunasan —
        // rincian uang per order dihitung di sini, bukan tebakan di modal.
        $breakdowns = [];
        foreach ($payments->getCollection() as $payment) {
            $order = $payment->order;

            if (! $order instanceof Order || isset($breakdowns[$order->id])) {
                continue;
            }

            $verified = $order->payments
                ->where('status', Payment::STATUS_VERIFIED)
                ->whereIn('type', [Payment::TYPE_DP, Payment::TYPE_SETTLEMENT, Payment::TYPE_FULL]);

            $breakdowns[$order->id] = [
                'scheme' => $order->scheme === Order::SCHEME_DP ? 'DP' : 'Full Payment',
                'total' => (float) $order->total,
                'paid' => (float) $verified->sum('amount'),
                'dp' => (float) $verified->where('type', Payment::TYPE_DP)->sum('amount'),
                'full' => (float) $verified->where('type', Payment::TYPE_FULL)->sum('amount'),
                'settlement' => (float) $verified->where('type', Payment::TYPE_SETTLEMENT)->sum('amount'),
                'refunded' => (float) $order->refunds->where('status', Refund::STATUS_COMPLETED)->sum('amount'),
                // Fee marketplace hanya info harga — tidak masuk pembukuan (umpan pemilik).
                'biaya_co' => (float) ($order->estimasi_co_marketplace ?: $order->fee_co_marketplace ?? 0),
            ];
        }

        return view('admin.payments.index', [
            'payments' => $payments,
            'breakdowns' => $breakdowns,
        ]);
    }
}
