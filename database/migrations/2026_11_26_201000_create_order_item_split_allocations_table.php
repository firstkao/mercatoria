<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * P1 #6 audit: satu baris order tidak bisa dipenuhi gabungan beberapa kloter.
 * Tabel jembatan order_item <-> split_box_batch_slot memungkinkan qty satu item
 * terisi lintas beberapa kloter sekaligus (FIFO, PRD 49.10), sementara kolom
 * `order_items.split_box_batch_slot_id` tetap dipakai sebagai slot utama
 * (kompatibel dengan kode tampilan lama).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_item_split_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('split_box_batch_slot_id')->constrained('split_box_batch_slots')->cascadeOnDelete();
            $table->unsignedSmallInteger('qty');
            $table->timestamps();

            $table->unique(['order_item_id', 'split_box_batch_slot_id'], 'oisa_order_item_slot_unique');
            $table->index('split_box_batch_slot_id', 'oisa_slot_idx');
        });

        // Backfill: item split box yang sudah terkunci = satu alokasi penuh.
        $items = DB::table('order_items')
            ->whereNotNull('split_box_batch_slot_id')
            ->get(['id', 'split_box_batch_slot_id', 'qty']);

        foreach ($items as $item) {
            DB::table('order_item_split_allocations')->insertOrIgnore([
                'order_item_id' => $item->id,
                'split_box_batch_slot_id' => $item->split_box_batch_slot_id,
                'qty' => $item->qty,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_item_split_allocations');
    }
};
