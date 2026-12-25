<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead>
        <tr>
            <th><x-sort-link column="name" label="Organization" /></th>
            <th>Industry</th>
            <th><x-sort-link column="plan" label="Plan" /></th>
            <th class="text-center">Users</th>
            <th class="text-center">Clients</th>
            <th class="text-center">Leads</th>
            <th><x-sort-link column="status" label="Status" /></th>
            <th><x-sort-link column="created_at" label="Created" /></th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        @forelse ($organizations as $org)
            <tr>
                <td>
                    <a href="{{ route('organizations.show', $org) }}" class="fw-semibold text-decoration-none">{{ $org->name }}</a>
                    <div class="small text-secondary">{{ $org->domain }}</div>
                </td>
                <td>{{ $org->industry }}</td>
                <td><span class="badge bg-light text-dark border">{{ ucfirst($org->plan) }}</span></td>
                <td class="text-center">{{ $org->users_count }} <span class="text-secondary small">/ {{ $org->max_users }}</span></td>
                <td class="text-center">{{ $org->clients_count }}</td>
                <td class="text-center">{{ $org->leads_count }}</td>
                <td><x-badge :value="$org->status" /></td>
                <td class="small text-secondary">{{ $org->created_at->format('d M Y') }}</td>
                <td class="text-end">
                    <a href="{{ route('organizations.show', $org) }}" class="btn btn-sm btn-light"><i class="bi bi-eye"></i></a>
                </td>
            </tr>
        @empty
            <tr><td colspan="9"><x-empty-state icon="bi-buildings" message="No organizations match your filters." /></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@if ($organizations->hasPages())
    <div class="card-footer bg-white">{{ $organizations->links() }}</div>
@endif
