<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Secure baseline HTTP response headers.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // Per-request nonce for Vite tags and the few inline page scripts.
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        // Swagger UI ships inline scripts; it gets a relaxed (but still restrictive) policy.
        $isDocs = $request->is('api/documentation*', 'docs/*');

        $csp = $isDocs
            ? "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; frame-ancestors 'none'"
            : "default-src 'self'; script-src 'self' 'nonce-{$nonce}'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'; object-src 'none'";

        if (app()->environment('local') && file_exists(public_path('hot'))) {
            // Vite dev server during local development.
            $csp = str_replace(["script-src 'self'", "connect-src 'self'", "style-src 'self'"], [
                "script-src 'self' http://localhost:5173 http://127.0.0.1:5173",
                "connect-src 'self' ws://localhost:5173 ws://127.0.0.1:5173 http://localhost:5173",
                "style-src 'self' http://localhost:5173 http://127.0.0.1:5173",
            ], $csp);
        }

        $response->headers->set('Content-Security-Policy', $csp);
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->remove('X-Powered-By');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
