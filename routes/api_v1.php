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

// Catalog (public, read-only)
Route::get('discovery', 'CatalogController@discovery');
Route::get('categories', 'CatalogController@categories');
Route::get('products', 'CatalogController@products');
Route::get('products/reels', 'CatalogController@reels');
// Paths suggested by the integration spec, same handlers.
Route::get('products/categories', 'CatalogController@categories');
Route::get('products/search', 'CatalogController@products');
Route::get('products/{id}', 'CatalogController@product')->where('id', '[0-9]+');
Route::get('prices', 'CatalogController@prices');

// Customers (public storefront/mobile profile, points and sign-up by phone)
Route::middleware('throttle:api_v1_auth')->group(function () {
    Route::post('customers/login', 'CustomerController@login');
    Route::post('customers/register', 'CustomerController@register');
    Route::post('customers/profile', 'CustomerController@profile');
    Route::post('customers/password/reset', 'CustomerController@resetPassword');
});

// Store orders are WhatsApp requests only. Staff POS records actual sales.
Route::post('checkout', function () {
    return \App\Http\Responses\ApiResponse::error('checkout_disabled', 'Please order through WhatsApp. Sales and rewards are processed by staff.', 410);
});

// Keep this last: unknown /api/v1 paths get a JSON 404 instead of
// falling through to the dashboard's SPA catch-all in routes/web.php.
Route::any('{any}', function () {
    throw new NotFoundHttpException();
})->where('any', '.*');
