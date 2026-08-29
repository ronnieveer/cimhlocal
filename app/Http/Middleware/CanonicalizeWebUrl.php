<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;

/**
 * Canonicalizes web URLs:
 *  - strips trailing slashes (/myapp/login/ -> /myapp/login) so there is
 *    exactly ONE URL per page,
 *  - never lets browsers heuristically cache HTML documents (a stale cached
 *    SPA shell could otherwise hijack client-side routed URLs).
 */
class CanonicalizeWebUrl
{
    public function handle(Request $request, Closure $next)
    {
        $path = $request->getPathInfo();

        // 1. Trailing slash (except root) -> permanent redirect to clean URL
        if ($path !== '/' && str_ends_with($path, '/')) {
            return Redirect::to(rtrim($path, ' /'), 301);
        }

        $response = $next($request);

        // 2. Never let browsers heuristically cache HTML documents - a stale
        //    cached SPA shell previously hijacked routed URLs client-side.
        if (str_contains(strtolower((string) $response->headers->get('Content-Type')), 'text/html')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }
}
