@extends('layouts.app')

@section('title', 'Teams')

@section('content')
    <x-page-header title="Teams" :crumbs="['Teams']">
        @can('create', App\Models\Team::class)
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#teamModal"><i class="bi bi-plus-lg me-1"></i> New team</button>
        @endcan
    </x-page-header>

    <div class="row g-3">
        @forelse ($teams as $team)
            <div class="col-md-6 col-xl-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h5 class="mb-0"><a href="{{ route('teams.show', $team) }}" class="text-decoration-none">{{ $team->name }}</a></h5>
                                <div class="small text-secondary">{{ $team->description }}</div>
                            </div>
                            <span class="badge bg-light text-dark border">{{ $team->members_count }} members</span>
                        </div>
                        <div class="small mb-3"><i class="bi bi-person-badge me-1 text-secondary"></i> Manager: <strong>{{ $team->manager?->name ?? 'Unassigned' }}</strong></div>
                        <div class="d-flex flex-wrap gap-1">
                            @foreach ($team->members->take(8) as $m)
                                <span class="avatar avatar-sm" data-bs-toggle="tooltip" title="{{ $m->name }}">{{ $m->initials() }}</span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="card"><x-empty-state icon="bi-diagram-3" message="No teams have been created yet." /></div></div>
        @endforelse
    </div>
@endsection

@push('modals')
    @can('create', App\Models\Team::class)
        <x-modal id="teamModal" title="New team" :action="route('teams.store')" size="md">
            @include('teams._form')
        </x-modal>
    @endcan
@endpush
