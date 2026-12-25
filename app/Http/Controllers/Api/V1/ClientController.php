<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\ClientResource;
use App\Models\Activity;
use App\Models\Client;
use App\Models\User;
use App\Notifications\CrmNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

class ClientController extends ApiController
{
    #[OA\Get(
        path: '/api/v1/clients',
        summary: 'List clients visible to you',
        security: [['bearerAuth' => []]],
        tags: ['Clients'],
        parameters: [
            new OA\Parameter(name: 'q', in: 'query', description: 'Search company, code, email or city', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'status', in: 'query', schema: new OA\Schema(type: 'string', enum: ['prospect', 'active', 'inactive', 'churned'])),
            new OA\Parameter(name: 'tier', in: 'query', schema: new OA\Schema(type: 'string', enum: ['bronze', 'silver', 'gold', 'platinum'])),
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', maximum: 100)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Paginated clients', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Client')),
                new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta'),
            ])),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function index(Request $request)
    {
        $this->authorize('viewAny', Client::class);

        $query = Client::visibleTo($this->actor($request))->with('accountManager');
        if ($search = $request->query('q')) {
            $query->where(fn ($q) => $q->where('company_name', 'like', "%{$search}%")
                ->orWhere('client_code', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('city', 'like', "%{$search}%"));
        }
        if (in_array($request->query('status'), Client::STATUSES, true)) {
            $query->where('status', $request->query('status'));
        }
        if (in_array($request->query('tier'), Client::TIERS, true)) {
            $query->where('tier', $request->query('tier'));
        }

        return ClientResource::collection($query->orderBy('company_name')->paginate($this->perPage($request)));
    }

    #[OA\Get(
        path: '/api/v1/clients/{id}',
        summary: 'Show a client',
        security: [['bearerAuth' => []]],
        tags: ['Clients'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Client', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Client')])),
            new OA\Response(response: 403, description: 'Not assigned to you', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Not found (including other tenants)', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function show(Client $client)
    {
        $this->authorize('view', $client);

        return new ClientResource($client->load(['accountManager', 'contacts']));
    }

    #[OA\Post(
        path: '/api/v1/clients',
        summary: 'Create a client',
        security: [['bearerAuth' => []]],
        tags: ['Clients'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ClientInput')),
        responses: [
            new OA\Response(response: 201, description: 'Created', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Client')])),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ],
    )]
    #[OA\Schema(
        schema: 'ClientInput',
        required: ['company_name'],
        properties: [
            new OA\Property(property: 'company_name', type: 'string'),
            new OA\Property(property: 'industry', type: 'string'),
            new OA\Property(property: 'website', type: 'string', format: 'uri'),
            new OA\Property(property: 'email', type: 'string', format: 'email'),
            new OA\Property(property: 'phone', type: 'string'),
            new OA\Property(property: 'address', type: 'string'),
            new OA\Property(property: 'city', type: 'string'),
            new OA\Property(property: 'state', type: 'string'),
            new OA\Property(property: 'country', type: 'string'),
            new OA\Property(property: 'postcode', type: 'string'),
            new OA\Property(property: 'annual_revenue', type: 'number'),
            new OA\Property(property: 'employee_count', type: 'integer'),
            new OA\Property(property: 'status', type: 'string', enum: ['prospect', 'active', 'inactive', 'churned']),
            new OA\Property(property: 'tier', type: 'string', enum: ['bronze', 'silver', 'gold', 'platinum']),
            new OA\Property(property: 'source', type: 'string'),
            new OA\Property(property: 'account_manager_id', type: 'integer', description: 'Requires clients.transfer to assign someone other than yourself'),
            new OA\Property(property: 'tax_id', type: 'string', description: 'Administrators and managers only'),
            new OA\Property(property: 'credit_limit', type: 'number', description: 'Administrators and managers only'),
            new OA\Property(property: 'internal_notes', type: 'string', description: 'Administrators and managers only'),
            new OA\Property(property: 'organization_id', type: 'integer', description: 'Super administrators only (required for them)'),
        ],
    )]
    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Client::class);
        $actor = $this->actor($request);

        $organizationId = $actor->isSuperAdmin()
            ? (int) $request->validate(['organization_id' => ['required', 'integer', 'exists:organizations,id']])['organization_id']
            : $actor->organization_id;

        $data = $request->validate($this->rules($request, $organizationId));
        $managerId = $this->resolveAssignee($request, $data['account_manager_id'] ?? null, 'clients.transfer');

        $client = DB::transaction(function () use ($data, $organizationId, $managerId, $actor) {
            $client = new Client($this->permittedFields($actor, $data));
            $client->organization_id = $organizationId;
            $client->account_manager_id = $managerId;
            $client->client_code = $this->nextClientCode($organizationId);
            $client->created_by = $actor->id;
            $client->save();

            return $client;
        });

        Activity::record($client, 'system', 'Client created via API.');

        return (new ClientResource($client->load('accountManager')))->response()->setStatusCode(201);
    }

    #[OA\Put(
        path: '/api/v1/clients/{id}',
        summary: 'Update a client',
        security: [['bearerAuth' => []]],
        tags: ['Clients'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ClientInput')),
        responses: [
            new OA\Response(response: 200, description: 'Updated', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Client')])),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ],
    )]
    public function update(Request $request, Client $client)
    {
        $this->authorize('update', $client);
        $actor = $this->actor($request);

        $data = $request->validate($this->rules($request, $client->organization_id, true));

        // Changing ownership is a separate, privileged action.
        if (array_key_exists('account_manager_id', $data) && (int) $data['account_manager_id'] !== (int) $client->account_manager_id) {
            $this->authorize('transfer', $client);
            $client->account_manager_id = $data['account_manager_id'];
            $newManager = User::find($data['account_manager_id']);
            $newManager?->notify(new CrmNotification('Client assigned to you', "{$client->company_name} was assigned to you by {$actor->name}.", route('clients.show', $client), 'bi-building'));
            Activity::record($client, 'status_change', 'Account manager changed to '.($newManager?->name ?? 'nobody').' via API.');
        }

        $client->fill($this->permittedFields($actor, $data))->save();

        return new ClientResource($client->fresh('accountManager'));
    }

    #[OA\Delete(
        path: '/api/v1/clients/{id}',
        summary: 'Archive (soft delete) a client',
        security: [['bearerAuth' => []]],
        tags: ['Clients'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Archived'),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function destroy(Client $client): JsonResponse
    {
        $this->authorize('delete', $client);
        $client->delete();

        return response()->json(['message' => 'Client archived.']);
    }

    protected function rules(Request $request, ?int $organizationId, bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return [
            'company_name' => [$req, 'string', 'max:200'],
            'industry' => ['sometimes', 'nullable', 'string', 'max:100'],
            'website' => ['sometimes', 'nullable', 'url', 'max:200'],
            'email' => ['sometimes', 'nullable', 'email', 'max:150'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'address' => ['sometimes', 'nullable', 'string', 'max:200'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'state' => ['sometimes', 'nullable', 'string', 'max:100'],
            'country' => ['sometimes', 'nullable', 'string', 'max:100'],
            'postcode' => ['sometimes', 'nullable', 'string', 'max:20'],
            'annual_revenue' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999999999'],
            'employee_count' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:10000000'],
            'status' => ['sometimes', Rule::in(Client::STATUSES)],
            'tier' => ['sometimes', Rule::in(Client::TIERS)],
            'source' => ['sometimes', 'nullable', 'string', 'max:50'],
            'account_manager_id' => ['sometimes', 'nullable', 'integer', $this->activeMember($organizationId)],
            'tax_id' => ['sometimes', 'nullable', 'string', 'max:50'],
            'credit_limit' => ['sometimes', 'numeric', 'min:0', 'max:100000000'],
            'internal_notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }

    /** Financial / internal fields are restricted to administrators and managers. */
    protected function permittedFields(User $actor, array $data): array
    {
        $fields = collect($data)->except(['account_manager_id', 'organization_id']);

        if (! ($actor->seesWholeOrganization() || $actor->isManager())) {
            $fields = $fields->except(['tax_id', 'credit_limit', 'internal_notes']);
        }

        return $fields->all();
    }

    protected function nextClientCode(int $organizationId): string
    {
        $last = Client::acrossTenants()->withTrashed()->where('organization_id', $organizationId)
            ->where('client_code', 'like', 'CL-%')->lockForUpdate()->orderByDesc('id')->value('client_code');
        $number = $last ? ((int) substr($last, 3)) + 1 : 1;

        do {
            $code = 'CL-'.str_pad((string) $number++, 5, '0', STR_PAD_LEFT);
        } while (Client::acrossTenants()->withTrashed()->where('organization_id', $organizationId)->where('client_code', $code)->exists());

        return $code;
    }
}
