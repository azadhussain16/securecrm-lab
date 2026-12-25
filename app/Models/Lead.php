<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\HasVisibility;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use Auditable, BelongsToOrganization, HasFactory, HasVisibility, SoftDeletes;

    public const SOURCES = ['website', 'referral', 'trade_show', 'cold_call', 'linkedin', 'partner', 'campaign'];
    public const STATUSES = ['new', 'contacted', 'qualified', 'unqualified', 'converted', 'lost'];
    public const RATINGS = ['hot', 'warm', 'cold'];

    /** Allowed status transitions (secure baseline workflow). */
    public const TRANSITIONS = [
        'new' => ['contacted', 'unqualified', 'lost'],
        'contacted' => ['qualified', 'unqualified', 'lost'],
        'qualified' => ['converted', 'lost'],
        'unqualified' => ['contacted'],
        'lost' => ['contacted'],
        'converted' => [],
    ];

    protected array $ownerColumns = ['assigned_to'];

    protected $fillable = [
        'assigned_to', 'first_name', 'last_name', 'company_name', 'email', 'phone', 'job_title', 'source',
        'status', 'rating', 'estimated_value', 'description',
    ];

    protected function casts(): array
    {
        return [
            'estimated_value' => 'decimal:2',
            'converted_at' => 'datetime',
            'is_demo' => 'boolean',
        ];
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function convertedClient(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'converted_client_id');
    }

    public function opportunities(): HasMany
    {
        return $this->hasMany(Opportunity::class);
    }

    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'subject')->latest();
    }

    public function tasks(): MorphMany
    {
        return $this->morphMany(Task::class, 'taskable');
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function canTransitionTo(string $status): bool
    {
        return $status === $this->status || in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }
}
