<?php

use App\Http\Controllers\Admin\SettingsController;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\TestCase;

/**
 * Key di SettingsController::VALID_KEYS yang belum punya field di form Settings.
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

test('setiap VALID_KEYS punya field di form settings kecuali yang tercatat', function () {
    $this->seed(SettingsSeeder::class);

    $keys = (new ReflectionClass(SettingsController::class))
        ->getReflectionConstant('VALID_KEYS')
        ->getValue();

    $html = settingsFormHtml($this, User::factory()->create(['role' => User::ROLE_ADMIN]));

    $missing = array_values(array_filter(
        $keys,
        fn (string $key): bool => ! str_contains($html, 'settings['.$key.']')
    ));

    if ($missing === []) {
        dump('DIAG keys='.count($keys), 'DIAG html_len='.strlen($html),
            'DIAG occurrences='.substr_count($html, 'settings['),
            'DIAG groups='.Setting::query()->selectRaw('`group`, count(*) as c')->groupBy('group')->pluck('c', 'group')->toJson(),
            'DIAG rows='.Setting::query()->count(),
            'DIAG notif_group='.var_export(Setting::where('key', 'notif_admin_bukti_bayar')->value('group'), true),
            'DIAG turnstile_group='.var_export(Setting::where('key', 'turnstile_required')->value('group'), true),
        );
    }

    expect($missing)->toBe(SETTINGS_KEYS_WITHOUT_FIELD);
});

test('toggle notif admin bukti bayar mengikuti nilai tersimpan', function () {
    $this->seed(SettingsSeeder::class);

    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    // Key ini hanya dibuat ensureDefaultSettings(), bukan SettingsSeeder.
    // GET pertama wajib jalan dulu supaya barisnya ada dengan group 'email';
    // updateOrCreate sebelum itu akan membuat baris tanpa group dan jatuh ke tab Lainnya.
    expect(toggleInput(settingsFormHtml($this, $admin), 'notif_admin_bukti_bayar'))->toContain('checked');

    Setting::where('key', 'notif_admin_bukti_bayar')->update(['value' => '0']);
    expect(toggleInput(settingsFormHtml($this, $admin), 'notif_admin_bukti_bayar'))->not->toContain('checked');
});
