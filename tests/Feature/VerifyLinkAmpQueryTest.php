<?php

use App\Http\Middleware\NormalizeAmpQuery;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;

it('link verifikasi dari log HTML (&amp;) tetap lolos signature', function () {
    $user = User::factory()->create(['email_verified_at' => null]);

    $url = URL::temporarySignedRoute(
        'verification.verify',
        now()->addHour(),
        ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())],
    );

    // URL "salah copy" dari sumber HTML: & jadi &amp;.
    $rusak = str_replace('&', '&amp;', $url);
    $path = parse_url($rusak, PHP_URL_PATH);
    $queryRusak = str_replace('&#038;', '&amp;', parse_url($rusak, PHP_URL_QUERY) ?? '');

    // Bangun request persis seperti yang masuk ke PHP dari browser:
    // QUERY_STRING mentah, tanpa normalisasi; $_GET diisi parse_str.
    parse_str($queryRusak, $get);
    $request = new Request;
    $request->initialize($get, [], [], [], [], [
        'REQUEST_METHOD' => 'GET',
        'REQUEST_URI' => $path.'?'.$queryRusak,
        'QUERY_STRING' => $queryRusak,
        'HTTP_HOST' => parse_url($rusak, PHP_URL_HOST),
    ]);

    // Key param di query bag: "amp;signature" (bukan "signature").
    expect(array_keys($request->query->all()))->toContain('amp;signature');

    $response = (new NormalizeAmpQuery)->handle($request, fn () => new Response);

    // Middleware memperbaiki URL lalu redirect 302; request hasil redirect
    // harus lolos validasi signature.
    expect($response->getStatusCode())->toBe(302);

    $bersih = $response->headers->get('Location');
    expect($bersih)->not->toContain('amp;')
        ->and(URL::hasValidSignature(Request::create($bersih)))->toBeTrue();

    // Kontrol: URL asli tetap valid; link rusak tanpa middleware tetap invalid.
    expect(URL::hasValidSignature(Request::create($url)))->toBeTrue()
        ->and(URL::hasValidSignature($request))->toBeFalse();
});
