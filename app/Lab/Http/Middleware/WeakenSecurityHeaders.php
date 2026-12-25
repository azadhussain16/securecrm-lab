<?php

namespace App\Lab\Http\Middleware;

use App\Lab\Lab;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * SECURITY LAB (SCL-CFG-01, SCL-CFG-02): strips the hardening headers set by
 * App\Http\Middleware\SecurityHeaders, adds fingerprinting headers and
 * replaces the CSP with a policy that mitigates nothing.
 */
class WeakenSecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! Lab::active('headers_missing')) {
            return $response;
        }

        foreach (['X-Frame-Options', 'X-Content-Type-Options', 'Referrer-Policy', 'Permissions-Policy',
            'Cross-Origin-Opener-Policy', 'Strict-Transport-Security'] as $header) {
            $response->headers->remove($header);
        }

        $response->headers->set('Content-Security-Policy', "default-src * 'unsafe-inline' 'unsafe-eval' data: blob:");
        $response->headers->set('X-Powered-By', 'PHP/'.PHP_VERSION);
        $response->headers->set('Server', 'Apache/2.4.41 (Ubuntu)');

        return $response;
    }
}
