<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('spammers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->nullable()->index();
            $table->string('no_hp', 20)->nullable();
            $table->string('reason', 32);
            $table->string('status', 16)->default('blocked');
            $table->unsignedTinyInteger('unblock_count')->default(0);
            // Hitungan purge Sócio TERPISAH dari unblock_count (keputusan pemilik
            // 8 Des 2026): unblock_count = "berapa kali admin membuka blokir"
            // (PRD 10.4); 3x purge tanpa order = spammer permanen, dan unblock
            // admin me-reset hitungan ini ke nol.
            $table->unsignedInteger('purge_strikes')->default(0);
            $table->timestamp('banned_at')->nullable();
            $table->timestamps();

            $table->index('no_hp');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spammers');
    }
};
