<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Inline scripts and eval stay allowed: Filament and Livewire depend on them.
     */
    private const CONTENT_SECURITY_POLICY = [
        "default-src 'self'",
        "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://accounts.google.com",
        "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://accounts.google.com",
        "font-src 'self' data: https://fonts.gstatic.com",
        "img-src 'self' data: blob: https:",
        "connect-src 'self' https://accounts.google.com",
        'frame-src https://accounts.google.com',
        "worker-src 'self' blob:",
        "object-src 'none'",
        "base-uri 'self'",
        "form-action 'self' https://accounts.google.com",
        "frame-ancestors 'self'",
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->add([
            'Content-Security-Policy' => $this->contentSecurityPolicy(),
            'X-Frame-Options' => 'SAMEORIGIN',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        ]);

        if ($request->isSecure() && app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }

    private function contentSecurityPolicy(): string
    {
        $policy = implode('; ', self::CONTENT_SECURITY_POLICY);

        if (! app()->isLocal() || ! Vite::isRunningHot()) {
            return $policy;
        }

        // `npm run dev` serves assets from its own port while developing.
        $vite = rtrim((string) file_get_contents(Vite::hotFile()));
        $socket = preg_replace('/^http/', 'ws', $vite);

        return str_replace(
            ["script-src 'self'", "style-src 'self'", "connect-src 'self'"],
            ["script-src 'self' {$vite}", "style-src 'self' {$vite}", "connect-src 'self' {$vite} {$socket}"],
            $policy
        );
    }
}
