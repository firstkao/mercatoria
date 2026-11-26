<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * P1 #17: tautkan percobaan dari identitas ter-block ke baris spammers-nya,
     * supaya admin tahu IP mana yang perlu dibebaskan setelah unban.
     * Nullable + nullOnDelete: IP yang sudah tercatat tanpa identitas tetap sah,
     * dan penghapusan data spammer tidak boleh meruntuhkan jejak IP.
     */
    public function up(): void
    {
        Schema::table('spammer_ips', function (Blueprint $table) {
            $table->foreignId('spammer_id')->nullable()->after('id')->constrained('spammers')->nullOnDelete();
            $table->index(['spammer_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::table('spammer_ips', function (Blueprint $table) {
            $table->dropIndex(['spammer_id', 'expires_at']);
            $table->dropConstrainedForeignId('spammer_id');
        });
    }
};
