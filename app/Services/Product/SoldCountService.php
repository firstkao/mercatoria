<?php

namespace App\Services\Product;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * Sumber kebenaran jumlah terjual per produk (kolom products.sold_count).
 *
 * Aturan (umpan pemilik 5 Des): item dihitung terjual begitu order punya
 * pembayaran terverifikasi — TIDAK menunggu status Sedang Diproses. Uang
 * keluar/reversal menariknya balik:
 *  - refund per item (refunded_qty) mengurangi jumlah terjual;
 *  - order Pembayaran Gagal / Dana Dikembalikan tidak dihitung walau ada
 *    pembayaran terverifikasi (transaksi batal / dana kembali).
 *
 * Pendekatan sync (hitung ulang dari data, bukan increment bertahap):
 * idempotent, tidak bisa dobel-hitung walau event terjadi berkali-kali
 * (DP terverifikasi lalu settlement otomatis saat Selesai, dsb.).
 */
class SoldCountService
{
    private const EXCLUDED_STATUSES = ['pembayaran_gagal', 'dana_dikembalikan'];

    /**
     * Sinkron semua produk yang muncul di order ini — panggil setelah
     * pembayaran diverifikasi, status berubah, atau refund tercatat.
     */
    public function syncForOrder(Order $order): void
    {
        $productIds = $order->items()->pluck('product_id')->filter()->unique();

        foreach ($productIds as $productId) {
            $this->syncProduct((int) $productId);
        }
    }

    public function syncProduct(int $productId): void
    {
        $sold = (int) DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->where('oi.product_id', $productId)
            ->whereNotIn('o.status', self::EXCLUDED_STATUSES)
            ->whereExists(function ($q) {
                $q->selectRaw(1)
                    ->from('payments as p')
                    ->whereColumn('p.order_id', 'o.id')
                    ->where('p.status', Payment::STATUS_VERIFIED)
                    ->where('p.type', '!=', Payment::TYPE_PENALTY);
            })
            ->selectRaw('COALESCE(SUM(oi.qty - oi.refunded_qty), 0) as sold')
            ->value('sold');

        Product::whereKey($productId)->update(['sold_count' => max(0, $sold)]);
    }
}
