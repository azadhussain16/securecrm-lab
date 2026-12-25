<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\OrganizationResource;
use App\Models\Organization;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class OrganizationController extends ApiController
{
    #[OA\Get(
        path: '/api/v1/organizations',
        summary: 'List all organizations (super administrator)',
        security: [['bearerAuth' => []]],
        tags: ['Organizations'],
        parameters: [
            new OA\Parameter(name: 'q', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'status', in: 'query', schema: new OA\Schema(type: 'string', enum: ['active', 'trial', 'suspended'])),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Paginated organizations', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Organization')),
                new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta'),
            ])),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function index(Request $request)
    {
        $this->authorize('viewAny', Organization::class);

        $query = Organization::query()->withCount(['users', 'clients']);
        if ($search = $request->query('q')) {
            $query->where('name', 'like', "%{$search}%");
        }
        if (in_array($request->query('status'), ['active', 'trial', 'suspended'], true)) {
            $query->where('status', $request->query('status'));
        }

        return OrganizationResource::collection($query->orderBy('name')->paginate($this->perPage($request)));
    }

    #[OA\Get(
        path: '/api/v1/organizations/{id}',
        summary: 'Show an organization',
        security: [['bearerAuth' => []]],
        tags: ['Organizations'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Organization', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Organization')])),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function show(Request $request, Organization $organization)
    {
        // Other tenants are indistinguishable from non-existent organizations.
        abort_unless($request->user()->can('view', $organization), 404, 'Record not found.');

        return new OrganizationResource($organization->loadCount(['users', 'clients']));
    }

    #[OA\Get(
        path: '/api/v1/organization',
        summary: "The authenticated user's own organization",
        security: [['bearerAuth' => []]],
        tags: ['Organizations'],
        responses: [
            new OA\Response(response: 200, description: 'Organization', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Organization')])),
            new OA\Response(response: 404, description: 'User has no organization'),
        ],
    )]
    public function current(Request $request)
    {
        $organization = $request->user()->organization;
        abort_if(! $organization, 404, 'You are not a member of an organization.');

        return new OrganizationResource($organization->loadCount(['users', 'clients']));
    }
}
