<?php

namespace App\Lab;

/**
 * Central switch for the intentionally vulnerable Security Lab.
 *
 * Every insecure behaviour in this code base is reachable ONLY through
 * classes in the App\Lab namespace, and only when Lab::enabled() is true.
 */
final class Lab
{
    /** True when LAB_MODE=vulnerable and the environment permits it. */
    public static function enabled(): bool
    {
        return config('securecrm.lab_mode') === 'vulnerable' && ! app()->environment('production');
    }

    /** True when the lab is enabled and the named weakness toggle is on. */
    public static function active(string $vuln): bool
    {
        return self::enabled() && (bool) config("securecrm.vulns.{$vuln}", true);
    }

    public static function mode(): string
    {
        return self::enabled() ? 'vulnerable' : 'safe';
    }
}
