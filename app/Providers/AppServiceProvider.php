<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\ContactInfo;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\DeliveryInfo;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\OrderItem;
use App\Models\Page;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StateRegion;
use App\Models\Township;
use App\Models\User;
use App\Policies\OwnerDeletesPolicy;
use App\Policies\OwnerOnlyPolicy;
use App\Services\CartService;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Debug pages show secrets, so a forgotten APP_DEBUG=true must not expose them on the live site.
        if ($this->app->isProduction()) {
            config(['app.debug' => false]);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();
        $this->explainBlockedDeletions();
        $this->configureAdminRoles();

        Password::defaults(fn (): Password => Password::min(12)->letters()->numbers());
        Markdown::withSecuredEncoding();
        URL::forceHttps($this->app->isProduction());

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

    private function configureAdminRoles(): void
    {
        foreach ([User::class, Payment::class, ActivityLog::class] as $model) {
            Gate::policy($model, OwnerOnlyPolicy::class);
        }

        foreach ([Order::class, OrderItem::class, Product::class, ProductVariant::class, Category::class, Customer::class, CustomerAddress::class, OrderAddress::class, StateRegion::class, Township::class, DeliveryInfo::class] as $model) {
            Gate::policy($model, OwnerDeletesPolicy::class);
        }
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
            fn (int $failureCount): string => "{$failureCount} kept because they are still needed. Open a record and press Delete to see why."
        ), isImportant: true);
    }

    private function configureRateLimiting(): void
    {
        // Per account, plus a looser per-IP limit against password spraying.
        RateLimiter::for('customer-login', fn (Request $request): array => [
            Limit::perMinute(5)->by(Str::lower($request->string('login')->toString()).'|'.$request->ip()),
            Limit::perMinute(30)->by($request->ip()),
        ]);

        RateLimiter::for('checkout', fn (Request $request): array => [
            Limit::perMinute(5)->by('minute|'.$request->user('customer')?->id),
            Limit::perHour(20)->by('hour|'.$request->user('customer')?->id),
        ]);
        RateLimiter::for('customer-account', fn (Request $request): Limit => Limit::perMinute(10)->by($request->user('customer')?->id));
        RateLimiter::for('customer-password', fn (Request $request): Limit => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('newsletter', fn (Request $request): Limit => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('customer-register', fn (Request $request): Limit => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('customer-google', fn (Request $request): Limit => Limit::perMinute(20)->by($request->ip()));
    }
}
