@extends('layouts.app')

@section('title', $ticket->reference)

@section('content')
    <x-page-header :title="$ticket->reference.' · '.$ticket->subject" :crumbs="['Support Tickets' => route('tickets.index'), $ticket->reference]">
        @can('update', $ticket)
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#ticketEditModal"><i class="bi bi-pencil me-1"></i> Update ticket</button>
        @endcan
    </x-page-header>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between"><span>Ticket details</span><span><x-badge :value="$ticket->status" /> <x-badge :value="$ticket->priority" /></span></div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-5 text-secondary fw-normal">Reference</dt><dd class="col-7 font-monospace">{{ $ticket->reference }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Client</dt><dd class="col-7">@if ($ticket->client)<a href="{{ route('clients.show', $ticket->client) }}" class="text-decoration-none">{{ $ticket->client->company_name }}</a>@else — @endif</dd>
                        <dt class="col-5 text-secondary fw-normal">Contact</dt><dd class="col-7">{{ $ticket->contact?->full_name ?? '—' }}@if ($ticket->contact?->email)<div class="text-secondary">{{ $ticket->contact->email }}</div>@endif</dd>
                        <dt class="col-5 text-secondary fw-normal">Category</dt><dd class="col-7">{{ $ticket->category ? ucwords(str_replace('_', ' ', $ticket->category)) : '—' }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Assigned to</dt><dd class="col-7">{{ $ticket->assignee?->name ?? 'Unassigned' }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Opened</dt><dd class="col-7">{{ $ticket->created_at->format('d M Y H:i') }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Resolved</dt><dd class="col-7">{{ $ticket->resolved_at?->format('d M Y H:i') ?? '—' }}</dd>
                    </dl>
                </div>
            </div>
            @can('update', $ticket)
                <div class="card">
                    <div class="card-header">Quick status</div>
                    <div class="card-body d-flex flex-wrap gap-2">
                        @foreach (['in_progress' => 'Start work', 'waiting' => 'Waiting on client', 'resolved' => 'Resolve', 'closed' => 'Close'] as $s => $text)
                            @continue($ticket->status === $s)
                            <form method="POST" action="{{ route('tickets.update', $ticket) }}" data-ajax data-reload="true">
                                @csrf @method('PUT')
                                <input type="hidden" name="client_id" value="{{ $ticket->client_id }}">
                                <input type="hidden" name="contact_id" value="{{ $ticket->contact_id }}">
                                <input type="hidden" name="subject" value="{{ $ticket->subject }}">
                                <input type="hidden" name="description" value="{{ $ticket->description }}">
                                <input type="hidden" name="priority" value="{{ $ticket->priority }}">
                                <input type="hidden" name="category" value="{{ $ticket->category }}">
                                <input type="hidden" name="status" value="{{ $s }}">
                                <button class="btn btn-sm btn-light border">{{ $text }}</button>
                            </form>
                        @endforeach
                    </div>
                </div>
            @endcan
        </div>

        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header">Description</div>
                <div class="card-body small" style="white-space:pre-line">{{ $ticket->description }}</div>
            </div>

            <div class="card">
                <div class="card-header">Internal notes &amp; history</div>
                <div class="card-body">
                    @can('addNote', $ticket)
                        <form method="POST" action="{{ route('tickets.notes.store', $ticket) }}" data-ajax data-reload="true" class="mb-4">
                            @csrf
                            <textarea name="description" class="form-control mb-2" rows="3" placeholder="Add an internal note (not visible to the client)…" required></textarea>
                            <div class="d-flex justify-content-between">
                                <select name="type" class="form-select form-select-sm w-auto">
                                    <option value="note">Note</option>
                                    <option value="call">Call log</option>
                                    <option value="email">Email log</option>
                                </select>
                                <button class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Add note</button>
                            </div>
                        </form>
                    @endcan
                    @if ($activities->isEmpty())
                        <x-empty-state icon="bi-chat-left-text" message="No notes yet." />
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
    @can('update', $ticket)
        <x-modal id="ticketEditModal" title="Update ticket" :action="route('tickets.update', $ticket)" method="PUT" :reload="true">
            @include('tickets._form', ['ticket' => $ticket])
        </x-modal>
    @endcan
@endpush
