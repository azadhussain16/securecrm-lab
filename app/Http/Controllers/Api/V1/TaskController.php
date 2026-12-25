<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\TaskResource;
use App\Models\Client;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\Task;
use App\Models\User;
use App\Notifications\CrmNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

class TaskController extends ApiController
{
    /** Allow-list of record types a task can be linked to. */
    public const RELATED_TYPES = ['client' => Client::class, 'lead' => Lead::class, 'opportunity' => Opportunity::class];

    #[OA\Get(
        path: '/api/v1/tasks',
        summary: 'List tasks visible to you',
        security: [['bearerAuth' => []]],
        tags: ['Tasks'],
        parameters: [
            new OA\Parameter(name: 'status', in: 'query', schema: new OA\Schema(type: 'string', enum: ['pending', 'in_progress', 'completed', 'cancelled'])),
            new OA\Parameter(name: 'priority', in: 'query', schema: new OA\Schema(type: 'string', enum: ['low', 'medium', 'high', 'urgent'])),
            new OA\Parameter(name: 'mine', in: 'query', description: 'Only tasks assigned to me', schema: new OA\Schema(type: 'boolean')),
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Paginated tasks', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Task')),
                new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta'),
            ])),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function index(Request $request)
    {
        $this->authorize('viewAny', Task::class);
        $actor = $this->actor($request);

        $query = Task::visibleTo($actor)->with(['assignee', 'creator']);
        if (in_array($request->query('status'), Task::STATUSES, true)) {
            $query->where('status', $request->query('status'));
        }
        if (in_array($request->query('priority'), Task::PRIORITIES, true)) {
            $query->where('priority', $request->query('priority'));
        }
        if ($request->boolean('mine')) {
            $query->where('assigned_to', $actor->id);
        }

        return TaskResource::collection($query->orderByRaw('due_date IS NULL')->orderBy('due_date')->paginate($this->perPage($request)));
    }

    #[OA\Get(
        path: '/api/v1/tasks/{id}',
        summary: 'Show a task',
        security: [['bearerAuth' => []]],
        tags: ['Tasks'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Task', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Task')])),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function show(Task $task)
    {
        $this->authorize('view', $task);

        return new TaskResource($task->load(['assignee', 'creator']));
    }

    #[OA\Post(
        path: '/api/v1/tasks',
        summary: 'Create a task',
        security: [['bearerAuth' => []]],
        tags: ['Tasks'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/TaskInput')),
        responses: [
            new OA\Response(response: 201, description: 'Created', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Task')])),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ],
    )]
    #[OA\Schema(
        schema: 'TaskInput',
        required: ['title'],
        properties: [
            new OA\Property(property: 'title', type: 'string'),
            new OA\Property(property: 'description', type: 'string'),
            new OA\Property(property: 'priority', type: 'string', enum: ['low', 'medium', 'high', 'urgent']),
            new OA\Property(property: 'status', type: 'string', enum: ['pending', 'in_progress', 'completed', 'cancelled']),
            new OA\Property(property: 'due_date', type: 'string', format: 'date-time'),
            new OA\Property(property: 'assigned_to', type: 'integer', description: 'Requires tasks.assign for users other than yourself'),
            new OA\Property(property: 'related_type', type: 'string', enum: ['client', 'lead', 'opportunity']),
            new OA\Property(property: 'related_id', type: 'integer'),
        ],
    )]
    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Task::class);
        $actor = $this->actor($request);
        abort_if(! $actor->organization_id, 422, 'Tasks must belong to an organization.');

        $data = $request->validate($this->rules($actor->organization_id));

        $task = new Task(collect($data)->only(['title', 'description', 'priority', 'status', 'due_date'])->all());
        $task->assigned_to = $this->resolveAssignee($request, $data['assigned_to'] ?? null, 'tasks.assign');
        $task->created_by = $actor->id;
        $this->linkRelated($task, $actor, $data);
        if ($task->status === 'completed') {
            $task->completed_at = now();
        }
        $task->save();

        if ($task->assigned_to !== $actor->id) {
            User::find($task->assigned_to)?->notify(new CrmNotification('New task assigned', "{$actor->name} assigned you: {$task->title}", route('tasks.show', $task), 'bi-check2-square', 'task'));
        }

        return (new TaskResource($task->load(['assignee', 'creator'])))->response()->setStatusCode(201);
    }

    #[OA\Put(
        path: '/api/v1/tasks/{id}',
        summary: 'Update a task',
        security: [['bearerAuth' => []]],
        tags: ['Tasks'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/TaskInput')),
        responses: [
            new OA\Response(response: 200, description: 'Updated', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Task')])),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ],
    )]
    public function update(Request $request, Task $task)
    {
        $this->authorize('update', $task);
        $actor = $this->actor($request);

        $data = $request->validate($this->rules($task->organization_id, true));

        if (array_key_exists('assigned_to', $data) && (int) $data['assigned_to'] !== (int) $task->assigned_to) {
            $this->authorize('assign', Task::class);
            $task->assigned_to = $data['assigned_to'];
        }
        if (array_key_exists('related_type', $data) || array_key_exists('related_id', $data)) {
            $this->linkRelated($task, $actor, $data);
        }

        $task->fill(collect($data)->only(['title', 'description', 'priority', 'status', 'due_date'])->all());
        if ($task->isDirty('status')) {
            $task->completed_at = $task->status === 'completed' ? now() : null;
        }
        $task->save();

        return new TaskResource($task->fresh(['assignee', 'creator']));
    }

    #[OA\Delete(
        path: '/api/v1/tasks/{id}',
        summary: 'Delete a task',
        security: [['bearerAuth' => []]],
        tags: ['Tasks'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Deleted'),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function destroy(Task $task): JsonResponse
    {
        $this->authorize('delete', $task);
        $task->delete();

        return response()->json(['message' => 'Task deleted.']);
    }

    protected function rules(?int $organizationId, bool $partial = false): array
    {
        return [
            'title' => [$partial ? 'sometimes' : 'required', 'string', 'max:200'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'priority' => ['sometimes', Rule::in(Task::PRIORITIES)],
            'status' => ['sometimes', Rule::in(Task::STATUSES)],
            'due_date' => ['sometimes', 'nullable', 'date'],
            'assigned_to' => ['sometimes', 'nullable', 'integer', $this->activeMember($organizationId)],
            'related_type' => ['sometimes', 'nullable', Rule::in(array_keys(self::RELATED_TYPES)), 'required_with:related_id'],
            'related_id' => ['sometimes', 'nullable', 'integer', 'required_with:related_type'],
        ];
    }

    protected function linkRelated(Task $task, User $actor, array $data): void
    {
        if (empty($data['related_type']) || empty($data['related_id'])) {
            $task->taskable_type = null;
            $task->taskable_id = null;

            return;
        }

        $related = (self::RELATED_TYPES[$data['related_type']])::find($data['related_id']);
        abort_unless($related && $related->isVisibleTo($actor), 422, 'The related record is invalid.');

        $task->taskable_type = $related->getMorphClass();
        $task->taskable_id = $related->getKey();
    }
}
