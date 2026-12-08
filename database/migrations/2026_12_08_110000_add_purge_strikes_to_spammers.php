<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom hitungan purge Sócio terpisah dari unblock_count (audit 8 Des 2026):
 * unblock_count adalah "berapa kali ADMIN membuka blokir" (PRD 10.4), sedangkan
 * keputusan pemilik "3x purge tanpa order = spammer permanen" butuh hitungan
 * tersendiri supaya tidak saling menaikkan angka dengan aksi unblock admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spammers', function (Blueprint $table) {
            $table->unsignedInteger('purge_strikes')->default(0)->after('unblock_count');
        });
    }

    public function down(): void
    {
        Schema::table('spammers', function (Blueprint $table) {
            $table->dropColumn('purge_strikes');
        });
    }
};
