<?php

namespace App\Http\Middleware;

use App\Services\PermissionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Server-side API authorization (defense in depth - never trust the
 * frontend). Usage: ->middleware('can:read,acl-menus')
 *
 * action = read|create|update|delete, subject = formName (route name).
 */
class CanAction
{
    public function handle(Request $request, Closure $next, string $action, ?string $subject = null): Response
    {
        $user = $request->user();

        if ($user === null || ! app(PermissionService::class)->can($user, $action, $subject)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return $next($request);
    }
}
