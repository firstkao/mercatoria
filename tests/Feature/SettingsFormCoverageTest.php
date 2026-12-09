<?php

use App\Models\Setting;
use App\Models\User;
use App\Services\Setting\SettingsCatalog;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\TestCase;

/**
 * Key di SettingsCatalog (katalog tunggal setting) yang belum punya field di form Settings.
 *
 * Riwayat: `928eb77 "ui aja"` menghilangkan field 18 key (grup `pricing`/`email`/
 * `notification`/`security` hanya dirender sebagian oleh panel hard-code, dan loop
 * tab Koin melewati `voucher_birthday_*`). Semua sudah dikembalikan, jadi daftar ini
 * kosong dan tetap berfungsi sebagai ratchet: menambah key ke VALID_KEYS tanpa
 * menambah field di form = merah.
 *
 * @var list<string>
 */
const SETTINGS_KEYS_WITHOUT_FIELD = [];

function settingsFormHtml(TestCase $case, User $admin): string
{
    return $case->actingAs($admin)
        ->get(route('office.settings.index'))
        ->assertOk()
        ->getContent();
}

function toggleInput(string $html, string $key): string
{
    preg_match('/<input[^>]*name="settings\['.$key.'\]"[^>]*>/', $html, $matches);

    return $matches[0] ?? '';
}

test('setiap key katalog punya field di form settings kecuali yang tercatat', function () {
    $this->seed(SettingsSeeder::class);

    $keys = SettingsCatalog::keys();

    $html = settingsFormHtml($this, User::factory()->create(['role' => User::ROLE_ADMIN]));

    $missing = array_values(array_filter(
        $keys,
        fn (string $key): bool => ! str_contains($html, 'settings['.$key.']')
    ));

    expect($missing)->toBe(SETTINGS_KEYS_WITHOUT_FIELD);

    // Dua input dengan name sama saling menimpa tanpa error (kelas bug
    // notif_admin_bukti_bayar), jadi "ada" saja tidak cukup.
    $duplicated = array_values(array_filter(
        $keys,
        fn (string $key): bool => substr_count($html, 'name="settings['.$key.']"') !== 1
    ));

    expect($duplicated)->toBe([]);
});

test('toggle notif admin bukti bayar mengikuti nilai tersimpan', function () {
    $this->seed(SettingsSeeder::class);

    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    // Key ini dibuat seeder (dari SettingsCatalog) dan ada di grup 'email'.
    expect(toggleInput(settingsFormHtml($this, $admin), 'notif_admin_bukti_bayar'))->toContain('checked');

    Setting::where('key', 'notif_admin_bukti_bayar')->update(['value' => '0']);
    expect(toggleInput(settingsFormHtml($this, $admin), 'notif_admin_bukti_bayar'))->not->toContain('checked');
});
