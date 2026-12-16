<?php

namespace App\Http\Middleware;

use App\Support\HaRoleGuard;
use Closure;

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
                return response()->json(['message' => 'Service temporarily unavailable.'], 503, $headers);
            }

            return response('Service temporarily unavailable.', 503, $headers);
        }

        return $next($request);
    }
}
