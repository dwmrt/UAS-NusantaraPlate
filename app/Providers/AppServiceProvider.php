<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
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
        if (
            str_starts_with((string) config('app.url'), 'https://')
            || !empty($_ENV['VERCEL'])
            || !empty($_SERVER['VERCEL'])
        ) {
            URL::forceScheme('https');
        }
    }
}
