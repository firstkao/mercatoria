<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->uuid('bundle_group_id')->nullable();
            $table->foreignId('split_box_slot_id')->nullable()->constrained('split_box_slots')->nullOnDelete();
            $table->foreignId('split_box_batch_slot_id')->nullable()->constrained('split_box_batch_slots')->nullOnDelete();
            $table->unsignedSmallInteger('qty');
            // Berat per baris dibekukan: berat produk bisa berubah setelah order.
            $table->unsignedInteger('weight_gram')->default(0);
            // Baris tetap ada; qty asli tidak diubah, hanya dicatat berapa unit yang sudah direfund.
            $table->unsignedSmallInteger('refunded_qty')->default(0);
            // Status per item (PRD 18): global order mengikuti item paling awal.
            $table->string('status', 32)->nullable();
            $table->timestamps();

            $table->index(['bundle_group_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
