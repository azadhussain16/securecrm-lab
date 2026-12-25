@extends('layouts.app')

@php($ownProfile = $ownProfile ?? false)
@section('title', $organization->name)

@section('content')
    <x-page-header :title="$organization->name" :crumbs="$ownProfile ? ['My Organization'] : ['Organizations' => route('organizations.index'), $organization->name]">
        @can('update', $organization)
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#orgEditModal"><i class="bi bi-pencil me-1"></i> Edit</button>
        @endcan
        @if (! $ownProfile)
            @can('delete', $organization)
                <div class="dropdown">
                    <button class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown">Status</button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        @foreach (['active', 'trial', 'suspended'] as $s)
                            <li><a class="dropdown-item" href="#" data-action-url="{{ route('organizations.status', $organization) }}" data-payload='{"status":"{{ $s }}"}' data-confirm="Change organization status to {{ $s }}?">{{ ucfirst($s) }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endcan
        @endif
    </x-page-header>

    <div class="row g-3 mb-3">
        @foreach ([
            ['Users', $stats['users'], 'bi-people', 'primary'],
            ['Clients', $stats['clients'], 'bi-building', 'success'],
            ['Leads', $stats['leads'], 'bi-funnel', 'info'],
            ['Open pipeline', 'A$'.number_format($stats['pipeline']), 'bi-graph-up-arrow', 'warning'],
        ] as [$label, $value, $icon, $colour])
            <div class="col-sm-6 col-xl-3">
                <div class="card stat-card h-100"><div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-{{ $colour }}-subtle text-{{ $colour }}"><i class="bi {{ $icon }}"></i></div>
                    <div><div class="stat-value">{{ $value }}</div><div class="stat-label">{{ $label }}</div></div>
                </div></div>
            </div>
        @endforeach
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header">Organization profile</div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-5 text-secondary fw-normal">Status</dt><dd class="col-7"><x-badge :value="$organization->status" /></dd>
                        <dt class="col-5 text-secondary fw-normal">Plan</dt><dd class="col-7">{{ ucfirst($organization->plan) }} ({{ $organization->max_users }} seats)</dd>
                        <dt class="col-5 text-secondary fw-normal">Industry</dt><dd class="col-7">{{ $organization->industry ?: '—' }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Domain</dt><dd class="col-7">{{ $organization->domain ?: '—' }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Email</dt><dd class="col-7">{{ $organization->email ?: '—' }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Phone</dt><dd class="col-7">{{ $organization->phone ?: '—' }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Website</dt><dd class="col-7">{{ $organization->website ?: '—' }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Address</dt><dd class="col-7">{{ collect([$organization->address, $organization->city, $organization->country])->filter()->join(', ') ?: '—' }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Closed won</dt><dd class="col-7">A${{ number_format($stats['won'], 2) }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Created</dt><dd class="col-7">{{ $organization->created_at->format('d M Y') }}</dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card table-card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Users ({{ $users->count() }})</span>
                    @can('users.manage')
                        <a href="{{ route('users.index') }}" class="btn btn-sm btn-light">Manage users</a>
                    @endcan
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>Name</th><th>Role</th><th>Status</th><th>Last login</th></tr></thead>
                        <tbody>
                        @forelse ($users as $u)
                            <tr>
                                <td><div class="d-flex align-items-center gap-2"><span class="avatar avatar-sm">{{ $u->initials() }}</span><div><div class="fw-semibold">{{ $u->name }}</div><div class="small text-secondary">{{ $u->email }}</div></div></div></td>
                                <td>{{ $u->roleLabel() }}</td>
                                <td><x-badge :value="$u->is_active ? 'active' : 'inactive'" /></td>
                                <td class="small text-secondary">{{ $u->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><x-empty-state message="No users yet." /></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('modals')
    @can('update', $organization)
        <x-modal id="orgEditModal" title="Edit organization" :action="$ownProfile ? route('organization.update') : route('organizations.update', $organization)" method="PUT" :reload="true">
            @include('organizations._form', ['organization' => $organization, 'tenantEdit' => $ownProfile])
        </x-modal>
    @endcan
@endpush
