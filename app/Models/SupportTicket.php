<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\HasVisibility;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class SupportTicket extends Model
{
    use Auditable, BelongsToOrganization, HasFactory, HasVisibility;

    public const PRIORITIES = ['low', 'medium', 'high', 'urgent'];
    public const STATUSES = ['open', 'in_progress', 'waiting', 'resolved', 'closed'];
    public const CATEGORIES = ['billing', 'technical', 'account', 'onboarding', 'feature_request', 'other'];

    protected array $ownerColumns = ['assigned_to'];

    protected $fillable = [
        'client_id', 'contact_id', 'assigned_to', 'subject', 'description', 'priority', 'status', 'category',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
            'is_demo' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'subject')->latest();
    }
}
