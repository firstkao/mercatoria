<?php

use App\Models\Setting;
use App\Models\User;

function adminForSettings(): User
{
    return User::factory()->create(['role' => User::ROLE_ADMIN]);
}

test('halaman settings menampilkan toggle verifikasi crawler DNS', function () {
    $this->actingAs(adminForSettings())
        ->get(route('office.settings.index'))
        ->assertOk()
        ->assertSee('Verifikasi crawler lewat DNS')
        ->assertSee('settings[bot_verify_dns]', false);
});

test('toggle verifikasi crawler bisa dimatikan dan dinyalakan', function () {
    $admin = adminForSettings();

    $this->actingAs($admin)->get(route('office.settings.index'));

    // Checkbox tidak terkirim = 0.
    $this->actingAs($admin)
        ->post(route('office.settings.update'), ['settings' => []])
        ->assertRedirect();

    expect(Setting::where('key', 'bot_verify_dns')->value('value'))->toBe('0');

    $this->actingAs($admin)
        ->post(route('office.settings.update'), ['settings' => ['bot_verify_dns' => '1']])
        ->assertRedirect();

    expect(Setting::where('key', 'bot_verify_dns')->value('value'))->toBe('1');
});

test('ensureDefaultSettings tidak menduplikasi baris saat dijalankan berulang', function () {
    $admin = adminForSettings();

    $this->actingAs($admin)->get(route('office.settings.index'))->assertOk();
    $this->actingAs($admin)->get(route('office.settings.index'))->assertOk();

    expect(Setting::where('key', 'bot_verify_dns')->count())->toBe(1)
        ->and(Setting::where('key', 'bot_verify_dns')->value('value'))->toBe('1');
});
