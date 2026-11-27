<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_checkins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('checkin_date');
            $table->timestamps();

            // Penjaga idempotensi absen: satu user maksimal satu baris per hari (WIB).
            // Race dua klik serentak kalah balapan di sini — sisanya lewat CheckInService.
            $table->unique(['user_id', 'checkin_date']);
            $table->index('checkin_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_checkins');
    }
};
