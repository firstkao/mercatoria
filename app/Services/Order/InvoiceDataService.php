<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\OrderStatus;

/**
 * Data turunan untuk Invoice PDF "Official Receipt" (frontend.order.invoice).
 *
 * Menjawab catatan BE di changelog 2026-12-02 (invoice v2):
 *  - (a) atribusi refund per item: sumber = tabel `refund_items` (refund
 *        berbasis qty dari RefundService) + fallback `order_items.refunded_qty`;
 *  - (e) status per item (PRD 18): kolom `order_items.status` sudah ada;
 *  - (b) pengiriman: snapshot item sudah menyimpan store (Toco) + breakdown
 *        ongkir per unit — diagregasi jadi rute & ongkir termasuk.
 */
class InvoiceDataService
{
    /** @return array<string, mixed> */
    public function derived(Order $order): array
    {
        $refunds = $order->refunds()
            ->where('status', 'completed')
            ->with('items')
            ->get();

        $refundedQtyByItem = [];
        $refundAmountByItem = [];
        foreach ($refunds as $refund) {
            foreach ($refund->items as $row) {
                $refundedQtyByItem[$row->order_item_id] = ($refundedQtyByItem[$row->order_item_id] ?? 0) + (int) $row->qty;
                $refundAmountByItem[$row->order_item_id] = ($refundAmountByItem[$row->order_item_id] ?? 0) + (float) $row->amount;
            }
        }

        // Pengiriman: toko Toco sumber barang dari snapshot; ongkir per unit × qty
        // (ongkir sudah termasuk di harga item, jadi hanya untuk display).
        $shipStores = $order->items
            ->map(fn ($i) => $i->snapshot?->store_name)
            ->filter()
            ->unique()
            ->values()
            ->all();
        $shipOngkir = (float) $order->items->sum(
            fn ($i) => (float) ($i->snapshot->ongkir_total_idr ?? 0) * (int) ($i->snapshot->qty ?? 0)
        );

        $keJakarta = (float) $order->items->max(fn ($i) => $i->snapshot->ongkir_btm_jkt_idr ?? 0) > 0;
        $tujuan = ($order->shipping_city ?: $order->shipping_province) ?: 'Indonesia';
        $shipRoute = $keJakarta ? 'China → Batam → Jakarta → '.$tujuan : 'China → Indonesia → '.$tujuan;

        // Status per item (PRD 18) untuk badge baris invoice.
        $itemStatuses = $order->items
            ->filter(fn ($i) => filled($i->status))
            ->mapWithKeys(fn ($i) => [
                $i->id => OrderStatus::tryFrom((string) $i->status)?->label(),
            ])
            ->filter()
            ->all();

        return [
            'refunds' => $refunds,
            'refundTotal' => (float) $refunds->sum('amount'),
            'refundRef' => $refunds->first()?->id,
            'refundDate' => $refunds->first()?->completed_at?->timezone('Asia/Jakarta')?->format('d M Y'),
            'refundedQtyByItem' => $refundedQtyByItem,
            'refundAmountByItem' => $refundAmountByItem,
            'itemStatuses' => $itemStatuses,
            'shipStores' => $shipStores,
            'shipOngkir' => $shipOngkir,
            'shipRoute' => $shipRoute,
        ];
    }
}
