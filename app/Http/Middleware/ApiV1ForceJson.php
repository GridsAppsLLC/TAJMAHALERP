<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Makes every /api/v1 request expect JSON, so Laravel never answers with
 * an HTML page or a redirect (e.g. on validation or auth failures).
 */
class ApiV1ForceJson
{
    public function handle(Request $request, Closure $next)
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
