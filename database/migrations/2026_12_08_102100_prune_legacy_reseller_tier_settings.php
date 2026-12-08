<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Pruning setting tier reseller lama v4.20 (reseller_t1..t3) — v4.21 memakai
 * tangga Classic/Silver/Gold/Platinum (reseller_classic_* dst). Kunci lama tidak
 * lagi ada di SettingsValidator/ensureDefaultSettings: kalau barisnya dibiarkan,
 * form /office/settings tak tersavable (kunci tak dikenal). Pembersihan otomatis
 * di sini supaya DB yang sudah jalan tidak menumpuk sampah setting.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')
            ->whereIn('key', [
                'reseller_t1_threshold', 'reseller_t1_diskon',
                'reseller_t2_threshold', 'reseller_t2_diskon',
                'reseller_t3_threshold', 'reseller_t3_diskon',
            ])
            ->delete();
    }

    public function down(): void
    {
        // Tidak di-restorasi — nilai lama memang tidak dipakai lagi (v4.21).
    }
};
