<?php

namespace App\Models\Scopes;

use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Secure baseline: restricts every query on a tenant-owned model to the
 * organization of the authenticated user. Super administrators (no
 * organization) are not restricted.
 */
class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $organizationId = Tenant::id();

        if ($organizationId !== null) {
            $builder->where($model->qualifyColumn('organization_id'), $organizationId);
        }
    }
}
