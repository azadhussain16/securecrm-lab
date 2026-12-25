@extends('layouts.app')

@section('title', 'Tasks')

@section('content')
    <x-page-header title="Tasks" :crumbs="['Tasks']">
        @can('create', App\Models\Task::class)
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#taskModal"><i class="bi bi-plus-lg me-1"></i> New task</button>
        @endcan
    </x-page-header>

    <div class="card table-card">
        <div class="card-header bg-white">
            <form class="row g-2" data-table-filter="#task-table">
                <div class="col-md-3"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search tasks…"></div>
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">All statuses</option>
                        @foreach (App\Models\Task::STATUSES as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucwords(str_replace('_', ' ', $s)) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="priority" class="form-select">
                        <option value="">All priorities</option>
                        @foreach (App\Models\Task::PRIORITIES as $p)<option value="{{ $p }}" @selected(request('priority') === $p)>{{ ucfirst($p) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="due" class="form-select">
                        <option value="">Any due date</option>
                        <option value="overdue" @selected(request('due') === 'overdue')>Overdue</option>
                        <option value="today" @selected(request('due') === 'today')>Due today</option>
                        <option value="week" @selected(request('due') === 'week')>Due in 7 days</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="assigned_to" class="form-select">
                        <option value="">Anyone</option>
                        @foreach ($assignees as $a)<option value="{{ $a->id }}" @selected(request('assigned_to') == $a->id)>{{ $a->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-1 d-flex align-items-center">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="mine" value="1" id="mine" @checked(request('mine'))>
                        <label class="form-check-label small" for="mine">Mine</label>
                    </div>
                </div>
            </form>
        </div>
        <div id="task-table" data-table-url="{{ route('tasks.index') }}">
            @include('tasks._table')
        </div>
    </div>
@endsection

@push('modals')
    @can('create', App\Models\Task::class)
        <x-modal id="taskModal" title="New task" :action="route('tasks.store')" refresh="#task-table">
            @include('tasks._form')
        </x-modal>
    @endcan
@endpush
