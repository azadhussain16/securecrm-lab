<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\LeadResource;
use App\Models\Activity;
use App\Models\Lead;
use App\Models\User;
use App\Notifications\CrmNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

class LeadController extends ApiController
{
    #[OA\Get(
        path: '/api/v1/leads',
        summary: 'List leads visible to you',
        security: [['bearerAuth' => []]],
        tags: ['Leads'],
        parameters: [
            new OA\Parameter(name: 'q', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'status', in: 'query', schema: new OA\Schema(type: 'string', enum: ['new', 'contacted', 'qualified', 'unqualified', 'converted', 'lost'])),
            new OA\Parameter(name: 'source', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Paginated leads', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Lead')),
                new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta'),
            ])),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function index(Request $request)
    {
        $this->authorize('viewAny', Lead::class);

        $query = Lead::visibleTo($this->actor($request))->with('assignee');
        if ($search = $request->query('q')) {
            $query->where(fn ($q) => $q->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%")
                ->orWhere('company_name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
        }
        if (in_array($request->query('status'), Lead::STATUSES, true)) {
            $query->where('status', $request->query('status'));
        }
        if (in_array($request->query('source'), Lead::SOURCES, true)) {
            $query->where('source', $request->query('source'));
        }

        return LeadResource::collection($query->latest()->paginate($this->perPage($request)));
    }

    #[OA\Get(
        path: '/api/v1/leads/{id}',
        summary: 'Show a lead',
        security: [['bearerAuth' => []]],
        tags: ['Leads'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Lead', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Lead')])),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function show(Lead $lead)
    {
        $this->authorize('view', $lead);

        return new LeadResource($lead->load('assignee'));
    }

    #[OA\Post(
        path: '/api/v1/leads',
        summary: 'Create a lead',
        security: [['bearerAuth' => []]],
        tags: ['Leads'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/LeadInput')),
        responses: [
            new OA\Response(response: 201, description: 'Created', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Lead')])),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ],
    )]
    #[OA\Schema(
        schema: 'LeadInput',
        required: ['first_name', 'last_name'],
        properties: [
            new OA\Property(property: 'first_name', type: 'string'),
            new OA\Property(property: 'last_name', type: 'string'),
            new OA\Property(property: 'company_name', type: 'string'),
            new OA\Property(property: 'email', type: 'string', format: 'email'),
            new OA\Property(property: 'phone', type: 'string'),
            new OA\Property(property: 'job_title', type: 'string'),
            new OA\Property(property: 'source', type: 'string', enum: ['website', 'referral', 'trade_show', 'cold_call', 'linkedin', 'partner', 'campaign']),
            new OA\Property(property: 'status', type: 'string', description: 'Must follow the lead workflow; use the web UI to convert'),
            new OA\Property(property: 'rating', type: 'string', enum: ['hot', 'warm', 'cold']),
            new OA\Property(property: 'estimated_value', type: 'number'),
            new OA\Property(property: 'description', type: 'string'),
            new OA\Property(property: 'assigned_to', type: 'integer', description: 'Requires leads.assign for users other than yourself'),
        ],
    )]
    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Lead::class);
        $actor = $this->actor($request);
        abort_if(! $actor->organization_id, 422, 'Leads must belong to an organization.');

        $data = $request->validate($this->rules($actor->organization_id));
        abort_if(isset($data['status']) && ! in_array($data['status'], ['new', 'contacted'], true), 422, 'New leads must start as new or contacted.');

        $lead = new Lead(collect($data)->except('assigned_to')->all());
        $lead->assigned_to = $this->resolveAssignee($request, $data['assigned_to'] ?? null, 'leads.assign');
        $lead->created_by = $actor->id;
        $lead->save();

        $this->notifyAssignee($lead, $actor);
        Activity::record($lead, 'system', 'Lead created via API.');

        return (new LeadResource($lead->load('assignee')))->response()->setStatusCode(201);
    }

    #[OA\Put(
        path: '/api/v1/leads/{id}',
        summary: 'Update a lead',
        security: [['bearerAuth' => []]],
        tags: ['Leads'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/LeadInput')),
        responses: [
            new OA\Response(response: 200, description: 'Updated', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Lead')])),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Validation error or invalid status transition', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ],
    )]
    public function update(Request $request, Lead $lead)
    {
        $this->authorize('update', $lead);
        $actor = $this->actor($request);

        $data = $request->validate($this->rules($lead->organization_id, true));

        if (isset($data['status']) && $data['status'] !== $lead->status) {
            abort_if($data['status'] === 'converted', 422, 'Use the lead conversion workflow to convert a lead.');
            abort_unless($lead->canTransitionTo($data['status']), 422, "A lead cannot move from {$lead->status} to {$data['status']}.");
            Activity::record($lead, 'status_change', "Status changed from {$lead->status} to {$data['status']} via API.");
        }

        if (array_key_exists('assigned_to', $data) && (int) $data['assigned_to'] !== (int) $lead->assigned_to) {
            $this->authorize('assign', $lead);
            $lead->assigned_to = $data['assigned_to'];
            $this->notifyAssignee($lead, $actor);
        }

        $lead->fill(collect($data)->except('assigned_to')->all())->save();

        return new LeadResource($lead->fresh('assignee'));
    }

    #[OA\Delete(
        path: '/api/v1/leads/{id}',
        summary: 'Delete a lead',
        security: [['bearerAuth' => []]],
        tags: ['Leads'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Deleted'),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function destroy(Lead $lead): JsonResponse
    {
        $this->authorize('delete', $lead);
        $lead->delete();

        return response()->json(['message' => 'Lead deleted.']);
    }

    protected function rules(?int $organizationId, bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return [
            'first_name' => [$req, 'string', 'max:100'],
            'last_name' => [$req, 'string', 'max:100'],
            'company_name' => ['sometimes', 'nullable', 'string', 'max:200'],
            'email' => ['sometimes', 'nullable', 'email', 'max:150'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'job_title' => ['sometimes', 'nullable', 'string', 'max:120'],
            'source' => ['sometimes', Rule::in(Lead::SOURCES)],
            'status' => ['sometimes', Rule::in(Lead::STATUSES)],
            'rating' => ['sometimes', Rule::in(Lead::RATINGS)],
            'estimated_value' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100000000'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'assigned_to' => ['sometimes', 'nullable', 'integer', $this->activeMember($organizationId)],
        ];
    }

    protected function notifyAssignee(Lead $lead, User $actor): void
    {
        if ($lead->assigned_to && $lead->assigned_to !== $actor->id) {
            User::find($lead->assigned_to)?->notify(new CrmNotification(
                'Lead assigned to you',
                "{$lead->full_name} ({$lead->company_name}) was assigned to you by {$actor->name}.",
                route('leads.show', $lead),
                'bi-funnel',
            ));
        }
    }
}
