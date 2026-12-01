<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use App\Models\AdminLog;
use App\Models\Setting;

return new class extends Migration
{
    /**
     * Rapikan log admin lama yang masih memakai bahasa teknis:
     * - "Ubah setting <key>"    -> "Ubah pengaturan: <deskripsi manusia>"
     * - isi HTML template email -> "(isi lengkap di editor — N karakter)"
     */
    public function up(): void
    {
        if (! Schema::hasTable((new AdminLog)->getTable())) {
            return;
        }

        // 1. Keterangan log Setting: "Ubah setting seo_home_description" -> manusia.
        AdminLog::query()
            ->where('model', 'Setting')
            ->where('action', 'update')
            ->where('description', 'LIKE', 'Ubah setting %')
            ->chunkById(200, function ($logs): void {
                foreach ($logs as $log) {
                    $key = trim(Str::after($log->description, 'Ubah setting '));
                    if ($key === '') {
                        continue;
                    }

                    $label = Setting::query()->where('key', $key)->value('description');
                    $label = strtok((string) $label, '.');
                    if ($label === false || trim((string) $label) === '') {
                        $label = str_replace('_', ' ', ucwords($key, '_'));
                    }

                    $log->update(['description' => 'Ubah pengaturan: '.trim((string) $label)]);
                }
            });

        // 2. Log EmailTemplate: isi HTML mentah -> panjangnya saja.
        AdminLog::query()
            ->where('model', 'EmailTemplate')
            ->whereIn('action', ['create', 'update'])
            ->chunkById(200, function ($logs): void {
                foreach ($logs as $log) {
                    $updates = [];

                    foreach (['old_value', 'new_value'] as $field) {
                        $value = $log->{$field};
                        if (is_array($value) && isset($value['body'])
                            && is_string($value['body'])
                            && ! str_starts_with($value['body'], '(isi lengkap di editor')) {
                            $value['body'] = '(isi lengkap di editor — '.mb_strlen($value['body']).' karakter)';
                            $updates[$field] = $value;
                        }
                    }

                    if ($updates !== []) {
                        $log->update($updates);
                    }
                }
            });
    }

    public function down(): void
    {
        // Log lama yang sudah dimanusiakan sengaja tidak dibalikkan.
    }
};
