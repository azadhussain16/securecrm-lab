@extends('layouts.app')

@section('title', $team->name)

@section('content')
    <x-page-header :title="$team->name" :crumbs="['Teams' => route('teams.index'), $team->name]">
        @can('update', $team)
            <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#teamEditModal"><i class="bi bi-pencil me-1"></i> Edit</button>
            <button class="btn btn-outline-danger" data-action-url="{{ route('teams.destroy', $team) }}" data-method="DELETE" data-confirm="Delete this team? Members will not be deleted."><i class="bi bi-trash"></i></button>
        @endcan
    </x-page-header>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">Team details</div>
                <div class="card-body small">
                    <p class="mb-2">{{ $team->description ?: 'No description.' }}</p>
                    <div><span class="text-secondary">Manager:</span> <strong>{{ $team->manager?->name ?? 'Unassigned' }}</strong></div>
                    <div><span class="text-secondary">Members:</span> {{ $team->members->count() }}</div>
                </div>
            </div>
            @can('update', $team)
                <div class="card mt-3">
                    <div class="card-header">Add member</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('teams.members.store', $team) }}" data-ajax data-reload="true">
                            @csrf
                            <select name="user_id" class="form-select mb-2" required>
                                <option value="">Select a user…</option>
                                @foreach ($available as $u)<option value="{{ $u->id }}">{{ $u->name }} — {{ $u->roleLabel() }}</option>@endforeach
                            </select>
                            <select name="role" class="form-select mb-2">
                                <option value="member">Member</option>
                                <option value="lead">Team lead</option>
                            </select>
                            <button class="btn btn-primary w-100">Add to team</button>
                        </form>
                    </div>
                </div>
            @endcan
        </div>
        <div class="col-lg-8">
            <div class="card table-card">
                <div class="card-header">Members</div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>Name</th><th>Role</th><th>Team role</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($team->members as $m)
                            <tr>
                                <td><div class="d-flex align-items-center gap-2"><span class="avatar avatar-sm">{{ $m->initials() }}</span><div><div class="fw-semibold">{{ $m->name }}</div><div class="small text-secondary">{{ $m->email }}</div></div></div></td>
                                <td>{{ $m->roleLabel() }}</td>
                                <td>{{ ucfirst($m->pivot->role) }}</td>
                                <td class="text-end">
                                    @can('update', $team)
                                        <button class="btn btn-sm btn-light" data-action-url="{{ route('teams.members.destroy', [$team, $m]) }}" data-method="DELETE" data-confirm="Remove {{ $m->name }} from this team?"><i class="bi bi-x-lg"></i></button>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><x-empty-state message="This team has no members yet." /></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('modals')
    @can('update', $team)
        <x-modal id="teamEditModal" title="Edit team" :action="route('teams.update', $team)" method="PUT" size="md" :reload="true">
            @include('teams._form', ['team' => $team])
        </x-modal>
    @endcan
@endpush
