<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * This namespace is applied to your controller routes.
     *
     * In addition, it is set as the URL generator's root namespace.
     *
     * @var string
     */
    protected $namespace = 'App\Http\Controllers';
    protected $namespace_api = 'App\Http\Controllers\API';
    protected $namespace_api_v1 = 'App\Http\Controllers\API\V1';
    // protected $namespace = 'App';


    /**
     * The path to the "home" route for your application.
     *
     * @var string
     */
    public const HOME = '/';

    /**
     * Define your route model bindings, pattern filters, etc.
     *
     * @return void
     */
    public function boot()
    {
        $this->configureRateLimiting();

        parent::boot();
    }

    /**
     * Rate limits for the public API (/api/v1).
     * Keyed by the signed-in user when there is one, otherwise by client IP.
     */
    protected function configureRateLimiting()
    {
        // Only a user an auth middleware already resolved; never triggers a session/token lookup.
        $key = function (Request $request) {
            return Auth::guard()->hasUser() ? 'user:' . Auth::guard()->id() : 'ip:' . $request->ip();
        };

        RateLimiter::for('api_v1', function (Request $request) use ($key) {
            return Limit::perMinute(config('api_v1.rate_limits.public', 60))->by('v1:' . $key($request));
        });

        // Stricter limit for login, registration and OTP routes.
        RateLimiter::for('api_v1_auth', function (Request $request) {
            return Limit::perMinute(config('api_v1.rate_limits.auth', 10))->by('v1-auth:' . $request->ip());
        });
    }

    /**
     * Define the routes for the application.
     *
     * @return void
     */
    public function map()
    {
        // Before the others: the dashboard's SPA catch-all in web.php would otherwise match /api/v1/*
        $this->mapApiV1Routes();
        $this->mapApiRoutes();
        $this->mapApiExternalRoutes();

        $this->mapWebRoutes();

        //
    }

    /**
     * Define the "web" routes for the application.
     *
     * These routes all receive session state, CSRF protection, etc.
     *
     * @return void
     */
    protected function mapWebRoutes()
    {
        Route::middleware('web')
            ->namespace($this->namespace)
            ->group(base_path('routes/web.php'));
    }

    /**
     * Define the "api" routes for the application.
     *
     * These routes are typically stateless.
     *
     * @return void
     */
    protected function mapApiRoutes()
    {
        Route::prefix('api')
            ->middleware('api')
            ->namespace($this->namespace)
            ->group(base_path('routes/api.php'));
    }

    /**
     * Define the public API v1 routes (online store & mobile app).
     *
     * @return void
     */
    protected function mapApiV1Routes()
    {
        Route::prefix('api/v1')
            ->middleware('api_v1')
            ->namespace($this->namespace_api_v1)
            ->group(base_path('routes/api_v1.php'));
    }

    /**
     * Define the "api_external" routes for the application.
     *
     * These routes are typically stateless.
     *
     * @return void
     */
    protected function mapApiExternalRoutes()
    {
        Route::prefix('api_external')
            ->middleware('api')
            ->namespace($this->namespace_api)
            ->group(base_path('routes/api_external.php'));
    }
}
