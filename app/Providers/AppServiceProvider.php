<?php

namespace App\Providers;

use App\Models\ContactInfo;
use App\Models\Customer;
use App\Models\Page;
use App\Services\CartService;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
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
        $this->explainBlockedDeletions();

        View::composer('layouts.app', function ($view): void {
            $view->with([
                'footerPages' => Page::query()->published()->orderBy('sort_order')->get(['title', 'slug']),
                'footerContact' => ContactInfo::query()->first(),
            ]);
        });

        Event::listen(function (Login $event): void {
            if ($event->user instanceof Customer) {
                app(CartService::class)->restoreFor($event->user);
            }
        });
    }

    /**
     * Tell admins why a record was kept instead of failing silently.
     */
    private function explainBlockedDeletions(): void
    {
        DeleteAction::configureUsing(fn (DeleteAction $action) => $action->failureNotificationTitle(
            fn (Model $record): string => (method_exists($record, 'deletionBlocker') ? $record->deletionBlocker() : null)
                ?? 'This could not be deleted.'
        ), isImportant: true);

        DeleteBulkAction::configureUsing(fn (DeleteBulkAction $action) => $action->missingBulkProcessingFailureNotificationMessage(
            fn (int $failureCount): string => "{$failureCount} kept because orders or products still use them. Turn off Active (or set Inactive) instead."
        ), isImportant: true);
    }

    private function configureRateLimiting(): void
    {
        // Per account, plus a looser per-IP limit against password spraying.
        RateLimiter::for('customer-login', fn (Request $request): array => [
            Limit::perMinute(5)->by(Str::lower($request->string('login')->toString()).'|'.$request->ip()),
            Limit::perMinute(30)->by($request->ip()),
        ]);

        RateLimiter::for('newsletter', fn (Request $request): Limit => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('customer-register', fn (Request $request): Limit => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('customer-google', fn (Request $request): Limit => Limit::perMinute(20)->by($request->ip()));
    }
}
