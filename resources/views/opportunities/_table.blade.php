<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead>
        <tr>
            <th><x-sort-link column="name" label="Opportunity" /></th>
            <th>Client</th>
            <th><x-sort-link column="stage" label="Stage" /></th>
            <th class="text-end"><x-sort-link column="amount" label="Amount" /></th>
            <th class="text-center">Prob.</th>
            <th>Approval</th>
            <th><x-sort-link column="expected_close_date" label="Close date" /></th>
            <th>Owner</th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        @forelse ($opportunities as $opp)
            <tr>
                <td><a href="{{ route('opportunities.show', $opp) }}" class="fw-semibold text-decoration-none">{{ $opp->name }}</a></td>
                <td class="small">{{ $opp->client?->company_name ?? '—' }}</td>
                <td><x-badge :value="$opp->stage" /></td>
                <td class="text-end fw-semibold">{{ $opp->currency }} {{ number_format($opp->amount) }}
                    @if ((float) $opp->discount_percent > 0)<div class="small text-secondary fw-normal">-{{ rtrim(rtrim($opp->discount_percent, '0'), '.') }}%</div>@endif
                </td>
                <td class="text-center small">{{ $opp->probability }}%</td>
                <td><x-badge :value="$opp->approval_status" /></td>
                <td class="small {{ $opp->expected_close_date?->isPast() && ! $opp->isClosed() ? 'text-danger' : 'text-secondary' }}">{{ $opp->expected_close_date?->format('d M Y') ?? '—' }}</td>
                <td class="small">{{ $opp->owner?->name ?? '—' }}</td>
                <td class="text-end"><a href="{{ route('opportunities.show', $opp) }}" class="btn btn-sm btn-light"><i class="bi bi-eye"></i></a></td>
            </tr>
        @empty
            <tr><td colspan="9"><x-empty-state icon="bi-graph-up-arrow" message="No opportunities match your filters." /></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@if ($opportunities->hasPages())
    <div class="card-footer bg-white">{{ $opportunities->links() }}</div>
@endif
