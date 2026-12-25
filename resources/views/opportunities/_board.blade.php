<div class="p-3" style="overflow-x:auto">
    <div class="d-flex gap-3" style="min-width:1200px">
        @foreach (\App\Models\Opportunity::STAGES as $stage)
            @php($items = $board[$stage] ?? collect())
            <div class="flex-fill" style="width:16.66%">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <x-badge :value="$stage" />
                    <span class="small text-secondary">{{ $items->count() }} · A${{ number_format($items->sum('amount')) }}</span>
                </div>
                <div class="bg-light rounded-3 p-2" style="min-height:200px">
                    @forelse ($items as $opp)
                        <a href="{{ route('opportunities.show', $opp) }}" class="card mb-2 text-decoration-none text-reset">
                            <div class="card-body p-2">
                                <div class="small fw-semibold text-truncate-2">{{ $opp->name }}</div>
                                <div class="small text-secondary text-truncate">{{ $opp->client?->company_name }}</div>
                                <div class="d-flex justify-content-between align-items-center mt-1">
                                    <span class="small fw-semibold">A${{ number_format($opp->amount) }}</span>
                                    <span class="avatar avatar-sm" title="{{ $opp->owner?->name }}">{{ $opp->owner?->initials() }}</span>
                                </div>
                                @if ($opp->approval_status === 'pending')
                                    <span class="badge bg-warning-subtle text-warning-emphasis mt-1">Approval pending</span>
                                @endif
                            </div>
                        </a>
                    @empty
                        <div class="small text-secondary text-center py-4">No deals</div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
</div>
