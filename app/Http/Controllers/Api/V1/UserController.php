<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\UserResource;
use App\Models\Organization;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\PasswordRules;
use App\Support\Roles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

class UserController extends ApiController
{
    #[OA\Get(
        path: '/api/v1/users',
        summary: 'List users in your organization',
        security: [['bearerAuth' => []]],
        tags: ['Users'],
        parameters: [
            new OA\Parameter(name: 'q', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'role', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', maximum: 100)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Paginated users', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/User')),
                new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta'),
            ])),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function index(Request $request)
    {
        $this->authorize('viewAny', User::class);
        $actor = $this->actor($request);

        $query = User::query()->with(['roles', 'organization']);
        if (! $actor->isSuperAdmin()) {
            $query->inOrganization($actor->organization_id);
        } elseif ($request->filled('organization_id')) {
            $query->where('organization_id', (int) $request->query('organization_id'));
        }
        if ($search = $request->query('q')) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
        }
        if (($role = $request->query('role')) && array_key_exists($role, Roles::LABELS)) {
            $query->role($role);
        }

        return UserResource::collection($query->orderBy('name')->paginate($this->perPage($request)));
    }

    #[OA\Get(
        path: '/api/v1/users/{id}',
        summary: 'Show a user',
        security: [['bearerAuth' => []]],
        tags: ['Users'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'User', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/User')])),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function show(Request $request, User $user)
    {
        $this->ensureSameTenant($request, $user);
        $this->authorize('view', $user);

        return new UserResource($user->load(['roles', 'organization', 'teams']));
    }

    #[OA\Post(
        path: '/api/v1/users',
        summary: 'Create a user (users.manage)',
        security: [['bearerAuth' => []]],
        tags: ['Users'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['name', 'email', 'password', 'password_confirmation', 'role'],
            properties: [
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'email', type: 'string', format: 'email'),
                new OA\Property(property: 'password', type: 'string', format: 'password'),
                new OA\Property(property: 'password_confirmation', type: 'string', format: 'password'),
                new OA\Property(property: 'role', type: 'string', enum: ['org-admin', 'manager', 'sales', 'support', 'auditor', 'pentester']),
                new OA\Property(property: 'phone', type: 'string'),
                new OA\Property(property: 'job_title', type: 'string'),
                new OA\Property(property: 'organization_id', type: 'integer', description: 'Super administrators only'),
            ],
        )),
        responses: [
            new OA\Response(response: 201, description: 'Created', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/User')])),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ],
    )]
    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', User::class);
        $actor = $this->actor($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => PasswordRules::strong(),
            'phone' => ['nullable', 'string', 'max:50'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'role' => ['required', Rule::in(array_keys(Roles::LABELS))],
            'organization_id' => ['nullable', 'integer', 'exists:organizations,id'],
        ]);
        $this->authorize('assignRole', [User::class, $data['role']]);

        // Tenant is taken from the actor; only super administrators may choose.
        $organizationId = $actor->isSuperAdmin() ? ($data['organization_id'] ?? null) : $actor->organization_id;
        if ($data['role'] === Roles::SUPER_ADMIN) {
            $organizationId = null;
        } elseif (! $organizationId) {
            return response()->json(['message' => 'An organization is required.', 'errors' => ['organization_id' => ['An organization is required for this role.']]], 422);
        }

        if ($organizationId) {
            $org = Organization::findOrFail($organizationId);
            if ($org->users()->count() >= $org->max_users) {
                return response()->json(['message' => "The organization has reached its seat limit of {$org->max_users} users."], 422);
            }
        }

        $user = DB::transaction(function () use ($data, $organizationId) {
            $user = new User([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'phone' => $data['phone'] ?? null,
                'job_title' => $data['job_title'] ?? null,
            ]);
            $user->organization_id = $organizationId;
            $user->password_changed_at = now();
            $user->save();
            $user->syncRoles([$data['role']]);

            return $user;
        });

        return (new UserResource($user->load(['roles', 'organization'])))->response()->setStatusCode(201);
    }

    #[OA\Put(
        path: '/api/v1/users/{id}',
        summary: 'Update a user (users.manage)',
        security: [['bearerAuth' => []]],
        tags: ['Users'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(content: new OA\JsonContent(properties: [
            new OA\Property(property: 'name', type: 'string'),
            new OA\Property(property: 'email', type: 'string', format: 'email'),
            new OA\Property(property: 'phone', type: 'string'),
            new OA\Property(property: 'job_title', type: 'string'),
            new OA\Property(property: 'role', type: 'string'),
            new OA\Property(property: 'is_active', type: 'boolean'),
        ])),
        responses: [
            new OA\Response(response: 200, description: 'Updated', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/User')])),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ],
    )]
    public function update(Request $request, User $user)
    {
        $this->ensureSameTenant($request, $user);
        $this->authorize('update', $user);
        $actor = $this->actor($request);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'email' => ['sometimes', 'required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'job_title' => ['sometimes', 'nullable', 'string', 'max:120'],
            'role' => ['sometimes', 'required', Rule::in(array_keys(Roles::LABELS))],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (isset($data['role'])) {
            $this->authorize('assignRole', [User::class, $data['role']]);
            abort_if($user->id === $actor->id && $data['role'] !== $user->primaryRole(), 422, 'You cannot change your own role.');
        }
        abort_if($user->id === $actor->id && array_key_exists('is_active', $data) && ! $data['is_active'], 422, 'You cannot deactivate your own account.');

        DB::transaction(function () use ($user, $data) {
            $user->fill(collect($data)->only(['name', 'email', 'phone', 'job_title', 'is_active'])->all())->save();

            if (isset($data['role']) && $user->primaryRole() !== $data['role']) {
                AuditLogger::event('role_changed', "Role of {$user->email} changed from {$user->primaryRole()} to {$data['role']} (API)");
                $user->syncRoles([$data['role']]);
            }
            if (array_key_exists('is_active', $data) && ! $data['is_active']) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
                $user->tokens()->delete();
            }
        });

        return new UserResource($user->fresh(['roles', 'organization']));
    }

    #[OA\Delete(
        path: '/api/v1/users/{id}',
        summary: 'Delete a user (users.manage)',
        security: [['bearerAuth' => []]],
        tags: ['Users'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Deleted'),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->ensureSameTenant($request, $user);
        $this->authorize('delete', $user);

        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->tokens()->delete();
        $user->delete();

        return response()->json(['message' => 'User deleted.']);
    }

    /** Users of other tenants are reported as "not found" rather than "forbidden". */
    protected function ensureSameTenant(Request $request, User $user): void
    {
        $actor = $this->actor($request);
        abort_unless($actor->isSuperAdmin() || ($actor->organization_id !== null && $actor->organization_id === $user->organization_id), 404, 'Record not found.');
    }
}
