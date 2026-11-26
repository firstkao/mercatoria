<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PRD 49.3 + 49.10: kolom auto-open kloter.
 *
 * - split_boxes.max_auto_batches : batas kloter yang boleh dibuka otomatis (default 3).
 * - split_boxes.auto_open_batch  : penghitung kloter yang sudah dibuka otomatis.
 * - split_box_batches.is_auto_opened : penanda kloter hasil auto-open.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('split_boxes', function (Blueprint $table) {
            $table->unsignedSmallInteger('max_auto_batches')->default(3)->after('product_id');
            $table->unsignedSmallInteger('auto_open_batch')->default(0)->after('max_auto_batches');
        });

        Schema::table('split_box_batches', function (Blueprint $table) {
            $table->boolean('is_auto_opened')->default(false)->after('closes_at');
        });
    }

    public function down(): void
    {
        Schema::table('split_box_batches', function (Blueprint $table) {
            $table->dropColumn('is_auto_opened');
        });

        Schema::table('split_boxes', function (Blueprint $table) {
            $table->dropColumn(['max_auto_batches', 'auto_open_batch']);
        });
    }
};
