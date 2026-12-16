<?php

use App\Http\Middleware\AuthenticateCustomerSession;
use App\Http\Middleware\SecurityHeaders;
use App\Support\CloudflareAddresses;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Only Cloudflare and this server may say who the visitor is, so login limits apply per visitor.
        $middleware->trustProxies(
            at: ['127.0.0.1', '::1', ...CloudflareAddresses::RANGES],
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO,
        );
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [AuthenticateCustomerSession::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (TokenMismatchException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Your session expired. Please refresh the page and try again.'], 419);
            }

            return redirect()
                ->back()
                ->withInput($request->except('_token'))
                ->with('error', 'Your session expired. Please refresh the page and try again.');
        });

        $exceptions->render(function (ThrottleRequestsException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Too many attempts. Please try again later.'], 429);
            }

            if ($request->isMethod('POST') && $request->routeIs('contact.store')) {
                return redirect()
                    ->route('contact')
                    ->withInput($request->except('_token'))
                    ->with('error', "You've sent too many messages. Please wait a minute before trying again.");
            }

            if ($request->routeIs('newsletter.store', 'shop.checkout.store', 'shop.account.profile.update', 'shop.account.addresses.store', 'shop.password.email', 'shop.password.update', 'shop.orders.cancel')) {
                return redirect()->back()->with('error', 'Too many attempts. Please wait a minute and try again.');
            }

            if ($request->routeIs('shop.account.login', 'shop.account.register', 'shop.auth.google.*')) {
                return redirect()
                    ->route('shop.account')
                    ->with('error', 'Too many attempts. Please wait a minute and try again.');
            }

            return null;
        });
    })->create();
