<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OrderSequenceSeeder extends Seeder
{
    /**
     * Idempotent: isi last_number dari digit tertinggi order yang sudah ada.
     * Mencakup dua format: lama `MER-ABCD-0001` dan baru `MER-0001`.
     * Counter tidak pernah diturunkan — seed ulang setelah ada order baru aman.
     */
    public function run(): void
    {
        $maxFromOrders = $this->maxExistingSequence();

        DB::table('order_sequences')->insertOrIgnore([
            'key' => 'order',
            'last_number' => $maxFromOrders,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('order_sequences')
            ->where('key', 'order')
            ->where('last_number', '<', $maxFromOrders)
            ->update(['last_number' => $maxFromOrders, 'updated_at' => now()]);
    }

    private function maxExistingSequence(): int
    {
        $max = 0;

        DB::table('orders')->where('no_order', 'like', 'MER-%')->pluck('no_order')
            ->each(function (string $noOrder) use (&$max): void {
                if (preg_match('/^MER-([A-Z]{4}-)?(\d+)$/', $noOrder, $matches) === 1) {
                    $max = max($max, (int) $matches[2]);
                }
            });

        return $max;
    }
}
