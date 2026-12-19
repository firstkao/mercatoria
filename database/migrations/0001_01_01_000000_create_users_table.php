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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role', 20)->default('crush'); // PRD 7.1: user baru = Crush; MVP/Ex/ONS/Blocked hanya setelah jadi Customer.
            // Nullable: user migrasi lama mengisi lewat /profile/complete (Skema DB 16.2).
            $table->date('tgl_lahir')->nullable();
            // Nullable: arsip user dari WooCommerce (users:import) bisa tanpa
            // telepon (102/156 di customers.csv) & tanpa alamat jalan (kolom
            // tidak ada di export). User baru via web tetap wajib keduanya
            // (validasi RegisterController).
            $table->string('no_hp', 20)->nullable();
            $table->string('provinsi', 100);
            $table->foreignId('provinsi_id')->nullable()->constrained('indonesia_regions')->nullOnDelete();
            $table->string('kota', 100);
            $table->foreignId('kota_id')->nullable()->constrained('indonesia_regions')->nullOnDelete();
            $table->string('kecamatan', 100)->nullable();
            $table->foreignId('kecamatan_id')->nullable()->constrained('indonesia_regions')->nullOnDelete();
            $table->text('alamat')->nullable();
            $table->string('kode_pos', 10);
            $table->string('referral_code', 20)->unique();
            $table->foreignId('referred_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('has_seen_tour')->default(false);
            // Keputusan desain: penanda modal ajakan follow sosmed sudah
            // dituntaskan (di-skip atau semua platform diklaim) — 1x seumur akun.
            $table->timestamp('social_follow_seen_at')->nullable();
            $table->boolean('is_migrated')->default(false);
            $table->timestamp('last_login')->nullable();
            // Keputusan pemilik 19 Des 2026 (deviasi D13): reset kuota view maks 1x
            // per bulan kalender WIB. Penandanya di `users`, bukan `customers` —
            // akun Crush belum tentu punya baris customers, dan tanpa penanda itu
            // reset bisa diulang berkali-kali (temuan audit 19 Des).
            $table->string('view_quota_period', 7)->nullable();
            $table->timestamp('view_quota_reset_at')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->index('no_hp');
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
