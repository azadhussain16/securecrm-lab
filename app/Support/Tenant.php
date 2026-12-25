<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;

/**
 * Resolves the organization the current request is operating in.
 *
 * Reads the authenticated user's organization_id without triggering model
 * scopes, so it is safe to call from inside a global scope.
 */
class Tenant
{
    protected static ?int $override = null;

    protected static bool $bypass = false;

    public static function id(): ?int
    {
        if (static::$bypass) {
            return null;
        }

        if (static::$override !== null) {
            return static::$override;
        }

        foreach (['web', 'sanctum'] as $guard) {
            if (! Auth::guard($guard)->hasUser()) {
                continue;
            }
            $user = Auth::guard($guard)->user();

            return $user?->organization_id;
        }

        return null;
    }

    /** Run a callback scoped to a specific organization (seeders, jobs). */
    public static function as(?int $organizationId, callable $callback): mixed
    {
        $previous = static::$override;
        static::$override = $organizationId;
        try {
            return $callback();
        } finally {
            static::$override = $previous;
        }
    }

    /** Run a callback with tenant isolation disabled (system tasks only). */
    public static function bypass(callable $callback): mixed
    {
        $previous = static::$bypass;
        static::$bypass = true;
        try {
            return $callback();
        } finally {
            static::$bypass = $previous;
        }
    }
}
