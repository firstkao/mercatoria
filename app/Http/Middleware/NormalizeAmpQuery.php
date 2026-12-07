<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Umpan pemilik 7 Des: link verifikasi yang di-copy dari log email (HTML)
 * membawa query "&amp;signature=..." sehingga parameternya terbaca
 * "amp;signature" — signature selalu gagal divalidasi padahal link belum
 * kedaluwarsa. Middleware ini menyalin ulang URL dengan query yang bersih
 * ("amp;" diusir) lalu redirect, sehingga validasi signature berikutnya
 * berjalan di atas request yang benar.
 */
class NormalizeAmpQuery
{
    public function handle(Request $request, Closure $next): Response
    {
        $ampKeys = collect(array_keys($request->query->all()))
            ->filter(fn (string $key) => str_starts_with($key, 'amp;'));

        if ($ampKeys->isEmpty()) {
            return $next($request);
        }

        $query = [];
        foreach ($request->query->all() as $key => $value) {
            $query[str_starts_with($key, 'amp;') ? substr($key, 4) : $key] = $value;
        }

        return redirect()->to($request->path().'?'.http_build_query($query), 302);
    }
}
