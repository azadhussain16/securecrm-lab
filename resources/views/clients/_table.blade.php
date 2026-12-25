<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead>
        <tr>
            <th><x-sort-link column="company_name" label="Company" /></th>
            <th><x-sort-link column="client_code" label="Code" /></th>
            <th>Industry</th>
            <th>Location</th>
            <th>Account manager</th>
            <th><x-sort-link column="tier" label="Tier" /></th>
            <th><x-sort-link column="status" label="Status" /></th>
            <th class="text-end"><x-sort-link column="annual_revenue" label="Revenue" /></th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        @forelse ($clients as $client)
            <tr>
                <td>
                    <a href="{{ route('clients.show', $client) }}" class="fw-semibold text-decoration-none">{{ $client->company_name }}</a>
                    <div class="small text-secondary">{{ $client->email }} · {{ $client->contacts_count }} contacts</div>
                </td>
                <td><code class="small">{{ $client->client_code }}</code></td>
                <td class="small">{{ $client->industry ?: '—' }}</td>
                <td class="small">{{ collect([$client->city, $client->state])->filter()->join(', ') ?: '—' }}</td>
                <td class="small">
                    @if ($client->accountManager)
                        <span class="avatar avatar-sm me-1">{{ $client->accountManager->initials() }}</span>{{ $client->accountManager->name }}
                    @else
                        <span class="text-secondary">Unassigned</span>
                    @endif
                </td>
                <td><x-badge :value="$client->tier" /></td>
                <td><x-badge :value="$client->status" /></td>
                <td class="text-end small">{{ $client->annual_revenue ? 'A$'.number_format($client->annual_revenue) : '—' }}</td>
                <td class="text-end"><a href="{{ route('clients.show', $client) }}" class="btn btn-sm btn-light" title="View"><i class="bi bi-eye"></i></a></td>
            </tr>
        @empty
            <tr><td colspan="9"><x-empty-state icon="bi-building" message="No clients match your filters." /></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@if ($clients->hasPages())
    <div class="card-footer bg-white">{{ $clients->links() }}</div>
@endif
