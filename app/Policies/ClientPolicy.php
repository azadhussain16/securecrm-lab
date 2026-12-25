<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

class ClientPolicy extends TenantRecordPolicy
{
    protected string $prefix = 'clients';

    /** Reassigning the account manager is an administrative action. */
    public function transfer(User $user, Client $client): bool
    {
        return $user->can('clients.transfer') && $client->isVisibleTo($user);
    }

    public function addNote(User $user, Client $client): bool
    {
        return $user->can('notes.create') && $client->isVisibleTo($user);
    }
}
