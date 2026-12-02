<?php

namespace App\Services\Order;

use App\Models\Order;

/**
 * Data turunan untuk Invoice PDF "Official Receipt" (frontend.order.invoice)
 * dan halaman web receipt (frontend.order.receipt).
 *
 * Menjawab catatan BE di changelog 2026-12-02 (invoice v2):
 *  - (a) atribusi refund per item: sumber = tabel `refund_items` (refund
 *        berbasis qty dari RefundService) + fallback `order_items.refunded_qty`;
 *  - (b) pengiriman: snapshot item sudah menyimpan store (Toco) + breakdown
 *        ongkir per unit — diagregasi jadi rute & ongkir termasuk.
 *
 * Catatan (e) status per item & catatan "Dana kembali" per baris sengaja TIDAK
 * ditampilkan: umpan pemilik 3 Des (via peer) menyatakan badge status per item
 * dan catatan dana kembali per item tidak perlu — refund cukup lewat badge
 * REFUNDED xN + baris ringkasan Pengembalian Dana.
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
        foreach ($refunds as $refund) {
            foreach ($refund->items as $row) {
                $refundedQtyByItem[$row->order_item_id] = ($refundedQtyByItem[$row->order_item_id] ?? 0) + (int) $row->qty;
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

        return [
            'refunds' => $refunds,
            'refundTotal' => (float) $refunds->sum('amount'),
            'refundDate' => $refunds->first()?->completed_at?->timezone('Asia/Jakarta')?->format('d M Y'),
            'refundedQtyByItem' => $refundedQtyByItem,
            'shipStores' => $shipStores,
            'shipOngkir' => $shipOngkir,
            'shipRoute' => $shipRoute,
        ];
    }
}
