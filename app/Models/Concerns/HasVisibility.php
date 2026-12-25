<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Record-level visibility for tenant-owned models (secure baseline).
 *
 * Models declare the columns that link a record to responsible users:
 *     protected array $ownerColumns = ['assigned_to'];
 *
 *  - super admin / org admin / auditor : every record in the tenant
 *  - manager                           : records owned by members of managed teams (and their own)
 *  - everyone else                     : records they own / are assigned
 */
trait HasVisibility
{
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->seesWholeOrganization()) {
            return $query;
        }

        $ids = $user->visibleUserIds();

        return $query->where(function (Builder $q) use ($ids, $user) {
            foreach ($this->ownerColumns as $column) {
                $q->orWhereIn($this->qualifyColumn($column), $ids);
            }
            $this->extendVisibility($q, $ids, $user);
        });
    }

    public function isVisibleTo(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ((int) $this->organization_id !== (int) $user->organization_id) {
            return false;
        }

        if ($user->seesWholeOrganization()) {
            return true;
        }

        $ids = $user->visibleUserIds();
        foreach ($this->ownerColumns as $column) {
            if ($this->{$column} !== null && in_array((int) $this->{$column}, $ids, true)) {
                return true;
            }
        }

        return static::query()->whereKey($this->getKey())->visibleTo($user)->exists();
    }

    /** Hook for additional visibility rules (e.g. clients visible via assigned tickets). */
    protected function extendVisibility(Builder $query, array $userIds, User $user): void
    {
        //
    }
}
