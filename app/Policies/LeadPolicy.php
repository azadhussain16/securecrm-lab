<?php

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;

class LeadPolicy extends TenantRecordPolicy
{
    protected string $prefix = 'leads';

    public function assign(User $user, Lead $lead): bool
    {
        return $user->can('leads.assign') && $lead->isVisibleTo($user);
    }

    public function convert(User $user, Lead $lead): bool
    {
        return $user->can('leads.convert') && $lead->isVisibleTo($user) && $lead->status === 'qualified';
    }
}
