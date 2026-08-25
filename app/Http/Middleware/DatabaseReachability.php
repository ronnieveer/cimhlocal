<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fast-fail database reachability check.
 *
 * Runs before the session/DB middleware so that, when MySQL is unreachable,
 * the app responds with the friendly 503 page within ~300ms instead of
 * letting every middleware (session read/write/gc) attempt a MySQL
 * connection that takes seconds to fail per request.
 */
class DatabaseReachability
{
    public function handle(Request $request, Closure $next): Response
    {
        $connection = config('database.connections.'.config('database.default'));

        if (! $connection || ($connection['driver'] ?? null) !== 'mysql') {
            return $next($request);
        }

        $timeout = (float) ($connection['reachability_probe_timeout'] ?? 0.3);
        $socket = @fsockopen($connection['host'], $connection['port'], $errno, $errstr, $timeout);

        if ($socket === false) {
            Log::warning('Database unreachable; responding with 503.', [
                'method' => $request->method(),
                'path' => $request->path(),
                'host' => $connection['host'],
                'port' => $connection['port'],
                'environment' => app()->environment(),
            ]);

            if ($request->expectsJson()) {
                return response()->json(
                    ['message' => 'The service is temporarily unavailable. Please try again in a moment.'],
                    503
                );
            }

            return response()->view('errors.database', [], 503);
        }

        fclose($socket);

        return $next($request);
    }
}
