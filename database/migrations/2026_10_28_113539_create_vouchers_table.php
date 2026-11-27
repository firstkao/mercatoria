<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 100)->nullable();
            $table->string('type', 20)->default('nominal');
            $table->decimal('nominal', 12, 2);
            $table->decimal('min_belanja', 12, 2)->default(0);
            // Masa berlaku template (hari) — dipakai saat issue user_voucher (PRD 9.6).
            $table->unsignedInteger('valid_days')->nullable();
            $table->boolean('is_active')->default(true);
            // Bisa diklaim sendiri oleh user (public) vs khusus issue manual admin.
            $table->boolean('is_public')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};
