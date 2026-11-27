<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('split_box_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('split_box_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('batch_no');
            $table->string('status', 16)->default('open');
            $table->timestamp('closes_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->boolean('is_auto_opened')->default(false); // PRD 49.3 + 49.10: penanda kloter hasil auto-open.
            $table->timestamps();

            $table->unique(['split_box_id', 'batch_no']);
            $table->index(['split_box_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('split_box_batches');
    }
};
