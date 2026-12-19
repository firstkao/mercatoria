<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // PRD 7.19: kuota view 10 untuk Crush/Ex/ONS. Keputusan pemilik 19 Des 2026
        // (deviasi D13): setiap kunjungan detail produk = 1 hitungan, termasuk
        // produk yang sama dibuka berulang — jadi tidak ada unique (user, produk).
        Schema::create('product_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->timestamp('viewed_at')->useCurrent();

            // [FIX] Append-only: tidak perlu updated_at
            $table->timestamp('created_at')->useCurrent();

            // Index biasa (bukan unique) — baris append-only per kunjungan.
            $table->index(['user_id', 'product_id'], 'product_views_user_product_idx');

            // Index untuk query kuota: WHERE user_id = ? AND viewed_at >= ?
            $table->index(['user_id', 'viewed_at'], 'product_views_user_viewed_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_views');
    }
};
