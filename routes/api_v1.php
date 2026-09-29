<?php

use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/*
|--------------------------------------------------------------------------
| Public API v1 — Online Store & Mobile App
|--------------------------------------------------------------------------
|
| Loaded by RouteServiceProvider under the "/api/v1" prefix with the
| "api_v1" middleware group, namespace App\Http\Controllers\API\V1.
| The staff dashboard API lives in routes/api.php and is separate.
|
*/

Route::get('ping', 'StatusController@ping');

// Keep this last: unknown /api/v1 paths get a JSON 404 instead of
// falling through to the dashboard's SPA catch-all in routes/web.php.
Route::any('{any}', function () {
    throw new NotFoundHttpException();
})->where('any', '.*');
