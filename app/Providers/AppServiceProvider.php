<?php

namespace App\Providers;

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
    }
}
