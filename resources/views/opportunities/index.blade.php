@extends('layouts.app')

@section('title', 'Opportunities')

@section('content')
    <x-page-header title="Opportunities" :crumbs="['Opportunities']">
        <div class="btn-group">
            <a href="{{ request()->fullUrlWithQuery(['view' => 'list', 'page' => null]) }}" class="btn btn-light {{ $view === 'list' ? 'active' : '' }}"><i class="bi bi-list-ul"></i> List</a>
            <a href="{{ request()->fullUrlWithQuery(['view' => 'board', 'page' => null]) }}" class="btn btn-light {{ $view === 'board' ? 'active' : '' }}"><i class="bi bi-kanban"></i> Board</a>
        </div>
        @can('create', App\Models\Opportunity::class)
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#oppModal"><i class="bi bi-plus-lg me-1"></i> New opportunity</button>
        @endcan
    </x-page-header>

    <div class="row g-3 mb-3">
        @foreach ([
            ['Opportunities', number_format($totals['count']), 'bi-briefcase', 'primary'],
            ['Open pipeline', 'A$'.number_format($totals['open']), 'bi-graph-up-arrow', 'info'],
            ['Weighted pipeline', 'A$'.number_format($totals['weighted']), 'bi-speedometer2', 'warning'],
            ['Closed won', 'A$'.number_format($totals['won']), 'bi-trophy', 'success'],
        ] as [$label, $value, $icon, $colour])
            <div class="col-sm-6 col-xl-3">
                <div class="card stat-card h-100"><div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-{{ $colour }}-subtle text-{{ $colour }}"><i class="bi {{ $icon }}"></i></div>
                    <div><div class="stat-label">{{ $label }}</div><div class="stat-value fs-5">{{ $value }}</div></div>
                </div></div>
            </div>
        @endforeach
    </div>

    <div class="card table-card">
        <div class="card-header bg-white">
            <form class="row g-2" data-table-filter="#opp-table">
                <input type="hidden" name="view" value="{{ $view }}">
                <div class="col-md-3"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search opportunity or client…"></div>
                @if ($view === 'list')
                    <div class="col-md-2">
                        <select name="stage" class="form-select">
                            <option value="">All stages</option>
                            @foreach (\App\Models\Opportunity::STAGES as $s)<option value="{{ $s }}" @selected(request('stage') === $s)>{{ ucwords(str_replace('_', ' ', $s)) }}</option>@endforeach
                        </select>
                    </div>
                @endif
                <div class="col-md-2">
                    <select name="owner_id" class="form-select">
                        <option value="">Any owner</option>
                        @foreach ($owners as $o)<option value="{{ $o->id }}" @selected(request('owner_id') == $o->id)>{{ $o->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="client_id" class="form-select">
                        <option value="">Any client</option>
                        @foreach ($clients as $c)<option value="{{ $c->id }}" @selected(request('client_id') == $c->id)>{{ $c->company_name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="approval_status" class="form-select">
                        <option value="">Any approval</option>
                        @foreach (['not_required', 'pending', 'approved', 'rejected'] as $a)<option value="{{ $a }}" @selected(request('approval_status') === $a)>{{ ucwords(str_replace('_', ' ', $a)) }}</option>@endforeach
                    </select>
                </div>
            </form>
        </div>
        <div id="opp-table" data-table-url="{{ route('opportunities.index') }}">
            @include($view === 'board' ? 'opportunities._board' : 'opportunities._table')
        </div>
    </div>
@endsection

@push('modals')
    @can('create', App\Models\Opportunity::class)
        <x-modal id="oppModal" title="New opportunity" :action="route('opportunities.store')" refresh="#opp-table">
            @include('opportunities._form')
        </x-modal>
    @endcan
@endpush
