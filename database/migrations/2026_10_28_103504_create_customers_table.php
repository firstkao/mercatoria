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
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('email')->unique();
            $table->string('no_hp', 20);
            $table->string('current_state', 16)->default('crush'); // PRD 7.1: user baru = Crush; MVP/Ex/ONS/Blocked hanya setelah jadi Customer.
            $table->unsignedTinyInteger('unblock_count')->default(0);
            $table->timestamp('unblock_grace_until')->nullable();
            $table->string('tier', 16)->default('classic');
            $table->decimal('total_belanja', 15, 2)->default(0);
            // Keputusan pemilik 19 Des 2026 (deviasi D13): reset kuota view maks 1x
            // per bulan kalender WIB. `view_quota_period` menyimpan "YYYY-MM"
            // periode yang jatah resetnya sudah dipakai admin.
            $table->string('view_quota_period', 7)->nullable();
            $table->timestamp('view_quota_reset_at')->nullable();
            // PRD §52 v4.20: reseller = lapisan flag di atas Customer (bukan role baru).
            $table->string('reseller_status', 16)->default('none'); // none|pending|aktif|ditangguhkan
            $table->string('reseller_tier', 16)->nullable();        // null|r1|r2|r3
            $table->timestamp('reseller_acc_at')->nullable();       // tanggal ACC — dasar purge 90 hari
            $table->timestamp('state_updated_at')->nullable();
            $table->timestamps();

            $table->index('no_hp');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
