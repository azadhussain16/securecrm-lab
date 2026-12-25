<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\HasVisibility;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Opportunity extends Model
{
    use Auditable, BelongsToOrganization, HasFactory, HasVisibility, SoftDeletes;

    public const STAGES = ['prospecting', 'qualification', 'proposal', 'negotiation', 'closed_won', 'closed_lost'];

    public const STAGE_PROBABILITY = [
        'prospecting' => 10, 'qualification' => 25, 'proposal' => 50,
        'negotiation' => 75, 'closed_won' => 100, 'closed_lost' => 0,
    ];

    /** Discounts above this percentage require manager approval before closing. */
    public const APPROVAL_THRESHOLD = 15;

    /** Hard ceiling on discount percentage in the secure baseline. */
    public const MAX_DISCOUNT = 40;

    protected array $ownerColumns = ['owner_id'];

    protected $fillable = [
        'client_id', 'lead_id', 'owner_id', 'name', 'amount', 'currency', 'probability', 'stage',
        'expected_close_date', 'discount_percent', 'description', 'loss_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'discount_percent' => 'decimal:2',
            'expected_close_date' => 'date',
            'closed_at' => 'datetime',
            'approved_at' => 'datetime',
            'is_demo' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'subject')->latest();
    }

    public function isClosed(): bool
    {
        return in_array($this->stage, ['closed_won', 'closed_lost'], true);
    }

    public function requiresApproval(): bool
    {
        return (float) $this->discount_percent > self::APPROVAL_THRESHOLD;
    }

    public function netAmount(): float
    {
        return round((float) $this->amount * (1 - (float) $this->discount_percent / 100), 2);
    }
}
