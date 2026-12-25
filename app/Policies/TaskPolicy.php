<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy extends TenantRecordPolicy
{
    protected string $prefix = 'tasks';

    public function assign(User $user): bool
    {
        return $user->can('tasks.assign');
    }
}
