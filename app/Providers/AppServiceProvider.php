<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Sign-in calls: 10 a minute for each email and address. A password locks after 5 wrong tries.
        // Other calls: 240 a minute for each user, because the panel asks for alerts every 30 seconds.
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(10)
            ->by($request->path().'|'.strtolower((string) $request->input('email')).'|'.$request->ip()));

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(240)
            ->by($request->user()?->getAuthIdentifier() ?: $request->ip()));

    }
}
