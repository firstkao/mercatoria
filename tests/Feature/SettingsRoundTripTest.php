<?php

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Cache;

/**
 * Satu key per section: dikirim lewat POST admin, lalu dicek tersimpan, group-nya
 * tidak berubah, dan halaman hanya merender SATU input untuk key itu.
 *
 * Dua input dengan name sama bikin nilai saling menimpa tanpa error, jadi angka
 * input di bawah bukan sekadar kosmetik.
 *
 * @var list<array{0: string, 1: string, 2: string}>
 */
const SETTINGS_ROUND_TRIP_CASES = [
    ['bot_whitelist_search', '0', 'security'],
    ['bell_per_page', '7', 'notification'],
    ['payment_deadline_hours', '36', 'pricing'],
    ['reward_birthday_gold', '30000', 'tier'],
    ['turnstile_required', '0', 'security'],
];

/**
 * Key numerik yang tidak boleh kosong: kosong = tersimpan '' = dibaca 0 oleh
 * konsumennya (lockout mati, tenggat hangus seketika, polling 0 ms, paginasi
 * paginate(0)). Validasi wajib menolak, bukan menyimpan senyap.
 *
 * @var list<string>
 */
const SETTINGS_NUMERIC_KEYS_REQUIRED = [
    'login_rate_limit_per_minute', 'login_lockout_minutes',
    'payment_deadline_hours',
    'bell_polling_seconds', 'bell_per_page', 'bell_dropdown_limit',
    'bell_retention_days',
];

/**
 * Key bool: hanya '0'/'1'. Disimpan sebagai string lain (mis. 'true') membuat
 * perbandingan === '1' di view dan service selalu gagal.
 *
 * @var list<string>
 */
const SETTINGS_BOOL_KEYS = [
    'bot_whitelist_search', 'bot_whitelist_ai', 'bot_whitelist_social',
    'share_restrict_id_only', 'forever_delete_enabled',
];

function roundTripHtml(TestCase $case, User $admin): string
{
    return $case->actingAs($admin)
        ->get(route('office.settings.index'))
        ->assertOk()
        ->getContent();
}

function settingInputTag(string $html, string $key): string
{
    preg_match('/<input[^>]*name="settings\['.$key.'\]"[^>]*>/', $html, $matches);

    return $matches[0] ?? '';
}

test('setiap key round-trip tersimpan dengan group benar dan satu input saja', function () {
    $this->seed(SettingsSeeder::class);

    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    // GET pertama menjalankan ensureDefaultSettings(), sama seperti klik admin.
    roundTripHtml($this, $admin);

    foreach (SETTINGS_ROUND_TRIP_CASES as [$key, $value, $group]) {
        $this->actingAs($admin)
            ->post(route('office.settings.update'), ['settings' => [$key => $value]])
            ->assertRedirect(route('office.settings.index'))
            ->assertSessionHasNoErrors();

        $setting = Setting::where('key', $key)->first();

        expect($setting)->not->toBeNull()
            ->and($setting->value)->toBe($value)
            ->and($setting->group)->toBe($group);

        $html = roundTripHtml($this, $admin);

        // Group salah (mis. jatuh ke 'display') memunculkan input kedua di tab Umum.
        expect(substr_count($html, 'name="settings['.$key.']"'))->toBe(1);
    }
});

test('key yang row-nya belum ada tetap tampil dengan default seeder', function () {
    $this->seed(SettingsSeeder::class);

    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    // bell_polling_seconds tidak ada di ensureDefaultSettings(), hanya di seeder.
    Setting::where('key', 'bell_polling_seconds')->delete();
    Cache::forget('app_settings_all');

    expect(settingInputTag(roundTripHtml($this, $admin), 'bell_polling_seconds'))
        ->toContain('value="60"');
});

test('key numerik yang dikosongkan ditolak dan nilainya tidak berubah', function () {
    $this->seed(SettingsSeeder::class);

    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    foreach (SETTINGS_NUMERIC_KEYS_REQUIRED as $key) {
        $default = Setting::where('key', $key)->value('value');

        $this->actingAs($admin)
            ->post(route('office.settings.update'), ['settings' => [$key => '']])
            ->assertSessionHasErrors('settings.'.$key);

        expect((string) Setting::where('key', $key)->value('value'))->toBe((string) $default);
    }
});

test('key numerik menerima nilai sah dan key bool hanya menerima 0/1', function () {
    $this->seed(SettingsSeeder::class);

    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    foreach (SETTINGS_NUMERIC_KEYS_REQUIRED as $key) {
        $this->actingAs($admin)
            ->post(route('office.settings.update'), ['settings' => [$key => '1']])
            ->assertSessionHasNoErrors();

        expect(Setting::where('key', $key)->value('value'))->toBe('1');
    }

    foreach (SETTINGS_BOOL_KEYS as $key) {
        $this->actingAs($admin)
            ->post(route('office.settings.update'), ['settings' => [$key => 'yes']])
            ->assertSessionHasErrors('settings.'.$key);

        $this->actingAs($admin)
            ->post(route('office.settings.update'), ['settings' => [$key => '0']])
            ->assertSessionHasNoErrors();

        expect(Setting::where('key', $key)->value('value'))->toBe('0');
    }
});

test('voucher reward tier boleh 0 dan tidak diganti default', function () {
    $this->seed(SettingsSeeder::class);

    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    roundTripHtml($this, $admin);

    // Rp0 = matikan voucher; backend sengaja mengizinkannya (rules min:0).
    foreach (['reward_birthday_gold', 'reward_birthday_platinum', 'reward_thanks_platinum', 'reward_anniversary_gold', 'reward_anniversary_platinum'] as $key) {
        $this->actingAs($admin)
            ->post(route('office.settings.update'), ['settings' => [$key => '0']])
            ->assertRedirect(route('office.settings.index'))
            ->assertSessionHasNoErrors();

        $setting = Setting::where('key', $key)->first();

        expect($setting->value)->toBe('0')
            ->and($setting->group)->toBe('tier');

        $html = roundTripHtml($this, $admin);

        expect(settingInputTag($html, $key))->toContain('value="0"')
            ->and(substr_count($html, 'name="settings['.$key.']"'))->toBe(1);
    }
});
