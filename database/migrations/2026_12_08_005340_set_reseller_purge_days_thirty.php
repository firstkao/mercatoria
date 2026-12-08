<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Default purge lama 90 hari sejak ACC (PRD §52.4 v4.20). Revisi v4.21:
     * reseller tanpa order dalam 1 bulan sejak daftar dihapus permanen.
     */
    public function up(): void
    {
        DB::table('settings')
            ->where('key', 'reseller_purge_days')
            ->where('value', '90')
            ->update([
                'value' => '30',
                'description' => 'Hari sejak daftar reseller tanpa order sama sekali sebelum purge PERMANEN (0 = nonaktif).',
            ]);
    }

    public function down(): void
    {
        DB::table('settings')
            ->where('key', 'reseller_purge_days')
            ->where('value', '30')
            ->update([
                'value' => '90',
                'description' => 'Hari sejak ACC reseller tanpa order sama sekali sebelum purge PERMANEN (0 = nonaktif).',
            ]);
    }
};
