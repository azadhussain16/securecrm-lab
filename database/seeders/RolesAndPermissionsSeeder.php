<?php

namespace Database\Seeders;

use App\Support\Permissions;
use App\Support\Roles;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates the permission catalogue and the secure-baseline role matrix.
 * Idempotent: safe to run repeatedly.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Permissions::ALL as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach (array_keys(Roles::LABELS) as $roleName) {
            Role::findOrCreate($roleName, 'web')->syncPermissions(Permissions::forRole($roleName));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command?->info('Roles and permissions seeded: '.count(Roles::LABELS).' roles, '.count(Permissions::ALL).' permissions.');
    }
}
