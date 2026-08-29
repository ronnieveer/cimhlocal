<?php

use App\Http\Middleware\CanAction;
use App\Http\Middleware\CanonicalizeWebUrl;
use App\Http\Middleware\DatabaseReachability;
use App\Http\Middleware\EnsureUserIsActive;
use App\Support\DatabaseFailure;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // When the database is unreachable, respond with the friendly 503 page
        // immediately (within ~300ms) instead of letting every middleware
        // (session read/write/gc) attempt a MySQL connection that takes
        // seconds to fail per request.
        $middleware->prepend(DatabaseReachability::class);

        // Global (runs before routing, so unmatched/legacy paths still get
        // canonicalized): trailing-slash + legacy-path redirects
        $middleware->prepend(CanonicalizeWebUrl::class);

        $middleware->alias([
            'auth.active' => EnsureUserIsActive::class,
            'can' => CanAction::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Database connection failures always get a clean, friendly response -
        // no exception details, SQL, or stack trace are ever shown to the user.
        $exceptions->render(function (Throwable $e, $request) {
            if (! DatabaseFailure::isConnectionFailure($e)) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json(
                    ['message' => 'The service is temporarily unavailable. Please try again in a moment.'],
                    503
                );
            }

            return response()->view('errors.database', [], 503);
        });
    })->create();