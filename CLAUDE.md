# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

Aliarlie Clothing: a Laravel 12 / PHP 8.2+ e-commerce storefront (Myanmar delivery: state/region + township) with a Filament 4 admin panel. Frontend is server-rendered Blade with Vite + Tailwind 4 (`resources/js/app.js`, `resources/css/app.css`). The README is the stock Laravel one.

## Commands

```bash
composer setup      # install, copy .env, key:generate, migrate, npm install + build
composer dev        # concurrently: artisan serve, queue:listen, pail, vite
composer test       # config:clear + php artisan test (Pest 4)
php artisan test --filter=SomeTest          # single test
php artisan test tests/Feature/SomeTest.php # single file
vendor/bin/pint     # code style (Laravel Pint)
npm run build       # production assets
```

- `.env.example` targets MySQL (`alairlie_clothing`), `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`, `MAIL_MAILER=log`. Tests override to in-memory SQLite, array session/cache, sync queue (see `phpunit.xml`).
- Google login needs `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` (callback is `/shop/auth/google/callback`).
- `composer install`/`update` triggers `filament:upgrade` and `boost:update` (Laravel Boost, dev dependency).

## Architecture

**Two separate auth worlds.** Admin staff use the default `User` model via the Filament panel at `/admin` (`app/Providers/Filament/AdminPanelProvider.php`). Shoppers are `Customer` models on a dedicated `customer` guard (`config/auth.php`), handled by `app/Http/Controllers/Auth/CustomerAuthController.php` (email/password, Google OAuth redirect + One Tap via Socialite, email verification using `app/Notifications/CustomerVerifyEmail.php`, and `app/Rules/NotDisposableEmail.php` backed by `config/disposable_domains.php`). Customer routes use `auth:customer`.

**Storefront routes** (`routes/web.php`) are almost all under `/shop` (`shop.*` names), plus `/pages/*`, `/contact`, `/blog`. `/login` just redirects to `shop.account`. Logic is concentrated in `ShopController` (catalog, cart, checkout, stories, collections); `HomeController`, `PageController`, `BlogController` are small.

**Cart is session-based, not DB-backed** (`session('cart')`, `cart_count`) even though `Cart`/`CartItem` models and tables exist. Stock is checked against `ProductVariant` via `ShopController::availableStock()` on add/update, and `placeOrder` creates the order inside a `DB::transaction` (order, items, addresses, payment info, delivery fees from `DeliveryInfo` by state/township), then clears the session cart. Order codes come from `generateOrderCode()`.

**Catalog model:** `Category` → `Product` → `ProductVariant` (+ `ProductImage`, `Stock`); `Collection` is many-to-many with products (`collection_product`). `Banner`, `Story`, `Info`, `ContactInfo`, `ContactMessage` are CMS-style content managed in the admin. `sort_order` columns exist on categories, banners, products. Location data: `StateRegion` → `Township`, with `DeliveryInfo` pricing.

**Filament admin** (`app/Filament/`): one resource folder per model (`Resources/<Name>/` split into `Pages`, `Schemas`, `Tables`, `RelationManagers`), plus `Widgets/OrderStats`, `RecentOrders` and a custom `Dashboard`. Note the dashboard lives in `app/Filament/pages` (lowercase) while the panel's `discoverPages` points at `Filament/Pages`; it's registered explicitly via `->pages([Dashboard::class])`. Custom order views are in `resources/views/filament/orders`.

**Views:** `resources/views/layouts/app.blade.php` is the storefront layout; `shop/`, `pages/`, `partials/` (cart, toasts, pagination, preloader) hold the rest. The cart UI is updated via JSON endpoints (`cart.update`, `cart.remove` return `cartPayload`).

## Tests

Only the stock Pest example tests exist in `tests/Feature` and `tests/Unit`; `tests/Pest.php` is the config.
