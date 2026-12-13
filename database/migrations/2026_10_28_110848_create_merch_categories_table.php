<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merch_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->string('slug', 60)->unique();
            // unsignedInteger (bukan tiny): kategori otomatis dari katalog besar
            // melewati 255 — SQLSTATE 22003 di MariaDB (kasus nyata 13 Des 2026).
            $table->unsignedInteger('priority');
            $table->json('keywords')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merch_categories');
    }
};
