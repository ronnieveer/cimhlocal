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
 * A pipe-separated action list (e.g. 'create|update') grants access when
 * the user holds any of the listed actions.
 */
class CanAction
{
    public function handle(Request $request, Closure $next, string $action, ?string $subject = null): Response
    {
        $user = $request->user();

        if ($user === null) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $permission = app(PermissionService::class);
        $allowed = collect(explode('|', $action))
            ->filter()
            ->contains(fn (string $single) => $permission->can($user, $single, $subject));

        if (! $allowed) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return $next($request);
    }
}
