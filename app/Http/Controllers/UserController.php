<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Team;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\PasswordRules;
use App\Support\Roles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', User::class);
        $actor = $request->user();

        $query = User::query()->with(['roles', 'organization', 'teams']);

        // Tenant isolation for users is explicit (users are not globally scoped).
        if (! $actor->isSuperAdmin()) {
            $query->inOrganization($actor->organization_id);
        } elseif ($org = $request->query('organization_id')) {
            $query->where('organization_id', $org);
        }

        if ($search = $request->query('q')) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")->orWhere('job_title', 'like', "%{$search}%"));
        }
        if ($role = $request->query('role')) {
            $query->role($role);
        }
        if ($request->filled('active')) {
            $query->where('is_active', $request->boolean('active'));
        }

        $users = $this->applySort($query, $request, ['name', 'email', 'last_login_at', 'created_at'], 'name', 'asc')
            ->paginate(15)->withPath(route('users.index'))->withQueryString();

        if ($request->ajax()) {
            return view('users._table', compact('users'));
        }

        return view('users.index', [
            'users' => $users,
            'roles' => $this->assignableRoles($actor),
            'organizations' => $actor->isSuperAdmin() ? Organization::orderBy('name')->get(['id', 'name']) : collect(),
            'teams' => Team::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Request $request, User $user)
    {
        $this->authorize('view', $user);

        $user->load(['roles', 'organization', 'teams']);
        $recentActivity = \App\Models\AuditLog::where('user_id', $user->id)->latest('created_at')->limit(15)->get();

        return view('users.show', [
            'user' => $user,
            'recentActivity' => $recentActivity,
            'roles' => $this->assignableRoles($request->user()),
            'teams' => Team::orderBy('name')->get(['id', 'name']),
            'stats' => [
                'clients' => $user->assignedClients()->count(),
                'leads' => $user->assignedLeads()->count(),
                'tasks' => $user->tasks()->whereNotIn('status', ['completed', 'cancelled'])->count(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('create', User::class);
        $actor = $request->user();

        $data = $request->validate($this->rules($request) + [
            'password' => PasswordRules::strong(),
        ]);
        $this->authorize('assignRole', [User::class, $data['role']]);

        $organizationId = $actor->isSuperAdmin() ? ($data['organization_id'] ?? null) : $actor->organization_id;
        if ($data['role'] !== Roles::SUPER_ADMIN && ! $organizationId) {
            return response()->json(['message' => 'An organization is required.', 'errors' => ['organization_id' => ['An organization is required for this role.']]], 422);
        }

        if ($organizationId) {
            $org = Organization::findOrFail($organizationId);
            if ($org->users()->count() >= $org->max_users) {
                return response()->json(['message' => "{$org->name} has reached its seat limit of {$org->max_users} users."], 422);
            }
        }

        $user = DB::transaction(function () use ($data, $organizationId) {
            $user = new User($data);
            $user->organization_id = $data['role'] === Roles::SUPER_ADMIN ? null : $organizationId;
            $user->password_changed_at = now();
            $user->save();
            $user->syncRoles([$data['role']]);
            $user->teams()->sync($this->tenantTeams($data['teams'] ?? [], $user->organization_id));

            return $user;
        });

        return $this->respond($request, "User {$user->name} created.");
    }

    public function update(Request $request, User $user)
    {
        $this->authorize('update', $user);

        $data = $request->validate($this->rules($request, $user) + [
            'password' => array_merge(['nullable'], array_slice(PasswordRules::strong(), 1)),
        ]);
        $this->authorize('assignRole', [User::class, $data['role']]);

        if ($user->id === $request->user()->id && $data['role'] !== $user->primaryRole()) {
            return response()->json(['message' => 'You cannot change your own role.'], 422);
        }

        DB::transaction(function () use ($user, $data) {
            $user->fill(collect($data)->except(['password', 'role', 'teams', 'organization_id'])->all());
            if (! empty($data['password'])) {
                $user->password = $data['password'];
                $user->password_changed_at = now();
            }
            $user->save();

            if ($user->primaryRole() !== $data['role']) {
                AuditLogger::event('role_changed', "Role of {$user->email} changed from {$user->primaryRole()} to {$data['role']}");
                $user->syncRoles([$data['role']]);
            }
            $user->teams()->sync($this->tenantTeams($data['teams'] ?? [], $user->organization_id));
        });

        return $this->respond($request, 'User updated.');
    }

    public function toggle(Request $request, User $user)
    {
        $this->authorize('delete', $user);

        $user->is_active = ! $user->is_active;
        $user->save();

        if (! $user->is_active) {
            // Terminate active sessions and API tokens of a deactivated user.
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->tokens()->delete();
        }

        return $this->respond($request, $user->is_active ? 'User activated.' : 'User deactivated and signed out.');
    }

    public function destroy(Request $request, User $user)
    {
        $this->authorize('delete', $user);

        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->tokens()->delete();
        $user->delete();

        return $this->respond($request, 'User deleted.', route('users.index'));
    }

    protected function rules(Request $request, ?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'role' => ['required', Rule::in(array_keys(Roles::LABELS))],
            'organization_id' => ['nullable', 'integer', 'exists:organizations,id'],
            'is_active' => ['sometimes', 'boolean'],
            'teams' => ['nullable', 'array'],
            'teams.*' => ['integer'],
        ];
    }

    protected function assignableRoles(User $actor): array
    {
        $roles = $actor->isSuperAdmin() ? array_keys(Roles::LABELS) : Roles::ORG_ASSIGNABLE;

        return array_intersect_key(Roles::LABELS, array_flip($roles));
    }

    /** Only allow teams that belong to the user's organization. */
    protected function tenantTeams(array $teamIds, ?int $organizationId): array
    {
        if (! $organizationId) {
            return [];
        }

        return Team::acrossTenants()->where('organization_id', $organizationId)->whereIn('id', $teamIds)->pluck('id')->all();
    }
}
