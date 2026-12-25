@extends('layouts.app')

@section('title', $opportunity->name)

@php($label = fn ($s) => ucwords(str_replace('_', ' ', $s)))

@section('content')
    <x-page-header :title="$opportunity->name" :crumbs="['Opportunities' => route('opportunities.index'), $opportunity->name]">
        @can('update', $opportunity)
            <div class="dropdown">
                <button class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown">Move stage</button>
                <ul class="dropdown-menu dropdown-menu-end">
                    @foreach (\App\Models\Opportunity::STAGES as $s)
                        @continue($s === $opportunity->stage || $s === 'closed_lost')
                        <li><a class="dropdown-item" href="#" data-action-url="{{ route('opportunities.stage', $opportunity) }}" data-payload='{"stage":"{{ $s }}"}' data-confirm="Move to {{ $label($s) }}?">{{ $label($s) }}</a></li>
                    @endforeach
                    @if ($opportunity->stage !== 'closed_lost')
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#lostModal">Closed Lost…</a></li>
                    @endif
                </ul>
            </div>
            <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#oppEditModal"><i class="bi bi-pencil me-1"></i> Edit</button>
        @endcan
        @can('delete', $opportunity)
            <button class="btn btn-outline-danger" data-action-url="{{ route('opportunities.destroy', $opportunity) }}" data-method="DELETE" data-confirm="Delete this opportunity?"><i class="bi bi-trash"></i></button>
        @endcan
    </x-page-header>

    {{-- Stage progress --}}
    <div class="card mb-3">
        <div class="card-body py-2">
            <div class="d-flex flex-wrap gap-1">
                @php($reached = array_search($opportunity->stage, \App\Models\Opportunity::STAGES))
                @foreach (array_slice(\App\Models\Opportunity::STAGES, 0, 5) as $i => $s)
                    @php($active = $opportunity->stage === $s || ($opportunity->stage !== 'closed_lost' && $i <= $reached))
                    <div class="flex-fill text-center small py-2 rounded {{ $active ? 'bg-primary text-white' : 'bg-light text-secondary' }}">{{ $label($s) }}</div>
                @endforeach
                @if ($opportunity->stage === 'closed_lost')
                    <div class="flex-fill text-center small py-2 rounded bg-danger text-white">Closed Lost</div>
                @endif
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header">Deal summary</div>
                <div class="card-body">
                    <div class="text-secondary small">Net value</div>
                    <div class="fs-3 fw-bold">{{ $opportunity->currency }} {{ number_format($opportunity->netAmount(), 2) }}</div>
                    @if ((float) $opportunity->discount_percent > 0)
                        <div class="small text-secondary mb-2">List {{ number_format($opportunity->amount, 2) }} less {{ $opportunity->discount_percent }}% discount</div>
                    @endif
                    <dl class="row mb-0 small mt-3">
                        <dt class="col-5 text-secondary fw-normal">Stage</dt><dd class="col-7"><x-badge :value="$opportunity->stage" /></dd>
                        <dt class="col-5 text-secondary fw-normal">Probability</dt><dd class="col-7">{{ $opportunity->probability }}%</dd>
                        <dt class="col-5 text-secondary fw-normal">Client</dt><dd class="col-7">@if ($opportunity->client)<a href="{{ route('clients.show', $opportunity->client) }}" class="text-decoration-none">{{ $opportunity->client->company_name }}</a>@else — @endif</dd>
                        <dt class="col-5 text-secondary fw-normal">Source lead</dt><dd class="col-7">@if ($opportunity->lead)<a href="{{ route('leads.show', $opportunity->lead) }}" class="text-decoration-none">{{ $opportunity->lead->full_name }}</a>@else — @endif</dd>
                        <dt class="col-5 text-secondary fw-normal">Owner</dt><dd class="col-7">{{ $opportunity->owner?->name ?? '—' }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Expected close</dt><dd class="col-7">{{ $opportunity->expected_close_date?->format('d M Y') ?? '—' }}</dd>
                        @if ($opportunity->closed_at)
                            <dt class="col-5 text-secondary fw-normal">Closed</dt><dd class="col-7">{{ $opportunity->closed_at->format('d M Y') }}</dd>
                        @endif
                        @if ($opportunity->loss_reason)
                            <dt class="col-5 text-secondary fw-normal">Loss reason</dt><dd class="col-7">{{ $opportunity->loss_reason }}</dd>
                        @endif
                        <dt class="col-5 text-secondary fw-normal">Created</dt><dd class="col-7">{{ $opportunity->created_at->format('d M Y') }}</dd>
                    </dl>
                    @if ($opportunity->description)
                        <hr><div class="small" style="white-space:pre-line">{{ $opportunity->description }}</div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between"><span>Discount approval</span><x-badge :value="$opportunity->approval_status" /></div>
                <div class="card-body small">
                    @if (! $opportunity->requiresApproval())
                        <p class="text-secondary mb-0">Discounts up to {{ \App\Models\Opportunity::APPROVAL_THRESHOLD }}% do not require approval.</p>
                    @else
                        <p class="mb-2">A {{ $opportunity->discount_percent }}% discount exceeds the {{ \App\Models\Opportunity::APPROVAL_THRESHOLD }}% threshold and must be approved before the deal can be closed as won.</p>
                        @if ($opportunity->approver)
                            <p class="text-secondary mb-2">{{ ucfirst($opportunity->approval_status) }} by {{ $opportunity->approver->name }} on {{ $opportunity->approved_at?->format('d M Y H:i') }}.</p>
                        @endif
                        @if (in_array($opportunity->approval_status, ['pending', 'rejected']) && ! $opportunity->isClosed())
                            @can('update', $opportunity)
                                <button class="btn btn-sm btn-outline-primary w-100 mb-2" data-action-url="{{ route('opportunities.request-approval', $opportunity) }}">
                                    <i class="bi bi-send me-1"></i> {{ $opportunity->approval_status === 'rejected' ? 'Request approval again' : 'Notify approvers' }}
                                </button>
                            @endcan
                        @endif
                        @if ($opportunity->approval_status === 'pending')
                            @can('approve', $opportunity)
                                <form method="POST" action="{{ route('opportunities.approve', $opportunity) }}" data-ajax data-reload="true" class="mb-2">
                                    @csrf
                                    <textarea name="comment" class="form-control form-control-sm mb-2" rows="2" placeholder="Comment (optional)"></textarea>
                                    <div class="d-flex gap-2">
                                        <button class="btn btn-sm btn-success flex-fill"><i class="bi bi-check-lg"></i> Approve</button>
                                        <button type="button" class="btn btn-sm btn-outline-danger flex-fill" data-action-url="{{ route('opportunities.reject', $opportunity) }}" data-confirm="Reject this discount?"><i class="bi bi-x-lg"></i> Reject</button>
                                    </div>
                                </form>
                            @endcan
                        @endif
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">Opportunity history</div>
                <div class="card-body">
                    @if ($activities->isEmpty())
                        <x-empty-state icon="bi-activity" message="No activity recorded yet." />
                    @else
                        <ul class="timeline">
                            @foreach ($activities as $activity)
                                @include('activities._item', ['activity' => $activity])
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('modals')
    @can('update', $opportunity)
        <x-modal id="oppEditModal" title="Edit opportunity" :action="route('opportunities.update', $opportunity)" method="PUT" :reload="true">
            @include('opportunities._form', ['opportunity' => $opportunity])
        </x-modal>
        <x-modal id="lostModal" title="Mark as closed lost" :action="route('opportunities.stage', $opportunity)" size="md" submit="Mark lost" :reload="true">
            <input type="hidden" name="stage" value="closed_lost">
            <label class="form-label">Loss reason *</label>
            <select name="loss_reason" class="form-select" required>
                @foreach (['Price too high', 'Chose a competitor', 'No budget', 'No decision / stalled', 'Requirements not met', 'Other'] as $r)<option>{{ $r }}</option>@endforeach
            </select>
        </x-modal>
    @endcan
@endpush
