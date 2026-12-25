<?php

namespace App\Lab;

use RuntimeException;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Deployment safeguards for vulnerable mode.
 */
final class LabGuard
{
    /**
     * Abort boot if vulnerable mode is requested in production. Called from
     * LabServiceProvider::register() so a misconfigured deployment fails closed.
     */
    public static function assertSafeEnvironment(): void
    {
        if (config('securecrm.lab_mode') === 'vulnerable' && app()->environment('production')) {
            throw new RuntimeException(
                'SecureCRM Lab: LAB_MODE=vulnerable is not permitted when APP_ENV=production. '.
                'Set LAB_MODE=safe or run the lab in an isolated local environment.'
            );
        }
    }

    /** Vulnerable routes only answer clients on loopback / private networks. */
    public static function clientAllowed(?string $ip): bool
    {
        return $ip !== null && IpUtils::checkIp($ip, config('securecrm.lab_allowed_networks', []));
    }
}
