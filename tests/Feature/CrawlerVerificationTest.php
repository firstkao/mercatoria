<?php

use App\Contracts\HostResolver;
use App\Models\SpammerIp;
use App\Models\User;
use App\Services\Security\CrawlerVerifier;

/**
 * Resolver DNS palsu: peta IP → PTR, dan host → IP balik.
 *
 * @param  array<string, array<int, string>>  $map
 */
function fakeHosts(array $map): HostResolver
{
    return new class($map) implements HostResolver
    {
        public function __construct(private array $map) {}

        public function reverse(string $ip): array
        {
            return $this->map[$ip] ?? [];
        }

        public function forward(string $host): array
        {
            return $this->map[$host] ?? [];
        }
    };
}

function banIp(string $ip): void
{
    SpammerIp::create([
        'ip_address' => $ip,
        'attempt_count' => 3,
        'last_attempt_at' => now(),
        'expires_at' => now()->addDays(30),
    ]);
}

test('crawler terverifikasi hanya kalau reverse dan forward DNS cocok', function () {
    $this->app->instance(HostResolver::class, fakeHosts([
        '203.0.113.9' => ['crawl-203-0-113-9.googlebot.com'],
        'crawl-203-0-113-9.googlebot.com' => ['203.0.113.9'],
        '198.51.100.7' => ['host.evil.test'],
        'host.evil.test' => ['198.51.100.7'],
    ]));

    $verifier = app(CrawlerVerifier::class);
    $googlebot = 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)';

    expect($verifier->verify($googlebot, '203.0.113.9'))->toBeTrue()
        // PTR tidak berakhiran domain resmi Google.
        ->and($verifier->verify($googlebot, '198.51.100.7'))->toBeFalse()
        // Bot AI hanya lolos lewat User-Agent, tidak pernah "terverifikasi".
        ->and($verifier->verify('GPTBot/1.0', '203.0.113.9'))->toBeFalse();
});

test('Googlebot terverifikasi tetap boleh akses walau IP-nya terban', function () {
    banIp('203.0.113.9');

    $this->app->instance(HostResolver::class, fakeHosts([
        '203.0.113.9' => ['crawl-203-0-113-9.googlebot.com'],
        'crawl-203-0-113-9.googlebot.com' => ['203.0.113.9'],
    ]));

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
        ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1)'])
        ->get(route('catalog.all'))
        ->assertOk();
});

test('Googlebot palsu tetap kena ban IP', function () {
    banIp('198.51.100.7');

    $this->app->instance(HostResolver::class, fakeHosts([
        '198.51.100.7' => ['host.evil.test'],
        'host.evil.test' => ['198.51.100.7'],
    ]));

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])
        ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1)'])
        ->get(route('catalog.all'))
        ->assertRedirect('/');
});

test('Googlebot palsu tanpa ban tetap masuk dinding login (guest barrier)', function () {
    // P0 #5: UA `Googlebot` palsu tidak boleh membaca katalog anonim —
    // PTR tidak berakhiran domain resmi Google = gagal verifikasi.
    $this->app->instance(HostResolver::class, fakeHosts([
        '198.51.100.7' => ['host.evil.test'],
        'host.evil.test' => ['198.51.100.7'],
    ]));

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])
        ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1)'])
        ->get(route('catalog.all'))
        ->assertRedirect(route('login'));
});

test('bot AI dan sosial tetap boleh membaca katalog lewat UA', function () {
    // Desain CrawlerVerifier: AI/sosial tidak diverifikasi DNS, tetapi tetap
    // diizinkan membaca katalog — tanpa pengecualian ban IP.
    foreach (['GPTBot/1.0', 'facebookexternalhit/1.1'] as $agent) {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])
            ->withHeaders(['User-Agent' => $agent])
            ->get(route('catalog.all'))
            ->assertOk();
    }
});

test('admin tidak terkunci oleh ban IP', function () {
    banIp('203.0.113.9');
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
        ->actingAs($admin)
        ->get(route('office.dashboard'))
        ->assertOk();
});
