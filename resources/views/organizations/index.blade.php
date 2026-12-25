@extends('layouts.app')

@section('title', 'Organizations')

@section('content')
    <x-page-header title="Organizations" :crumbs="['Organizations']">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#orgModal"><i class="bi bi-plus-lg me-1"></i> New organization</button>
    </x-page-header>

    <div class="card table-card">
        <div class="card-header bg-white">
            <form class="row g-2" data-table-filter="#org-table">
                <div class="col-md-5"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search by name, domain or industry…"></div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">All statuses</option>
                        @foreach (['active', 'trial', 'suspended'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="plan" class="form-select">
                        <option value="">All plans</option>
                        @foreach (['starter', 'professional', 'enterprise'] as $p)<option value="{{ $p }}" @selected(request('plan') === $p)>{{ ucfirst($p) }}</option>@endforeach
                    </select>
                </div>
            </form>
        </div>
        <div id="org-table" data-table-url="{{ route('organizations.index') }}">
            @include('organizations._table')
        </div>
    </div>
@endsection

@push('modals')
    <x-modal id="orgModal" title="New organization" :action="route('organizations.store')" refresh="#org-table">
        @include('organizations._form')
    </x-modal>
@endpush
