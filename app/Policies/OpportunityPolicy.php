<?php

namespace App\Policies;

use App\Models\Opportunity;
use App\Models\User;

class OpportunityPolicy extends TenantRecordPolicy
{
    protected string $prefix = 'opportunities';

    /** Approvers may not approve their own discounted deals. */
    public function approve(User $user, Opportunity $opportunity): bool
    {
        return $user->can('opportunities.approve')
            && $opportunity->isVisibleTo($user)
            && $opportunity->owner_id !== $user->id;
    }
}
