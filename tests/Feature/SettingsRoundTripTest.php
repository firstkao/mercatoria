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
    ['voucher_birthday_nominal', '30000', 'coin'],
    ['turnstile_required', '0', 'security'],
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

test('voucher birthday boleh 0 dan tidak diganti default', function () {
    $this->seed(SettingsSeeder::class);

    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    roundTripHtml($this, $admin);

    // Rp0 = matikan voucher; backend sengaja mengizinkannya (rules min:0).
    foreach (['voucher_birthday_nominal', 'voucher_birthday_min_belanja'] as $key) {
        $this->actingAs($admin)
            ->post(route('office.settings.update'), ['settings' => [$key => '0']])
            ->assertRedirect(route('office.settings.index'))
            ->assertSessionHasNoErrors();

        $setting = Setting::where('key', $key)->first();

        expect($setting->value)->toBe('0')
            ->and($setting->group)->toBe('coin');

        $html = roundTripHtml($this, $admin);

        expect(settingInputTag($html, $key))->toContain('value="0"')
            ->and(substr_count($html, 'name="settings['.$key.']"'))->toBe(1);
    }
});
