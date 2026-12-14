<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderStatusFormRequest;
use App\Models\AdminLog;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Services\Order\OrderStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;

class OrderStatusController extends Controller
{
    public function __construct(private OrderStatusService $statuses) {}

    public function update(OrderStatusFormRequest $request, Order $order): RedirectResponse
    {
        $validated = $request->validated();

        // Keputusan desain: tidak ada tombol simpan terpisah untuk Tanggal Order —
        // input tanggal ikut form status dan disimpan lewat "Perbarui Order"
        // di kartu Aksi Order.
        $tanggalBaru = null;
        if ($request->filled('tanggal_order')) {
            $request->validate(['tanggal_order' => ['date', 'before_or_equal:now']]);
            $tanggalBaru = Carbon::parse($request->input('tanggal_order'));
        }

        $fields = ['status'];
        $target = ['status' => $validated['status']];
        if ($tanggalBaru) {
            $fields[] = 'created_at';
            $target['created_at'] = $tanggalBaru->format('Y-m-d H:i:s');
        }

        [$old, $new] = AdminLog::diff($order, $fields, $target);

        if ($tanggalBaru) {
            $order->forceFill(['created_at' => $tanggalBaru])->save(['timestamps' => false]);
            $this->statuses->recordEvent($order,
                OrderStatusLog::CODE_ORDER_DATE_CHANGED, $request->user(),
                'Tanggal order diubah menjadi '.$order->created_at->format('d/m/Y H:i'));
        }

        // Status sama tidak lewat changeStatus (transisi tidak sah) — cukup tanggal.
        $statusBerubah = $order->status !== $validated['status'];
        if ($statusBerubah) {
            // Catatan perubahan dari admin dihapus (keputusan desain) — hanya sistem
            // yang menulis note di order_status_logs.
            $this->statuses->changeStatus($order, $validated['status'], 'admin');
        }

        AdminLog::record($request->user(), 'update', 'Order', $order->id, $old, $new,
            $statusBerubah && $tanggalBaru ? 'Ubah status & tanggal order'
                : ($tanggalBaru ? 'Ubah tanggal order '.$order->no_order : 'Ubah status order'));

        // Keputusan desain: redirect balik ke halaman yang sama tanpa flash
        // terasa seperti "tombol mati" — reload gak keliatan karena tampilan identik.
        $pesan = $statusBerubah
            ? 'Status order diperbarui ke '.order_status_label($validated['status']).'.'
            : 'Order diperbarui.';
        if ($tanggalBaru) {
            $pesan .= ' Tanggal order diubah.';
        }

        return redirect()->route('office.orders.show', $order->no_order)->with('status', $pesan);
    }
}
