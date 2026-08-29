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

// Lightweight authentication entry - served BEFORE the SPA catch-all so the
// auth pages (/myapp/login, /myapp/forgot-password, ...) load the fast
// auth.blade.php entry (auth.js) instead of the full SPA bundle (main.js).
Route::prefix('myapp')->group(function (): void {
    Route::get('login', fn () => view('auth'));
    Route::get('forgot-password', fn () => view('auth'));
    Route::get('reset-password', fn () => view('auth'));
    Route::get('register', fn () => view('auth'));
});

// Catch-all serves the SPA shell - excluding api (handled by api.php).
Route::get('{any?}', function () {
    return view('application');
})->where('any', '(?!api).*');