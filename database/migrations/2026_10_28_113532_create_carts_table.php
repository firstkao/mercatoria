<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->foreignId('split_box_slot_id')->nullable()->constrained('split_box_slots')->nullOnDelete();
            $table->unsignedSmallInteger('qty')->default(1);
            $table->uuid('bundle_group_id')->nullable();
            $table->timestamps();

            $table->index(['user_id']);
            $table->index(['bundle_group_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carts');
    }
};
