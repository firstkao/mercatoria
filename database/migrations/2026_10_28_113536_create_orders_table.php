<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('no_order', 16)->unique();
            // PRD 23: nomor invoice INV-MER-{4 digit}, sinkron sequence no_order.
            $table->string('invoice_number', 20)->nullable()->unique();
            $table->string('status', 32)->default('menunggu_pembayaran');
            $table->string('scheme', 8);
            $table->string('platform', 16);
            $table->string('payment_method', 20);
            $table->decimal('subtotal', 14, 2);
            $table->string('discount_type', 10)->nullable();
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->unsignedBigInteger('coin_spent')->default(0);
            // Tanpa FK: orders ↔ user_vouchers saling merujuk (sirkular).
            $table->unsignedBigInteger('user_voucher_id')->nullable()->index();
            $table->decimal('total', 14, 2);
            $table->decimal('fee_qris', 14, 2)->default(0);
            $table->decimal('tagihan_web', 14, 2);
            $table->decimal('estimasi_co_marketplace', 14, 2)->nullable();
            $table->decimal('fee_co_marketplace', 14, 2)->nullable();
            $table->text('customer_note')->nullable();
            // PRD §52 v4.20: catatan bonusan official PO dari Sócio (teks bebas, dibaca admin saat CO).
            $table->text('bonus_note')->nullable();
            $table->string('cancel_reason', 32)->nullable();
            $table->text('shipping_address')->nullable();
            $table->string('shipping_phone', 30)->nullable();
            $table->string('shipping_province', 100)->nullable();
            $table->string('shipping_city', 100)->nullable();
            $table->string('shipping_district', 100)->nullable();
            $table->string('shipping_postal_code', 10)->nullable();
            // Pengiriman kurir (RajaOngkir). Nullable/berdefault supaya alur
            // marketplace tetap valid: shipping_cost 0 = ongkir belum dihitung.
            // destination_id = id tujuan milik RajaOngkir (endpoint
            // destination/domestic-destination), BUKAN id indonesia_regions —
            // beda sumber, jangan ditukar. Dibekukan saat order dibuat agar
            // tarif bisa direproduksi walau data wilayah berubah.
            $table->unsignedInteger('weight_gram')->default(0);
            // Berat yang benar-benar dikirim ke kurir. Berbeda dari weight_gram
            // (berat produk asal CN, volumetrik): paket digabung satu kotak dari
            // gudang Jakarta, jadi beratnya dikali faktor btm→jkt (default 0,5)
            // lalu dibulatkan ke atas per kg. Dua kolom disimpan supaya angka
            // CN asli tetap bisa ditelusuri saat menagih selisih berat.
            $table->unsignedInteger('billable_weight_gram')->default(0);
            $table->unsignedBigInteger('destination_id')->nullable();
            $table->string('courier', 20)->nullable();
            $table->string('courier_service', 40)->nullable();
            $table->string('shipping_etd', 30)->nullable();
            $table->decimal('shipping_cost', 14, 2)->default(0);
            // Premi asuransi pengiriman (persen dari nilai barang setelah diskon).
            // Disimpan terpisah dari shipping_cost supaya invoice bisa
            // menampilkannya sebagai baris sendiri dan laporan bisa memisahkan
            // pendapatan ongkir dari pendapatan premi.
            $table->decimal('insurance_cost', 12, 2)->default(0);
            // Tarif premi yang benar-benar dipakai saat order dibuat. Disimpan
            // karena admin bisa mengubah setting nanti — nilai di order lama
            // tidak boleh ikut berubah (jejak audit seperti snapshot harga).
            $table->decimal('insurance_percent', 5, 2)->nullable();
            // Resi terpisah dari status order: barang bisa dikirim walau status belum "selesai".
            $table->string('tracking_number', 60)->nullable();
            $table->timestamp('shipped_at')->nullable();
            // PRD 50: hitungan tier idempotent.
            $table->timestamp('tier_counted_at')->nullable();
            $table->decimal('tier_counted_amount', 14, 2)->nullable();
            // PRD 52 v4.20: hitungan tier RESELLER (terpisah dari tier MVP).
            $table->timestamp('reseller_counted_at')->nullable();
            $table->decimal('reseller_counted_amount', 14, 2)->nullable();
            // PRD 51: denda keterlambatan CO (nilai dibekukan).
            $table->decimal('penalty_amount', 14, 2)->nullable();
            $table->decimal('penalty_per_day', 14, 2)->nullable();
            $table->unsignedInteger('penalty_days')->nullable();
            $table->timestamp('penalty_deadline_at')->nullable();
            $table->timestamp('penalty_paid_at')->nullable();
            $table->timestamp('penalty_unlocked_at')->nullable();
            $table->timestamp('hangus_at')->nullable();
            // Skema DB 18: timestamp saat Admin menetapkan Hangus Permanen.
            $table->timestamp('hangus_permanent_at')->nullable();
            // Batas waktu upload bukti bayar (PRD 17.10 — 1×24 jam, direset saat ditolak).
            $table->timestamp('payment_deadline_at')->nullable();
            $table->timestamp('pickup_deadline_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'penalty_deadline_at']);
            $table->index(['created_at']);
            $table->index(['courier', 'tracking_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
