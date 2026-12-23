<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Penerima laporan pelanggaran CSP (mode Report-Only).
 *
 * Endpoint ini sengaja didaftarkan di LUAR grup `web` (lihat bootstrap/app.php):
 * browser mengirim laporan tanpa token CSRF dan tanpa butuh session, jadi kalau
 * ditempel ke `web` setiap laporan akan ditolak 419 sekaligus membuat file
 * session baru — sia-sia dan bisa membengkakkan disk.
 *
 * Isi laporan hanya ditulis ke channel log `csp` (rotasi harian 7 file), TIDAK
 * pernah ke database: endpoint ini bisa dipanggil siapa pun, jadi tidak boleh
 * ada jalur tulis yang bisa dibanjiri.
 */
class CspReportController extends Controller
{
    /** Batas ukuran body — laporan CSP normalnya < 2 KB. */
    private const MAX_BODY = 8192;

    public function __invoke(Request $request)
    {
        $contentType = (string) $request->header('Content-Type', '');

        // Format lama: application/csp-report. Format Reporting API: application/reports+json.
        if (! str_contains($contentType, 'application/csp-report')
            && ! str_contains($contentType, 'application/reports+json')) {
            abort(415);
        }

        $raw = substr((string) $request->getContent(), 0, self::MAX_BODY);
        $decoded = json_decode($raw, true);

        if (! is_array($decoded)) {
            abort(400);
        }

        $report = $this->extract($decoded);

        if ($report === null) {
            abort(400);
        }

        Log::channel('csp')->warning('csp-violation', [
            // Format lama memakai kebab-case (violated-directive), Reporting API
            // memakai camelCase (effectiveDirective) — pick() menerima keduanya.
            'directive' => $this->clip($this->pick($report, ['violated-directive', 'violatedDirective', 'effective-directive', 'effectiveDirective']), 120),
            // 'inline' pada blocked berarti script/style tertanam tanpa nonce.
            'blocked' => $this->clip($this->pick($report, ['blocked-uri', 'blockedURL', 'blockedUri']), 500),
            'page' => $this->clip($this->pick($report, ['document-uri', 'documentURL', 'documentUri']), 500),
            'source' => $this->clip($this->pick($report, ['source-file', 'sourceFile']), 500),
            'line' => $this->pick($report, ['line-number', 'lineNumber']),
            'sample' => $this->clip($this->pick($report, ['script-sample', 'sample']), 300),
        ]);

        return response()->noContent();
    }

    /**
     * Normalisasi dua bentuk payload menjadi satu array laporan.
     *
     * @param  array<mixed>  $decoded
     * @return array<string, mixed>|null
     */
    private function extract(array $decoded): ?array
    {
        // Format lama: {"csp-report": {...}}
        if (isset($decoded['csp-report']) && is_array($decoded['csp-report'])) {
            return $decoded['csp-report'];
        }

        // Reporting API: [{"type":"csp-violation","body":{...}}]
        $first = $decoded[0] ?? null;

        if (is_array($first) && isset($first['body']) && is_array($first['body'])) {
            return $first['body'];
        }

        return null;
    }

    /**
     * Ambil nilai pertama yang ada dari beberapa kemungkinan nama kunci.
     *
     * @param  array<string, mixed>  $report
     * @param  list<string>  $keys
     */
    private function pick(array $report, array $keys): mixed
    {
        foreach ($keys as $key) {
            if (isset($report[$key]) && $report[$key] !== '') {
                return $report[$key];
            }
        }

        return $keys[0] === 'line-number' ? null : 'unknown';
    }

    private function clip(mixed $value, int $max): string
    {
        return mb_substr(is_scalar($value) ? (string) $value : '', 0, $max);
    }
}
