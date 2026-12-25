<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Client;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\Task;
use App\Models\User;
use App\Notifications\CrmNotification;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TaskController extends Controller
{
    /** Allow-list of record types a task may be linked to. */
    public const RELATED_TYPES = [
        'client' => Client::class,
        'lead' => Lead::class,
        'opportunity' => Opportunity::class,
    ];

    public function index(Request $request)
    {
        $this->authorize('viewAny', Task::class);
        $user = $request->user();

        $query = Task::visibleTo($user)->with(['assignee', 'taskable']);

        if ($request->boolean('mine')) {
            $query->where('assigned_to', $user->id);
        }
        if ($search = $request->query('q')) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%"));
        }
        if (in_array($request->query('status'), Task::STATUSES, true)) {
            $query->where('status', $request->query('status'));
        }
        if (in_array($request->query('priority'), Task::PRIORITIES, true)) {
            $query->where('priority', $request->query('priority'));
        }
        if ($assignee = $request->query('assigned_to')) {
            $query->where('assigned_to', (int) $assignee);
        }
        match ($request->query('due')) {
            'overdue' => $query->whereIn('status', ['pending', 'in_progress'])->where('due_date', '<', now()),
            'today' => $query->whereBetween('due_date', [now()->startOfDay(), now()->endOfDay()]),
            'week' => $query->whereBetween('due_date', [now()->startOfDay(), now()->addDays(7)->endOfDay()]),
            default => null,
        };

        $tasks = $this->applySort($query, $request, ['title', 'due_date', 'priority', 'status', 'created_at'], 'due_date', 'asc')
            ->paginate(15)->withPath(route('tasks.index'))->withQueryString();

        if ($request->ajax()) {
            return view('tasks._table', compact('tasks'));
        }

        return view('tasks.index', [
            'tasks' => $tasks,
            'assignees' => $this->assignees($request),
            'relatedOptions' => $this->relatedOptions($user),
        ]);
    }

    public function show(Request $request, Task $task)
    {
        $this->authorize('view', $task);

        $task->load(['assignee', 'creator', 'taskable', 'comments.user']);

        return view('tasks.show', [
            'task' => $task,
            'assignees' => $this->assignees($request),
            'relatedOptions' => $this->relatedOptions($request->user()),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Task::class);
        $user = $request->user();

        $data = $this->validated($request);
        $data = $this->resolveAssignee($request, $data, null);
        $data = $this->resolveRelated($request, $data);

        $task = new Task($data);
        $task->created_by = $user->id;
        $task->save();

        $this->notifyAssignee($task, $user);
        Activity::record($task, 'system', "Task created: {$task->title}");

        return $this->respond($request, 'Task created.');
    }

    public function update(Request $request, Task $task)
    {
        $this->authorize('update', $task);

        $data = $this->validated($request);
        $data = $this->resolveAssignee($request, $data, $task);
        $data = $this->resolveRelated($request, $data);

        $previousAssignee = $task->assigned_to;
        $task->fill($data);
        $this->syncCompletion($task);
        $task->save();

        if ((int) $previousAssignee !== (int) $task->assigned_to) {
            $this->notifyAssignee($task, $request->user());
        }

        return $this->respond($request, 'Task updated.');
    }

    public function destroy(Request $request, Task $task)
    {
        $this->authorize('delete', $task);

        $task->delete();

        return $this->respond($request, 'Task deleted.', route('tasks.index'));
    }

    public function status(Request $request, Task $task)
    {
        $this->authorize('update', $task);

        $data = $request->validate(['status' => ['required', Rule::in(Task::STATUSES)]]);
        $old = $task->status;
        $task->status = $data['status'];
        $this->syncCompletion($task);
        $task->save();

        if ($old !== $task->status) {
            Activity::record($task, 'status_change', 'Status changed from '.str_replace('_', ' ', $old).' to '.str_replace('_', ' ', $task->status), ['from' => $old, 'to' => $task->status]);

            if ($task->status === 'completed' && $task->created_by && $task->created_by !== $request->user()->id) {
                User::find($task->created_by)?->notify(new CrmNotification(
                    'Task completed', "{$request->user()->name} completed \"{$task->title}\".", route('tasks.show', $task), 'bi-check2-circle', 'task'
                ));
            }
        }

        return $this->respond($request, 'Task status updated.');
    }

    public function comment(Request $request, Task $task)
    {
        $this->authorize('view', $task);

        $data = $request->validate(['comment' => ['required', 'string', 'max:2000']]);
        Activity::record($task, 'comment', $data['comment']);

        return $this->respond($request, 'Comment added.');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'priority' => ['required', Rule::in(Task::PRIORITIES)],
            'status' => ['sometimes', Rule::in(Task::STATUSES)],
            'due_date' => ['nullable', 'date'],
            'assigned_to' => ['nullable', 'integer'],
            'related_type' => ['nullable', Rule::in(array_keys(self::RELATED_TYPES))],
            'related_id' => ['nullable', 'required_with:related_type', 'integer'],
        ]);
    }

    /** Assign to self unless the user may assign tasks; assignee must be an active same-org user. */
    protected function resolveAssignee(Request $request, array $data, ?Task $task): array
    {
        $user = $request->user();
        $requested = $data['assigned_to'] ?? null;

        if (! $requested) {
            $data['assigned_to'] = $task?->assigned_to ?? $user->id;

            return $data;
        }

        if ((int) $requested === $user->id) {
            return $data;
        }

        if (! $user->can('assign', Task::class)) {
            if ($task && (int) $requested === (int) $task->assigned_to) {
                return $data;
            }
            throw ValidationException::withMessages(['assigned_to' => 'You are not permitted to assign tasks to other users.']);
        }

        $valid = User::inOrganization($user->organization_id)->where('is_active', true)->whereKey($requested)->exists();
        if (! $valid) {
            throw ValidationException::withMessages(['assigned_to' => 'The selected assignee is not an active member of your organization.']);
        }

        return $data;
    }

    protected function resolveRelated(Request $request, array $data): array
    {
        $type = $data['related_type'] ?? null;
        unset($data['related_type']);
        $id = $data['related_id'] ?? null;
        unset($data['related_id']);

        if (! $type) {
            if ($request->has('related_type')) {
                $data['taskable_type'] = null;
                $data['taskable_id'] = null;
            }

            return $data;
        }

        $class = self::RELATED_TYPES[$type];
        $record = $class::find($id);
        if (! $record || ! $record->isVisibleTo($request->user())) {
            throw ValidationException::withMessages(['related_id' => 'The selected related record was not found.']);
        }

        $data['taskable_type'] = $record->getMorphClass();
        $data['taskable_id'] = $record->getKey();

        return $data;
    }

    protected function syncCompletion(Task $task): void
    {
        if ($task->status === 'completed' && ! $task->completed_at) {
            $task->completed_at = now();
        } elseif ($task->status !== 'completed') {
            $task->completed_at = null;
        }
    }

    protected function notifyAssignee(Task $task, User $actor): void
    {
        if (! $task->assigned_to || $task->assigned_to === $actor->id) {
            return;
        }

        User::find($task->assigned_to)?->notify(new CrmNotification(
            'New task assigned',
            "{$actor->name} assigned you \"{$task->title}\"".($task->due_date ? ' due '.$task->due_date->format('d M Y H:i') : '').'.',
            route('tasks.show', $task),
            'bi-check2-square',
            'task',
        ));
    }

    protected function assignees(Request $request)
    {
        $user = $request->user();
        if (! $user->organization_id) {
            return collect();
        }

        return User::inOrganization($user->organization_id)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
    }

    protected function relatedOptions(User $user): array
    {
        return [
            'client' => Client::visibleTo($user)->orderBy('company_name')->limit(200)->get(['id', 'company_name'])->mapWithKeys(fn ($c) => [$c->id => $c->company_name]),
            'lead' => Lead::visibleTo($user)->orderBy('last_name')->limit(200)->get(['id', 'first_name', 'last_name'])->mapWithKeys(fn ($l) => [$l->id => $l->full_name]),
            'opportunity' => Opportunity::visibleTo($user)->orderBy('name')->limit(200)->get(['id', 'name'])->mapWithKeys(fn ($o) => [$o->id => $o->name]),
        ];
    }
}
