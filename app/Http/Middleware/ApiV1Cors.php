<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * CORS for /api/v1 only. Registered as global middleware because the router
 * answers OPTIONS preflights before any route middleware runs.
 * Only origins listed in config('api_v1.allowed_origins') get CORS headers.
 */
class ApiV1Cors
{
    public function handle(Request $request, Closure $next)
    {
        if (!$request->is('api/v1', 'api/v1/*')) {
            return $next($request);
        }

        $origin = $request->headers->get('Origin');
        $allowed = $origin !== null && in_array($origin, config('api_v1.allowed_origins', []), true);

        if ($request->isMethod('OPTIONS') && $request->headers->has('Access-Control-Request-Method')) {
            $response = response('', $allowed ? 204 : 403);
            if ($allowed) {
                $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
                $response->headers->set('Access-Control-Allow-Headers', 'Authorization, Content-Type, Accept, Accept-Language, X-Request-Id');
                $response->headers->set('Access-Control-Max-Age', (string) config('api_v1.cors_max_age', 600));
            }
            return $this->withOriginHeaders($response, $origin, $allowed);
        }

        return $this->withOriginHeaders($next($request), $origin, $allowed);
    }

    private function withOriginHeaders($response, $origin, bool $allowed)
    {
        $response->headers->set('Vary', 'Origin', false);
        if ($allowed) {
            $response->headers->set('Access-Control-Allow-Origin', $origin);
            $response->headers->set('Access-Control-Expose-Headers', 'X-Request-Id, Retry-After, X-RateLimit-Limit, X-RateLimit-Remaining');
        }

        return $response;
    }
}
