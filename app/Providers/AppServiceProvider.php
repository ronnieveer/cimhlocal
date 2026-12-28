<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        // Remember-me recaller cookie must not survive a browser restart.
        // SESSION_EXPIRE_ON_CLOSE already makes the session cookie a session
        // cookie; setting remember duration to 0 gives the remember cookie the
        // same session-scoped lifetime so closing the browser always logs out.
        Auth::guard('web')->setRememberDuration(0);

        // Precognitive login validation must not consume the five real login
        // attempts a client is allowed per minute: give the probes their own
        // bucket while keeping the original limit for actual submissions.
        RateLimiter::for('login', function (Request $request): Limit {
            if ($request->isAttemptingPrecognition()) {
                return Limit::perMinute(60)->by('precognition:'.$request->ip());
            }

            return Limit::perMinute(5)->by('login:'.$request->ip());
        });

        ResetPassword::createUrlUsing(function (object $notifiable, string $token): string {
            $query = http_build_query([
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]);

            return url('/myapp/reset-password?'.$query);
        });
    }
}
