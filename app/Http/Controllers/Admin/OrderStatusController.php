<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderStatusFormRequest;
use App\Models\AdminLog;
use App\Models\Order;
use App\Services\Order\OrderStatusService;
use Illuminate\Http\RedirectResponse;

class OrderStatusController extends Controller
{
    public function __construct(private OrderStatusService $statuses) {}

    public function update(OrderStatusFormRequest $request, Order $order): RedirectResponse
    {
        $validated = $request->validated();

        [$old, $new] = AdminLog::diff($order, ['status'], ['status' => $validated['status']]);
        // Catatan perubahan dari admin dihapus (umpan pemilik) — hanya sistem
        // yang menulis note di order_status_logs.
        $this->statuses->changeStatus($order, $validated['status'], 'admin');
        AdminLog::record($request->user(), 'update', 'Order', $order->id, $old, $new, 'Ubah status order');

        // Umpan pemilik 4 Des: redirect balik ke halaman yang sama tanpa flash
        // terasa seperti "tombol mati" — reload gak keliatan karena tampilan identik.
        return redirect()->route('office.orders.show', $order->no_order)
            ->with('status', 'Status order diperbarui ke '.order_status_label($validated['status']).'.');
    }
}
