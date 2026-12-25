<?php

namespace App\Services;

use App\Support\Roles;

/**
 * Single source of truth for the predictable seeded demo accounts.
 * Used by the seeders, the login page and the documentation.
 */
class DemoAccounts
{
    /** Organizations that receive a full set of role accounts. */
    public const ORGANIZATIONS = [
        'acme' => 'Acme Corporation',
        'globex' => 'Globex Industries',
        'initech' => 'Initech Solutions',
    ];

    public const ROLE_PREFIXES = [
        Roles::ORG_ADMIN => 'admin',
        Roles::MANAGER => 'manager',
        Roles::SALES => 'sales',
        Roles::SUPPORT => 'support',
        Roles::AUDITOR => 'auditor',
        Roles::PENTESTER => 'tester',
    ];

    public const SUPER_ADMIN_EMAIL = 'superadmin@securecrm.test';

    public static function password(): string
    {
        return (string) config('securecrm.demo_password');
    }

    /** @return array<int, array{email:string, role:string, organization:?string}> */
    public static function all(): array
    {
        $accounts = [['email' => self::SUPER_ADMIN_EMAIL, 'role' => Roles::SUPER_ADMIN, 'organization' => null]];

        foreach (self::ORGANIZATIONS as $slug => $name) {
            foreach (self::ROLE_PREFIXES as $role => $prefix) {
                $accounts[] = ['email' => "{$prefix}@{$slug}.test", 'role' => $role, 'organization' => $name];
            }
        }

        return $accounts;
    }

    public static function forLoginPage(): array
    {
        if (! config('securecrm.show_demo_accounts')) {
            return [];
        }

        return array_values(array_filter(self::all(), fn ($a) => $a['organization'] === null || str_ends_with($a['email'], '@acme.test') || str_starts_with($a['email'], 'admin@')));
    }
}
