<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Ubah status → nullable dulu (baris event tidak punya status).
        Schema::table('order_status_logs', function (Blueprint $table) {
            $table->string('status', 32)->nullable()->change();
        });

        // 2) Tambah kolom baru + FK di Schema::table terpisah —
        //    jangan gabung ->change() dengan addColumn+FK dalam satu closure (SQLite rebuild).
        Schema::table('order_status_logs', function (Blueprint $table) {
            $table->string('kind', 16)->nullable();       // event | status
            $table->string('code', 64)->nullable();       // order_created, payment_proof_uploaded, status_menunggu_pembayaran
            $table->string('label')->nullable();          // label tampil (di-set service)
            $table->string('actor_type', 16)->nullable(); // system|user|admin
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
        });

        // Backfill aman (kolom lama changed_by/note TIDAK disentuh):
        // - semua baris lama = baris status
        // - changed_by lama = string enum (system/user/admin), jadi actor_type = changed_by, actor_id = null
        DB::table('order_status_logs')->update(['kind' => 'status']);
        DB::table('order_status_logs')->update(['actor_type' => DB::raw('changed_by')]);
    }

    public function down(): void
    {
        // Rollback: fitur event dihapus → hapus baris event (data baru), baris status lama tetap.
        DB::table('order_status_logs')->where('kind', 'event')->delete();

        // Defensif: bila masih ada status null (di luar kind=event), isi 'unknown'
        // supaya ->nullable(false)->change() tidak gagal.
        DB::table('order_status_logs')->whereNull('status')->update(['status' => 'unknown']);

        // Drop kolom baru + FK dulu, lalu revert status ke NOT NULL di closure terpisah.
        Schema::table('order_status_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('actor_id');
            $table->dropColumn(['kind', 'code', 'label', 'actor_type']);
        });

        Schema::table('order_status_logs', function (Blueprint $table) {
            $table->string('status', 32)->nullable(false)->change();
        });
    }
};
