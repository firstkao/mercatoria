<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('shipping_province', 100)->nullable()->after('shipping_phone');
            $table->string('shipping_city', 100)->nullable()->after('shipping_province');
            $table->string('shipping_district', 100)->nullable()->after('shipping_city');
            $table->string('shipping_postal_code', 10)->nullable()->after('shipping_district');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn(['shipping_province', 'shipping_city', 'shipping_district', 'shipping_postal_code']);
        });
    }
};
