<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Keputusan pemilik 28 Nov: catatan admin per order dihapus — cukup
        // catatan pembeli (customer_note). Lanjutan keputusan 27 Nov (D8).
        Schema::table('orders', function (Blueprint $table): void {
            if (Schema::hasColumn('orders', 'admin_note')) {
                $table->dropColumn('admin_note');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->text('admin_note')->nullable();
        });
    }
};
