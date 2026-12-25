<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class DocumentPolicy extends TenantRecordPolicy
{
    protected string $prefix = 'documents';

    public function create(User $user): bool
    {
        return $user->can('documents.upload');
    }

    public function update(User $user, Model $document): bool
    {
        return $user->can('documents.upload') && $document->isVisibleTo($user)
            && ($document->owner_id === $user->id || $user->seesWholeOrganization() || $user->isManager());
    }

    public function download(User $user, Document $document): bool
    {
        return $this->view($user, $document);
    }
}
