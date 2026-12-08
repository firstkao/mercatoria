<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\OrderItemSplitAllocation;
use App\Models\SplitBox;
use App\Models\SplitBoxBatch;
use App\Services\Seo\Ga4EventService;
use App\Services\SplitBox\SplitBoxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SplitBoxBatchController extends Controller
{
    public function __construct(private SplitBoxService $splitBox) {}

    /**
     * PRD 49.11: daftar kloter SplitBox milik satu produk — tujuan bell
     * admin `split_batch_expired` (dulu 404, kini halaman nyata).
     */
    public function batches(Request $request, SplitBox $split_box): View
    {
        $product = $split_box->product;

        $batches = SplitBoxBatch::query()
            ->where('split_box_id', $split_box->id)
            ->withCount('batchSlots')
            ->orderByDesc('batch_no')
            ->get();

        // Jumlah order terdampak per kloter: order yang itemnya terisi di
        // slot kloter ini (slot utama atau alokasi lintas kloter).
        $orderCounts = OrderItemSplitAllocation::query()
            ->join('split_box_batch_slots as sbs', 'sbs.id', '=', 'order_item_split_allocations.split_box_batch_slot_id')
            ->whereIn('sbs.batch_id', $batches->modelKeys())
            ->selectRaw('sbs.batch_id, COUNT(DISTINCT order_item_split_allocations.order_item_id) as c')
            ->groupBy('sbs.batch_id')
            ->pluck('c', 'sbs.batch_id');

        return view('admin.split-boxes.batches', [
            'product' => $product,
            'batches' => $batches,
            'orderCounts' => $orderCounts,
        ]);
    }

    /**
     * PRD 49.11: Tutup Kloter & Refund Semua.
     */
    public function closeRefund(Request $request, SplitBoxBatch $split_box_batch): RedirectResponse
    {
        // Guard: jangan double-close
        if (! in_array($split_box_batch->status, [SplitBoxBatch::STATUS_OPEN, SplitBoxBatch::STATUS_FULL], true)) {
            return redirect()->back()->with('error', 'Kloter ini sudah ditutup.');
        }

        $before = $split_box_batch->only(['status']);
        $count = $this->splitBox->closeBatchAndRefund($split_box_batch, $request->user());

        AdminLog::record($request->user(), 'update', 'SplitBoxBatch', $split_box_batch->id,
            $before, ['status' => $split_box_batch->fresh()->status],
            "Tutup kloter & refund {$count} order");

        // PRD 38: admin event spesifik.
        app(Ga4EventService::class)->track('admin_cancel_split_batch', [
            'batch_no' => $split_box_batch->batch_no,
            'refund_count' => $count,
        ]);

        return redirect()->back()->with('status', "Kloter ditutup. {$count} order terdampak — refund manual untuk pembayaran terverifikasi; order tanpa pembayaran terverifikasi dibatalkan (koin/voucher dikembalikan).");
    }
}
