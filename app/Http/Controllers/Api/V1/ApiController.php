<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

abstract class ApiController extends Controller
{
    /** Bounded page size from ?per_page= (1–100, default 15). */
    protected function perPage(Request $request): int
    {
        return max(1, min(100, (int) $request->query('per_page', 15)));
    }

    /** Rule: the referenced user must be an active member of the given organization. */
    protected function activeMember(?int $organizationId): Exists
    {
        return Rule::exists('users', 'id')->where('organization_id', $organizationId)->where('is_active', true);
    }

    /** Assigning work to someone else requires the given permission. */
    protected function resolveAssignee(Request $request, ?int $requested, string $permission, ?int $current = null): ?int
    {
        $user = $request->user();

        if ($requested === null || $requested === $current || $requested === $user->id) {
            return $requested ?? $current ?? $user->id;
        }

        abort_unless($user->can($permission), 403, 'You are not authorised to assign records to other users.');

        return $requested;
    }

    protected function actor(Request $request): User
    {
        return $request->user();
    }
}
