<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dropdown alamat berantai (Kemendagri): provinsi -> kota/kabupaten -> kecamatan -> desa/kelurahan.
        Schema::create('indonesia_regions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('indonesia_regions')->cascadeOnDelete();
            $table->string('type', 20); // provinsi | kota | kecamatan | desa
            $table->string('code', 20)->nullable(); // Kode wilayah resmi (Kemendagri) per level, dari dataset sumber impor.
            $table->string('name', 100); // Nama resmi level ini: "Jawa Tengah", "Kecamatan Kedungreja", "Keude Bakongan".
            // Kode pos cuma atribut desa/kelurahan, bukan identitasnya: satu kode pos
            // bisa dipakai sampai 108 desa, dan satu desa selalu punya satu kode pos.
            // Karena itu ia jadi kolom sendiri, bukan menimpa `name` seperti sebelumnya.
            $table->string('postal_code', 10)->nullable();
            $table->string('subtype', 20)->nullable(); // kota | kabupaten (untuk type=kota); desa | kelurahan (untuk type=desa)
            $table->timestamps();

            $table->index(['type', 'parent_id']);
            $table->index(['type', 'code']);
            $table->index(['type', 'postal_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indonesia_regions');
    }
};
