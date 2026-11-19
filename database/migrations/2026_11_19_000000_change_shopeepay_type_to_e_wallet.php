<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * ShopeePay adalah e-wallet (visual QR saja), bukan QRIS.
     * Fee-nya tetap 0 dan logika fee memakai `code`, bukan `type`.
     */
    public function up(): void
    {
        DB::table('payment_methods')->where('code', 'shopeepay')->update(['type' => 'e_wallet']);
        DB::table('payment_methods')->where('code', 'qris')->update(['type' => 'qris']);
        DB::table('payment_methods')->where('code', 'bca')->update(['type' => 'bank_transfer']);
    }

    public function down(): void
    {
        DB::table('payment_methods')->where('code', 'shopeepay')->update(['type' => 'qris']);
    }
};
