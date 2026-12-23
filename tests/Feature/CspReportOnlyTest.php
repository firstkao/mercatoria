<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| CSP Report-Only
|--------------------------------------------------------------------------
| Saklar config('security.csp_report_only') mengubah header menjadi mode lapor.
| Browser lalu TIDAK memblokir apa pun dan mengirim laporan ke /csp-report.
*/

test('mode report-only mengirim header laporan beserta report-uri', function () {
    config(['security.csp_report_only' => true]);

    $response = $this->get('/login');

    $csp = $response->headers->get('Content-Security-Policy-Report-Only');

    expect($csp)->toBeString()
        ->and($csp)->toContain('report-uri')
        ->and($csp)->toContain('/csp-report')
        // header penegak tidak boleh dikirim bersamaan
        ->and($response->headers->get('Content-Security-Policy'))->toBeNull();
});

test('mode default menegakkan csp tanpa report-uri', function () {
    config(['security.csp_report_only' => false]);

    $response = $this->get('/login');

    expect($response->headers->get('Content-Security-Policy-Report-Only'))->toBeNull()
        ->and($response->headers->get('Content-Security-Policy'))
        ->not->toContain('report-uri');
});

test('laporan csp ditulis ke channel csp, bukan database', function () {
    Log::shouldReceive('channel')->with('csp')->andReturnSelf();
    Log::shouldReceive('warning')->once()->withArgs(
        fn (string $message, array $context) => $message === 'csp-violation'
            && $context['directive'] === 'script-src'
            && $context['blocked'] === 'inline'
            && $context['page'] === 'https://example.test/login',
    );

    $this->call('POST', '/csp-report', [], [], [], [
        'CONTENT_TYPE' => 'application/csp-report',
        'CONTENT_LENGTH' => '120',
    ], (string) json_encode([
        'csp-report' => [
            'violated-directive' => 'script-src',
            'blocked-uri' => 'inline',
            'document-uri' => 'https://example.test/login',
            'line-number' => 12,
            'script-sample' => 'window.foo()',
        ],
    ]))->assertNoContent();
});

test('laporan format reporting api juga diterima', function () {
    $captured = null;

    Log::shouldReceive('channel')->with('csp')->andReturnSelf();
    Log::shouldReceive('warning')->once()->andReturnUsing(function (string $m, array $c) use (&$captured) {
        $captured = $c;
    });

    $this->call('POST', '/csp-report', [], [], [], [
        'CONTENT_TYPE' => 'application/reports+json',
    ], (string) json_encode([[
        'type' => 'csp-violation',
        'body' => [
            'effectiveDirective' => 'style-src-elem',
            'blockedURL' => 'https://evil.test/x.css',
            'documentURL' => 'https://example.test/p',
        ],
    ]]))->assertNoContent();

    expect($captured['directive'])->toBe('style-src-elem')
        ->and($captured['blocked'])->toBe('https://evil.test/x.css');
});

test('content type asing ditolak 415 dan body rusak ditolak 400', function () {
    $this->call('POST', '/csp-report', [], [], [], [
        'CONTENT_TYPE' => 'text/plain',
    ], '{"csp-report":{"violated-directive":"script-src"}}')->assertStatus(415);

    $this->call('POST', '/csp-report', [], [], [], [
        'CONTENT_TYPE' => 'application/csp-report',
    ], 'bukan json')->assertStatus(400);
});

test('endpoint laporan tidak butuh csrf maupun session', function () {
    Log::shouldReceive('channel')->with('csp')->andReturnSelf();
    Log::shouldReceive('warning')->once();

    $this->call('POST', '/csp-report', [], [], [], [
        'CONTENT_TYPE' => 'application/csp-report',
    ], (string) json_encode([
        'csp-report' => [
            'violated-directive' => 'img-src',
            'blocked-uri' => 'https://evil.test/a.png',
            'document-uri' => 'https://example.test/',
        ],
    ]))->assertNoContent();
});
