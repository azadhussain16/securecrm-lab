<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Storage internals (disk, path, stored_name, checksum) are never exposed.
 *
 * @mixin \App\Models\Document
 */
class DocumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'category' => $this->category,
            'description' => $this->description,
            'original_name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'extension' => $this->extension,
            'size' => (int) $this->size,
            'visibility' => $this->visibility,
            'download_count' => (int) $this->download_count,
            'owner' => UserSummary::make($this->owner),
            'related' => $this->documentable_type ? [
                'type' => strtolower(class_basename($this->documentable_type)),
                'id' => $this->documentable_id,
            ] : null,
            'download_url' => route('api.v1.documents.download', $this->id),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
