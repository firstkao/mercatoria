<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda varian manual (Tambah Manual — bebas tanpa nilai atribut).
 * Dulu penandaannya memakai heuristik "tanpa baris atribut" — bocor:
 * nilai atribut yang diganti menghapus pivot (cascade) sehingga varian
 * hasil atribut keliru dianggap manual dan nyangkut selamanya saat
 * rekonsiliasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->boolean('is_manual')->default(false)->after('availability');
        });
    }

    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn('is_manual');
        });
    }
};
