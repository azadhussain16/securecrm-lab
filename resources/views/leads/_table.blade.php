<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead>
        <tr>
            <th><x-sort-link column="first_name" label="Lead" /></th>
            <th><x-sort-link column="company_name" label="Company" /></th>
            <th>Source</th>
            <th>Rating</th>
            <th><x-sort-link column="status" label="Status" /></th>
            <th class="text-end"><x-sort-link column="estimated_value" label="Est. value" /></th>
            <th>Assigned to</th>
            <th><x-sort-link column="created_at" label="Created" /></th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        @forelse ($leads as $lead)
            <tr>
                <td>
                    <a href="{{ route('leads.show', $lead) }}" class="fw-semibold text-decoration-none">{{ $lead->full_name }}</a>
                    <div class="small text-secondary">{{ $lead->email }}</div>
                </td>
                <td>{{ $lead->company_name ?: '—' }}<div class="small text-secondary">{{ $lead->job_title }}</div></td>
                <td class="small">{{ ucwords(str_replace('_', ' ', $lead->source)) }}</td>
                <td><x-badge :value="$lead->rating" /></td>
                <td><x-badge :value="$lead->status" /></td>
                <td class="text-end">{{ $lead->estimated_value !== null ? 'A$'.number_format($lead->estimated_value) : '—' }}</td>
                <td class="small">{{ $lead->assignee?->name ?? 'Unassigned' }}</td>
                <td class="small text-secondary">{{ $lead->created_at->format('d M Y') }}</td>
                <td class="text-end"><a href="{{ route('leads.show', $lead) }}" class="btn btn-sm btn-light"><i class="bi bi-eye"></i></a></td>
            </tr>
        @empty
            <tr><td colspan="9"><x-empty-state icon="bi-funnel" message="No leads match your filters." /></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@if ($leads->hasPages())
    <div class="card-footer bg-white">{{ $leads->links() }}</div>
@endif
