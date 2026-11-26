<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * P1 #14 audit: koin share harus 1x per (produk, IP unik). Index unik
 * menutup race dua pengunjung IP sama datang bersamaan.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Buang duplikat lama (kalau ada) sebelum index unik dipasang.
        $dupes = DB::table('share_clicks')
            ->select(DB::raw('MAX(id) as keep_id'), DB::raw('product_id, ip_address'))
            ->groupBy('product_id', 'ip_address')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($dupes as $dupe) {
            DB::table('share_clicks')
                ->where('product_id', $dupe->product_id)
                ->where('ip_address', $dupe->ip_address)
                ->where('id', '!=', $dupe->keep_id)
                ->delete();
        }

        Schema::table('share_clicks', function (Blueprint $table) {
            // Index unik dibuat dulu (menutup FK product_id) sebelum index
            // komposit lama boleh di-drop di MySQL.
            $table->unique(['product_id', 'ip_address'], 'share_clicks_product_ip_unique');
        });

        Schema::table('share_clicks', function (Blueprint $table) {
            $table->dropIndex(['product_id', 'ip_address']);
        });
    }

    public function down(): void
    {
        Schema::table('share_clicks', function (Blueprint $table) {
            $table->dropUnique('share_clicks_product_ip_unique');
            $table->index(['product_id', 'ip_address']);
        });
    }
};
