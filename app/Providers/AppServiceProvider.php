<?php

namespace App\Providers;

use App\Models\Customer;
use App\Services\CartService;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        $this->configureRateLimiting();

        Event::listen(function (Login $event): void {
            if ($event->user instanceof Customer) {
                app(CartService::class)->restoreFor($event->user);
            }
        });
    }

    private function configureRateLimiting(): void
    {
        // Per account, plus a looser per-IP limit against password spraying.
        RateLimiter::for('customer-login', fn (Request $request): array => [
            Limit::perMinute(5)->by(Str::lower($request->string('login')->toString()).'|'.$request->ip()),
            Limit::perMinute(30)->by($request->ip()),
        ]);

        RateLimiter::for('customer-register', fn (Request $request): Limit => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('customer-google', fn (Request $request): Limit => Limit::perMinute(20)->by($request->ip()));
    }
}
