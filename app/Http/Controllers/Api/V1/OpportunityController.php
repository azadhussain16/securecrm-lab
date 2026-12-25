<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\OpportunityResource;
use App\Models\Activity;
use App\Models\Client;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

class OpportunityController extends ApiController
{
    #[OA\Get(
        path: '/api/v1/opportunities',
        summary: 'List opportunities visible to you',
        security: [['bearerAuth' => []]],
        tags: ['Opportunities'],
        parameters: [
            new OA\Parameter(name: 'q', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'stage', in: 'query', schema: new OA\Schema(type: 'string', enum: ['prospecting', 'qualification', 'proposal', 'negotiation', 'closed_won', 'closed_lost'])),
            new OA\Parameter(name: 'client_id', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Paginated opportunities', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Opportunity')),
                new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta'),
            ])),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function index(Request $request)
    {
        $this->authorize('viewAny', Opportunity::class);

        $query = Opportunity::visibleTo($this->actor($request))->with(['client', 'owner', 'approver']);
        if ($search = $request->query('q')) {
            $query->where('name', 'like', "%{$search}%");
        }
        if (in_array($request->query('stage'), Opportunity::STAGES, true)) {
            $query->where('stage', $request->query('stage'));
        }
        if ($request->filled('client_id')) {
            $query->where('client_id', (int) $request->query('client_id'));
        }

        return OpportunityResource::collection($query->latest()->paginate($this->perPage($request)));
    }

    #[OA\Get(
        path: '/api/v1/opportunities/{id}',
        summary: 'Show an opportunity',
        security: [['bearerAuth' => []]],
        tags: ['Opportunities'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Opportunity', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Opportunity')])),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function show(Opportunity $opportunity)
    {
        $this->authorize('view', $opportunity);

        return new OpportunityResource($opportunity->load(['client', 'owner', 'approver']));
    }

    #[OA\Post(
        path: '/api/v1/opportunities',
        summary: 'Create an opportunity',
        security: [['bearerAuth' => []]],
        tags: ['Opportunities'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/OpportunityInput')),
        responses: [
            new OA\Response(response: 201, description: 'Created', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Opportunity')])),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Validation / business rule error', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ],
    )]
    #[OA\Schema(
        schema: 'OpportunityInput',
        required: ['name', 'amount'],
        properties: [
            new OA\Property(property: 'name', type: 'string'),
            new OA\Property(property: 'client_id', type: 'integer'),
            new OA\Property(property: 'lead_id', type: 'integer'),
            new OA\Property(property: 'amount', type: 'number', minimum: 0, maximum: 100000000),
            new OA\Property(property: 'currency', type: 'string', example: 'AUD'),
            new OA\Property(property: 'discount_percent', type: 'number', minimum: 0, maximum: 40, description: 'Discounts above 15% require manager approval before closing'),
            new OA\Property(property: 'stage', type: 'string'),
            new OA\Property(property: 'expected_close_date', type: 'string', format: 'date'),
            new OA\Property(property: 'description', type: 'string'),
            new OA\Property(property: 'loss_reason', type: 'string', description: 'Required when stage is closed_lost'),
            new OA\Property(property: 'owner_id', type: 'integer', description: 'Requires opportunities.approve for users other than yourself'),
        ],
    )]
    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Opportunity::class);
        $actor = $this->actor($request);
        abort_if(! $actor->organization_id, 422, 'Opportunities must belong to an organization.');

        $data = $request->validate($this->rules($actor->organization_id));
        $this->ensureRelatedVisible($actor, $data);
        abort_if(in_array($data['stage'] ?? 'prospecting', ['closed_won', 'closed_lost'], true), 422, 'New opportunities cannot be created in a closed stage.');

        $opportunity = new Opportunity(collect($data)->except('owner_id')->all());
        $opportunity->owner_id = $this->resolveAssignee($request, $data['owner_id'] ?? null, 'opportunities.approve');
        $opportunity->probability = Opportunity::STAGE_PROBABILITY[$opportunity->stage ?? 'prospecting'];
        $opportunity->created_by = $actor->id;
        $opportunity->forceFill(['approval_status' => $opportunity->requiresApproval() ? 'pending' : 'not_required']);
        $opportunity->save();

        Activity::record($opportunity, 'system', 'Opportunity created via API.');

        return (new OpportunityResource($opportunity->load(['client', 'owner'])))->response()->setStatusCode(201);
    }

    #[OA\Put(
        path: '/api/v1/opportunities/{id}',
        summary: 'Update an opportunity (stage, value and discount rules enforced)',
        security: [['bearerAuth' => []]],
        tags: ['Opportunities'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/OpportunityInput')),
        responses: [
            new OA\Response(response: 200, description: 'Updated', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Opportunity')])),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Validation / workflow error', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ],
    )]
    public function update(Request $request, Opportunity $opportunity)
    {
        $this->authorize('update', $opportunity);
        $actor = $this->actor($request);

        $data = $request->validate($this->rules($opportunity->organization_id, true));
        $this->ensureRelatedVisible($actor, $data);

        // Closed deals are final, except for organization administrators.
        abort_if($opportunity->isClosed() && ! ($actor->isOrgAdmin() || $actor->isSuperAdmin()), 422, 'Closed opportunities can only be changed by an administrator.');

        if (array_key_exists('owner_id', $data) && (int) $data['owner_id'] !== (int) $opportunity->owner_id) {
            abort_unless($actor->can('opportunities.approve'), 403, 'You are not authorised to reassign opportunities.');
            $opportunity->owner_id = $data['owner_id'];
        }

        $oldStage = $opportunity->stage;
        $commercialChange = (isset($data['amount']) && (float) $data['amount'] !== (float) $opportunity->amount)
            || (isset($data['discount_percent']) && (float) $data['discount_percent'] !== (float) $opportunity->discount_percent);

        $opportunity->fill(collect($data)->except('owner_id')->all());

        // Any change to value or discount invalidates a previous approval.
        if ($commercialChange || $opportunity->isDirty('discount_percent')) {
            $opportunity->forceFill([
                'approval_status' => $opportunity->requiresApproval() ? 'pending' : 'not_required',
                'approved_by' => null,
                'approved_at' => null,
            ]);
        }

        if ($opportunity->stage !== $oldStage) {
            abort_if($opportunity->stage === 'closed_won' && $opportunity->requiresApproval() && $opportunity->approval_status !== 'approved',
                422, 'This opportunity has a discount above '.Opportunity::APPROVAL_THRESHOLD.'% and must be approved before it can be closed as won.');
            abort_if($opportunity->stage === 'closed_lost' && blank($opportunity->loss_reason), 422, 'A loss reason is required to close an opportunity as lost.');

            $opportunity->probability = Opportunity::STAGE_PROBABILITY[$opportunity->stage];
            $opportunity->closed_at = $opportunity->isClosed() ? now() : null;
            Activity::record($opportunity, 'status_change', "Stage changed from {$oldStage} to {$opportunity->stage} via API.");
        }

        $opportunity->save();

        return new OpportunityResource($opportunity->fresh(['client', 'owner', 'approver']));
    }

    #[OA\Delete(
        path: '/api/v1/opportunities/{id}',
        summary: 'Delete an opportunity',
        security: [['bearerAuth' => []]],
        tags: ['Opportunities'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Deleted'),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function destroy(Opportunity $opportunity): JsonResponse
    {
        $this->authorize('delete', $opportunity);
        $opportunity->delete();

        return response()->json(['message' => 'Opportunity deleted.']);
    }

    protected function rules(?int $organizationId, bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return [
            'name' => [$req, 'string', 'max:200'],
            'client_id' => ['sometimes', 'nullable', 'integer'],
            'lead_id' => ['sometimes', 'nullable', 'integer'],
            'amount' => [$req, 'numeric', 'min:0', 'max:100000000'],
            'currency' => ['sometimes', 'string', Rule::in(['AUD', 'USD', 'EUR', 'GBP', 'NZD'])],
            'discount_percent' => ['sometimes', 'numeric', 'min:0', 'max:'.Opportunity::MAX_DISCOUNT],
            'stage' => ['sometimes', Rule::in(Opportunity::STAGES)],
            'expected_close_date' => ['sometimes', 'nullable', 'date'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'loss_reason' => ['sometimes', 'nullable', 'string', 'max:255'],
            'owner_id' => ['sometimes', 'nullable', 'integer', $this->activeMember($organizationId)],
        ];
    }

    /** Linked client / lead must exist in the tenant and be visible to the actor. */
    protected function ensureRelatedVisible(User $actor, array $data): void
    {
        if (! empty($data['client_id'])) {
            $client = Client::find($data['client_id']);
            abort_unless($client && $client->isVisibleTo($actor), 422, 'The selected client is invalid.');
        }
        if (! empty($data['lead_id'])) {
            $lead = Lead::find($data['lead_id']);
            abort_unless($lead && $lead->isVisibleTo($actor), 422, 'The selected lead is invalid.');
        }
    }
}
