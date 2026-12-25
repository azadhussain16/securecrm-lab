@extends('layouts.app')

@section('title', 'Search')

@section('content')
    <x-page-header title="Search" :crumbs="['Search']" />

    <form action="{{ route('search') }}" method="GET" class="mb-3">
        <div class="input-group input-group-lg">
            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
            <input type="search" name="q" value="{{ $term }}" class="form-control" placeholder="Search clients, contacts, leads and opportunities…" autofocus maxlength="100">
            <button class="btn btn-primary">Search</button>
        </div>
    </form>

    @if (mb_strlen($term) < 2)
        <div class="card"><x-empty-state icon="bi-search" message="Enter at least 2 characters to search." /></div>
    @elseif ($total === 0)
        <div class="card"><x-empty-state icon="bi-search" message="No results found for “{{ $term }}”." /></div>
    @else
        <p class="text-secondary small">{{ $total }} {{ \Illuminate\Support\Str::plural('result', $total) }} for “{{ $term }}”</p>
        <div class="row g-3">
            @if ($results['clients']->isNotEmpty())
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-header"><i class="bi bi-building me-1"></i> Clients</div>
                        <ul class="list-group list-group-flush">
                            @foreach ($results['clients'] as $client)
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <a href="{{ route('clients.show', $client) }}" class="fw-semibold text-decoration-none">{{ $client->company_name }}</a>
                                        <div class="small text-secondary"><code>{{ $client->client_code }}</code> · {{ $client->city }}</div>
                                    </div>
                                    <x-badge :value="$client->status" />
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
            @if ($results['contacts']->isNotEmpty())
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-header"><i class="bi bi-person-lines-fill me-1"></i> Contacts</div>
                        <ul class="list-group list-group-flush">
                            @foreach ($results['contacts'] as $contact)
                                <li class="list-group-item">
                                    <a href="{{ route('clients.show', $contact->client_id) }}" class="fw-semibold text-decoration-none">{{ $contact->full_name }}</a>
                                    <div class="small text-secondary">{{ $contact->job_title }} · {{ $contact->client?->company_name }} · {{ $contact->email }}</div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
            @if ($results['leads']->isNotEmpty())
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-header"><i class="bi bi-funnel me-1"></i> Leads</div>
                        <ul class="list-group list-group-flush">
                            @foreach ($results['leads'] as $lead)
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <a href="{{ route('leads.show', $lead) }}" class="fw-semibold text-decoration-none">{{ $lead->full_name }}</a>
                                        <div class="small text-secondary">{{ $lead->company_name }} · {{ $lead->email }}</div>
                                    </div>
                                    <x-badge :value="$lead->status" />
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
            @if ($results['opportunities']->isNotEmpty())
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-header"><i class="bi bi-graph-up-arrow me-1"></i> Opportunities</div>
                        <ul class="list-group list-group-flush">
                            @foreach ($results['opportunities'] as $opp)
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <a href="{{ route('opportunities.show', $opp) }}" class="fw-semibold text-decoration-none">{{ $opp->name }}</a>
                                        <div class="small text-secondary">{{ $opp->client?->company_name }} · A${{ number_format($opp->amount) }}</div>
                                    </div>
                                    <x-badge :value="$opp->stage" />
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
        </div>
    @endif
@endsection
