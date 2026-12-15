<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs a customer out of every other session once their password changes.
 *
 * Laravel's own AuthenticateSession only looks at the default guard.
 */
class AuthenticateCustomerSession
{
    private const SESSION_KEY = 'customer_password_hash';

    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('customer');
        $storedHash = $request->session()->get(self::SESSION_KEY);

        if ($guard->check() && $storedHash !== null && ! hash_equals($storedHash, $this->currentHash())) {
            $guard->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => 'Please login again.'], 401)
                : redirect()->route('shop.account')->with('error', 'Please login again.');
        }

        $response = $next($request);

        if ($guard->check()) {
            $request->session()->put(self::SESSION_KEY, $this->currentHash());
        }

        return $response;
    }

    private function currentHash(): string
    {
        return hash('sha256', (string) Auth::guard('customer')->user()->getAuthPassword());
    }
}
