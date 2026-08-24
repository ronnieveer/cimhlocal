<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Single-page application catch-all. The /api/* prefix is excluded so API
| requests are never served the SPA view.
|
*/

// Named 'login' route used by the auth middleware's guest redirect.
// Browsers are pointed at the SPA login page; JSON API requests get a 401.
Route::get('login', fn () => redirect()->to('/myapp/login'))->name('login');

// Site root goes to the SPA base - the Vue router history base is '/myapp',
// so serving the shell at bare '/' produces mismatched URLs.
Route::redirect('/', '/myapp');

Route::get('{any?}', function () {
    return view('application');
})->where('any', '(?!api).*');