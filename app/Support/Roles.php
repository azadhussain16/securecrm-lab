<?php

namespace App\Support;

final class Roles
{
    public const SUPER_ADMIN = 'super-admin';
    public const ORG_ADMIN = 'org-admin';
    public const MANAGER = 'manager';
    public const SALES = 'sales';
    public const SUPPORT = 'support';
    public const AUDITOR = 'auditor';
    public const PENTESTER = 'pentester';

    public const LABELS = [
        self::SUPER_ADMIN => 'Super Administrator',
        self::ORG_ADMIN => 'Organization Administrator',
        self::MANAGER => 'Manager',
        self::SALES => 'Sales Executive',
        self::SUPPORT => 'Support Executive',
        self::AUDITOR => 'Read-Only Auditor',
        self::PENTESTER => 'Penetration Tester',
    ];

    /** Roles an organization administrator may assign. */
    public const ORG_ASSIGNABLE = [self::ORG_ADMIN, self::MANAGER, self::SALES, self::SUPPORT, self::AUDITOR, self::PENTESTER];

    public static function label(?string $role): string
    {
        return self::LABELS[$role] ?? ucfirst((string) $role);
    }
}
