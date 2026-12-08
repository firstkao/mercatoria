<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Keputusan pemilik 8 Des 2026: Classic = identitas semua Sócio (0% diskon,
 * tanpa ambang), Silver = window >= 500rb (order pertama yang masuk "Sedang
 * Diproses" sudah cukup). Sesuaikan baris setting lama ke default baru.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')->where('key', 'reseller_classic_threshold')->update([
            'value' => '0',
            'description' => 'Min. belanja (window) Sócio Classic — 0 = identitas semua Sócio aktif (tanpa diskon).',
        ]);

        DB::table('settings')->where('key', 'reseller_classic_diskon')->update([
            'value' => '0',
            'description' => 'Potongan harga Sócio Classic (%) — default 0 (identitas; naik tier = belanja) — wajib di bawah profit_percent.',
        ]);

        DB::table('settings')->where('key', 'reseller_silver_threshold')->update([
            'value' => '500000',
            'description' => 'Min. belanja (window) Sócio Silver — keputusan pemilik: order pertama 500rb yang masuk proses sudah naik ke Silver.',
        ]);
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'reseller_classic_threshold')->update(['value' => '500000']);
        DB::table('settings')->where('key', 'reseller_classic_diskon')->update(['value' => '1']);
        DB::table('settings')->where('key', 'reseller_silver_threshold')->update(['value' => '1000000']);
    }
};
