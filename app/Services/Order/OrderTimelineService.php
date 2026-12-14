<?php

namespace App\Services\Order;

use App\Models\OrderItem;
use App\Models\OrderStatusLog;
use Illuminate\Support\Collection;

/**
 * Keputusan desain — timeline cabang: rel utama = perjalanan STATUS ORDER,
 * pergerakan item jadi CABANG yang menempel di titik item mulai bergerak.
 *
 * Grup cabang:
 *  - item pre-order yang berbagi kloter (order_item_snapshots.split_batch_no)
 *    digabung satu cabang "Kloter N" — mereka terkirim bersama by definition;
 *  - item lain (merch, atau split tanpa batch) masing-masing satu cabang
 *    berjudul nama produknya;
 *  - baris LAMA (sebelum kolom order_item_id ada) tidak bisa diikat ke item —
 *    dikelompokkan dari teks note sebagai fallback, tetap tampil aman.
 */
class OrderTimelineService
{
    /**
     * @return array{main: Collection, branches: Collection}
     *                                                       main      : log level order (status + event non-item), kronologis.
     *                                                       branches  : tiap elemen ['anchor' => int, 'title' => string, 'kloter' => ?int,
     *                                                       'items' => int, 'events' => Collection] — anchor = jumlah log utama
     *                                                       SEBELUM titik cabang pertama muncul (cabang dirender setelah
     *                                                       main[anchor]; -1 = paling atas).
     */
    public function build(Collection $logs): array
    {
        $isItemEvent = static fn (OrderStatusLog $log): bool => $log->kind === OrderStatusLog::KIND_EVENT
            && $log->code === OrderStatusLog::CODE_ITEM_STATUS;

        $main = $logs->reject($isItemEvent)->values();

        $itemEvents = $logs->filter($isItemEvent);
        if ($itemEvents->isEmpty()) {
            return ['main' => $main, 'branches' => collect()];
        }

        // Satu query untuk semua item yang tersentuh event (nama produk + kloter).
        $items = OrderItem::query()
            ->with('snapshot')
            ->whereIn('id', $itemEvents->pluck('order_item_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $branches = [];

        foreach ($logs as $pos => $log) {
            if (! $isItemEvent($log)) {
                continue;
            }

            $item = $log->order_item_id !== null ? $items->get($log->order_item_id) : null;

            if ($item !== null && filled($item->snapshot?->split_batch_no)) {
                // Pre-order split: satu kloter = satu perjalanan bersama.
                $key = 'batch:'.$item->snapshot->split_batch_no;
                $branches[$key] ??= [
                    'anchor' => null,
                    'title' => 'Kloter '.$item->snapshot->split_batch_no,
                    'kloter' => (int) $item->snapshot->split_batch_no,
                    'firstPos' => $pos,
                    'events' => collect(),
                ];
            } elseif ($item !== null) {
                $key = 'item:'.$item->id;
                $branches[$key] ??= [
                    'anchor' => null,
                    'title' => (string) ($item->snapshot->product_name ?? $log->note ?? 'Item pesanan'),
                    'kloter' => null,
                    'firstPos' => $pos,
                    'events' => collect(),
                ];
            } else {
                // Baris lama tanpa order_item_id — fallback dari teks note: kelompokkan
                // per NAMA produk (format "Item {nama} kini {status}"), bukan per kalimat,
                // supaya dua move produk yang sama nyatu satu cabang.
                $name = $log->note ?? 'Item pesanan';
                if (preg_match('/^Item\s+(.*?)\s+kini\s+.+$/u', (string) $name, $m)) {
                    $name = 'Item '.$m[1];
                }
                $key = 'name:'.(string) $name;
                $branches[$key] ??= [
                    'anchor' => null,
                    'title' => (string) $name,
                    'kloter' => null,
                    'firstPos' => $pos,
                    'events' => collect(),
                ];
            }

            $branches[$key]['firstPos'] = min($branches[$key]['firstPos'], $pos);
            $branches[$key]['events']->push($log);
        }

        // Hitung jumlah log utama sebelum cabang pertama muncul → titik cabang.
        $mainPos = 0;
        $mainBefore = [];
        foreach ($logs as $pos => $log) {
            if (! $isItemEvent($log)) {
                $mainBefore[$pos] = $mainPos;
                $mainPos++;
            } else {
                $mainBefore[$pos] = $mainPos - 1; // anchor terakhir SEBELUM posisi ini
            }
        }

        $branches = collect($branches)
            ->map(static function (array $branch) use ($mainBefore): array {
                $branch['anchor'] = $mainBefore[$branch['firstPos']] ?? -1;
                $branch['items'] = $branch['events']
                    ->pluck('order_item_id')
                    ->filter()
                    ->unique()
                    ->count();

                return $branch;
            })
            ->sortBy('firstPos')
            ->values();

        return ['main' => $main, 'branches' => $branches];
    }
}
