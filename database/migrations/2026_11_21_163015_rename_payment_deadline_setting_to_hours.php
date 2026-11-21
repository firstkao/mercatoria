<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Key lama `payment_deadline_days` menyesatkan: kode memakai addHours(), seeder
 * mendeskripsikan "jam", tetapi namanya bilang hari. Nilai di produksi 7 sehingga
 * tenggat yang berlaku cuma 7 jam, bukan 24 jam seperti PRD 17.10.
 *
 * Rename ke `payment_deadline_hours` dan set 24. `payment_deadline_at` pada order
 * lama sengaja tidak disentuh: itu histori.
 */
return new class extends Migration
{
    private const OLD_KEY = 'payment_deadline_days';

    private const NEW_KEY = 'payment_deadline_hours';

    private const DESCRIPTION = 'Batas upload bukti bayar (jam). Default 24 jam.';

    public function up(): void
    {
        $hasOld = DB::table('settings')->where('key', self::OLD_KEY)->exists();

        if ($hasOld) {
            DB::table('settings')->where('key', self::OLD_KEY)->update([
                'key' => self::NEW_KEY,
                'value' => '24',
                'type' => 'int',
                'group' => 'pricing',
                'description' => self::DESCRIPTION,
                'updated_at' => now(),
            ]);

            return;
        }

        // Fresh install / row sudah hilang: pastikan key baru tetap ada.
        if (! DB::table('settings')->where('key', self::NEW_KEY)->exists()) {
            DB::table('settings')->insert([
                'key' => self::NEW_KEY,
                'value' => '24',
                'type' => 'int',
                'group' => 'pricing',
                'description' => self::DESCRIPTION,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $hasNew = DB::table('settings')->where('key', self::NEW_KEY)->exists();
        $hasOld = DB::table('settings')->where('key', self::OLD_KEY)->exists();

        if ($hasNew && ! $hasOld) {
            DB::table('settings')->where('key', self::NEW_KEY)->update([
                'key' => self::OLD_KEY,
                'description' => self::DESCRIPTION,
                'updated_at' => now(),
            ]);
        }
    }
};
