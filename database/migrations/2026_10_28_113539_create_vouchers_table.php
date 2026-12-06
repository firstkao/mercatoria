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
            // Umpan pemilik 5 Des: masa berlaku pakai kalender (mulai–berakhir),
            // bukan hitungan hari. valid_days tetap untuk voucher lama (fallback).
            // Tanpa ->after(): MySQL/MariaDB hanya nerima AFTER di ALTER TABLE,
            // bukan CREATE TABLE (SQLite diam-diam mengabaikan — dev lokal lolos).
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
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
