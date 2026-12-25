@extends('layouts.app')

@section('title', 'Users')

@section('content')
    <x-page-header title="Users" :crumbs="['Users']">
        @can('create', App\Models\User::class)
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal"><i class="bi bi-person-plus me-1"></i> New user</button>
        @endcan
    </x-page-header>

    <div class="card table-card">
        <div class="card-header bg-white">
            <form class="row g-2" data-table-filter="#user-table">
                <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search name, email or job title…"></div>
                <div class="col-md-3">
                    <select name="role" class="form-select">
                        <option value="">All roles</option>
                        @foreach (\App\Support\Roles::LABELS as $key => $label)<option value="{{ $key }}" @selected(request('role') === $key)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="active" class="form-select">
                        <option value="">Any status</option>
                        <option value="1" @selected(request('active') === '1')>Active</option>
                        <option value="0" @selected(request('active') === '0')>Inactive</option>
                    </select>
                </div>
                @if ($organizations->isNotEmpty())
                    <div class="col-md-3">
                        <select name="organization_id" class="form-select">
                            <option value="">All organizations</option>
                            @foreach ($organizations as $o)<option value="{{ $o->id }}" @selected(request('organization_id') == $o->id)>{{ $o->name }}</option>@endforeach
                        </select>
                    </div>
                @endif
            </form>
        </div>
        <div id="user-table" data-table-url="{{ route('users.index') }}">
            @include('users._table')
        </div>
    </div>
@endsection

@push('modals')
    @can('create', App\Models\User::class)
        <x-modal id="userModal" title="New user" :action="route('users.store')" refresh="#user-table">
            @include('users._form')
        </x-modal>
    @endcan
@endpush
