<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead>
        <tr>
            <th><x-sort-link column="reference" label="Reference" /></th>
            <th><x-sort-link column="subject" label="Subject" /></th>
            <th>Client</th>
            <th>Category</th>
            <th><x-sort-link column="priority" label="Priority" /></th>
            <th><x-sort-link column="status" label="Status" /></th>
            <th>Assigned to</th>
            <th><x-sort-link column="created_at" label="Opened" /></th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        @forelse ($tickets as $ticket)
            <tr>
                <td><a href="{{ route('tickets.show', $ticket) }}" class="fw-semibold text-decoration-none font-monospace small">{{ $ticket->reference }}</a></td>
                <td>{{ \Illuminate\Support\Str::limit($ticket->subject, 60) }}</td>
                <td class="small">{{ $ticket->client?->company_name ?? '—' }}</td>
                <td class="small">{{ $ticket->category ? ucwords(str_replace('_', ' ', $ticket->category)) : '—' }}</td>
                <td><x-badge :value="$ticket->priority" /></td>
                <td><x-badge :value="$ticket->status" /></td>
                <td class="small">{{ $ticket->assignee?->name ?? 'Unassigned' }}</td>
                <td class="small text-secondary">{{ $ticket->created_at->diffForHumans() }}</td>
                <td class="text-end"><a href="{{ route('tickets.show', $ticket) }}" class="btn btn-sm btn-light"><i class="bi bi-eye"></i></a></td>
            </tr>
        @empty
            <tr><td colspan="9"><x-empty-state icon="bi-life-preserver" message="No tickets match your filters." /></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@if ($tickets->hasPages())
    <div class="card-footer bg-white">{{ $tickets->links() }}</div>
@endif
