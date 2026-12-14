<?php

use App\Http\Controllers\Admin\SettingsController;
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

test('aturan server menutup tipe katalog — int/bool tidak jatuh ke default string bebas', function () {
    // Riwayat: key koin & lifecycle punya type=int di katalog tapi tanpa aturan
    // di SettingsController::rules() → default string; input "abc" lolos lalu
    // (int) cast-senap jadi 0. Ratchet ini merah bila key numerik/bool baru
    // ditambahkan ke katalog tanpa aturan eksplisit.
    $controller = app(SettingsController::class);
    $method = new ReflectionMethod($controller, 'rules');

    foreach (SettingsCatalog::SETTINGS as $entry) {
        if (! in_array($entry['type'], ['int', 'bool'], true)) {
            continue;
        }

        $rules = $method->invoke($controller, [$entry['key'] => 'x']);
        expect($rules[$entry['key']], 'key '.$entry['key'])
            ->not->toEqual(['nullable', 'string', 'max:500']);
    }
});

test('diskon tier reseller wajib di bawah profit_percent (lt bukan kode mati)', function () {
    $this->seed(SettingsSeeder::class);
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $response = $this->actingAs($admin)->post(route('office.settings.update'), [
        'settings' => [
            'profit_percent' => '5',
            'reseller_silver_diskon' => '7', // 7 >= 5 → harus ditolak
        ],
    ]);

    $response->assertSessionHasErrors(['settings.reseller_silver_diskon']);

    // Nilai sah (3 < 5) lolos.
    $this->post(route('office.settings.update'), [
        'settings' => [
            'profit_percent' => '5',
            'reseller_silver_diskon' => '3',
        ],
    ])->assertSessionHasNoErrors();
});

test('layout admin hanya boleh menyentuh kill-switch email — bukan setting lain', function () {
    // Umpan audit: kecurigaan input setting dobel (topbar vs tab). Topbar killed
    // there adalah form TERSAPISIR sendiri (quick-toggle), jadi tidak ikut
    // submit form Settings — tapi jaga supaya tak ada key lain yang tertiru.
    $layout = (string) file_get_contents(resource_path('views/admin/layouts/admin.blade.php'));

    preg_match_all('/settings\[([a-z0-9_]+)\]/', $layout, $m);
    expect($m[1])->toBe(['pause_customer_emails']);
});
