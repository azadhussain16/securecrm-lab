@extends('layouts.app')

@section('title', $task->title)

@section('content')
    <x-page-header :title="$task->title" :crumbs="['Tasks' => route('tasks.index'), \Illuminate\Support\Str::limit($task->title, 40)]">
        @can('update', $task)
            <div class="dropdown">
                <button class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown">Status: {{ ucwords(str_replace('_', ' ', $task->status)) }}</button>
                <ul class="dropdown-menu dropdown-menu-end">
                    @foreach (App\Models\Task::STATUSES as $s)
                        <li><a class="dropdown-item {{ $task->status === $s ? 'active' : '' }}" href="#" data-action-url="{{ route('tasks.status', $task) }}" data-payload='{"status":"{{ $s }}"}'>{{ ucwords(str_replace('_', ' ', $s)) }}</a></li>
                    @endforeach
                </ul>
            </div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#taskEditModal"><i class="bi bi-pencil me-1"></i> Edit</button>
        @endcan
        @can('delete', $task)
            <button class="btn btn-outline-danger" data-action-url="{{ route('tasks.destroy', $task) }}" data-method="DELETE" data-confirm="Delete this task?"><i class="bi bi-trash"></i></button>
        @endcan
    </x-page-header>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">Task details</div>
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item d-flex justify-content-between"><span class="text-secondary">Status</span><x-badge :value="$task->status" /></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-secondary">Priority</span><x-badge :value="$task->priority" /></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-secondary">Due</span>
                        <span class="{{ $task->isOverdue() ? 'text-danger fw-semibold' : '' }}">{{ $task->due_date?->format('d M Y H:i') ?? '—' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-secondary">Assignee</span><span>{{ $task->assignee?->name ?? 'Unassigned' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-secondary">Created by</span><span>{{ $task->creator?->name ?? 'System' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-secondary">Related to</span>
                        <span>@if ($task->taskable)@include('activities._subject-link', ['subject' => $task->taskable])@else — @endif</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-secondary">Created</span><span>{{ $task->created_at->format('d M Y H:i') }}</span></li>
                    @if ($task->completed_at)
                        <li class="list-group-item d-flex justify-content-between"><span class="text-secondary">Completed</span><span>{{ $task->completed_at->format('d M Y H:i') }}</span></li>
                    @endif
                </ul>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header">Description</div>
                <div class="card-body small" style="white-space:pre-line">{{ $task->description ?: 'No description provided.' }}</div>
            </div>
            <div class="card">
                <div class="card-header">Comments ({{ $task->comments->count() }})</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('tasks.comments.store', $task) }}" data-ajax data-reload="true" class="mb-4">
                        @csrf
                        <textarea name="comment" class="form-control mb-2" rows="2" placeholder="Add a comment…" maxlength="2000" required></textarea>
                        <div class="text-end"><button class="btn btn-primary btn-sm"><i class="bi bi-send me-1"></i> Post comment</button></div>
                    </form>
                    @if ($task->comments->isEmpty())
                        <x-empty-state icon="bi-chat-left-text" message="No comments yet." />
                    @else
                        <ul class="timeline">
                            @foreach ($task->comments as $activity)
                                @include('activities._item', ['activity' => $activity])
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('modals')
    @can('update', $task)
        <x-modal id="taskEditModal" title="Edit task" :action="route('tasks.update', $task)" method="PUT" :reload="true">
            @include('tasks._form', ['task' => $task])
        </x-modal>
    @endcan
@endpush
