<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Broadcast;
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
        // Bearer-token auth for /broadcasting/auth; the channel rules live in routes/channels.php.
        Broadcast::routes(['middleware' => ['auth:sanctum']]);
        require base_path('routes/channels.php');

        // Part 14: per-user rate limits on write-heavy chat endpoints.
        RateLimiter::for('chat-messages', function ($request) {
            return Limit::perMinute(60)
                ->by($request->user()->id)
                ->response(fn () => response()->json([
                    'message' => 'You are sending messages too fast. Slow down.',
                ], 429));
        });

        RateLimiter::for('chat-media', function ($request) {
            return Limit::perMinute(10)
                ->by($request->user()->id)
                ->response(fn () => response()->json([
                    'message' => 'Too many file uploads. Try again in a minute.',
                ], 429));
        });
    }
}
