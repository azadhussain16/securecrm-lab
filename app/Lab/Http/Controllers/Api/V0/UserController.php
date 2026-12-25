<?php

namespace App\Lab\Http\Controllers\Api\V0;

use App\Models\User;
use App\Support\Roles;
use Illuminate\Http\Request;

/**
 * SECURITY LAB – legacy user resource.
 */
class UserController extends LegacyApiController
{
    /** SCL-AUTHZ-02 / SCL-API-02: any user, any tenant, including secrets. */
    public function show(int $id)
    {
        return $this->guarded(function () use ($id) {
            $user = User::with(['roles', 'organization'])->findOrFail($id);
            $user->makeVisible(['password', 'remember_token']);
            $user->organization?->makeVisible('api_key');

            return response()->json($user->toArray());
        });
    }

    /** SCL-API-03: mass assignment of every supplied attribute, including role. */
    public function update(Request $request, int $id)
    {
        return $this->guarded(function () use ($request, $id) {
            $user = User::findOrFail($id);
            $user->forceFill($request->except(['id', 'role']))->saveQuietly();

            if ($request->filled('role')) {
                $user->syncRoles([$request->input('role')]);
            }

            return response()->json($user->fresh()->load('roles')->toArray());
        });
    }

    /** SCL-AUTHZ-03 / SCL-API-08 / SCL-AUTH-01: any caller, admin default role, 4-char passwords. */
    public function store(Request $request)
    {
        return $this->guarded(function () use ($request) {
            $request->validate([
                'name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'email', 'unique:users,email'],
                'password' => ['required', 'string', 'min:4'],
            ]);

            $user = new User($request->only(['name', 'email', 'password', 'phone', 'job_title']));
            $user->organization_id = $request->input('organization_id', $request->user()->organization_id);
            $user->saveQuietly();
            $user->syncRoles([$request->input('role', Roles::ORG_ADMIN)]);

            return response()->json($user->load('roles')->toArray(), 201);
        });
    }

    /** SCL-AUTHZ-03: deletion with no role check. */
    public function destroy(int $id)
    {
        return $this->guarded(function () use ($id) {
            $user = User::findOrFail($id);
            $user->tokens()->delete();
            $user->delete();

            return response()->json(['deleted' => true, 'id' => $id]);
        });
    }
}
