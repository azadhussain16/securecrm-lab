@extends('layouts.app')

@section('title', 'Leads')

@section('content')
    <x-page-header title="Leads" :crumbs="['Leads']">
        @can('create', App\Models\Lead::class)
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#leadModal"><i class="bi bi-plus-lg me-1"></i> New lead</button>
        @endcan
    </x-page-header>

    <div class="row g-2 mb-3">
        @foreach (\App\Models\Lead::STATUSES as $status)
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card h-100">
                    <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center">
                        <x-badge :value="$status" />
                        <span class="fs-5 fw-bold">{{ $summary[$status] ?? 0 }}</span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card table-card">
        <div class="card-header bg-white">
            <form class="row g-2" data-table-filter="#lead-table">
                <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search name, company or email…"></div>
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">All statuses</option>
                        @foreach (\App\Models\Lead::STATUSES as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="source" class="form-select">
                        <option value="">All sources</option>
                        @foreach (\App\Models\Lead::SOURCES as $s)<option value="{{ $s }}" @selected(request('source') === $s)>{{ ucwords(str_replace('_', ' ', $s)) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="rating" class="form-select">
                        <option value="">All ratings</option>
                        @foreach (\App\Models\Lead::RATINGS as $r)<option value="{{ $r }}" @selected(request('rating') === $r)>{{ ucfirst($r) }}</option>@endforeach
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
        <div id="lead-table" data-table-url="{{ route('leads.index') }}">
            @include('leads._table')
        </div>
    </div>
@endsection

@push('modals')
    @can('create', App\Models\Lead::class)
        <x-modal id="leadModal" title="New lead" :action="route('leads.store')" refresh="#lead-table">
            @include('leads._form')
        </x-modal>
    @endcan
@endpush
