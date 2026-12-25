<?php

namespace App\Models\Concerns;

use App\Models\Organization;
use App\Models\Scopes\TenantScope;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToOrganization
{
    public static function bootBelongsToOrganization(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function ($model) {
            if (empty($model->organization_id) && Tenant::id() !== null) {
                $model->organization_id = Tenant::id();
            }
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** Explicitly bypass tenant isolation (system jobs, seeders, super admin tooling). */
    public static function acrossTenants(): Builder
    {
        return static::withoutGlobalScope(TenantScope::class);
    }
}
