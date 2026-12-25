<?php

namespace App\Support;

/**
 * Permission catalogue and the secure-baseline role → permission matrix.
 */
final class Permissions
{
    public const ALL = [
        'organizations.manage', 'organizations.view-own', 'organizations.update-own',
        'users.view', 'users.manage',
        'teams.view', 'teams.manage',
        'clients.view', 'clients.create', 'clients.update', 'clients.delete', 'clients.transfer',
        'notes.create',
        'leads.view', 'leads.create', 'leads.update', 'leads.delete', 'leads.assign', 'leads.convert',
        'opportunities.view', 'opportunities.create', 'opportunities.update', 'opportunities.delete', 'opportunities.approve',
        'tickets.view', 'tickets.create', 'tickets.update',
        'tasks.view', 'tasks.create', 'tasks.update', 'tasks.delete', 'tasks.assign',
        'documents.view', 'documents.upload', 'documents.delete',
        'reports.view', 'reports.export', 'reports.organization',
        'audit.view',
        'system.settings', 'system.reset',
    ];

    public static function forRole(string $role): array
    {
        $sales = [
            'clients.view', 'clients.create', 'clients.update', 'notes.create',
            'leads.view', 'leads.create', 'leads.update', 'leads.convert',
            'opportunities.view', 'opportunities.create', 'opportunities.update',
            'tasks.view', 'tasks.create', 'tasks.update',
            'documents.view', 'documents.upload', 'reports.view',
        ];

        return match ($role) {
            Roles::SUPER_ADMIN => self::ALL,
            Roles::ORG_ADMIN => array_values(array_diff(self::ALL, ['organizations.manage', 'system.settings', 'system.reset'])),
            Roles::MANAGER => array_merge($sales, [
                'users.view', 'teams.view', 'leads.delete', 'leads.assign', 'opportunities.approve', 'opportunities.delete',
                'tickets.view', 'tasks.delete', 'tasks.assign', 'documents.delete', 'reports.export',
            ]),
            Roles::SALES => $sales,
            Roles::SUPPORT => [
                'clients.view', 'notes.create', 'tickets.view', 'tickets.create', 'tickets.update',
                'tasks.view', 'tasks.create', 'tasks.update', 'documents.view', 'documents.upload',
            ],
            Roles::AUDITOR => [
                'organizations.view-own', 'users.view', 'teams.view', 'clients.view', 'leads.view', 'opportunities.view',
                'tickets.view', 'tasks.view', 'documents.view', 'reports.view', 'reports.organization', 'audit.view',
            ],
            Roles::PENTESTER => array_merge($sales, ['tickets.view']),
            default => [],
        };
    }
}
