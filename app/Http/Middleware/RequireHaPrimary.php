<?php

namespace App\Http\Middleware;

use App\Support\HaRoleGuard;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class RequireHaPrimary
{
    private $guard;

    public function __construct(HaRoleGuard $guard)
    {
        $this->guard = $guard;
    }

    public function handle($request, Closure $next)
    {
        if (!$this->guard->allowsPrimaryWork()) {
            $headers = ['Retry-After' => '30', 'Cache-Control' => 'no-store, private'];

            if ($request->expectsJson() || $request->is('api/*')) {
                return new JsonResponse(['message' => 'Service temporarily unavailable.'], 503, $headers);
            }

            return new Response('Service temporarily unavailable.', 503, $headers);
        }

        return $next($request);
    }
}
