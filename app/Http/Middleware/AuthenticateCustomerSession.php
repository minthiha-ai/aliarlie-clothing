<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs a customer out once their password changes elsewhere or their account is deactivated.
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

        $isDeactivated = $guard->check() && $guard->user()->status !== 'active';
        $passwordChanged = $guard->check() && $storedHash !== null && ! hash_equals($storedHash, $this->currentHash());

        if ($isDeactivated || $passwordChanged) {
            $message = $isDeactivated ? 'This account is inactive.' : 'Please login again.';

            $guard->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => $message], 401)
                : redirect()->route('shop.account')->with('error', $message);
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
