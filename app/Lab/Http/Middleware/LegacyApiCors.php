<?php

namespace App\Lab\Http\Middleware;

use App\Lab\Lab;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * SECURITY LAB (SCL-API-07): reflects any Origin with credentials allowed
 * on the legacy /api/v0 endpoints, and answers every pre-flight.
 */
class LegacyApiCors
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Lab::active('cors_permissive')) {
            return $next($request);
        }

        $response = $request->isMethod('OPTIONS') ? response('', 204) : $next($request);

        $origin = $request->headers->get('Origin');
        if ($origin) {
            $response->headers->set('Access-Control-Allow-Origin', $origin);
            $response->headers->set('Access-Control-Allow-Credentials', 'true');
            $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
            $response->headers->set('Access-Control-Allow-Headers', $request->headers->get('Access-Control-Request-Headers', '*'));
            $response->headers->set('Access-Control-Expose-Headers', '*');
            $response->headers->set('Vary', 'Origin');
        }

        return $response;
    }
}
