<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\AdminLog;
use App\Models\Setting;

return new class extends Migration
{
    public function up(): void
    {
        // Struktur PRD 39.4
        Schema::create('admin_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 32);
            $table->string('model', 64)->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->json('old_value')->nullable();
            $table->json('new_value')->nullable();
            $table->string('description')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['model', 'model_id']);
            $table->index(['created_at']);
        });

        // Rapikan log admin lama yang masih memakai bahasa teknis
        // (no-op di database fresh; berguna saat menyalin DB lama).
        $this->humanizeLegacyLogs();
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_logs');
    }

    /**
     * Rapikan log admin lama yang masih memakai bahasa teknis:
     * - "Ubah setting <key>"    -> "Ubah pengaturan: <deskripsi manusia>"
     * - isi HTML template email -> "(isi lengkap di editor — N karakter)"
     */
    private function humanizeLegacyLogs(): void
    {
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
};
