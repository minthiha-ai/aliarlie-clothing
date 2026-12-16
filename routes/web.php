<?php

use App\Http\Controllers\Auth\CustomerAuthController;
use App\Http\Controllers\Auth\CustomerPasswordController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CustomerAccountController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

// Home
Route::get('/', [HomeController::class, 'index'])->name('home');

// Shop Routes
Route::prefix('shop')->name('shop.')->group(function () {
    Route::get('/', [ShopController::class, 'index'])->name('index');
    Route::get('/product/{key}', [ShopController::class, 'product'])->where('key', '[0-9]+(-[^/]*)?')->name('product');
    Route::get('/cart', [CartController::class, 'index'])->name('cart');
    Route::post('/cart', [CartController::class, 'store'])->name('cart.add');
    Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
    Route::post('/cart/remove', [CartController::class, 'destroy'])->name('cart.remove');
    Route::get('/account', [CustomerAuthController::class, 'show'])->name('account');
    Route::post('/account/login', [CustomerAuthController::class, 'login'])->middleware('throttle:customer-login')->name('account.login');
    Route::post('/account/register', [CustomerAuthController::class, 'register'])->middleware('throttle:customer-register')->name('account.register');
    Route::post('/account/logout', [CustomerAuthController::class, 'logout'])->name('account.logout');
    Route::get('/password/forgot', [CustomerPasswordController::class, 'request'])->name('password.request');
    Route::post('/password/email', [CustomerPasswordController::class, 'email'])->middleware('throttle:customer-password')->name('password.email');
    Route::get('/password/reset/{token}', [CustomerPasswordController::class, 'edit'])->name('password.reset');
    Route::post('/password/reset', [CustomerPasswordController::class, 'update'])->middleware('throttle:customer-password')->name('password.update');
    Route::get('/auth/google', [CustomerAuthController::class, 'redirectToGoogle'])
        ->name('auth.google.redirect');
    Route::get('/auth/google/callback', [CustomerAuthController::class, 'handleGoogleCallback'])
        ->middleware('throttle:customer-google')
        ->name('auth.google.callback');
    Route::post('/auth/google/one-tap', [CustomerAuthController::class, 'googleOneTap'])
        ->middleware('throttle:customer-google')
        ->name('auth.google.one-tap');
    Route::middleware(['auth:customer', 'verified:shop.verification.notice'])->group(function () {
        Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
        Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:checkout')->name('checkout.store');
    });
    Route::middleware('auth:customer')->group(function () {
        Route::get('/account/verify-email', [CustomerAuthController::class, 'verificationNotice'])
            ->name('verification.notice');
        Route::get('/account/verify-email/{id}/{hash}', [CustomerAuthController::class, 'verifyEmail'])
            ->middleware('signed')
            ->name('verification.verify');
        Route::post('/account/verification-notification', [CustomerAuthController::class, 'resendVerification'])
            ->middleware('throttle:6,1')
            ->name('verification.send');
        Route::post('/account/profile', [CustomerAccountController::class, 'updateProfile'])
            ->middleware('throttle:customer-account')
            ->name('account.profile.update');
        Route::get('/account/addresses', [CustomerAccountController::class, 'addresses'])->name('account.addresses');
        Route::get('/account/townships', [CustomerAccountController::class, 'townships'])->name('account.townships');
        Route::post('/account/addresses', [CustomerAccountController::class, 'storeAddress'])->middleware('throttle:customer-account')->name('account.addresses.store');
        Route::delete('/account/addresses/{addressId}', [CustomerAccountController::class, 'destroyAddress'])->whereNumber('addressId')->middleware('throttle:customer-account')->name('account.addresses.destroy');
        Route::get('/orders', [CustomerAccountController::class, 'ordersIndex'])->name('orders.index');
        Route::get('/orders/{orderId}', [CustomerAccountController::class, 'orderShow'])->name('orders.show');
        Route::post('/orders/{orderId}/cancel', [CustomerAccountController::class, 'cancelOrder'])
            ->middleware('throttle:customer-account')
            ->name('orders.cancel');
    });
    // Placeholder pages that were removed; old links still lead somewhere useful.
    Route::redirect('/account/payments', '/shop/account');
    Route::redirect('/account/reviews', '/shop/account');
    Route::redirect('/account/returns', '/shop/orders');
    Route::redirect('/account/cancellations', '/shop/orders');

    Route::get('/stories', [ShopController::class, 'stories'])->name('stories');
    Route::get('/stories/{story}', [ShopController::class, 'story'])->name('stories.show');
    Route::get('/collection/{slug}', [ShopController::class, 'collection'])->name('collection');
});

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

// Contact
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [PageController::class, 'contactStore'])
    ->middleware('throttle:3,1')
    ->name('contact.store');

Route::get('/pages/{page:slug}', [PageController::class, 'show'])->name('pages.show');

Route::post('/newsletter', [NewsletterController::class, 'store'])
    ->middleware('throttle:newsletter')
    ->name('newsletter.store');

Route::get('/login', function () {
    return redirect()->route('shop.account');
})->name('login');
