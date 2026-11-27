<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ButtonController;
use App\Http\Controllers\Api\FormController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\ShortcutController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Session-based authentication for the same-origin Vue SPA.
| The 'web' middleware group is applied so sessions and CSRF protection
| are active; the SPA sends the X-XSRF-TOKEN header on every request.
|
| ACL endpoints are protected server-side with auth, auth.active and the
| can:{action},{subject} middleware (defense in depth - the API never
| trusts the frontend).
|
*/

Route::middleware('web')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware(['throttle:login', HandlePrecognitiveRequests::class]);
    Route::post('auth/logout', [AuthController::class, 'logout'])->middleware(['auth', 'auth.active']);
    Route::get('auth/me', [AuthController::class, 'me'])->middleware(['auth', 'auth.active']);
});

Route::middleware(['web', 'auth', 'auth.active'])->group(function () {
    // Role matrix + copy
    Route::get('roles/{role}/matrix', [RoleController::class, 'matrix'])->middleware('can:read,acl-roles');
    Route::post('roles/{role}/matrix', [RoleController::class, 'saveMatrix'])->middleware('can:update,acl-roles');
    Route::post('roles/{role}/copy', [RoleController::class, 'copyRole'])->middleware('can:create,acl-roles');

    // Role master
    Route::get('roles', [RoleController::class, 'index'])->middleware('can:read,acl-roles');
    Route::post('roles', [RoleController::class, 'store'])->middleware('can:create,acl-roles');
    Route::put('roles/{role}', [RoleController::class, 'update'])->middleware('can:update,acl-roles');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])->middleware('can:delete,acl-roles');

    // User master
    Route::get('users', [UserController::class, 'index'])->middleware('can:read,acl-users');
    Route::post('users', [UserController::class, 'store'])->middleware(['can:create,acl-users', HandlePrecognitiveRequests::class]);
    Route::put('users/{user}', [UserController::class, 'update'])->middleware(['can:update,acl-users', HandlePrecognitiveRequests::class]);
    Route::post('users/{user}/status', [UserController::class, 'toggleStatus'])->middleware('can:update,acl-users');
    Route::get('centers', [UserController::class, 'centers'])->middleware('can:read,acl-users');

    // Menu master
    Route::get('menus', [MenuController::class, 'index'])->middleware('can:read,acl-menus');
    Route::post('menus', [MenuController::class, 'store'])->middleware('can:create,acl-menus');
    Route::put('menus/{menu}', [MenuController::class, 'update'])->middleware('can:update,acl-menus');
    Route::delete('menus/{menu}', [MenuController::class, 'destroy'])->middleware('can:delete,acl-menus');
    Route::post('menus/{menu}/status', [MenuController::class, 'toggleStatus'])->middleware('can:update,acl-menus');

    // Form master
    Route::get('forms', [FormController::class, 'index'])->middleware('can:read,acl-forms');
    Route::post('forms', [FormController::class, 'store'])->middleware('can:create,acl-forms');
    Route::put('forms/{form}', [FormController::class, 'update'])->middleware('can:update,acl-forms');
    Route::delete('forms/{form}', [FormController::class, 'destroy'])->middleware('can:delete,acl-forms');
    Route::post('forms/{form}/status', [FormController::class, 'toggleStatus'])->middleware('can:update,acl-forms');

    // Button master
    Route::get('buttons', [ButtonController::class, 'index'])->middleware('can:read,acl-buttons');
    Route::post('buttons', [ButtonController::class, 'store'])->middleware('can:create,acl-buttons');
    Route::put('buttons/{button}', [ButtonController::class, 'update'])->middleware('can:update,acl-buttons');
    Route::delete('buttons/{button}', [ButtonController::class, 'destroy'])->middleware('can:delete,acl-buttons');

    // Personalized navbar shortcuts (per-user UI preference, no ACL subject)
    Route::get('shortcuts', [ShortcutController::class, 'index']);
    Route::put('shortcuts', [ShortcutController::class, 'update']);
});
