<?php

use App\Models\Setting;
use App\Models\User;
use App\Services\Security\TurnstileService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

test('turnstile aktif menolak login tanpa token', function () {
    config(['services.turnstile.secret' => 'test-secret', 'services.turnstile.site_key' => 'test-site']);
    Http::fake();

    User::factory()->create(['email' => 'budi@example.com', 'password' => 'password123']);

    $this->post('/login', [
        'email' => 'budi@example.com',
        'password' => 'password123',
        'cf-turnstile-response' => '',
    ])->assertSessionHasErrors('cf-turnstile-response');

    $this->assertGuest();
});

test('turnstile menolak token tidak valid', function () {
    config(['services.turnstile.secret' => 'test-secret']);
    Http::fake(['*cloudflare.com/*' => Http::response(['success' => false])]);

    User::factory()->create(['email' => 'budi@example.com', 'password' => 'password123']);

    $this->post('/login', [
        'email' => 'budi@example.com',
        'password' => 'password123',
        'cf-turnstile-response' => 'token-salah',
    ])->assertSessionHasErrors('cf-turnstile-response');

    $this->assertGuest();
});

test('turnstile menerima token valid', function () {
    config(['services.turnstile.secret' => 'test-secret']);
    Http::fake(['*cloudflare.com/*' => Http::response(['success' => true])]);

    User::factory()->create(['email' => 'budi@example.com', 'password' => 'password123']);

    $this->post('/login', [
        'email' => 'budi@example.com',
        'password' => 'password123',
        'cf-turnstile-response' => 'token-valid',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticated();
});

test('non-production tanpa secret fail-open', function () {
    config(['services.turnstile.secret' => null]);
    Http::fake();

    User::factory()->create(['email' => 'budi@example.com', 'password' => 'password123']);

    $this->post('/login', [
        'email' => 'budi@example.com',
        'password' => 'password123',
    ])->assertRedirect('/dashboard');

    Http::assertNothingSent();
});

test('production tanpa secret memblokir verifikasi', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['services.turnstile.secret' => null, 'services.turnstile.required' => null]);
    Log::spy();

    expect(app(TurnstileService::class)->verify(''))->toBeFalse();

    Log::shouldHaveReceived('critical')->once();
});

test('production tanpa secret lolos bila TURNSTILE_REQUIRED=false', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['services.turnstile.secret' => null, 'services.turnstile.required' => 'false']);
    Log::spy();

    expect(app(TurnstileService::class)->verify(''))->toBeTrue();

    Log::shouldHaveReceived('warning')->once();
});

test('production tanpa secret lolos bila setting admin mematikan kewajiban', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['services.turnstile.secret' => null, 'services.turnstile.required' => null]);
    Log::spy();

    Setting::create(['key' => 'turnstile_required', 'value' => '0', 'type' => 'bool', 'group' => 'security', 'description' => 'Wajib Turnstile']);

    expect(app(TurnstileService::class)->verify(''))->toBeTrue();
});

test('register juga dilindungi turnstile', function () {
    config(['services.turnstile.secret' => 'test-secret']);
    Http::fake();

    $this->post('/register', registerPayload(['email' => 'baru@example.com']))
        ->assertSessionHasErrors('cf-turnstile-response');

    expect(User::where('email', 'baru@example.com')->exists())->toBeFalse();
});

test('reset password wajib turnstile saat aktif', function () {
    config(['services.turnstile.secret' => 'test-secret']);
    Http::fake();

    $this->post('/forgot-password', [
        'email' => 'budi@example.com',
        'cf-turnstile-response' => '',
    ])->assertSessionHasErrors('cf-turnstile-response');

    $this->post('/reset-password', [
        'token' => 'token-x',
        'email' => 'budi@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'cf-turnstile-response' => '',
    ])->assertSessionHasErrors('cf-turnstile-response');
});

test('admin matikan turnstile_required → escape hatch production berfungsi', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post('/office/settings', ['settings' => ['turnstile_required' => '0']])
        ->assertRedirect();

    expect(Setting::where('key', 'turnstile_required')->value('value'))->toBe('0')
        ->and(Setting::where('key', 'turnstile_required')->value('group'))->toBe('security');

    app()->detectEnvironment(fn () => 'production');
    config([
        'services.turnstile.secret' => null,
        'services.turnstile.required' => null,
    ]);
    Cache::forget('app_settings_all');

    expect(app(TurnstileService::class)->verify(''))->toBeTrue();
});
