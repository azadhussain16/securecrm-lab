<?php

namespace App\Policies;

use App\Models\Organization;
use App\Models\User;

/**
 * organizations.manage is held by super administrators only (Gate::before
 * grants them everything); organization users may view / update their own.
 */
class OrganizationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('organizations.manage');
    }

    public function view(User $user, Organization $organization): bool
    {
        return $user->can('organizations.manage')
            || ($user->can('organizations.view-own') && $user->organization_id === $organization->id);
    }

    public function create(User $user): bool
    {
        return $user->can('organizations.manage');
    }

    public function update(User $user, Organization $organization): bool
    {
        return $user->can('organizations.manage')
            || ($user->can('organizations.update-own') && $user->organization_id === $organization->id);
    }

    public function delete(User $user, Organization $organization): bool
    {
        return $user->can('organizations.manage');
    }
}
