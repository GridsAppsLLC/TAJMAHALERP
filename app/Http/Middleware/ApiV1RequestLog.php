<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * One log line per /api/v1 request in storage/logs/api-v1-*.log, and an
 * X-Request-Id header on every response so support can find that line.
 *
 * Never logs request bodies, query strings, headers or tokens: bodies carry
 * passwords and OTP codes, query strings can carry personal data.
 */
class ApiV1RequestLog
{
    public function handle(Request $request, Closure $next)
    {
        $requestId = $this->requestId($request);
        $request->attributes->set('request_id', $requestId);
        $startedAt = microtime(true);

        $response = $next($request);

        $response->headers->set('X-Request-Id', $requestId);

        try {
            Log::channel('api_v1')->info('request', [
                'id' => $requestId,
                'method' => $request->method(),
                'path' => '/' . ltrim($request->path(), '/'),
                'status' => $response->getStatusCode(),
                'ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'ip' => $request->ip(),
                // Only a user an auth middleware already resolved; never triggers a lookup.
                'user_id' => Auth::guard()->hasUser() ? Auth::guard()->id() : null,
            ]);
        } catch (Throwable $e) {
            // Logging must never break a response.
        }

        return $response;
    }

    private function requestId(Request $request): string
    {
        $incoming = (string) $request->headers->get('X-Request-Id', '');

        // Accept a caller's id only if it is short and plain, so it cannot inject into logs.
        if (preg_match('/^[A-Za-z0-9._-]{8,64}$/', $incoming)) {
            return $incoming;
        }

        return (string) Str::uuid();
    }
}
