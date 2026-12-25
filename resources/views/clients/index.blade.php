@extends('layouts.app')

@section('title', 'Clients')

@section('content')
    <x-page-header title="Clients" :crumbs="['Clients']">
        @can('create', App\Models\Client::class)
            @if (auth()->user()->organization_id)
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#clientModal"><i class="bi bi-plus-lg me-1"></i> New client</button>
            @endif
        @endcan
        @if (\App\Lab\Lab::enabled()) @include('lab.hooks.client-lookup') @endif
    </x-page-header>

    <div class="card table-card">
        <div class="card-header bg-white">
            <form class="row g-2" data-table-filter="#client-table">
                <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search company, code, email or city…"></div>
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">All statuses</option>
                        @foreach (App\Models\Client::STATUSES as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="tier" class="form-select">
                        <option value="">All tiers</option>
                        @foreach (App\Models\Client::TIERS as $t)<option value="{{ $t }}" @selected(request('tier') === $t)>{{ ucfirst($t) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="industry" class="form-select">
                        <option value="">All industries</option>
                        @foreach ($industries as $i)<option value="{{ $i }}" @selected(request('industry') === $i)>{{ $i }}</option>@endforeach
                    </select>
                </div>
                @if ($managers->isNotEmpty())
                    <div class="col-md-2">
                        <select name="account_manager_id" class="form-select">
                            <option value="">Any manager</option>
                            @foreach ($managers as $m)<option value="{{ $m->id }}" @selected(request('account_manager_id') == $m->id)>{{ $m->name }}</option>@endforeach
                        </select>
                    </div>
                @endif
            </form>
        </div>
        <div id="client-table" data-table-url="{{ route('clients.index') }}">
            @include('clients._table')
        </div>
    </div>
@endsection

@push('modals')
    @can('create', App\Models\Client::class)
        <x-modal id="clientModal" title="New client" :action="route('clients.store')" refresh="#client-table">
            @include('clients._form', ['canEditSensitive' => auth()->user()->seesWholeOrganization() || auth()->user()->isManager()])
        </x-modal>
    @endcan
@endpush
