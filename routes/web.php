<?php

use Carbon\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
 */

//------------------------------------------------------------------\\

Route::get("report/IncomeListPDFReport", "ReportController@IncomeListPDFReport");
Route::get('test',function (){


    dd(calculateCurrentTotalCostProducts());
    dd(Carbon::now());
   dd(getCurrentProductQTY(26),getOldQty(26,'2021-10-10','2021-10-10'));
});

Route::post('/login', [
    'uses' => 'Auth\LoginController@login',
    'middleware' => 'Is_Active',
]);

Route::get('password/find/{token}', 'PasswordResetController@find');

//------------------------------------------------------------------\\

Route::get('/catalog-images/{id}/{filename}', 'TajCatalogController@image')->where('id', '[0-9]+')->name('taj.image');
Route::get('/onlinestore', 'StorefrontController@home')->name('store.generalhub');
Route::get('/onlinestore/hero-image', 'StorefrontController@heroImage')->name('store.hero-image');
Route::get('/onlinestore/products/{id}', 'StorefrontController@product')->where('id', '[0-9]+')->name('store.product');
Route::middleware(['auth', 'Is_Active'])->group(function () {
    Route::get('/store-management/catalog', 'TajCatalogController@index')->name('taj.manage');
    Route::post('/store-management/catalog', 'TajCatalogController@save')->name('taj.save');
    Route::get('/store-management', 'StorefrontController@admin')->name('store.settings');
    Route::post('/store-management', 'StorefrontController@update')->name('store.settings.update');
    Route::post('/store-management/catalog-option', 'StorefrontController@addCatalogOption')->name('store.settings.option');
    Route::post('/store-management/recover-customer', 'StorefrontController@recoverCustomer')->name('store.settings.recover');
});
Route::redirect('/online-store', '/onlinestore', 301);
Route::get('/online_store', function (\Illuminate\Http\Request $request) {
    return redirect('/onlinestore' . ($request->getQueryString() ? '?' . $request->getQueryString() : ''), 301);
});
Route::get('/online_store/products/{id}', function ($id) {
    return redirect()->route('store.product', ['id' => $id], 301);
})->where('id', '[0-9]+');
Route::redirect('/online_store/hero-image', '/onlinestore/hero-image', 301);


$installed = Storage::disk('public')->exists('installed');

if ($installed === false) {
    Route::get('/setup', [
        'uses' => 'SetupController@viewCheck',
    ])->name('setup');

    Route::get('/setup/step-1', [
        'uses' => 'SetupController@viewStep1',
    ]);

    Route::post('/setup/step-2', [
        'as' => 'setupStep1', 'uses' => 'SetupController@setupStep1',
    ]);

    Route::post('/setup/testDB', [
        'as' => 'testDB', 'uses' => 'TestDbController@testDB',
    ]);

    Route::get('/setup/step-2', [
        'uses' => 'SetupController@viewStep2',
    ]);

    Route::get('/setup/step-3', [
        'uses' => 'SetupController@viewStep3',
    ]);

    Route::get('/setup/finish', function () {

        return view('setup.finishedSetup');
    });

    Route::get('/setup/getNewAppKey', [
        'as' => 'getNewAppKey', 'uses' => 'SetupController@getNewAppKey',
    ]);

    Route::get('/setup/getPassport', [
        'as' => 'getPassport', 'uses' => 'SetupController@getPassport',
    ]);

    Route::get('/setup/getMegrate', [
        'as' => 'getMegrate', 'uses' => 'SetupController@getMegrate',
    ]);

    Route::post('/setup/step-3', [
        'as' => 'setupStep2', 'uses' => 'SetupController@setupStep2',
    ]);

    Route::post('/setup/step-4', [
        'as' => 'setupStep3', 'uses' => 'SetupController@setupStep3',
    ]);

    Route::post('/setup/step-5', [
        'as' => 'setupStep4', 'uses' => 'SetupController@setupStep4',
    ]);

    Route::post('/setup/lastStep', [
        'as' => 'lastStep', 'uses' => 'SetupController@lastStep',
    ]);

    Route::get('setup/lastStep', function () {
        return redirect('/setup', 301);
    });

} else {
    Route::any('/setup/{vue}', function () {
        abort(403);
    });
}

//------------------------------------------------------------------\\

Route::group(['middleware' => ['auth', 'Is_Active']], function () {

    Route::get('/login', function () {
        $installed = Storage::disk('public')->exists('installed');
        if ($installed === false) {
            return redirect('/setup');
        } else {
            return redirect('/login');
        }
    });
    // The SPA pings this so the session and the Passport laravel_token cookie
    // (only refreshed on web GET requests) don't expire while the page stays open.
    Route::get('/keep-alive', function () {
        return response()->noContent();
    });

//    Route::get('/download_backup/{filename}', function ($filename) {
//        $path = storage_path().'/app/public/backup/'.basename($filename);
//        return response()->download($path);
//    });


    Route::get('/{vue?}',
        function () {
            $installed = Storage::disk('public')->exists('installed');
            if ($installed === false) {
                return redirect('/setup');
            } else {
                return view('layouts.master');
            }
        })->where('vue', '^(?!setup|update|password).*$');


    });

    Auth::routes([
        'register' => false,
    ]);


//------------------------------------------------------------------\\

Route::get('/update', 'UpdateController@viewStep1');

Route::get('/update/finish', function () {

    return view('update.finishedUpdate');
});

Route::post('/update/lastStep', [
    'as' => 'update_lastStep', 'uses' => 'UpdateController@lastStep',
]);

