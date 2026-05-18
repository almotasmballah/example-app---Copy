<?php

namespace App\Providers;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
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

        RateLimiter::for('checkout_capacity', function (Request $request) {
            return Limit::perMinute(100)->by($request->ip())->response(function () {
                return response()->json([
                    'message' => 'النظام يواجه ضغطاً عالياً حالياً لحماية الموارد. يرجى المحاولة بعد قليل.'
                ], 429);
            });
        });
    }
}
