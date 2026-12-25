<?php

namespace App\Lab\Http\Middleware;

use App\Lab\Lab;
use App\Lab\LabGuard;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Safety control (not a lab weakness): in vulnerable mode, refuse every
 * request that does not originate from a loopback or private address.
 */
class RestrictLabToPrivateNetworks
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Lab::enabled() && ! LabGuard::clientAllowed($request->server('REMOTE_ADDR'))) {
            abort(403, 'SecureCRM Lab in vulnerable mode only accepts local / private network clients.');
        }

        return $next($request);
    }
}
