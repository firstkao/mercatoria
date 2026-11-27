<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('split_boxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->unique()->constrained()->cascadeOnDelete();
            // PRD 49.3 + 49.10: kolom auto-open kloter.
            $table->unsignedSmallInteger('max_auto_batches')->default(3);
            $table->unsignedSmallInteger('auto_open_batch')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('split_boxes');
    }
};
