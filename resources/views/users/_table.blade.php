<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead>
        <tr>
            <th><x-sort-link column="name" label="User" /></th>
            <th>Role</th>
            @if (auth()->user()->isSuperAdmin())<th>Organization</th>@endif
            <th>Teams</th>
            <th>Status</th>
            <th><x-sort-link column="last_login_at" label="Last login" /></th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        @forelse ($users as $u)
            <tr>
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <span class="avatar">{{ $u->initials() }}</span>
                        <div>
                            <a href="{{ route('users.show', $u) }}" class="fw-semibold text-decoration-none">{{ $u->name }}</a>
                            <div class="small text-secondary">{{ $u->email }}</div>
                        </div>
                    </div>
                </td>
                <td>{{ $u->roleLabel() }}<div class="small text-secondary">{{ $u->job_title }}</div></td>
                @if (auth()->user()->isSuperAdmin())<td class="small">{{ $u->organization?->name ?? 'System' }}</td>@endif
                <td class="small">{{ $u->teams->pluck('name')->join(', ') ?: '—' }}</td>
                <td><x-badge :value="$u->is_active ? 'active' : 'inactive'" /></td>
                <td class="small text-secondary">{{ $u->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('users.show', $u) }}" class="btn btn-sm btn-light" title="View"><i class="bi bi-eye"></i></a>
                    @can('delete', $u)
                        <button class="btn btn-sm btn-light" title="{{ $u->is_active ? 'Deactivate' : 'Activate' }}"
                                data-action-url="{{ route('users.toggle', $u) }}" data-refresh="#user-table"
                                data-confirm="{{ $u->is_active ? 'Deactivate' : 'Activate' }} {{ $u->name }}?">
                            <i class="bi {{ $u->is_active ? 'bi-person-slash' : 'bi-person-check' }}"></i>
                        </button>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><x-empty-state icon="bi-people" message="No users match your filters." /></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@if ($users->hasPages())
    <div class="card-footer bg-white">{{ $users->links() }}</div>
@endif
