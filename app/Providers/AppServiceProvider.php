<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Http\Request;
use App\Observers\UserObserver;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Opcodes\LogViewer\Facades\LogViewer;
use Illuminate\Support\Facades\RateLimiter;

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
        Event::listen(function (\SocialiteProviders\Manager\SocialiteWasCalled $event) {
            $event->extendSocialite('apple', \SocialiteProviders\Apple\Provider::class);
        });

        User::observe(UserObserver::class);

        LogViewer::auth(fn(Request $request) => $request->user()?->isAdmin());

        RateLimiter::for('api', function (Request $request) {
            $maxAttempts = 60;
            $key = optional($request->user())->id ?: $request->ip();

            return Limit::perMinute($maxAttempts)->by($key)->response(function (Request $request, array $headers) {
                return response()->json([
                    'message' => "Too many requests. Remaining attempts: {$headers['X-RateLimit-Remaining']}. Try again in {$headers['Retry-After']} seconds.",
                ], 429, $headers);
            });
        });
    }
}
