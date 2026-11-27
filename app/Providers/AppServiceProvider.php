<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Vite build output lives in public/assets (not public/build) so no
        // asset URL contains the reserved "/build" path. The @vite directive
        // reads the manifest from this directory and emits /assets/... URLs.
        Vite::useBuildDirectory('assets');

        // Precognitive login validation must not consume the five real login
        // attempts a client is allowed per minute: give the probes their own
        // bucket while keeping the original limit for actual submissions.
        RateLimiter::for('login', function (Request $request): Limit {
            if ($request->isAttemptingPrecognition()) {
                return Limit::perMinute(60)->by('precognition:'.$request->ip());
            }

            return Limit::perMinute(5)->by('login:'.$request->ip());
        });
    }
}
