<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Services\Setting\SettingsCatalog;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    /**
     * Isi/memperbarui semua setting dari katalog tunggal (SettingsCatalog).
     * updateOrCreate: re-seed tidak menduplikasi dan menyegarkan metadata
     * (type/group/description) tanpa mengubah nilai yang sudah diubah admin.
     */
    public function run(): void
    {
        foreach (SettingsCatalog::SETTINGS as $setting) {
            Setting::updateOrCreate(
                ['key' => $setting['key']],
                [
                    'value' => $setting['value'],
                    'type' => $setting['type'],
                    'group' => $setting['group'],
                    'description' => $setting['description'],
                ]
            );
        }
    }
}
