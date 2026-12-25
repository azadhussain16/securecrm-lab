<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Roles;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * Users are deliberately NOT tenant-scoped through a global scope: the auth
 * guard resolves users before a tenant is known. Controllers and policies
 * restrict user queries to the current organization explicitly.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'job_title', 'bio', 'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected ?array $visibleUserIdsCache = null;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_demo' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'team_members')->withPivot('role')->withTimestamps();
    }

    public function managedTeams(): HasMany
    {
        return $this->hasMany(Team::class, 'manager_id');
    }

    public function assignedClients(): HasMany
    {
        return $this->hasMany(Client::class, 'account_manager_id');
    }

    public function assignedLeads(): HasMany
    {
        return $this->hasMany(Lead::class, 'assigned_to');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assigned_to');
    }

    public function scopeInOrganization($query, ?int $organizationId)
    {
        return $query->where('organization_id', $organizationId);
    }

    public function primaryRole(): ?string
    {
        return $this->getRoleNames()->first();
    }

    public function roleLabel(): string
    {
        return Roles::label($this->primaryRole());
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Roles::SUPER_ADMIN);
    }

    public function isOrgAdmin(): bool
    {
        return $this->hasRole(Roles::ORG_ADMIN);
    }

    public function isManager(): bool
    {
        return $this->hasRole(Roles::MANAGER);
    }

    public function isAuditor(): bool
    {
        return $this->hasRole(Roles::AUDITOR);
    }

    public function seesWholeOrganization(): bool
    {
        return $this->hasAnyRole([Roles::SUPER_ADMIN, Roles::ORG_ADMIN, Roles::AUDITOR]);
    }

    /** IDs of users whose records this user may see (self, plus members of managed teams). */
    public function visibleUserIds(): array
    {
        if ($this->visibleUserIdsCache !== null) {
            return $this->visibleUserIdsCache;
        }

        $ids = [$this->id];

        if ($this->isManager()) {
            $teamIds = Team::acrossTenants()->where('manager_id', $this->id)->pluck('id');
            $ids = array_merge($ids, TeamMember::whereIn('team_id', $teamIds)->pluck('user_id')->all());
        }

        return $this->visibleUserIdsCache = array_values(array_unique(array_map('intval', $ids)));
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name));

        return strtoupper(mb_substr($parts[0] ?? '', 0, 1).mb_substr($parts[1] ?? '', 0, 1));
    }
}
