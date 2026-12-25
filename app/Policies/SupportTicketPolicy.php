<?php

namespace App\Policies;

use App\Models\SupportTicket;
use App\Models\User;

class SupportTicketPolicy extends TenantRecordPolicy
{
    protected string $prefix = 'tickets';

    public function addNote(User $user, SupportTicket $ticket): bool
    {
        return $user->can('tickets.update') && $ticket->isVisibleTo($user);
    }
}
