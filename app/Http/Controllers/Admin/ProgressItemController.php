<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatus;
use App\Models\OrderStatusLog;
use App\Notifications\OrderStatusChangedNotification;
use App\Services\Order\OrderStatusService;
use App\Services\User\UserNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Umpan pemilik 5 Des — menu Progress Item: satu order bisa berisi banyak item
 * yang dikirim official di waktu berbeda. Menu ini menampilkan item per pesanan
 * yang masih diproses (global: Pembayaran Diterima s.d. Bea Cukai) lengkap dengan
 * pembelinya, dan tempat menggeser status PER ITEM. Begitu semua item sampai
 * gudang Indonesia, global otomatis naik ke sampai_wh_indonesia (lowestOf) dan
 * order keluar dari menu — WA ke pembeli tinggal di halaman order.
 */
class ProgressItemController extends Controller
{
    /** Rentang global status yang masih tampil di menu (sebelum semua sampai Indonesia). */
    public const MENU_STATUSES = [
        OrderStatus::PembayaranDiterima->value,
        OrderStatus::SedangDiproses->value,
        OrderStatus::SampaiWhChina->value,
        OrderStatus::DikirimKeIndonesia->value,
        OrderStatus::BeaCukai->value,
    ];

    public function __construct(private OrderStatusService $statuses) {}

    public function index(Request $request): View
    {
        // Tab status global + pencarian (no_order / nama produk / SKU / varian / store)
        // — antrian bisa 50+ order, tanpa filter ini tak bisa di-scan (umpan pemilik 5 Des).
        $status = in_array($request->input('status'), self::MENU_STATUSES, true)
            ? (string) $request->input('status')
            : null;

        $q = trim((string) $request->input('q'));

        $orders = Order::query()
            ->whereIn('status', self::MENU_STATUSES)
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->when($q !== '', fn ($query) => $query->where(function ($outer) use ($q) {
                $like = '%'.$q.'%';

                $outer->where('no_order', 'like', $like)
                    ->orWhereHas('items.snapshot', fn ($snapshot) => $snapshot
                        ->where('product_name', 'like', $like)
                        ->orWhere('variant_name', 'like', $like)
                        ->orWhere('product_sku', 'like', $like)
                        ->orWhere('variant_sku', 'like', $like)
                        ->orWhere('store_name', 'like', $like));
            }))
            ->with(['items.snapshot', 'user.customer'])
            ->oldest('created_at')
            ->paginate(20)
            ->withQueryString();

        // Jumlah order per global status untuk tab — query terpisah, tidak terpengaruh filter aktif.
        $counts = Order::query()
            ->whereIn('status', self::MENU_STATUSES)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusTabs = [
            ['key' => null, 'label' => 'Semua', 'count' => (int) $counts->sum()],
            ...array_map(
                fn (string $value) => [
                    'key' => $value,
                    'label' => OrderStatus::from($value)->label(),
                    'count' => (int) ($counts[$value] ?? 0),
                ],
                self::MENU_STATUSES,
            ),
        ];

        $itemStatuses = array_map(
            fn (string $value) => OrderStatus::from($value),
            OrderStatus::LIFECYCLE,
        );

        return view('admin.progress-item.index', [
            'orders' => $orders,
            'statusTabs' => $statusTabs,
            'itemStatuses' => $itemStatuses,
        ]);
    }

    public function updateItem(Request $request, OrderItem $item): RedirectResponse
    {
        $validated = $request->validate([
            // Hanya status progres — terminal (gagal/refund/hangus) lewat jalurnya sendiri.
            'status' => ['required', 'string', Rule::in(OrderStatus::LIFECYCLE)],
        ]);

        $old = $item->status;
        $item->forceFill(['status' => $validated['status']])->save();

        // Global = status item terendah; maju lewat satu pintu changeStatus.
        $global = $this->statuses->syncGlobalFromItems($item->order);

        AdminLog::record(
            $request->user(),
            'update',
            'OrderItem',
            $item->id,
            ['status' => $old],
            ['status' => $validated['status']],
            'Progress item — order '.$item->order->no_order
                .($global !== null ? '; order maju ke '.$global->value : ''),
        );

        // Timeline + bell pembeli: pergerakan item X tercatat sebagai cabang di
        // Riwayat Status (admin & user) dan masuk bell buyer — umpan pemilik 5 Des.
        // forceNew: tiap move item = event sendiri — tanpa ini, dua move berurutan
        // tanpa status row di antaranya dianggap double-submit dan event item
        // pertama ditimpa nama/badge-nya (bug riwayat 6 Des).
        $snap = $item->snapshot;
        $statusLabel = OrderStatus::from($validated['status'])->label();
        $log = $this->statuses->recordEvent($item->order, OrderStatusLog::CODE_ITEM_STATUS, $request->user(),
            $snap->product_name ?? 'Item pesanan', forceNew: true, orderItemId: $item->id);
        // Status baru item disimpan di kolom status event → timeline merender badge-nya.
        $log->forceFill(['status' => $validated['status']])->save();
        app(UserNotificationService::class)->notify(
            $item->order->user,
            'order_status',
            'Item pesanan '.$item->order->no_order.' bergerak: '.($snap->product_name ?? 'item').' kini '.$statusLabel,
            '/profile/orders/'.$item->order->no_order,
        );

        // Umpan pemilik 12 Des: gerakan item = email dengan FOTO + NAMA BARANG —
        // bukan sekadar angka pesanan. Email level-pesanan dari sinkronisasi global
        // sengaja dimatikan (notifyCustomer = false) supaya tidak dobel kirim.
        $item->order->user->notify(new OrderStatusChangedNotification(
            $item->order->fresh(),
            $validated['status'],
            items: [$item->fresh()],
        ));

        return back()->with('status', 'Status item diperbarui.'.(
            $global !== null
                ? ' Status order '.$item->order->no_order.' mengikuti: '.ucwords(str_replace('_', ' ', $global->value)).'.'
                : ''
        ));
    }

