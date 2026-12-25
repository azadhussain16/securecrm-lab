<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\HasVisibility;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contact extends Model
{
    use Auditable, BelongsToOrganization, HasFactory, HasVisibility;

    protected array $ownerColumns = [];

    protected $fillable = [
        'client_id', 'first_name', 'last_name', 'email', 'phone', 'mobile', 'job_title', 'is_primary',
        'date_of_birth', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'date_of_birth' => 'date',
            'is_demo' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** Contacts inherit visibility from their client. */
    protected function extendVisibility(Builder $query, array $userIds, User $user): void
    {
        $query->orWhereHas('client', fn (Builder $c) => $c->visibleTo($user));
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }
}
