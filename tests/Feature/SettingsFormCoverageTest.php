<?php

use App\Http\Controllers\Admin\SettingsController;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\TestCase;

/**
 * Key di SettingsController::VALID_KEYS yang belum punya field di form Settings.
 *
 * Semua key di daftar ini hilang saat `928eb77 "ui aja"` menulis ulang
 * resources/views/admin/settings/index.blade.php: select `notif_admin_bukti_bayar`
 * dan dua blok loop generik ("Generic Email settings", "Generic Security settings")
 * ikut terhapus, sementara grup `pricing`/`email`/`notification`/`security` hanya
 * dirender sebagian oleh panel hard-code. `voucher_birthday_*` tidak pernah kembali
 * karena loop generik tab Koin melewatinya.
 *
 * Tes ini ratchet: daftar di bawah harus SAMA PERSIS dengan key yang benar-benar
 * tidak terender. Tambah key ke VALID_KEYS tanpa menambah field di form = merah.
 * Beri field untuk salah satu key = merah juga, sampai key itu dicabut dari daftar.
 *
 * @var list<string>
 */
const SETTINGS_KEYS_WITHOUT_FIELD = [
    'bell_dropdown_limit',
    'bell_per_page',
    'bell_polling_seconds',
    'bell_retention_days',
    'bot_whitelist_ai',
    'bot_whitelist_search',
    'bot_whitelist_social',
    'forever_delete_enabled',
    'log_retention_days',
    'login_lockout_minutes',
    'login_rate_limit_per_minute',
    'note_to_customer_max_chars',
    'payment_deadline_hours',
    'price_rounding',
    'share_restrict_id_only',
    'turnstile_required',
    'voucher_birthday_min_belanja',
    'voucher_birthday_nominal',
];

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
