@extends('layouts.app')

@section('title', $client->company_name)

@section('content')
    <x-page-header :title="$client->company_name" :crumbs="['Clients' => route('clients.index'), $client->company_name]">
        @can('update', $client)
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#clientEditModal"><i class="bi bi-pencil me-1"></i> Edit</button>
        @endcan
        @can('transfer', $client)
            <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#transferModal"><i class="bi bi-arrow-left-right me-1"></i> Transfer</button>
        @endcan
        @can('delete', $client)
            <button class="btn btn-outline-danger" data-action-url="{{ route('clients.destroy', $client) }}" data-method="DELETE" data-confirm="Archive {{ $client->company_name }}?"><i class="bi bi-archive"></i></button>
        @endcan
        @if (\App\Lab\Lab::enabled()) @include('lab.hooks.client-actions', ['client' => $client]) @endif
    </x-page-header>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="avatar avatar-lg">{{ strtoupper(mb_substr($client->company_name, 0, 2)) }}</span>
                        <div>
                            <h5 class="mb-1">{{ $client->company_name }}</h5>
                            <code class="small">{{ $client->client_code }}</code>
                            <div class="mt-1"><x-badge :value="$client->status" /> <x-badge :value="$client->tier" /></div>
                        </div>
                    </div>
                    <dl class="row mb-0 small">
                        <dt class="col-5 text-secondary fw-normal">Industry</dt><dd class="col-7">{{ $client->industry ?: '—' }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Email</dt><dd class="col-7 text-break">{{ $client->email ?: '—' }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Phone</dt><dd class="col-7">{{ $client->phone ?: '—' }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Website</dt>
                        <dd class="col-7 text-break">
                            @if ($client->website && preg_match('#^https?://#i', $client->website))
                                <a href="{{ $client->website }}" target="_blank" rel="noopener noreferrer">{{ $client->website }}</a>
                            @else
                                {{ $client->website ?: '—' }}
                            @endif
                        </dd>
                        <dt class="col-5 text-secondary fw-normal">Address</dt><dd class="col-7">{{ collect([$client->address, $client->city, $client->state, $client->postcode, $client->country])->filter()->join(', ') ?: '—' }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Revenue</dt><dd class="col-7">{{ $client->annual_revenue ? 'A$'.number_format($client->annual_revenue) : '—' }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Employees</dt><dd class="col-7">{{ $client->employee_count ? number_format($client->employee_count) : '—' }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Source</dt><dd class="col-7">{{ $client->source ?: '—' }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Created</dt><dd class="col-7">{{ $client->created_at->format('d M Y') }}{{ $client->creator ? ' by '.$client->creator->name : '' }}</dd>
                    </dl>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">Account manager</div>
                <div class="card-body">
                    @if ($client->accountManager)
                        <div class="d-flex align-items-center gap-2">
                            <span class="avatar">{{ $client->accountManager->initials() }}</span>
                            <div>
                                <div class="fw-semibold">{{ $client->accountManager->name }}</div>
                                <div class="small text-secondary">{{ $client->accountManager->email }}</div>
                            </div>
                        </div>
                    @else
                        <span class="text-secondary small">No account manager assigned.</span>
                    @endif
                </div>
            </div>

            @if ($canEditSensitive)
                <div class="card mb-3">
                    <div class="card-header"><i class="bi bi-lock me-1"></i> Financial &amp; internal</div>
                    <div class="card-body small">
                        <dl class="row mb-2">
                            <dt class="col-5 text-secondary fw-normal">Tax ID / ABN</dt><dd class="col-7">{{ $client->tax_id ?: '—' }}</dd>
                            <dt class="col-5 text-secondary fw-normal">Credit limit</dt><dd class="col-7">A${{ number_format((float) $client->credit_limit, 2) }}</dd>
                        </dl>
                        <div class="text-secondary mb-1">Internal notes</div>
                        <div style="white-space: pre-line">{{ $client->internal_notes ?: '—' }}</div>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-8">
            <ul class="nav nav-tabs mb-3" role="tablist">
                <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-contacts" type="button">Contacts <span class="badge bg-light text-dark">{{ $client->contacts->count() }}</span></button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-opps" type="button">Opportunities <span class="badge bg-light text-dark">{{ $client->opportunities->count() }}</span></button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-tickets" type="button">Tickets <span class="badge bg-light text-dark">{{ $client->tickets->count() }}</span></button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-tasks" type="button">Tasks <span class="badge bg-light text-dark">{{ $client->tasks->count() }}</span></button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-docs" type="button">Documents <span class="badge bg-light text-dark">{{ $client->documents->count() }}</span></button></li>
            </ul>

            <div class="tab-content mb-3">
                {{-- Contacts --}}
                <div class="tab-pane fade show active" id="tab-contacts">
                    <div class="card table-card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span>Contacts</span>
                            @can('update', $client)
                                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#contactModal"><i class="bi bi-person-plus me-1"></i> Add contact</button>
                            @endcan
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>Name</th><th>Job title</th><th>Email</th><th>Phone</th><th></th></tr></thead>
                                <tbody>
                                @forelse ($client->contacts as $contact)
                                    <tr>
                                        <td>
                                            <span class="fw-semibold">{{ $contact->full_name }}</span>
                                            @if ($contact->is_primary)<span class="badge bg-primary-subtle text-primary ms-1">Primary</span>@endif
                                        </td>
                                        <td class="small">{{ $contact->job_title ?: '—' }}</td>
                                        <td class="small">{{ $contact->email ?: '—' }}</td>
                                        <td class="small">{{ $contact->phone ?: $contact->mobile ?: '—' }}</td>
                                        <td class="text-end text-nowrap">
                                            @can('update', $client)
                                                <button class="btn btn-sm btn-light" title="Edit"
                                                        data-edit-modal="#contactEditModal" data-title="Edit contact"
                                                        data-action="{{ route('contacts.update', $contact) }}"
                                                        data-record="{{ json_encode($contact->only(['first_name', 'last_name', 'email', 'phone', 'mobile', 'job_title', 'is_primary', 'notes']) + ['date_of_birth' => $contact->date_of_birth?->format('Y-m-d')]) }}">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="btn btn-sm btn-light" title="Delete" data-action-url="{{ route('contacts.destroy', $contact) }}" data-method="DELETE" data-confirm="Delete contact {{ $contact->full_name }}?"><i class="bi bi-trash"></i></button>
                                            @endcan
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5"><x-empty-state icon="bi-person-lines-fill" message="No contacts recorded." /></td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Opportunities --}}
                <div class="tab-pane fade" id="tab-opps">
                    <div class="card table-card">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>Opportunity</th><th>Stage</th><th>Owner</th><th>Close date</th><th class="text-end">Amount</th></tr></thead>
                                <tbody>
                                @forelse ($client->opportunities as $opp)
                                    <tr>
                                        <td><a href="{{ route('opportunities.show', $opp) }}" class="text-decoration-none fw-semibold">{{ $opp->name }}</a></td>
                                        <td><x-badge :value="$opp->stage" /></td>
                                        <td class="small">{{ $opp->owner?->name ?? '—' }}</td>
                                        <td class="small">{{ $opp->expected_close_date?->format('d M Y') ?? '—' }}</td>
                                        <td class="text-end fw-semibold">A${{ number_format($opp->amount) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5"><x-empty-state icon="bi-graph-up-arrow" message="No opportunities for this client." /></td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Tickets --}}
                <div class="tab-pane fade" id="tab-tickets">
                    <div class="card table-card">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>Reference</th><th>Subject</th><th>Priority</th><th>Status</th><th>Assignee</th></tr></thead>
                                <tbody>
                                @forelse ($client->tickets as $ticket)
                                    <tr>
                                        <td><a href="{{ route('tickets.show', $ticket) }}" class="text-decoration-none"><code>{{ $ticket->reference }}</code></a></td>
                                        <td class="small">{{ $ticket->subject }}</td>
                                        <td><x-badge :value="$ticket->priority" /></td>
                                        <td><x-badge :value="$ticket->status" /></td>
                                        <td class="small">{{ $ticket->assignee?->name ?? 'Unassigned' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5"><x-empty-state icon="bi-life-preserver" message="No support tickets." /></td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Tasks --}}
                <div class="tab-pane fade" id="tab-tasks">
                    <div class="card table-card">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>Task</th><th>Assignee</th><th>Due</th><th>Priority</th><th>Status</th></tr></thead>
                                <tbody>
                                @forelse ($client->tasks as $task)
                                    <tr>
                                        <td><a href="{{ route('tasks.show', $task) }}" class="text-decoration-none fw-semibold">{{ $task->title }}</a></td>
                                        <td class="small">{{ $task->assignee?->name ?? '—' }}</td>
                                        <td class="small {{ $task->isOverdue() ? 'text-danger' : '' }}">{{ $task->due_date?->format('d M Y') ?? '—' }}</td>
                                        <td><x-badge :value="$task->priority" /></td>
                                        <td><x-badge :value="$task->status" /></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5"><x-empty-state icon="bi-check2-square" message="No tasks linked to this client." /></td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Documents --}}
                <div class="tab-pane fade" id="tab-docs">
                    <div class="card table-card">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>Document</th><th>Category</th><th>Owner</th><th>Size</th><th></th></tr></thead>
                                <tbody>
                                @forelse ($client->documents as $doc)
                                    @continue(! auth()->user()->can('view', $doc))
                                    <tr>
                                        <td><i class="bi {{ $doc->icon() }} me-1"></i>{{ $doc->title }}<div class="small text-secondary">{{ $doc->original_name }}</div></td>
                                        <td class="small">{{ ucfirst($doc->category) }}</td>
                                        <td class="small">{{ $doc->owner?->name ?? '—' }}</td>
                                        <td class="small">{{ $doc->humanSize() }}</td>
                                        <td class="text-end"><a href="{{ route('documents.download', $doc) }}" class="btn btn-sm btn-light" title="Download"><i class="bi bi-download"></i></a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5"><x-empty-state icon="bi-folder2-open" message="No documents attached." /></td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Activity timeline</div>
                <div class="card-body">
                    @can('addNote', $client)
                        <form method="POST" action="{{ route('clients.notes.store', $client) }}" data-ajax data-reload="true" class="mb-4">
                            @csrf
                            <textarea name="description" class="form-control mb-2" rows="2" placeholder="Add a note, call summary or meeting outcome…" required maxlength="5000"></textarea>
                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <select name="type" class="form-select form-select-sm w-auto">
                                    <option value="note">Note</option>
                                    <option value="call">Call</option>
                                    <option value="email">Email</option>
                                    <option value="meeting">Meeting</option>
                                </select>
                                <input type="hidden" name="is_internal" value="0">
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" name="is_internal" value="1" id="note-internal" checked>
                                    <label class="form-check-label small" for="note-internal">Internal only</label>
                                </div>
                                <button class="btn btn-sm btn-primary ms-auto"><i class="bi bi-send me-1"></i> Add</button>
                            </div>
                        </form>
                    @endcan
                    @if ($activities->isEmpty())
                        <x-empty-state icon="bi-activity" message="No activity recorded for this client yet." />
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
    @can('update', $client)
        <x-modal id="clientEditModal" title="Edit client" :action="route('clients.update', $client)" method="PUT" :reload="true">
            @include('clients._form', ['client' => $client])
        </x-modal>
        <x-modal id="contactModal" title="Add contact" :action="route('clients.contacts.store', $client)" :reload="true">
            @include('contacts._form')
        </x-modal>
        <x-modal id="contactEditModal" title="Edit contact" action="" method="PUT" :reload="true">
            @include('contacts._form')
        </x-modal>
    @endcan
    @can('transfer', $client)
        <x-modal id="transferModal" title="Transfer client" :action="route('clients.transfer', $client)" size="md" submit="Transfer" :reload="true">
            <p class="small text-secondary">Reassign <strong>{{ $client->company_name }}</strong> to another account manager. The new manager will be notified.</p>
            <div class="mb-3">
                <label class="form-label">New account manager *</label>
                <select name="account_manager_id" class="form-select" required>
                    <option value="">Select a user…</option>
                    @foreach ($managers as $m)
                        @continue($m->id === $client->account_manager_id)
                        <option value="{{ $m->id }}">{{ $m->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">Reason</label>
                <textarea name="reason" class="form-control" rows="2" maxlength="500"></textarea>
            </div>
        </x-modal>
    @endcan
@endpush
