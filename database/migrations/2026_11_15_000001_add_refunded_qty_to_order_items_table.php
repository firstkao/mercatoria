<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            // Baris tetap ada; qty asli tidak diubah, hanya dicatat berapa unit yang sudah direfund.
            $table->unsignedSmallInteger('refunded_qty')->default(0)->after('qty');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn('refunded_qty');
        });
    }
};
