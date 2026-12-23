<?php

/*
|--------------------------------------------------------------------------
| Keamanan respons
|--------------------------------------------------------------------------
| Header dipasang global oleh App\Http\Middleware\SecurityHeaders.
*/

return [

    /*
    |--------------------------------------------------------------------------
    | CSP Report-Only
    |--------------------------------------------------------------------------
    |
    | true  → header yang dikirim bernama Content-Security-Policy-Report-Only.
    |         Browser TIDAK memblokir apa pun, hanya mengirim laporan ke
    |         /csp-report (lihat storage/logs/csp.log).
    | false → CSP ditegakkan seperti biasa.
    |
    | Aktifkan lewat env CSP_REPORT_ONLY=true saat ingin memetakan pelanggaran
    | sebelum memindahkan inline script ke nonce. Jangan dibiarkan menyala
    | permanen: selama Report-Only, proteksi CSP tidak berlaku.
    |
    */

    'csp_report_only' => (bool) env('CSP_REPORT_ONLY', false),

];