    /**
     * Umpan pemilik 6 Des — bulk: item sering datang berbarengan (lintas pesanan
     * pun), mending centang sekali geser daripada satu-per-satu. Tiap item tetap
     * dapat event timeline sendiri (nama produk & status benar per item), bell
     * digroup per pesanan biar pembeli tidak kena spam, global disinkron per order.
     */
    public function bulkUpdate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer'],
            'status' => ['required', 'string', Rule::in(OrderStatus::LIFECYCLE)],
        ]);

        // Hanya item milik pesanan yang masih diproses (rentang menu) yang boleh digeser.
        $items = OrderItem::query()
            ->whereIn('id', $validated['item_ids'])
            ->whereHas('order', fn ($query) => $query->whereIn('status', self::MENU_STATUSES))
            ->with(['order', 'snapshot'])
            ->get();

        if ($items->isEmpty()) {
            return back()->withErrors(['item_ids' => 'Tidak ada item yang valid untuk diperbarui.']);
        }

        $statusLabel = OrderStatus::from($validated['status'])->label();
        $updatedCount = 0;

        DB::transaction(function () use ($items, $validated, $request, &$updatedCount) {
            $orderIds = $items->pluck('order_id')->unique();

            foreach ($items as $item) {
                $item->forceFill(['status' => $validated['status']])->save();

                // Event per item — forceNew: dua move berurutan tidak boleh saling menimpa.
                $log = $this->statuses->recordEvent(
                    $item->order,
                    OrderStatusLog::CODE_ITEM_STATUS,
                    $request->user(),
                    $item->snapshot->product_name ?? 'Item pesanan',
                    forceNew: true,
                    orderItemId: $item->id,
                );
                $log->forceFill(['status' => $validated['status']])->save();

                $updatedCount++;
            }

            // Global per pesanan disinkron SETELAH semua item order itu beres.
            Order::query()
                ->whereIn('id', $orderIds)
                ->each(fn (Order $order) => $this->statuses->syncGlobalFromItems($order));
        });

        AdminLog::record(
            $request->user(),
            'update',
            'OrderItem',
            null,
            null,
            ['status' => $validated['status'], 'item_ids' => $items->pluck('id')->all()],
            'Bulk progress item — '.$updatedCount.' item ke '.$statusLabel,
        );

        // Bell digroup per pesanan: satu bell berisi daftar item yang bergerak.
        $itemsByOrder = $items->groupBy('order_id');
        foreach ($itemsByOrder as $orderItems) {
            /** @var Order $order */
            $order = $orderItems->first()->order;
            $names = $orderItems
                ->map(fn (OrderItem $orderItem) => $orderItem->snapshot->product_name ?? 'item')
                ->unique()
                ->values();

            app(UserNotificationService::class)->notify(
                $order->user,
                'order_status',
                'Item pesanan '.$order->no_order.' bergerak: '.$names->implode(', ').' kini '.$statusLabel,
                '/profile/orders/'.$order->no_order,
            );

            // Umpan pemilik 12 Des: email konteks-item — foto + nama semua barang
            // yang bergerak di pesanan itu (sekali kirim per pesanan, bukan per item).
            $order->user->notify(new OrderStatusChangedNotification(
                $order->fresh(),
                $validated['status'],
                items: $orderItems->all(),
            ));
        }

        return back()->with('status', $updatedCount.' item diperbarui ke '.$statusLabel.'.');
    }
}
