<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\HasVisibility;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use Auditable, BelongsToOrganization, HasFactory, HasVisibility, SoftDeletes;

    public const STATUSES = ['prospect', 'active', 'inactive', 'churned'];
    public const TIERS = ['bronze', 'silver', 'gold', 'platinum'];

    protected array $ownerColumns = ['account_manager_id'];

    protected $fillable = [
        'account_manager_id', 'client_code', 'company_name', 'industry', 'website', 'email', 'phone',
        'address', 'city', 'state', 'country', 'postcode', 'annual_revenue', 'employee_count', 'status',
        'tier', 'source', 'tax_id', 'credit_limit', 'internal_notes',
    ];

    protected function casts(): array
    {
        return [
            'annual_revenue' => 'decimal:2',
            'credit_limit' => 'decimal:2',
            'is_demo' => 'boolean',
        ];
    }

    public function accountManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'account_manager_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    public function opportunities(): HasMany
    {
        return $this->hasMany(Opportunity::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function tasks(): MorphMany
    {
        return $this->morphMany(Task::class, 'taskable');
    }

    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'subject')->latest();
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /** Support staff also see clients whose tickets are assigned to them. */
    protected function extendVisibility(Builder $query, array $userIds, User $user): void
    {
        $query->orWhereHas('tickets', fn (Builder $t) => $t->whereIn('assigned_to', $userIds));
    }

    public function primaryContact()
    {
        return $this->contacts()->where('is_primary', true)->first();
    }
}
