@extends('layouts.app')

@section('title', 'Support Tickets')

@section('content')
    <x-page-header title="Support Tickets" :crumbs="['Support Tickets']">
        @can('create', App\Models\SupportTicket::class)
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#ticketModal"><i class="bi bi-plus-lg me-1"></i> New ticket</button>
        @endcan
    </x-page-header>

    <div class="row g-2 mb-3">
        @foreach (\App\Models\SupportTicket::STATUSES as $status)
            <div class="col">
                <div class="card h-100"><div class="card-body py-2 px-3 d-flex justify-content-between align-items-center">
                    <x-badge :value="$status" /><span class="fs-5 fw-bold">{{ $summary[$status] ?? 0 }}</span>
                </div></div>
            </div>
        @endforeach
    </div>

    <div class="card table-card">
        <div class="card-header bg-white">
            <form class="row g-2" data-table-filter="#ticket-table">
                <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search reference, subject or client…"></div>
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">All statuses</option>
                        @foreach (\App\Models\SupportTicket::STATUSES as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucwords(str_replace('_', ' ', $s)) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="priority" class="form-select">
                        <option value="">All priorities</option>
                        @foreach (\App\Models\SupportTicket::PRIORITIES as $p)<option value="{{ $p }}" @selected(request('priority') === $p)>{{ ucfirst($p) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="category" class="form-select">
                        <option value="">All categories</option>
                        @foreach (\App\Models\SupportTicket::CATEGORIES as $cat)<option value="{{ $cat }}" @selected(request('category') === $cat)>{{ ucwords(str_replace('_', ' ', $cat)) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="assigned_to" class="form-select">
                        <option value="">Any assignee</option>
                        @foreach ($assignees as $a)<option value="{{ $a->id }}" @selected(request('assigned_to') == $a->id)>{{ $a->name }}</option>@endforeach
                    </select>
                </div>
            </form>
        </div>
        <div id="ticket-table" data-table-url="{{ route('tickets.index') }}">
            @include('tickets._table')
        </div>
    </div>
@endsection

@push('modals')
    @can('create', App\Models\SupportTicket::class)
        <x-modal id="ticketModal" title="New support ticket" :action="route('tickets.store')" refresh="#ticket-table">
            @include('tickets._form')
        </x-modal>
    @endcan
@endpush
