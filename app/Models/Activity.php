<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\HasVisibility;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Activity extends Model
{
    use BelongsToOrganization, HasFactory, HasVisibility;

    public const TYPES = ['call', 'email', 'meeting', 'note', 'comment', 'status_change', 'system'];

    public const ICONS = [
        'call' => 'bi-telephone', 'email' => 'bi-envelope', 'meeting' => 'bi-people',
        'note' => 'bi-journal-text', 'comment' => 'bi-chat-left-text', 'status_change' => 'bi-arrow-repeat',
        'system' => 'bi-gear',
    ];

    protected array $ownerColumns = ['user_id'];

    protected $fillable = ['organization_id', 'user_id', 'subject_type', 'subject_id', 'type', 'description', 'properties', 'is_internal'];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'is_internal' => 'boolean',
            'is_demo' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function icon(): string
    {
        return self::ICONS[$this->type] ?? 'bi-circle';
    }

    /** Convenience helper used throughout the controllers. */
    public static function record(Model $subject, string $type, string $description, array $properties = [], bool $internal = false): self
    {
        return static::create([
            'organization_id' => $subject->organization_id,
            'user_id' => auth()->id(),
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'type' => $type,
            'description' => $description,
            'properties' => $properties ?: null,
            'is_internal' => $internal,
        ]);
    }
}
