<?php

use App\Http\Middleware\CanAction;
use App\Http\Middleware\CanonicalizeWebUrl;
use App\Http\Middleware\DatabaseReachability;
use App\Http\Middleware\EnsureIdempotency;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleInlinePrecognitiveRequests;
use App\Http\Middleware\SecurityHeaders;
use App\Support\DatabaseFailure;
use Illuminate\Auth\Middleware\Authorize;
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

        // Security headers (X-Content-Type-Options, X-Frame-Options, etc.)
        $middleware->append(SecurityHeaders::class);

        $middleware->alias([
            'auth.active' => EnsureUserIsActive::class,
            'can' => CanAction::class,
            'idempotency' => EnsureIdempotency::class,
            'precognition.inline' => HandleInlinePrecognitiveRequests::class,
        ]);

        // Inline validation is the default for most API controllers. Apply it
        // to the whole API group so every form gets the same behaviour without
        // per-route wiring; Form Request routes are already handled by Laravel's
        // own middleware, which sets the precognitive flag before this runs.
        $middleware->api(prepend: HandleInlinePrecognitiveRequests::class);

        // Keep inline precognition closest to the controller, after auth,
        // authorization, binding and idempotency have all run.
        $middleware->appendToPriorityList(
            [CanAction::class, Authorize::class, EnsureIdempotency::class],
            HandleInlinePrecognitiveRequests::class,
        );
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
