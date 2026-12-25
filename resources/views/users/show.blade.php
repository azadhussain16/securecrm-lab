@extends('layouts.app')

@section('title', $user->name)

@section('content')
    <x-page-header :title="$user->name" :crumbs="auth()->user()->can('users.view') ? ['Users' => route('users.index'), $user->name] : [$user->name]">
        @can('update', $user)
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userEditModal"><i class="bi bi-pencil me-1"></i> Edit</button>
        @endcan
        @can('delete', $user)
            <button class="btn btn-light" data-action-url="{{ route('users.toggle', $user) }}" data-confirm="{{ $user->is_active ? 'Deactivate' : 'Activate' }} this user?">
                {{ $user->is_active ? 'Deactivate' : 'Activate' }}
            </button>
        @endcan
    </x-page-header>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-body text-center">
                    <span class="avatar avatar-lg mb-2">{{ $user->initials() }}</span>
                    <h5 class="mb-0">{{ $user->name }}</h5>
                    <div class="text-secondary small mb-2">{{ $user->job_title }}</div>
                    <span class="badge bg-primary-subtle text-primary">{{ $user->roleLabel() }}</span>
                    <x-badge :value="$user->is_active ? 'active' : 'inactive'" />
                </div>
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item d-flex justify-content-between"><span class="text-secondary">Email</span><span>{{ $user->email }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-secondary">Phone</span><span>{{ $user->phone ?: '—' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-secondary">Organization</span><span>{{ $user->organization?->name ?? 'System' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-secondary">Teams</span><span>{{ $user->teams->pluck('name')->join(', ') ?: '—' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-secondary">Last login</span><span>{{ $user->last_login_at?->format('d M Y H:i') ?? 'Never' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-secondary">Member since</span><span>{{ $user->created_at->format('d M Y') }}</span></li>
                </ul>
            </div>
            <div class="row g-2">
                @foreach (['Clients' => $stats['clients'], 'Leads' => $stats['leads'], 'Open tasks' => $stats['tasks']] as $label => $value)
                    <div class="col-4"><div class="card text-center"><div class="card-body p-2"><div class="fs-4 fw-bold">{{ $value }}</div><div class="small text-secondary">{{ $label }}</div></div></div></div>
                @endforeach
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">Recent activity</div>
                <div class="card-body">
                    @forelse ($recentActivity as $log)
                        <div class="d-flex justify-content-between border-bottom py-2 small">
                            <div><span class="badge {{ $log->badgeClass() }} me-2">{{ str_replace('_', ' ', $log->event) }}</span>{{ $log->description }}</div>
                            <div class="text-secondary text-nowrap ms-2">{{ $log->created_at?->diffForHumans() }}</div>
                        </div>
                    @empty
                        <x-empty-state icon="bi-clock-history" message="No recorded activity." />
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection

@push('modals')
    @can('update', $user)
        <x-modal id="userEditModal" title="Edit user" :action="route('users.update', $user)" method="PUT" :reload="true">
            @include('users._form', ['user' => $user])
        </x-modal>
    @endcan
@endpush
