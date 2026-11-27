<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            // Baris event (kind=event) tidak punya status; kind=status mengisi status.
            $table->string('status', 32)->nullable();
            $table->string('changed_by', 16);
            $table->string('note')->nullable();
            // Timeline event (payment_proof_uploaded, status_*, dll).
            $table->string('kind', 16)->nullable();       // event | status
            $table->string('code', 64)->nullable();       // order_created, payment_proof_uploaded, status_menunggu_pembayaran
            $table->string('label')->nullable();          // label tampil (di-set service)
            $table->string('actor_type', 16)->nullable(); // system|user|admin
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_logs');
    }
};
