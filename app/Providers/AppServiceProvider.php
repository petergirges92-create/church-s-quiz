<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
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
        RateLimiter::for('admin-login', function ($request) {
            $maxAttempts = config('quiz.admin_login.max_attempts', 5);

            return Limit::perMinute($maxAttempts)
                ->by($request->ip() . '|' . $request->input('username'))
                ->response(function () {
                    return response()->json([
                        'message' => 'Too many login attempts. Please try again later.',
                    ], 429);
                });
        });

        // Everyone on the church Wi-Fi shares one IP.
        // FIX: raised from 60 to accommodate continuous polling (home page
        // now polls every 3s ≈ 20 req/min per browser; several users on
        // the same network/IP need enough headroom).
        RateLimiter::for('quiz-play', function ($request) {
            return Limit::perMinute(3000)->by($request->ip());
        });

        // FIX: raised from 30 to accommodate the leaderboard's 3-second polling.
        RateLimiter::for('leaderboard', function ($request) {
            return Limit::perMinute(3000)->by($request->ip());
        });
    }
}
