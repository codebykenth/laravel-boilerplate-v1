<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;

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
        RateLimiter::for('api', fn(Request $request) => [
            Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()),
            Limit::perDay(1000)->by($request->user()?->id ?: $request->ip()),
        ]);

        // Auth API rate limiter
        RateLimiter::for('auth', fn(Request $request) => [
            Limit::perMinute(5)->by($request->user()?->id ?: $request->ip()),
            Limit::perDay(100)->by($request->user()?->id ?: $request->ip())
        ]);

          // File Uploads API rate limiter
        RateLimiter::for('file', fn(Request $request) => [
            Limit::perMinute(2)->by($request->user()?->id ?: $request->ip()),
            Limit::perDay(5)->by($request->user()?->id ?: $request->ip())
        ]);

        // Read API rate limiter
        RateLimiter::for('read', fn(Request $request) => [
            Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()),
            Limit::perDay(1000)->by($request->user()?->id ?: $request->ip())

        ]);

        // Write API rate limiter
        RateLimiter::for('write', fn(Request $request) => [
            Limit::perMinute(20)->by($request->user()?->id ?: $request->ip()),
            Limit::perDay(500)->by($request->user()?->id ?: $request->ip())
        ]);

        // Delete API rate limiter
        RateLimiter::for('delete', fn(Request $request) => [
            Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()),
            Limit::perDay(200)->by($request->user()?->id ?: $request->ip())
        ]);
    }
}
