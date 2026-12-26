<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResponseTimeMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);

        $response = $next($request);

        $elapsed = (int) round((microtime(true) - $start) * 1000);

        $response->headers->set('X-Response-Time', $elapsed.'ms');

        if ($elapsed > 400) {
            \Illuminate\Support\Facades\Log::info('Response slow', [
                'route' => $request->path(),
                'elapsed_ms' => $elapsed,
            ]);
        }

        return $response;
    }
}