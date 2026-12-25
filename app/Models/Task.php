<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\HasVisibility;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Task extends Model
{
    use Auditable, BelongsToOrganization, HasFactory, HasVisibility;

    public const PRIORITIES = ['low', 'medium', 'high', 'urgent'];
    public const STATUSES = ['pending', 'in_progress', 'completed', 'cancelled'];

    protected array $ownerColumns = ['assigned_to', 'created_by'];

    protected $fillable = [
        'assigned_to', 'taskable_type', 'taskable_id', 'title', 'description', 'priority', 'status', 'due_date',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'datetime',
            'completed_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'is_demo' => 'boolean',
        ];
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function taskable(): MorphTo
    {
        return $this->morphTo();
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Activity::class, 'subject')->where('type', 'comment')->latest();
    }

    public function isOverdue(): bool
    {
        return $this->due_date !== null && $this->due_date->isPast() && ! in_array($this->status, ['completed', 'cancelled'], true);
    }
}
