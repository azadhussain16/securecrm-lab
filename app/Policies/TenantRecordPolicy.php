<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Secure baseline policy for tenant-owned records: a permission check
 * combined with tenant + record-level visibility (see HasVisibility).
 */
abstract class TenantRecordPolicy
{
    /** Permission prefix, e.g. "clients". */
    protected string $prefix;

    public function viewAny(User $user): bool
    {
        return $user->can("{$this->prefix}.view");
    }

    public function view(User $user, Model $record): bool
    {
        return $user->can("{$this->prefix}.view") && $record->isVisibleTo($user);
    }

    public function create(User $user): bool
    {
        return $user->can("{$this->prefix}.create");
    }

    public function update(User $user, Model $record): bool
    {
        return $user->can("{$this->prefix}.update") && $record->isVisibleTo($user);
    }

    public function delete(User $user, Model $record): bool
    {
        return $user->can("{$this->prefix}.delete") && $record->isVisibleTo($user);
    }
}
