<?php

namespace App\Http\Resources;

use App\Models\User;

/** Minimal, non-sensitive user reference embedded in other resources. */
class UserSummary
{
    public static function make(?User $user): ?array
    {
        return $user ? ['id' => $user->id, 'name' => $user->name] : null;
    }
}
