<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead>
        <tr>
            <th><x-sort-link column="title" label="Task" /></th>
            <th>Related to</th>
            <th>Assignee</th>
            <th><x-sort-link column="priority" label="Priority" /></th>
            <th><x-sort-link column="status" label="Status" /></th>
            <th><x-sort-link column="due_date" label="Due" /></th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        @forelse ($tasks as $task)
            <tr>
                <td>
                    <a href="{{ route('tasks.show', $task) }}" class="fw-semibold text-decoration-none">{{ $task->title }}</a>
                    @if ($task->description)<div class="small text-secondary text-truncate" style="max-width:320px">{{ $task->description }}</div>@endif
                </td>
                <td class="small">
                    @if ($task->taskable)
                        @include('activities._subject-link', ['subject' => $task->taskable])
                    @else
                        <span class="text-secondary">—</span>
                    @endif
                </td>
                <td>
                    @if ($task->assignee)
                        <div class="d-flex align-items-center gap-2"><span class="avatar avatar-sm">{{ $task->assignee->initials() }}</span><span class="small">{{ $task->assignee->name }}</span></div>
                    @else
                        <span class="text-secondary small">Unassigned</span>
                    @endif
                </td>
                <td><x-badge :value="$task->priority" /></td>
                <td><x-badge :value="$task->status" /></td>
                <td class="small {{ $task->isOverdue() ? 'text-danger fw-semibold' : 'text-secondary' }}">
                    {{ $task->due_date?->format('d M Y H:i') ?? '—' }}
                    @if ($task->isOverdue())<div><i class="bi bi-exclamation-circle"></i> Overdue</div>@endif
                </td>
                <td class="text-end text-nowrap">
                    @can('update', $task)
                        @if ($task->status !== 'completed')
                            <button class="btn btn-sm btn-light" title="Mark complete" data-action-url="{{ route('tasks.status', $task) }}" data-payload='{"status":"completed"}' data-refresh="#task-table"><i class="bi bi-check2"></i></button>
                        @endif
                    @endcan
                    <a href="{{ route('tasks.show', $task) }}" class="btn btn-sm btn-light" title="View"><i class="bi bi-eye"></i></a>
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><x-empty-state icon="bi-check2-square" message="No tasks match your filters." /></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@if ($tasks->hasPages())
    <div class="card-footer bg-white">{{ $tasks->links() }}</div>
@endif
