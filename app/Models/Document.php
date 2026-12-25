<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\HasVisibility;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use Auditable, BelongsToOrganization, HasFactory, HasVisibility, SoftDeletes;

    public const CATEGORIES = ['contract', 'proposal', 'invoice', 'report', 'identity', 'other'];
    public const VISIBILITIES = ['private', 'team', 'organization'];

    /** Secure baseline allow-list (extension => accepted MIME types). */
    public const ALLOWED_TYPES = [
        'pdf' => ['application/pdf'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
        'csv' => ['text/csv', 'text/plain'],
        'txt' => ['text/plain'],
        'png' => ['image/png'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
    ];

    public const MAX_SIZE_KB = 5120;

    protected array $ownerColumns = ['owner_id'];

    protected $fillable = [
        'owner_id', 'documentable_type', 'documentable_id', 'category', 'title', 'original_name', 'stored_name',
        'disk', 'path', 'mime_type', 'extension', 'size', 'checksum', 'visibility', 'description',
    ];

    protected function casts(): array
    {
        return ['is_demo' => 'boolean'];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * organization : everyone in the tenant with documents.view
     * team         : the owner's team-mates
     * private      : owner (plus admins / auditors via seesWholeOrganization)
     */
    protected function extendVisibility(Builder $query, array $userIds, User $user): void
    {
        $query->orWhere($this->qualifyColumn('visibility'), 'organization');

        $teamIds = $user->teams()->pluck('teams.id');
        if ($teamIds->isNotEmpty()) {
            $mates = TeamMember::whereIn('team_id', $teamIds)->pluck('user_id');
            $query->orWhere(fn (Builder $q) => $q->where($this->qualifyColumn('visibility'), 'team')->whereIn($this->qualifyColumn('owner_id'), $mates));
        }
    }

    public function humanSize(): string
    {
        $size = (int) $this->size;
        foreach (['B', 'KB', 'MB', 'GB'] as $unit) {
            if ($size < 1024) {
                return $size.' '.$unit;
            }
            $size = round($size / 1024, 1);
        }

        return $size.' TB';
    }

    public function icon(): string
    {
        return match ($this->extension) {
            'pdf' => 'bi-file-earmark-pdf text-danger',
            'docx', 'doc' => 'bi-file-earmark-word text-primary',
            'xlsx', 'xls', 'csv' => 'bi-file-earmark-spreadsheet text-success',
            'png', 'jpg', 'jpeg', 'gif' => 'bi-file-earmark-image text-info',
            default => 'bi-file-earmark-text text-secondary',
        };
    }
}
