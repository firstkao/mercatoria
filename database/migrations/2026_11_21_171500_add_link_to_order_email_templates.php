<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Body dua template email order belum memuat {{link}} sejak di-seed, sehingga
 * customer tidak punya tautan ke pesanannya. Override() membangun ulang pesan dari
 * body template dan membuang tombol action default, jadi tautan harus ada di body.
 *
 * Hanya dua kode ini yang disentuh. Kalau row belum ada (fresh install / dihapus
 * admin), update-nya no-op dan seeder yang menyiapkan body terbaru.
 */
return new class extends Migration
{
    /**
     * @var array<string, array{new: string, old: string}>
     */
    private const TEMPLATES = [
        'order_status_changed' => [
            'new' => 'Halo {{nama_user}}, status pesanan {{no_order}} kini {{status}}. Lihat: {{link}}',
            'old' => 'Halo {{nama_user}}, status pesanan {{no_order}} kini {{status}}.',
        ],
        'payment_rejected' => [
            'new' => 'Halo {{nama_user}}, bukti pembayaran {{no_order}} ditolak. Silakan unggah ulang. Lihat: {{link}}',
            'old' => 'Halo {{nama_user}}, bukti pembayaran {{no_order}} ditolak. Silakan unggah ulang.',
        ],
    ];

    public function up(): void
    {
        foreach (self::TEMPLATES as $code => $body) {
            DB::table('email_templates')
                ->where('code', $code)
                ->update(['body' => $body['new'], 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Mengembalikan body ke teks bawaan sebelum migrasi. Body yang sudah diubah
        // admin sesudah migrasi ini ikut kembali ke bawaan — konsekuensi rollback.
        foreach (self::TEMPLATES as $code => $body) {
            DB::table('email_templates')
                ->where('code', $code)
                ->update(['body' => $body['old'], 'updated_at' => now()]);
        }
    }
};
