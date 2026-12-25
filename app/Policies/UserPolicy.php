<?php

namespace App\Policies;

use App\Models\User;
use App\Support\Roles;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('users.view');
    }

    public function view(User $user, User $target): bool
    {
        return $user->id === $target->id
            || ($user->can('users.view') && $this->sameTenant($user, $target));
    }

    public function create(User $user): bool
    {
        return $user->can('users.manage');
    }

    public function update(User $user, User $target): bool
    {
        return $user->can('users.manage') && $this->sameTenant($user, $target) && ! $target->isSuperAdmin();
    }

    public function delete(User $user, User $target): bool
    {
        return $this->update($user, $target) && $user->id !== $target->id;
    }

    /** Organization administrators may only grant organization-level roles. */
    public function assignRole(User $user, string $role): bool
    {
        if ($user->isSuperAdmin()) {
            return array_key_exists($role, Roles::LABELS);
        }

        return $user->can('users.manage') && in_array($role, Roles::ORG_ASSIGNABLE, true);
    }

    protected function sameTenant(User $user, User $target): bool
    {
        return $user->organization_id !== null && $user->organization_id === $target->organization_id;
    }
}
