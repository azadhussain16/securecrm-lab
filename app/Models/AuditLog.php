<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Audit logs are append-only and scoped manually (organization_id may be null
 * for system-level events such as super administrator logins).
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'organization_id', 'user_id', 'event', 'auditable_type', 'auditable_id', 'old_values', 'new_values',
        'description', 'url', 'method', 'ip_address', 'user_agent', 'is_demo', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'is_demo' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    public function badgeClass(): string
    {
        return match ($this->event) {
            'created' => 'bg-success-subtle text-success',
            'updated' => 'bg-primary-subtle text-primary',
            'deleted' => 'bg-danger-subtle text-danger',
            'login' => 'bg-info-subtle text-info',
            'login_failed' => 'bg-warning-subtle text-warning',
            default => 'bg-secondary-subtle text-secondary',
        };
    }
}
