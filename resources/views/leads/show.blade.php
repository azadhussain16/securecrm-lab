@extends('layouts.app')

@section('title', $lead->full_name)

@section('content')
    <x-page-header :title="$lead->full_name" :crumbs="['Leads' => route('leads.index'), $lead->full_name]">
        @can('convert', $lead)
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#convertModal"><i class="bi bi-arrow-right-circle me-1"></i> Convert to client</button>
        @endcan
        @can('update', $lead)
            @php($next = \App\Models\Lead::TRANSITIONS[$lead->status] ?? [])
            @if (count(array_diff($next, ['converted'])))
                <div class="dropdown">
                    <button class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown">Change status</button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        @foreach (array_diff($next, ['converted']) as $s)
                            <li><a class="dropdown-item" href="#" data-action-url="{{ route('leads.status', $lead) }}" data-payload='{"status":"{{ $s }}"}' data-confirm="Change status to {{ $s }}?">{{ ucfirst($s) }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#leadEditModal"><i class="bi bi-pencil me-1"></i> Edit</button>
        @endcan
        @can('delete', $lead)
            <button class="btn btn-outline-danger" data-action-url="{{ route('leads.destroy', $lead) }}" data-method="DELETE" data-confirm="Delete this lead?"><i class="bi bi-trash"></i></button>
        @endcan
    </x-page-header>

    @if ($lead->status === 'converted' && $lead->convertedClient)
        <div class="alert alert-success small"><i class="bi bi-check-circle me-1"></i> Converted to client
            <a href="{{ route('clients.show', $lead->convertedClient) }}" class="alert-link">{{ $lead->convertedClient->company_name }}</a>
            on {{ $lead->converted_at?->format('d M Y') }}.</div>
    @endif

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between"><span>Lead details</span><span><x-badge :value="$lead->status" /> <x-badge :value="$lead->rating" /></span></div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-5 text-secondary fw-normal">Company</dt><dd class="col-7">{{ $lead->company_name ?: '—' }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Job title</dt><dd class="col-7">{{ $lead->job_title ?: '—' }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Email</dt><dd class="col-7">{{ $lead->email ?: '—' }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Phone</dt><dd class="col-7">{{ $lead->phone ?: '—' }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Source</dt><dd class="col-7">{{ ucwords(str_replace('_', ' ', $lead->source)) }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Est. value</dt><dd class="col-7">{{ $lead->estimated_value !== null ? 'A$'.number_format($lead->estimated_value, 2) : '—' }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Assigned to</dt><dd class="col-7">{{ $lead->assignee?->name ?? 'Unassigned' }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Created</dt><dd class="col-7">{{ $lead->created_at->format('d M Y H:i') }}</dd>
                    </dl>
                    @if ($lead->description)
                        <hr><div class="small" style="white-space:pre-line">{{ $lead->description }}</div>
                    @endif
                </div>
            </div>

            @can('assign', $lead)
                <div class="card mb-3">
                    <div class="card-header">Assignment</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('leads.assign', $lead) }}" data-ajax data-reload="true">
                            @csrf
                            <select name="assigned_to" class="form-select mb-2" required>
                                @foreach ($assignees as $a)<option value="{{ $a->id }}" @selected($lead->assigned_to === $a->id)>{{ $a->name }}</option>@endforeach
                            </select>
                            <button class="btn btn-primary w-100">Reassign lead</button>
                        </form>
                    </div>
                </div>
            @endcan

            <div class="card table-card mb-3">
                <div class="card-header">Opportunities</div>
                <ul class="list-group list-group-flush">
                    @forelse ($lead->opportunities as $opp)
                        <li class="list-group-item d-flex justify-content-between small">
                            <a href="{{ route('opportunities.show', $opp) }}" class="text-decoration-none">{{ $opp->name }}</a>
                            <span>A${{ number_format($opp->amount) }} <x-badge :value="$opp->stage" /></span>
                        </li>
                    @empty
                        <li class="list-group-item small text-secondary">No opportunities linked.</li>
                    @endforelse
                </ul>
            </div>

            <div class="card table-card">
                <div class="card-header">Tasks</div>
                <ul class="list-group list-group-flush">
                    @forelse ($lead->tasks as $task)
                        <li class="list-group-item d-flex justify-content-between small">
                            <a href="{{ route('tasks.show', $task) }}" class="text-decoration-none">{{ $task->title }}</a>
                            <x-badge :value="$task->status" />
                        </li>
                    @empty
                        <li class="list-group-item small text-secondary">No tasks.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header">Activity timeline</div>
                <div class="card-body">
                    @if ($activities->isEmpty())
                        <x-empty-state icon="bi-activity" message="No activity recorded for this lead." />
                    @else
                        <ul class="timeline">
                            @foreach ($activities as $activity)
                                @include('activities._item', ['activity' => $activity])
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
            <div class="card">
                <div class="card-header">Change history</div>
                <div class="card-body">
                    @forelse ($auditTrail as $log)
                        <div class="border-bottom py-2 small">
                            <div class="d-flex justify-content-between">
                                <div><span class="badge {{ $log->badgeClass() }} me-2">{{ $log->event }}</span>{{ $log->user?->name ?? 'System' }}</div>
                                <span class="text-secondary">{{ $log->created_at?->format('d M Y H:i') }}</span>
                            </div>
                            @if ($log->event === 'updated' && $log->new_values)
                                <div class="text-secondary mt-1">
                                    @foreach ($log->new_values as $field => $value)
                                        <div><code>{{ $field }}</code>: {{ is_scalar($log->old_values[$field] ?? null) ? $log->old_values[$field] : '—' }} → {{ is_scalar($value) ? $value : json_encode($value) }}</div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @empty
                        <x-empty-state icon="bi-clock-history" message="No recorded changes." />
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection

@push('modals')
    @can('update', $lead)
        <x-modal id="leadEditModal" title="Edit lead" :action="route('leads.update', $lead)" method="PUT" :reload="true">
            @include('leads._form', ['lead' => $lead])
        </x-modal>
    @endcan
    @can('convert', $lead)
        <x-modal id="convertModal" title="Convert lead to client" :action="route('leads.convert', $lead)" submit="Convert">
            <p class="small text-secondary">A new client and primary contact will be created from this lead.</p>
            <div class="mb-3">
                <label class="form-label">Client company name *</label>
                <input name="company_name" class="form-control" value="{{ $lead->company_name ?: $lead->full_name }}" required>
            </div>
            <input type="hidden" name="create_opportunity" value="0">
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" name="create_opportunity" value="1" id="create_opportunity" checked>
                <label class="form-check-label" for="create_opportunity">Also create an opportunity</label>
            </div>
            <div class="row g-3">
                <div class="col-md-12">
                    <label class="form-label">Opportunity name</label>
                    <input name="opportunity_name" class="form-control" value="{{ ($lead->company_name ?: $lead->full_name).' – New business' }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Amount (A$)</label>
                    <input type="number" step="0.01" min="0" name="amount" class="form-control" value="{{ $lead->estimated_value }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Expected close date</label>
                    <input type="date" name="expected_close_date" class="form-control" value="{{ now()->addMonth()->format('Y-m-d') }}">
                </div>
            </div>
        </x-modal>
    @endcan
@endpush
